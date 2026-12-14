<?php

declare(strict_types=1);

namespace App\Infrastructure\WooCommerce;

use App\Application\Purchase\CustomerData;
use App\Application\Purchase\PurchaseData;
use App\Application\Purchase\PurchaseItemData;
use App\Application\Purchase\PurchaseSource;
use App\Domain\Customer\Cpf;
use App\Domain\Purchase\InvalidPurchase;
use App\Domain\Shared\Money;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Anti-corruption layer: translates a WooCommerce REST v3 order into the RegisterPurchase input.
 */
final class WooCommerceOrderMapper
{
    /** Only orders that were paid/confirmed become purchases. */
    public const PAID_STATUSES = ['processing', 'completed'];

    /** @param array<string, mixed> $order */
    public function map(array $order): ?PurchaseData
    {
        if (! in_array($order['status'] ?? null, self::PAID_STATUSES, true)) {
            return null;
        }

        try {
            $billing = (array) ($order['billing'] ?? []);
            $items = $this->items((array) ($order['line_items'] ?? []));
            $itemsTotal = array_reduce($items, fn (Money $sum, PurchaseItemData $i) => $sum->add($i->total()), Money::zero());
            $discount = Money::fromDecimal((string) ($order['discount_total'] ?? '0'));

            return new PurchaseData(
                reference: 'WC-'.$this->required($order, 'number'),
                purchasedAt: CarbonImmutable::parse($this->required($order, 'date_created_gmt'), 'UTC'),
                amount: Money::fromDecimal($this->required($order, 'total')),
                // Unit prices are rounded to cents, so a 100% coupon can exceed the item sum by a cent.
                discount: $discount->greaterThan($itemsTotal) ? $itemsTotal : $discount,
                notes: ($note = trim((string) ($order['customer_note'] ?? ''))) === '' ? null : $note,
                customer: new CustomerData(
                    name: trim(($billing['first_name'] ?? '').' '.($billing['last_name'] ?? '')),
                    email: mb_strtolower(trim($this->required($billing, 'email'))),
                    cpf: Cpf::fromString($this->cpf($order)),
                ),
                items: $items,
                source: PurchaseSource::WooCommerce,
            );
        } catch (InvalidArgumentException $e) {
            throw new InvalidPurchase('WooCommerce order '.($order['id'] ?? '?').' is invalid: '.$e->getMessage(), previous: $e);
        }
    }

    /**
     * WooCommerce has no native CPF field. Supports our mu-plugin (meta "billing_cpf") and
     * the "Brazilian Market on WooCommerce" plugin (billing.cpf).
     *
     * @param  array<string, mixed>  $order
     */
    private function cpf(array $order): string
    {
        if (! empty($order['billing']['cpf'])) {
            return (string) $order['billing']['cpf'];
        }

        foreach ((array) ($order['meta_data'] ?? []) as $meta) {
            if (in_array($meta['key'] ?? null, ['billing_cpf', '_billing_cpf'], true) && ! empty($meta['value'])) {
                return (string) $meta['value'];
            }
        }

        throw new InvalidArgumentException('CPF is missing.');
    }

    /**
     * Unit price is taken before discounts (subtotal / quantity); the order-level discount_total carries the discount.
     *
     * @param  array<int, mixed>  $lineItems
     * @return list<PurchaseItemData>
     */
    private function items(array $lineItems): array
    {
        $items = [];
        foreach ($lineItems as $line) {
            $quantity = (int) ($line['quantity'] ?? 0);
            if ($quantity < 1) {
                continue;
            }
            $subtotal = Money::fromDecimal(sprintf('%.2f', (float) ($line['subtotal'] ?? 0)));
            $items[] = new PurchaseItemData(
                name: trim((string) ($line['name'] ?? '')) ?: throw new InvalidArgumentException('Line item without name.'),
                quantity: $quantity,
                unitPrice: Money::fromCents((int) round($subtotal->cents() / $quantity)),
            );
        }

        return $items;
    }

    /** @param array<string, mixed> $data */
    private function required(array $data, string $key): string
    {
        $value = trim((string) ($data[$key] ?? ''));
        if ($value === '') {
            throw new InvalidArgumentException("Field \"{$key}\" is missing.");
        }

        return $value;
    }
}
