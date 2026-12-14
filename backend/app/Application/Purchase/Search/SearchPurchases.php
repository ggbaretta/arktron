<?php

declare(strict_types=1);

namespace App\Application\Purchase\Search;

use App\Infrastructure\Persistence\Eloquent\Purchase;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class SearchPurchases
{
    public const SORTS = [
        'purchased_at' => ['purchased_at', 'asc'],
        '-purchased_at' => ['purchased_at', 'desc'],
        'amount' => ['amount_cents', 'asc'],
        '-amount' => ['amount_cents', 'desc'],
    ];

    /** @return LengthAwarePaginator<int, Purchase> */
    public function handle(PurchaseFilters $f, string $sort = '-purchased_at', int $perPage = 20): LengthAwarePaginator
    {
        [$column, $direction] = self::SORTS[$sort] ?? self::SORTS['-purchased_at'];

        return Purchase::query()
            ->with(['customer', 'items.product'])
            ->when($f->reference, fn (Builder $q, string $v) => $q->where('reference', $v))
            ->when($f->customerName || $f->customerEmail || $f->customerCpf, fn (Builder $q) => $q->whereHas('customer', function (Builder $c) use ($f) {
                $c->when($f->customerName, fn (Builder $q, string $v) => $q->whereLike('name', '%'.self::escapeLike($v).'%'))
                    ->when($f->customerEmail, fn (Builder $q, string $v) => $q->whereLike('email', '%'.self::escapeLike($v).'%'))
                    ->when($f->customerCpf, fn (Builder $q, string $v) => $q->where('cpf', $v));
            }))
            ->when($f->dateFrom, fn (Builder $q, $v) => $q->where('purchased_at', '>=', $v->toIso8601String()))
            ->when($f->dateTo, fn (Builder $q, $v) => $q->where('purchased_at', '<=', $v->toIso8601String()))
            ->when($f->amountMin, fn (Builder $q, $v) => $q->where('amount_cents', '>=', $v->cents()))
            ->when($f->amountMax, fn (Builder $q, $v) => $q->where('amount_cents', '<=', $v->cents()))
            ->orderBy($column, $direction)
            ->orderBy('id', $direction)
            ->paginate($perPage);
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
