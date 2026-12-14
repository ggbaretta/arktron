<?php

declare(strict_types=1);

namespace App\Application\Purchase;

use App\Domain\Customer\Cpf;
use App\Domain\Shared\Money;
use Carbon\CarbonImmutable;

/**
 * Input of the RegisterPurchase use case. Built from the public API payload or from an integration adapter.
 */
final readonly class PurchaseData
{
    /** @param list<PurchaseItemData> $items */
    public function __construct(
        public string $reference,
        public CarbonImmutable $purchasedAt,
        public Money $amount,
        public Money $discount,
        public ?string $notes,
        public CustomerData $customer,
        public array $items,
        public PurchaseSource $source,
    ) {}

    /**
     * @param array{
     *     reference: string,
     *     purchased_at: string,
     *     amount: string|int|float,
     *     discount?: string|int|float|null,
     *     notes?: string|null,
     *     customer: array{name: string, email: string, cpf: string},
     *     products: list<array{name: string, quantity: int|string, unit_price: string|int|float}>
     * } $data
     */
    public static function fromArray(array $data, PurchaseSource $source): self
    {
        $notes = isset($data['notes']) ? trim($data['notes']) : null;

        return new self(
            reference: trim($data['reference']),
            purchasedAt: CarbonImmutable::parse($data['purchased_at'])->utc(),
            amount: Money::fromDecimal($data['amount']),
            discount: Money::fromDecimal($data['discount'] ?? '0'),
            notes: $notes === '' ? null : $notes,
            customer: new CustomerData(
                name: trim($data['customer']['name']),
                email: mb_strtolower(trim($data['customer']['email'])),
                cpf: Cpf::fromString($data['customer']['cpf']),
            ),
            items: array_values(array_map(
                fn (array $item) => new PurchaseItemData(
                    name: trim($item['name']),
                    quantity: (int) $item['quantity'],
                    unitPrice: Money::fromDecimal($item['unit_price']),
                ),
                $data['products'],
            )),
            source: $source,
        );
    }

    public function itemsTotal(): Money
    {
        return array_reduce(
            $this->items,
            fn (Money $carry, PurchaseItemData $item) => $carry->add($item->total()),
            Money::zero(),
        );
    }
}
