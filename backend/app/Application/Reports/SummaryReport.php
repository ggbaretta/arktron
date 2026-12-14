<?php

declare(strict_types=1);

namespace App\Application\Reports;

use App\Domain\Shared\Money;
use Illuminate\Support\Facades\DB;

final class SummaryReport
{
    /**
     * @return array{purchases_count: int, purchases_total: string, purchases_average: string, discounts_total: string,
     *     discounts_average: string, products_total: string, products_average_unit_price: string, units_sold: int}
     */
    public function handle(DateRange $range): array
    {
        $purchases = $range->apply(DB::table('purchases as p'))
            ->selectRaw('COUNT(*) AS count')
            ->selectRaw('COALESCE(SUM(p.amount_cents), 0) AS amount_total')
            ->selectRaw('COALESCE(ROUND(AVG(p.amount_cents)), 0) AS amount_avg')
            ->selectRaw('COALESCE(SUM(p.discount_cents), 0) AS discount_total')
            ->selectRaw('COALESCE(ROUND(AVG(p.discount_cents)), 0) AS discount_avg')
            ->first();

        $items = $range->apply(DB::table('purchase_items as i')->join('purchases as p', 'p.id', '=', 'i.purchase_id'))
            ->selectRaw('COALESCE(SUM(i.total_cents), 0) AS total')
            ->selectRaw('COALESCE(SUM(i.quantity), 0) AS units')
            ->first();

        // Aggregates without GROUP BY always return exactly one row.
        assert($purchases instanceof \stdClass && $items instanceof \stdClass);

        $units = (int) $items->units;
        $productsTotal = (int) $items->total;

        return [
            'purchases_count' => (int) $purchases->count,
            'purchases_total' => self::money($purchases->amount_total),
            'purchases_average' => self::money($purchases->amount_avg),
            'discounts_total' => self::money($purchases->discount_total),
            'discounts_average' => self::money($purchases->discount_avg),
            'products_total' => self::money($productsTotal),
            'products_average_unit_price' => self::money($units === 0 ? 0 : (int) round($productsTotal / $units)),
            'units_sold' => $units,
        ];
    }

    private static function money(int|string $cents): string
    {
        return Money::fromCents((int) $cents)->toDecimal();
    }
}
