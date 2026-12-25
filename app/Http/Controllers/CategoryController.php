<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * R1 (F1): users manage custom income and expense categories and subcategories
 * on top of the default set.
 */
class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::visibleTo($request->user())
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->visibleTo($request->user())->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->groupBy('type');

        return view('categories.index', [
            'income' => $categories->get('income', collect()),
            'expense' => $categories->get('expense', collect()),
        ]);
    }

    public function create(Request $request): View
    {
        return view('categories.form', [
            'category' => new Category(['type' => $request->query('type', 'expense'), 'parent_id' => $request->query('parent_id')]),
            'parents' => $this->parentOptions($request),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $request->user()->categories()->create($request->validated());

        return redirect()->route('categories.index')->with('success', 'Category added.');
    }

    public function edit(Request $request, Category $category): View
    {
        $this->authorize('update', $category);

        return view('categories.form', [
            'category' => $category,
            'parents' => $this->parentOptions($request, $category),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $data = $request->validated();

        if ($data['type'] !== $category->type && $this->typeIsLocked($category)) {
            return back()->withInput()->withErrors(['type' => 'The type cannot change while the category is used by transactions, subcategories, recurring entries, budgets or bills.']);
        }

        $category->update($data);

        return redirect()->route('categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $ids = $category->children()->pluck('id')->push($category->id);

        if (\App\Models\Transaction::whereIn('category_id', $ids)->exists()) {
            return back()->withErrors(['category' => 'This category (or one of its subcategories) is used by transactions. Move or delete those transactions first.']);
        }

        if (\App\Models\RecurringRule::whereIn('category_id', $ids)->exists()) {
            return back()->withErrors(['category' => 'This category (or one of its subcategories) is used by a recurring entry. Change or delete that entry first.']);
        }

        $category->delete(); // subcategories are removed by the foreign key cascade

        return redirect()->route('categories.index')->with('success', 'Category deleted.');
    }

    private function typeIsLocked(Category $category): bool
    {
        return $category->transactions()->exists()
            || $category->children()->exists()
            || $category->recurringRules()->exists()
            || $category->budgets()->exists()
            || $category->bills()->exists();
    }

    /** Top-level categories the user can pick as a parent. */
    private function parentOptions(Request $request, ?Category $except = null)
    {
        return Category::visibleTo($request->user())
            ->whereNull('parent_id')
            ->when($except, fn ($q) => $q->where('id', '!=', $except->id))
            ->orderBy('type')->orderBy('name')
            ->get();
    }
}
