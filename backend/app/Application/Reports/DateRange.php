<?php

declare(strict_types=1);

namespace App\Application\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;

final readonly class DateRange
{
    public function __construct(
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $to = null,
    ) {}

    /** Restricts a query to purchases (aliased as "p") inside the range. */
    public function apply(Builder $query): Builder
    {
        return $query
            ->when($this->from, fn (Builder $q, CarbonImmutable $v) => $q->where('p.purchased_at', '>=', $v->toIso8601String()))
            ->when($this->to, fn (Builder $q, CarbonImmutable $v) => $q->where('p.purchased_at', '<=', $v->toIso8601String()));
    }
}
