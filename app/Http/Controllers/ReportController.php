<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\MonthlyReportService;
use App\Services\SpendingAnalysisService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * R15 (F15): the monthly report, on the page and as a PDF.
 * R16 (F16): analysis() shows spending per category over several months.
 * R17 (F17): compare() puts two months or two custom periods side by side.
 */
class ReportController extends Controller
{
    /** How many months the analysis page can show. */
    private const RANGES = [3, 6, 12];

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

    public function analysis(Request $request, SpendingAnalysisService $analysis): View
    {
        $month = $this->month($request);
        $range = in_array((int) $request->query('range'), self::RANGES, true) ? (int) $request->query('range') : 6;
        $categories = Category::treeFor($request->user(), 'expense')->get('expense', collect());
        $only = $categories->firstWhere('id', (int) $request->query('category'));

        $result = $analysis->analyse($request->user(), $month, $range, $only);

        return view('reports.analysis', [
            ...$result,
            'month' => $month,
            'range' => $range,
            'ranges' => self::RANGES,
            'categories' => $categories,
            'only' => $only,
            'shareChart' => [
                'labels' => $result['rows']->map(fn ($row) => $row['name'].' '.$row['percent'].'%'),
                'series' => [['name' => 'Spent', 'values' => $result['rows']->pluck('amount'), 'color' => SpendingAnalysisService::COLORS[0]]],
                'horizontal' => true,
                'money' => true,
            ],
            'trendChart' => [
                'labels' => $result['months']->map(fn ($m) => $m->format('M Y')),
                'series' => $this->trendSeries($result['rows']),
                'stacked' => true,
                'money' => true,
            ],
        ]);
    }

    public function compare(Request $request, SpendingAnalysisService $analysis): View
    {
        $input = array_filter(
            $request->only(['mode', 'month_a', 'month_b', 'from_a', 'to_a', 'from_b', 'to_b']),
            fn ($value) => is_string($value) && $value !== ''
        );
        $dates = ($input['mode'] ?? null) === 'dates';
        // Without input: last month next to this month.
        $input += [
            'mode' => 'months',
            'month_a' => now()->startOfMonth()->subMonth()->format('Y-m'),
            'month_b' => now()->format('Y-m'),
        ];

        $validator = Validator::make($input, $dates ? [
            'from_a' => ['required', 'date_format:Y-m-d', 'after:1970-01-01', 'before:2100-01-01'],
            'to_a' => ['required', 'date_format:Y-m-d', 'after_or_equal:from_a', 'before:2100-01-01'],
            'from_b' => ['required', 'date_format:Y-m-d', 'after:1970-01-01', 'before:2100-01-01'],
            'to_b' => ['required', 'date_format:Y-m-d', 'after_or_equal:from_b', 'before:2100-01-01'],
        ] : [
            'month_a' => ['required', 'date_format:Y-m'],
            'month_b' => ['required', 'date_format:Y-m'],
        ], ['required' => 'Choose this date.', 'after_or_equal' => 'The end date must be after the start date.'], [
            'month_a' => 'first month', 'month_b' => 'second month',
            'from_a' => 'start date', 'to_a' => 'end date', 'from_b' => 'start date', 'to_b' => 'end date',
        ]);

        if ($validator->fails()) {
            return view('reports.compare', ['input' => $input, 'result' => null])->withErrors($validator);
        }

        [$a, $b] = $dates
            ? [[Carbon::parse($input['from_a']), Carbon::parse($input['to_a'])], [Carbon::parse($input['from_b']), Carbon::parse($input['to_b'])]]
            : [$this->wholeMonth($input['month_a']), $this->wholeMonth($input['month_b'])];

        $labels = $dates ? [$this->periodName(...$a), $this->periodName(...$b)] : [$a[0]->format('F Y'), $b[0]->format('F Y')];
        $result = $analysis->compare($request->user(), $a, $b);
        $charted = $result['expenseRows']->take(10);

        return view('reports.compare', [
            'input' => $input,
            'result' => $result,
            'labelA' => $labels[0],
            'labelB' => $labels[1],
            'notFinished' => $b[1]->isFuture() || $a[1]->isFuture(),
            'chart' => [
                'labels' => $charted->pluck('name'),
                'series' => [
                    ['name' => $labels[0], 'values' => $charted->pluck('a'), 'color' => SpendingAnalysisService::COLORS[0]],
                    ['name' => $labels[1], 'values' => $charted->pluck('b'), 'color' => SpendingAnalysisService::COLORS[1]],
                ],
                'horizontal' => true,
                'money' => true,
            ],
        ]);
    }

    /** The five biggest categories get their own colour, the rest is added up as "Other". */
    private function trendSeries(Collection $rows): Collection
    {
        $colors = SpendingAnalysisService::COLORS;
        $series = $rows->take(count($colors))->values()->map(fn (array $row, int $i) => [
            'name' => $row['name'], 'values' => array_values($row['months']), 'color' => $colors[$i],
        ]);

        $rest = $rows->slice(count($colors));
        if ($rest->isNotEmpty()) {
            $series->push([
                'name' => 'Other',
                'values' => array_map(fn ($key) => round($rest->sum(fn ($row) => $row['months'][$key]), 2), array_keys($rest->first()['months'])),
                'color' => SpendingAnalysisService::OTHER_COLOR,
            ]);
        }

        return $series;
    }

    /** @return array{0: CarbonInterface, 1: CarbonInterface} */
    private function wholeMonth(string $month): array
    {
        $start = Carbon::parse($month.'-01');

        return [$start, $start->copy()->endOfMonth()];
    }

    private function periodName(CarbonInterface $from, CarbonInterface $to): string
    {
        return $from->isSameDay($to) ? $from->format('j M Y') : $from->format('j M Y').' to '.$to->format('j M Y');
    }

    /** The month from the address (YYYY-MM), or the current month when it is missing or wrong. */
    private function month(Request $request): string
    {
        $month = $request->query('month');

        return is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : now()->format('Y-m');
    }
}
