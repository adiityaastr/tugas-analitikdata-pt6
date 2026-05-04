<?php

namespace App\Http\Controllers;

use App\Filters\SalesDataFilter;
use App\Models\SalesData;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    public function exportCsv(Request $request)
    {
        $query = SalesData::query()->tap(new SalesDataFilter(
            startDate:        $request->query('start_date'),
            endDate:          $request->query('end_date'),
            hasEvent:         $request->has('has_event') ? filter_var($request->query('has_event'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null,
            rainfallThreshold: $request->has('rainfall_threshold') ? (float) $request->query('rainfall_threshold') : null,
        ));

        $rows = $query->orderBy('date')->get();

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="salesinsight-export.csv"',
        ];

        $callback = function () use ($rows) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // BOM for Excel UTF-8
            fputcsv($file, ['Tanggal', 'Hari', 'Kegiatan', 'Curah Hujan (mm)', 'Penjualan (pcs)']);

            $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

            foreach ($rows as $row) {
                fputcsv($file, [
                    $row->date->format('Y-m-d'),
                    $dayNames[$row->day_of_week] ?? $row->day_of_week,
                    $row->has_event ? 'Ya' : 'Tidak',
                    $row->rainfall_mm,
                    $row->sales_qty,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
