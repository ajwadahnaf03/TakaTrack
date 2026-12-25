<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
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
});
