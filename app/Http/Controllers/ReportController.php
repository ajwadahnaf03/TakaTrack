<?php

namespace App\Http\Controllers;

use App\Services\MonthlyReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * R15 (F15): the monthly report, on the page and as a PDF.
 */
class ReportController extends Controller
{
    public function monthly(Request $request, MonthlyReportService $reports): View
    {
        return view('reports.monthly', $reports->build($request->user(), $this->month($request)));
    }

    public function monthlyPdf(Request $request, MonthlyReportService $reports): Response
    {
        $month = $this->month($request);

        return Pdf::loadView('reports.monthly-pdf', [
            ...$reports->build($request->user(), $month),
            'user' => $request->user(),
        ])->setPaper('a4')->download("TakaTrack-report-{$month}.pdf");
    }

    /** The month from the address (YYYY-MM), or the current month when it is missing or wrong. */
    private function month(Request $request): string
    {
        $month = $request->query('month');

        return is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : now()->format('Y-m');
    }
}
