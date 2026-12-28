<?php

namespace App\Http\Controllers;

use App\Models\Recommendation;
use App\Services\BudgetAdvisor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * R19 (F19): shows the tips of a month. The rules are in BudgetAdvisor.
 */
class RecommendationController extends Controller
{
    public function index(Request $request, BudgetAdvisor $advisor): View
    {
        $month = $request->query('month');
        $current = now()->format('Y-m');
        // Missing, wrong and future months all show the current month.
        if (! is_string($month) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) || $month > $current) {
            $month = $current;
        }

        return view('recommendations.index', [
            'month' => Carbon::parse($month.'-01'),
            'isCurrent' => $month === $current,
            'recommendations' => $advisor->evaluate($request->user(), $month),
        ]);
    }

    public function markRead(Recommendation $recommendation): RedirectResponse
    {
        $this->authorize('update', $recommendation);

        $recommendation->markRead();

        return back()->with('success', 'Marked as read.');
    }
}
