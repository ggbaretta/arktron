<?php

declare(strict_types=1);

namespace App\Application\Reports;

use App\Domain\Shared\Money;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use stdClass;

final class ProductReport
{
    public const SORTS = ['total', '-total', 'units', '-units'];

    /** @return LengthAwarePaginator<array-key, array<string, mixed>> */
    public function handle(DateRange $range, string $sort = '-total', int $perPage = 10): LengthAwarePaginator
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        $paginator = $range->apply(
            DB::table('purchase_items as i')
                ->join('purchases as p', 'p.id', '=', 'i.purchase_id')
                ->join('products as pr', 'pr.id', '=', 'i.product_id')
        )
            ->groupBy('pr.id', 'pr.name')
            ->select('pr.name')
            ->selectRaw('SUM(i.quantity) AS units')
            ->selectRaw('COUNT(DISTINCT i.purchase_id) AS purchases_count')
            ->selectRaw('SUM(i.total_cents) AS total')
            ->orderBy(ltrim($sort, '-'), $direction)
            ->orderBy('pr.name')
            ->paginate($perPage);

        return $paginator->through(self::toRow(...));
    }

    /** @return array<string, mixed> */
    private static function toRow(stdClass $row): array
    {
        return [
            'product' => $row->name,
            'units' => (int) $row->units,
            'purchases_count' => (int) $row->purchases_count,
            'total' => Money::fromCents((int) $row->total)->toDecimal(),
            'average_per_purchase' => Money::fromCents((int) round((int) $row->total / (int) $row->purchases_count))->toDecimal(),
        ];
    }
}
