<?php

namespace App\Http\Controllers;

use App\Models\SalesData;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ImportController extends Controller
{
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $rows = Excel::toCollection(null, $request->file('file'))->first();

        SalesData::truncate();

        $startDate = \Carbon\Carbon::parse('2024-01-01');
        $data = [];
        $skipped = 0;

        foreach ($rows->slice(1)->values() as $index => $row) {
            if (count($row) < 5) {
                $skipped++;
                continue;
            }

            $data[] = [
                'date'         => $startDate->copy()->addDays($index)->format('Y-m-d'),
                'day_of_week'  => (int) $row[0],
                'day_of_month' => (int) $row[1],
                'has_event'    => (bool) $row[2],
                'rainfall_mm'  => (float) $row[3],
                'sales_qty'    => (int) $row[4],
                'created_at'   => now(),
                'updated_at'   => now(),
            ];
        }

        if (empty($data)) {
            return redirect()->route('dashboard')->with('error', 'Gagal mengimpor: tidak ada baris data yang valid.');
        }

        SalesData::insert($data);
        $count = count($data);

        $message = "Data berhasil diimpor. Total baris: {$count}";
        if ($skipped > 0) {
            $message .= " ({$skipped} baris dilewati karena format tidak valid)";
        }

        return redirect()->route('dashboard')->with('success', $message);
    }
}
