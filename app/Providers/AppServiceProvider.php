<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Plain <ul class="pagination"> markup, styled in public/css/app.css.
        Paginator::defaultView('pagination::bootstrap-4');
        Paginator::defaultSimpleView('pagination::simple-bootstrap-4');

        // The number next to "Bills" in the menu (R10 in-app reminder).
        // The number next to "Tips" counts unread recommendations of this month (R19).
        View::composer('layouts.app', fn ($view) => $view->with([
            'dueBillCount' => auth()->user()?->bills()->needsReminder()->count() ?? 0,
            'unreadTipCount' => auth()->user()?->recommendations()->where('month', now()->format('Y-m'))->where('is_read', false)->count() ?? 0,
        ]));
    }
}
