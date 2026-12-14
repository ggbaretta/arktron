<?php

use App\Application\Purchase\RegisterPurchaseHandler;

beforeEach(function () {
    $maria = ['name' => 'Maria Silva', 'email' => 'maria@example.com', 'cpf' => '529.982.247-25'];
    $joao = ['name' => 'João Souza', 'email' => 'joao@example.com', 'cpf' => '111.444.777-35'];
    $item = fn (string $price) => [['name' => 'Produto', 'quantity' => 1, 'unit_price' => $price]];

    $h = app(RegisterPurchaseHandler::class);
    $h->handle(purchaseData(['reference' => 'PED-1', 'customer' => $maria, 'purchased_at' => '2026-12-01T10:00:00Z', 'amount' => '150.00', 'discount' => '0', 'products' => $item('150.00')]));
    $h->handle(purchaseData(['reference' => 'PED-2', 'customer' => $joao, 'purchased_at' => '2026-12-05T10:00:00Z', 'amount' => '80.00', 'discount' => '0', 'products' => $item('80.00')]));
    // 2026-12-10 23:00 in São Paulo
    $h->handle(purchaseData(['reference' => 'PED-3', 'customer' => $maria, 'purchased_at' => '2026-12-11T02:00:00Z', 'amount' => '300.00', 'discount' => '0', 'products' => $item('300.00')]));
});

function references(string $query): array
{
    return collect(test()->getJson("/api/v1/purchases?{$query}")->assertOk()->json('data'))->pluck('reference')->all();
}

it('lists purchases newest first by default', function () {
    expect(references(''))->toBe(['PED-3', 'PED-2', 'PED-1']);
});

it('filters by reference', function () {
    expect(references('reference=PED-2'))->toBe(['PED-2']);
});

it('filters by customer name case-insensitively', function () {
    expect(references('customer_name=MAR'))->toBe(['PED-3', 'PED-1']);
});

it('filters by customer email', function () {
    expect(references('customer_email=joao@example.com'))->toBe(['PED-2']);
});

it('filters by cpf with or without mask', function () {
    expect(references('customer_cpf=111.444.777-35'))->toBe(['PED-2'])
        ->and(references('customer_cpf=52998224725'))->toBe(['PED-3', 'PED-1']);
});

it('filters by date range inclusive in business timezone', function () {
    expect(references('date_from=2026-12-02&date_to=2026-12-10'))->toBe(['PED-3', 'PED-2'])
        ->and(references('date_from=2026-12-02&date_to=2026-12-09'))->toBe(['PED-2']);
});

it('filters by amount range', function () {
    expect(references('amount_min=100&amount_max=200'))->toBe(['PED-1'])
        ->and(references('amount_min=150'))->toBe(['PED-3', 'PED-1']);
});

it('sorts and paginates', function () {
    $response = $this->getJson('/api/v1/purchases?sort=amount&per_page=2')->assertOk();

    expect(collect($response->json('data'))->pluck('reference')->all())->toBe(['PED-2', 'PED-1'])
        ->and($response->json('meta.total'))->toBe(3)
        ->and($response->json('meta.last_page'))->toBe(2);
});

it('returns the purchase representation', function () {
    $this->getJson('/api/v1/purchases?reference=PED-1')->assertOk()->assertJsonPath('data.0', [
        'reference' => 'PED-1',
        'purchased_at' => '2026-12-01T10:00:00+00:00',
        'amount' => '150.00',
        'discount' => '0.00',
        'items_total' => '150.00',
        'notes' => 'Produto enviado para o cliente por SEDEX',
        'source' => 'api',
        'customer' => ['name' => 'Maria Silva', 'email' => 'maria@example.com', 'cpf' => '529.982.247-25'],
        'items' => [['name' => 'Produto', 'quantity' => 1, 'unit_price' => '150.00', 'total' => '150.00']],
    ]);
});

it('rejects invalid filters', function (string $qs) {
    $this->getJson("/api/v1/purchases?{$qs}")->assertUnprocessable();
})->with([
    'amount_min=abc',
    'date_from=2026-12-10&date_to=2026-12-01',
    'amount_min=200&amount_max=100',
    'per_page=1000',
    'sort=password',
    'customer_cpf=123',
    'customer_cpf[]=1',
    'reference[]=1',
    'date_from=ontem',
]);

it('shows purchase by reference', function () {
    $this->getJson('/api/v1/purchases/PED-2')->assertOk()->assertJsonPath('data.reference', 'PED-2');
});

it('returns 404 for unknown reference', function () {
    $this->getJson('/api/v1/purchases/NOPE')->assertNotFound();
});
