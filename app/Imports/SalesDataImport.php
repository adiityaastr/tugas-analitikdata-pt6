<?php

namespace App\Imports;

use App\Models\SalesData;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
class SalesDataImport implements ToCollection
{
    public function collection(Collection $rows)
    {
        $startDate = Carbon::parse('2024-01-01');
        $data = [];

        // Skip header row (index 0), data starts at index 1
        foreach ($rows->slice(1)->values() as $index => $row) {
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

        SalesData::truncate();
        SalesData::insert($data);
    }
}
