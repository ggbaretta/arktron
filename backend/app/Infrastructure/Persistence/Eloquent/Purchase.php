<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $reference
 * @property int $customer_id
 * @property CarbonImmutable $purchased_at
 * @property int $amount_cents
 * @property int $discount_cents
 * @property int $items_total_cents
 * @property string|null $notes
 * @property string $source
 * @property-read Customer $customer
 * @property-read Collection<int, PurchaseItem> $items
 */
final class Purchase extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'purchased_at' => 'immutable_datetime',
            'amount_cents' => 'integer',
            'discount_cents' => 'integer',
            'items_total_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<PurchaseItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }
}
