<?php

declare(strict_types=1);

namespace App\Application\Reports;

use App\Domain\Customer\Cpf;
use App\Domain\Shared\Money;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use stdClass;

final class CustomerReport
{
    public const SORTS = ['total', '-total', 'purchases_count', '-purchases_count', 'average', '-average'];

    /** @return LengthAwarePaginator<array-key, array<string, mixed>> */
    public function handle(DateRange $range, string $sort = '-total', int $perPage = 10): LengthAwarePaginator
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        $paginator = $range->apply(DB::table('purchases as p')->join('customers as c', 'c.id', '=', 'p.customer_id'))
            ->groupBy('c.id', 'c.name', 'c.email', 'c.cpf')
            ->select('c.name', 'c.email', 'c.cpf')
            ->selectRaw('COUNT(p.id) AS purchases_count')
            ->selectRaw('SUM(p.amount_cents) AS total')
            ->selectRaw('ROUND(AVG(p.amount_cents)) AS average')
            ->orderBy(ltrim($sort, '-'), $direction)
            ->orderBy('c.name')
            ->paginate($perPage);

        return $paginator->through(self::toRow(...));
    }

    /** @return array<string, mixed> */
    private static function toRow(stdClass $row): array
    {
        return [
            'customer' => ['name' => $row->name, 'email' => $row->email, 'cpf' => Cpf::fromString($row->cpf)->formatted()],
            'purchases_count' => (int) $row->purchases_count,
            'total' => Money::fromCents((int) $row->total)->toDecimal(),
            'average' => Money::fromCents((int) $row->average)->toDecimal(),
        ];
    }
}
