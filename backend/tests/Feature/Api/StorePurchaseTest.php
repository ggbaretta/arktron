<?php

use App\Infrastructure\Persistence\Eloquent\Purchase;
use App\Infrastructure\Queue\ProcessPurchaseJob;
use Illuminate\Support\Facades\Queue;

function postPurchase(array $payload, ?string $apiKey = 'test-key')
{
    $headers = $apiKey === null ? [] : ['X-Api-Key' => $apiKey];

    return test()->postJson('/api/v1/purchases', $payload, $headers);
}

it('requires api key', function () {
    postPurchase(purchasePayload(), null)->assertUnauthorized();
    postPurchase(purchasePayload(), 'wrong')->assertUnauthorized();
});

it('queues valid purchase', function () {
    Queue::fake();

    postPurchase(purchasePayload())
        ->assertAccepted()
        ->assertExactJson(['reference' => 'PED-1001', 'status' => 'queued']);

    Queue::assertPushed(ProcessPurchaseJob::class, fn (ProcessPurchaseJob $job) => $job->purchase->reference === 'PED-1001');
});

it('persists through the queue', function () {
    postPurchase(purchasePayload())->assertAccepted();

    expect(Purchase::count())->toBe(1);
});

it('second post with same reference does not duplicate', function () {
    postPurchase(purchasePayload())->assertAccepted();
    postPurchase(purchasePayload(['amount' => '999.00']))->assertAccepted();

    expect(Purchase::count())->toBe(1)
        ->and(Purchase::sole()->amount_cents)->toBe(25000);
});

it('accepts purchase without discount and notes', function () {
    $payload = purchasePayload();
    unset($payload['discount'], $payload['notes']);

    postPurchase($payload)->assertAccepted();

    expect(Purchase::sole()->discount_cents)->toBe(0);
});

it('accepts iso-8601 with zulu offset', function () {
    postPurchase(purchasePayload(['purchased_at' => '2026-12-10T17:30:00Z']))->assertAccepted();
});

it('validates payload', function (array $override, string $field) {
    postPurchase(purchasePayload($override))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'empty reference' => [['reference' => ''], 'reference'],
    'long reference' => [['reference' => str_repeat('x', 65)], 'reference'],
    'invalid email' => [['customer' => ['name' => 'A', 'email' => 'x', 'cpf' => '52998224725']], 'customer.email'],
    'invalid cpf' => [['customer' => ['name' => 'A', 'email' => 'a@a.com', 'cpf' => '12345678900']], 'customer.cpf'],
    'missing customer name' => [['customer' => ['email' => 'a@a.com', 'cpf' => '52998224725']], 'customer.name'],
    'no products' => [['products' => []], 'products'],
    'zero quantity' => [['products' => [['name' => 'X', 'quantity' => 0, 'unit_price' => '1.00']]], 'products.0.quantity'],
    'huge quantity' => [['products' => [['name' => 'X', 'quantity' => 3_000_000_000, 'unit_price' => '1.00']]], 'products.0.quantity'],
    'missing product name' => [['products' => [['quantity' => 1, 'unit_price' => '1.00']]], 'products.0.name'],
    'negative unit price' => [['products' => [['name' => 'X', 'quantity' => 1, 'unit_price' => '-1']]], 'products.0.unit_price'],
    'negative amount' => [['amount' => '-1'], 'amount'],
    'three decimals' => [['amount' => '1.234'], 'amount'],
    'discount above items' => [['discount' => '300.00'], 'discount'],
    'line total overflows' => [['discount' => '0', 'products' => [['name' => 'X', 'quantity' => 1000000, 'unit_price' => '999999999999.99']]], 'products'],
    'date without offset' => [['purchased_at' => '2026-12-10 14:30'], 'purchased_at'],
    'relative date' => [['purchased_at' => 'tomorrow'], 'purchased_at'],
    'invalid date' => [['purchased_at' => 'ontem'], 'purchased_at'],
]);
