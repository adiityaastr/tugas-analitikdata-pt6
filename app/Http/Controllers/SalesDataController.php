<?php

namespace App\Http\Controllers;

use App\Filters\RainfallClassification;
use App\Filters\SalesDataFilter;
use App\Models\SalesData;
use Illuminate\Http\Request;

class SalesDataController extends Controller
{
    public function dashboard()
    {
        $query = SalesData::query();
        $chartData = $this->buildChartData($query);

        return view('dashboard', [
            'salesTrend'     => $chartData['sales_trend'],
            'eventImpact'    => $chartData['event_impact'],
            'rainfallImpact' => $chartData['rainfall_impact'],
        ]);
    }

    public function apiIndex(Request $request)
    {
        $query = SalesData::query()->tap(new SalesDataFilter(
            startDate:        $request->query('start_date'),
            endDate:          $request->query('end_date'),
            hasEvent:         $request->has('has_event') ? filter_var($request->query('has_event'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null,
            rainfallThreshold: $request->has('rainfall_threshold') ? (float) $request->query('rainfall_threshold') : null,
        ));

        $perPage = min((int) $request->query('per_page', 25), 100);

        return response()->json($query->orderBy('date')->paginate($perPage));
    }

    public function apiChartData(Request $request)
    {
        $query = SalesData::query()->tap(new SalesDataFilter(
            startDate:        $request->query('start_date'),
            endDate:          $request->query('end_date'),
            hasEvent:         $request->has('has_event') ? filter_var($request->query('has_event'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null,
            rainfallThreshold: $request->has('rainfall_threshold') ? (float) $request->query('rainfall_threshold') : null,
        ));

        return response()->json($this->buildChartData($query, (float) $request->query('rainfall_threshold', 10)));
    }

    private function buildChartData($query, float $rainfallThreshold = 10.0): array
    {
        // Sales trend: date + sales_qty, ordered by date
        $salesTrend = (clone $query)->orderBy('date')
            ->get(['date', 'sales_qty'])
            ->map(fn($r) => [
                'date'      => $r->date->format('Y-m-d'),
                'sales_qty' => $r->sales_qty,
            ]);

        // Event impact: with_event vs without_event
        $withEvent = (clone $query)->where('has_event', true);
        $withoutEvent = (clone $query)->where('has_event', false);

        // Rainfall impact: high vs low
        $classification = RainfallClassification::averageByCategory($query, $rainfallThreshold);
        $highCount = (clone $query)->where('rainfall_mm', '>', $rainfallThreshold)->count();
        $lowCount = (clone $query)->where('rainfall_mm', '<=', $rainfallThreshold)->count();

        return [
            'sales_trend' => $salesTrend,
            'event_impact' => [
                'with_event' => [
                    'avg'    => round($withEvent->avg('sales_qty') ?? 0, 2),
                    'median' => $this->median($withEvent->pluck('sales_qty')->toArray()),
                    'count'  => $withEvent->count(),
                ],
                'without_event' => [
                    'avg'    => round($withoutEvent->avg('sales_qty') ?? 0, 2),
                    'median' => $this->median($withoutEvent->pluck('sales_qty')->toArray()),
                    'count'  => $withoutEvent->count(),
                ],
            ],
            'rainfall_impact' => [
                'high' => [
                    'avg'       => $classification['tinggi'],
                    'median'    => $this->median((clone $query)->where('rainfall_mm', '>', $rainfallThreshold)->pluck('sales_qty')->toArray()),
                    'count'     => $highCount,
                    'threshold' => $rainfallThreshold,
                ],
                'low' => [
                    'avg'       => $classification['rendah'],
                    'median'    => $this->median((clone $query)->where('rainfall_mm', '<=', $rainfallThreshold)->pluck('sales_qty')->toArray()),
                    'count'     => $lowCount,
                    'threshold' => $rainfallThreshold,
                ],
            ],
        ];
    }

    private function median(array $values): float
    {
        if (empty($values)) {
            return 0;
        }
        sort($values);
        $count = count($values);
        $middle = (int) floor($count / 2);

        if ($count % 2 === 0) {
            return round(($values[$middle - 1] + $values[$middle]) / 2, 2);
        }

        return round($values[$middle], 2);
    }
}
