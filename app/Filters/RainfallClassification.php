<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class RainfallClassification
{
    public static function classify(float $rainfall, float $threshold = 10.0): string
    {
        return $rainfall > $threshold ? 'tinggi' : 'rendah';
    }

    public static function averageByCategory(Builder $query, float $threshold = 10.0): array
    {
        return [
            'rendah' => round((clone $query)->where('rainfall_mm', '<=', $threshold)->avg('sales_qty') ?? 0, 2),
            'tinggi' => round((clone $query)->where('rainfall_mm', '>', $threshold)->avg('sales_qty') ?? 0, 2),
        ];
    }
}
