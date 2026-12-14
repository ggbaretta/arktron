<?php

use App\Application\Purchase\PurchaseSource;
use App\Domain\Purchase\InvalidPurchase;
use App\Infrastructure\WooCommerce\WooCommerceOrderMapper;

function wooOrder(array $overrides = []): array
{
    $order = json_decode(file_get_contents(__DIR__.'/../../Fixtures/woocommerce-order.json'), true);

    return array_replace($order, $overrides);
}

it('maps a paid order to purchase data', function () {
    $data = (new WooCommerceOrderMapper)->map(wooOrder());

    expect($data->reference)->toBe('WC-123')
        ->and($data->purchasedAt->toIso8601String())->toBe('2026-12-10T17:30:00+00:00')
        ->and($data->amount->toDecimal())->toBe('250.00')
        ->and($data->discount->toDecimal())->toBe('20.00')
        ->and($data->notes)->toBe('Produto enviado para o cliente por SEDEX')
        ->and($data->customer->name)->toBe('Maria Silva')
        ->and($data->customer->email)->toBe('maria@example.com')
        ->and($data->customer->cpf->value())->toBe('52998224725')
        ->and($data->source)->toBe(PurchaseSource::WooCommerce)
        ->and($data->items)->toHaveCount(1)
        ->and($data->items[0]->name)->toBe('Camiseta')
        ->and($data->items[0]->quantity)->toBe(2)
        // unit price before discounts: subtotal / quantity
        ->and($data->items[0]->unitPrice->toDecimal())->toBe('135.00');
});

it('maps completed orders', function () {
    expect((new WooCommerceOrderMapper)->map(wooOrder(['status' => 'completed'])))->not->toBeNull();
});

it('ignores orders that are not paid', function (string $status) {
    expect((new WooCommerceOrderMapper)->map(wooOrder(['status' => $status])))->toBeNull();
})->with(['pending', 'on-hold', 'cancelled', 'refunded', 'failed', 'checkout-draft']);

it('reads cpf from the billing object (Brazilian Market plugin)', function () {
    $order = wooOrder(['meta_data' => []]);
    $order['billing']['cpf'] = '529.982.247-25';

    expect((new WooCommerceOrderMapper)->map($order)->customer->cpf->value())->toBe('52998224725');
});

it('rejects orders without a valid cpf', function (array $meta) {
    expect(fn () => (new WooCommerceOrderMapper)->map(wooOrder(['meta_data' => $meta])))->toThrow(InvalidPurchase::class);
})->with([
    'missing' => [[]],
    'invalid' => [[['id' => 1, 'key' => 'billing_cpf', 'value' => '123']]],
]);

it('keeps fully discounted orders whose subtotal does not split evenly', function () {
    $order = wooOrder(['total' => '0.00', 'discount_total' => '10.00', 'line_items' => [
        ['name' => 'Caneta', 'quantity' => 3, 'subtotal' => '10.00', 'total' => '0.00', 'price' => 0],
    ]]);

    $data = (new WooCommerceOrderMapper)->map($order);

    // 10.00 / 3 cannot be split in cents: items sum 9.99 and the discount is capped to it
    expect($data->itemsTotal()->toDecimal())->toBe('9.99')
        ->and($data->discount->toDecimal())->toBe('9.99')
        ->and($data->amount->toDecimal())->toBe('0.00');
});

it('uses the order number in the reference', function () {
    expect((new WooCommerceOrderMapper)->map(wooOrder(['number' => 'A-77']))->reference)->toBe('WC-A-77');
});
