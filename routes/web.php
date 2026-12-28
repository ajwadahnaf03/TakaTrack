<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtLoanController;
use App\Http\Controllers\ExpenseGroupController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\RecurringRuleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingsGoalController;
use App\Http\Controllers\SettlementController;
use App\Http\Controllers\SharedExpenseController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

// Login module
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::middleware(['auth', 'not.blocked'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // R1 Categories and subcategories
    Route::resource('categories', CategoryController::class)->except('show');

    // R2 Accounts and balances
    Route::resource('accounts', AccountController::class);

    // R3 Income and expense tracking, R5 search and filter (index)
    Route::resource('transactions', TransactionController::class)->except('show');

    // R4 Transfers between accounts
    Route::resource('transfers', TransferController::class)->only(['index', 'create', 'store', 'destroy']);

    // R6 Recurring transactions
    Route::post('recurring/generate', [RecurringRuleController::class, 'generate'])->name('recurring.generate');
    Route::resource('recurring', RecurringRuleController::class)->except('show')->parameters(['recurring' => 'rule']);

    // R7 Monthly budgets, R8 budget limit warnings (status)
    Route::get('budgets/status', [BudgetController::class, 'status'])->name('budgets.status');
    Route::post('budgets/copy', [BudgetController::class, 'copyLastMonth'])->name('budgets.copy');
    Route::resource('budgets', BudgetController::class)->except('show');

    // R9 Savings goals
    Route::resource('goals', SavingsGoalController::class);
    Route::post('goals/{goal}/contributions', [SavingsGoalController::class, 'storeContribution'])->name('goals.contributions.store');
    Route::delete('goals/{goal}/contributions/{contribution}', [SavingsGoalController::class, 'destroyContribution'])
        ->scopeBindings()->name('goals.contributions.destroy');

    // R10 Bill reminders
    Route::post('bills/{bill}/pay', [BillController::class, 'pay'])->name('bills.pay');
    Route::resource('bills', BillController::class)->except('show');

    // R11 Loans and debts
    Route::resource('loans', DebtLoanController::class);
    Route::post('loans/{loan}/repayments', [DebtLoanController::class, 'storeRepayment'])->name('loans.repayments.store');
    Route::delete('loans/{loan}/repayments/{repayment}', [DebtLoanController::class, 'destroyRepayment'])
        ->scopeBindings()->name('loans.repayments.destroy');

    // R12 Shared expense groups
    Route::resource('groups', ExpenseGroupController::class);

    // scopeBindings: the member, expense or payment must belong to the group in the address
    Route::prefix('groups/{group}')->name('groups.')->scopeBindings()->group(function () {
        Route::post('members', [ExpenseGroupController::class, 'addMember'])->middleware('throttle:20,1')->name('members.store');
        Route::delete('members/{member}', [ExpenseGroupController::class, 'removeMember'])->name('members.destroy');

        // R13 Expense splitting
        Route::resource('expenses', SharedExpenseController::class)->except(['index', 'show']);

        // R14 Settlements
        Route::resource('settlements', SettlementController::class)->only(['index', 'store', 'destroy']);
    });

    // R15 Monthly report
    Route::get('reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');
    Route::get('reports/monthly/pdf', [ReportController::class, 'monthlyPdf'])->name('reports.monthly.pdf');

    // R16 Category analysis and trends, R17 period comparison
    Route::get('reports/analysis', [ReportController::class, 'analysis'])->name('reports.analysis');
    Route::get('reports/compare', [ReportController::class, 'compare'])->name('reports.compare');

    // R18 CSV export and backup
    Route::get('backup', [BackupController::class, 'index'])->name('backup.index');
    Route::get('backup/csv', [BackupController::class, 'csv'])->name('backup.csv');
    Route::get('backup/download', [BackupController::class, 'download'])->name('backup.download');
    Route::post('backup/restore', [BackupController::class, 'restore'])->middleware('throttle:10,1')->name('backup.restore');

    // R19 Rule-based recommendations
    Route::get('recommendations', [RecommendationController::class, 'index'])->name('recommendations.index');
    Route::put('recommendations/{recommendation}/read', [RecommendationController::class, 'markRead'])->name('recommendations.read');

    // R20 Admin: users, default categories and system usage
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('users', [AdminController::class, 'users'])->name('users.index');
        Route::put('users/{user}/block', [AdminController::class, 'blockUser'])->name('users.block');
        Route::put('users/{user}/unblock', [AdminController::class, 'unblockUser'])->name('users.unblock');
        Route::delete('users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');
        Route::get('categories', [AdminController::class, 'categories'])->name('categories.index');
        Route::get('categories/create', [AdminController::class, 'createCategory'])->name('categories.create');
        Route::post('categories', [AdminController::class, 'storeCategory'])->name('categories.store');
        Route::get('categories/{category}/edit', [AdminController::class, 'editCategory'])->name('categories.edit');
        Route::put('categories/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
        Route::delete('categories/{category}', [AdminController::class, 'destroyCategory'])->name('categories.destroy');
    });
});
