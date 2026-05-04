<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;

class SalesDataFilter
{
    public function __construct(
        private ?string $startDate = null,
        private ?string $endDate = null,
        private ?bool $hasEvent = null,
        private ?float $rainfallThreshold = null,
    ) {}

    public function __invoke(Builder $query): Builder
    {
        return $query
            ->when($this->startDate, fn($q) => $q->whereDate('date', '>=', $this->startDate))
            ->when($this->endDate, fn($q) => $q->whereDate('date', '<=', $this->endDate))
            ->when($this->hasEvent !== null, fn($q) => $q->where('has_event', $this->hasEvent))
            ->when($this->rainfallThreshold !== null, function ($q) {
                return $this->rainfallThreshold > 0
                    ? $q->where('rainfall_mm', '>', $this->rainfallThreshold)
                    : $q->where('rainfall_mm', '<=', abs($this->rainfallThreshold));
            });
    }
}
