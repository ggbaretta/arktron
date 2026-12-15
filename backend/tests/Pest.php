<?php

use App\Application\Purchase\PurchaseData;
use App\Application\Purchase\PurchaseSource;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->use(DatabaseTruncation::class)
    ->in('Concurrency');

/**
 * Canonical purchase payload (same as the example in the design spec), with shallow overrides.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function purchasePayload(array $overrides = []): array
{
    return array_replace([
        'reference' => 'PED-1001',
        'purchased_at' => '2026-12-10T14:30:00-03:00',
        'amount' => '250.00',
        'discount' => '20.00',
        'notes' => 'Produto enviado para o cliente por SEDEX',
        'customer' => ['name' => 'Maria Silva', 'email' => 'maria@example.com', 'cpf' => '529.982.247-25'],
        'products' => [['name' => 'Camiseta', 'quantity' => 2, 'unit_price' => '135.00']],
    ], $overrides);
}

/** @param  array<string, mixed>  $overrides */
function purchaseData(array $overrides = [], PurchaseSource $source = PurchaseSource::Api): PurchaseData
{
    return PurchaseData::fromArray(purchasePayload($overrides), $source);
}
