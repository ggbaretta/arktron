<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Customer\Cpf;
use App\Domain\Shared\Money;
use App\Infrastructure\Persistence\Eloquent\Purchase;
use App\Infrastructure\Persistence\Eloquent\PurchaseItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Purchase */
final class PurchaseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'purchased_at' => $this->purchased_at->utc()->toIso8601String(),
            'amount' => Money::fromCents($this->amount_cents)->toDecimal(),
            'discount' => Money::fromCents($this->discount_cents)->toDecimal(),
            'items_total' => Money::fromCents($this->items_total_cents)->toDecimal(),
            'notes' => $this->notes,
            'source' => $this->source,
            'customer' => [
                'name' => $this->customer->name,
                'email' => $this->customer->email,
                'cpf' => Cpf::fromString($this->customer->cpf)->formatted(),
            ],
            'items' => $this->items->map(fn (PurchaseItem $item) => [
                'name' => $item->product->name,
                'quantity' => $item->quantity,
                'unit_price' => Money::fromCents($item->unit_price_cents)->toDecimal(),
                'total' => Money::fromCents($item->total_cents)->toDecimal(),
            ])->all(),
        ];
    }
}
