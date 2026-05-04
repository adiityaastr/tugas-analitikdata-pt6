<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SalesData extends Model
{
    protected $table = 'sales_data';

    protected $fillable = [
        'date',
        'day_of_week',
        'day_of_month',
        'has_event',
        'rainfall_mm',
        'sales_qty',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'has_event' => 'boolean',
            'rainfall_mm' => 'float',
            'sales_qty' => 'integer',
        ];
    }

    public function scopeDateBetween(Builder $query, string $start, string $end): Builder
    {
        return $query->whereDate('date', '>=', $start)
                     ->whereDate('date', '<=', $end);
    }

    public function scopeHasEvent(Builder $query, bool $hasEvent): Builder
    {
        return $query->where('has_event', $hasEvent);
    }

    public function scopeRainfallAbove(Builder $query, float $threshold): Builder
    {
        return $query->where('rainfall_mm', '>', $threshold);
    }
}
