<?php

namespace App\Http\Controllers;

use App\Http\Requests\DefaultCategoryRequest;
use App\Models\Account;
use App\Models\Bill;
use App\Models\Budget;
use App\Models\Category;
use App\Models\DebtLoan;
use App\Models\ExpenseGroup;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\SpendingAnalysisService;
use App\Services\UserRemovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * R20 (F20): the admin manages users and default categories and sees how much the system is used.
 * The admin only sees counts, never amounts, notes or other private entries of a user.
 */
class AdminController extends Controller
{
    public function dashboard(): View
    {
        $months = collect(range(5, 0))->map(fn (int $back) => now()->startOfMonth()->subMonths($back)->format('Y-m'));

        return view('admin.dashboard', [
            'users' => User::existing()->count(),
            'blocked' => User::existing()->where('is_blocked', true)->count(),
            'newUsers' => User::existing()->where('created_at', '>=', now()->startOfMonth())->count(),
            'activeUsers' => Transaction::where('created_at', '>=', now()->subDays(30))->distinct()->count('user_id'),
            'counts' => [
                'Transactions' => Transaction::count(),
                'Accounts' => Account::count(),
                'Budgets' => Budget::count(),
                'Savings goals' => SavingsGoal::count(),
                'Bills' => Bill::count(),
                'Loans and debts' => DebtLoan::count(),
                'Shared groups' => ExpenseGroup::count(),
                'Categories made by users' => Category::whereNotNull('user_id')->count(),
            ],
            'userChart' => $this->monthChart('New users', $months, User::existing()),
            'entryChart' => $this->monthChart('Transactions added', $months, Transaction::query()),
        ]);
    }

    public function users(Request $request): View
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $status = in_array($request->query('status'), ['active', 'blocked'], true) ? $request->query('status') : '';
        $like = '%'.addcslashes($search, '%_\\').'%';

        return view('admin.users', [
            'search' => $search,
            'status' => $status,
            'users' => User::existing()
                ->withCount('transactions')
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)))
                ->when($status !== '', fn ($q) => $q->where('is_blocked', $status === 'blocked'))
                ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function blockUser(User $user): RedirectResponse
    {
        $this->protectAdmins($user);
        $user->forceFill(['is_blocked' => true])->save();

        return back()->with('success', $user->name.' is blocked and can no longer log in.');
    }

    public function unblockUser(User $user): RedirectResponse
    {
        $this->protectAdmins($user);
        $user->forceFill(['is_blocked' => false])->save();

        return back()->with('success', $user->name.' can log in again.');
    }

    public function destroyUser(User $user, UserRemovalService $removal): RedirectResponse
    {
        $this->protectAdmins($user);

        if (! $removal->remove($user)) {
            return back()->withErrors(['user' => $user->name.' still owes money or gets money back in a shared group, so the account cannot be deleted yet. The group has to settle up first. You can block the user until then.']);
        }

        return back()->with('success', 'The account and its data are deleted.');
    }

    public function categories(): View
    {
        $categories = $this->defaults()->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->whereNull('user_id')->orderBy('name')])
            ->orderBy('name')->get()->groupBy('type');

        return view('admin.categories', ['lists' => [
            'expense' => $categories->get('expense', collect()),
            'income' => $categories->get('income', collect()),
        ]]);
    }

    public function createCategory(Request $request): View
    {
        return $this->categoryForm(new Category([
            'type' => $request->query('type') === 'income' ? 'income' : 'expense',
            'parent_id' => $request->integer('parent_id') ?: null,
        ]));
    }

    public function storeCategory(DefaultCategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated()); // no user_id means: a default category

        return redirect()->route('admin.categories.index')->with('success', 'Default category added. Every user can use it now.');
    }

    public function editCategory(Category $category): View
    {
        $this->mustBeDefault($category);

        return $this->categoryForm($category);
    }

    public function updateCategory(DefaultCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->mustBeDefault($category);

        if ($request->validated('type') !== $category->type && $category->isInUse()) {
            return back()->withInput()->withErrors(['type' => 'The type cannot change while the category is used.']);
        }

        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Default category updated for every user.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        $this->mustBeDefault($category);

        // Deleting would also delete budgets and subcategories of users, so a used category stays.
        if ($category->isInUse()) {
            return back()->withErrors(['category' => $category->children()->exists()
                ? "“{$category->name}” has subcategories (users may have added their own), so it cannot be deleted. You can rename it."
                : "“{$category->name}” is used by at least one user, so it cannot be deleted. You can rename it."]);
        }

        $category->delete();

        return back()->with('success', 'Default category deleted.');
    }

    /** Admins cannot lock out or delete themselves or each other. Deleted users no longer exist. */
    private function protectAdmins(User $user): void
    {
        abort_if($user->isAdmin(), 403, 'An admin account cannot be blocked or deleted.');
        abort_if($user->deleted_at !== null, 404);
    }

    /** Categories of users are private, so for the admin they do not exist. */
    private function mustBeDefault(Category $category): void
    {
        abort_unless($category->isDefault(), 404);
    }

    private function defaults()
    {
        return Category::whereNull('user_id');
    }

    private function categoryForm(Category $category): View
    {
        return view('admin.category-form', [
            'category' => $category,
            'parents' => $this->defaults()->whereNull('parent_id')
                ->when($category->exists, fn ($q) => $q->where('id', '!=', $category->id))
                ->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    /** How many rows were created in each month, for Chart.js. */
    private function monthChart(string $name, Collection $months, $query): array
    {
        $perDay = $query->where('created_at', '>=', $months->first().'-01')
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupBy('day')->toBase()->get();
        $perMonth = $perDay->groupBy(fn ($row) => substr($row->day, 0, 7))->map(fn ($rows) => $rows->sum('total'));

        return [
            'labels' => $months->map(fn (string $m) => date('M Y', strtotime($m.'-01'))),
            'series' => [['name' => $name, 'values' => $months->map(fn (string $m) => (int) ($perMonth[$m] ?? 0)), 'color' => SpendingAnalysisService::COLORS[0]]],
        ];
    }
}
