<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Purchase\Contracts\PurchaseRepository;
use App\Application\Purchase\PurchaseData;
use App\Domain\Product\ProductName;
use App\Infrastructure\Persistence\Eloquent\PurchaseItem;
use Illuminate\Support\Facades\DB;

final class EloquentPurchaseRepository implements PurchaseRepository
{
    public function createIfAbsent(PurchaseData $purchase, int $customerId, array $productIds): bool
    {
        $now = now()->toIso8601String();

        // The unique index on reference is the source of truth for idempotency, also under concurrent deliveries.
        $row = DB::selectOne(
            'INSERT INTO purchases (reference, customer_id, purchased_at, amount_cents, discount_cents, items_total_cents, notes, source, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT (reference) DO NOTHING
             RETURNING id',
            [
                $purchase->reference,
                $customerId,
                $purchase->purchasedAt->toIso8601String(),
                $purchase->amount->cents(),
                $purchase->discount->cents(),
                $purchase->itemsTotal()->cents(),
                $purchase->notes,
                $purchase->source->value,
                $now,
                $now,
            ],
        );

        if ($row === null) {
            return false;
        }

        $items = [];
        foreach ($purchase->items as $item) {
            $items[] = [
                'purchase_id' => $row->id,
                'product_id' => $productIds[ProductName::normalize($item->name)],
                'quantity' => $item->quantity,
                'unit_price_cents' => $item->unitPrice->cents(),
                'total_cents' => $item->total()->cents(),
            ];
        }
        PurchaseItem::query()->insert($items);

        return true;
    }
}
