<?php

use App\Application\Purchase\RegisterPurchaseHandler;

function seedReportFixture(): void
{
    $maria = ['name' => 'Maria Silva', 'email' => 'maria@example.com', 'cpf' => '529.982.247-25'];
    $joao = ['name' => 'João Souza', 'email' => 'joao@example.com', 'cpf' => '111.444.777-35'];
    $h = app(RegisterPurchaseHandler::class);

    $h->handle(purchaseData(['reference' => 'A', 'customer' => $maria, 'purchased_at' => '2026-12-01T12:00:00Z',
        'amount' => '250.00', 'discount' => '20.00',
        'products' => [['name' => 'Camiseta', 'quantity' => 2, 'unit_price' => '135.00']]]));
    $h->handle(purchaseData(['reference' => 'B', 'customer' => $maria, 'purchased_at' => '2026-12-05T12:00:00Z',
        'amount' => '100.00', 'discount' => '0',
        'products' => [['name' => 'Caneca', 'quantity' => 1, 'unit_price' => '50.00'], ['name' => 'camiseta ', 'quantity' => 1, 'unit_price' => '50.00']]]));
    $h->handle(purchaseData(['reference' => 'C', 'customer' => $joao, 'purchased_at' => '2026-12-10T12:00:00Z',
        'amount' => '60.00', 'discount' => '10.00',
        'products' => [['name' => 'Caneca', 'quantity' => 2, 'unit_price' => '35.00']]]));
}

it('summarizes all purchases', function () {
    seedReportFixture();

    $this->getJson('/api/v1/reports/summary')->assertOk()->assertExactJson([
        'purchases_count' => 3,
        'purchases_total' => '410.00',
        'purchases_average' => '136.67',
        'discounts_total' => '30.00',
        'discounts_average' => '10.00',
        'products_total' => '440.00',
        'products_average_unit_price' => '73.33',
        'units_sold' => 6,
    ]);
});

it('summarizes within date range', function () {
    seedReportFixture();

    $this->getJson('/api/v1/reports/summary?date_from=2026-12-05')->assertOk()
        ->assertJsonPath('purchases_count', 2)
        ->assertJsonPath('purchases_total', '160.00')
        ->assertJsonPath('products_total', '170.00')
        ->assertJsonPath('units_sold', 4);
});

it('returns zeros when there are no purchases', function () {
    $this->getJson('/api/v1/reports/summary')->assertOk()->assertExactJson([
        'purchases_count' => 0,
        'purchases_total' => '0.00',
        'purchases_average' => '0.00',
        'discounts_total' => '0.00',
        'discounts_average' => '0.00',
        'products_total' => '0.00',
        'products_average_unit_price' => '0.00',
        'units_sold' => 0,
    ]);
    $this->getJson('/api/v1/reports/customers')->assertOk()->assertJsonPath('data', []);
    $this->getJson('/api/v1/reports/products')->assertOk()->assertJsonPath('data', []);
});

it('aggregates by customer', function () {
    seedReportFixture();

    $response = $this->getJson('/api/v1/reports/customers?sort=-total')->assertOk();

    expect($response->json('data'))->toBe([
        ['customer' => ['name' => 'Maria Silva', 'email' => 'maria@example.com', 'cpf' => '529.982.247-25'], 'purchases_count' => 2, 'total' => '350.00', 'average' => '175.00'],
        ['customer' => ['name' => 'João Souza', 'email' => 'joao@example.com', 'cpf' => '111.444.777-35'], 'purchases_count' => 1, 'total' => '60.00', 'average' => '60.00'],
    ])->and($response->json('meta.total'))->toBe(2);
});

it('sorts customers ascending', function () {
    seedReportFixture();

    expect($this->getJson('/api/v1/reports/customers?sort=total')->json('data.0.customer.name'))->toBe('João Souza');
});

it('aggregates by product merging normalized names', function () {
    seedReportFixture();

    expect($this->getJson('/api/v1/reports/products?sort=-total')->assertOk()->json('data'))->toBe([
        ['product' => 'Camiseta', 'units' => 3, 'purchases_count' => 2, 'total' => '320.00', 'average_per_purchase' => '160.00'],
        ['product' => 'Caneca', 'units' => 3, 'purchases_count' => 2, 'total' => '120.00', 'average_per_purchase' => '60.00'],
    ]);
});

it('filters product report by date', function () {
    seedReportFixture();

    expect($this->getJson('/api/v1/reports/products?date_from=2026-12-06')->json('data'))->toBe([
        ['product' => 'Caneca', 'units' => 2, 'purchases_count' => 1, 'total' => '70.00', 'average_per_purchase' => '70.00'],
    ]);
});

it('rejects invalid report parameters', function (string $endpoint, string $qs) {
    $this->getJson("/api/v1/reports/{$endpoint}?{$qs}")->assertUnprocessable();
})->with([
    ['summary', 'date_from=2026-12-10&date_to=2026-12-01'],
    ['customers', 'sort=name'],
    ['products', 'per_page=0'],
]);
