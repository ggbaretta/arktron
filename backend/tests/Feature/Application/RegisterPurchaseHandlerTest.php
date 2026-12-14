<?php

use App\Application\Purchase\RegisterPurchaseHandler;
use App\Application\Purchase\RegisterPurchaseResult;
use App\Domain\Purchase\InvalidPurchase;
use App\Infrastructure\Persistence\Eloquent\Customer;
use App\Infrastructure\Persistence\Eloquent\Product;
use App\Infrastructure\Persistence\Eloquent\Purchase;
use App\Infrastructure\Persistence\Eloquent\PurchaseItem;
use Illuminate\Database\QueryException;

function handler(): RegisterPurchaseHandler
{
    return app(RegisterPurchaseHandler::class);
}

it('creates purchase, customer, products and items', function () {
    expect(handler()->handle(purchaseData()))->toBe(RegisterPurchaseResult::Created);

    $p = Purchase::with('items', 'customer')->sole();
    expect($p->reference)->toBe('PED-1001')
        ->and($p->amount_cents)->toBe(25000)
        ->and($p->discount_cents)->toBe(2000)
        ->and($p->items_total_cents)->toBe(27000)
        ->and($p->notes)->toBe('Produto enviado para o cliente por SEDEX')
        ->and($p->source)->toBe('api')
        ->and($p->purchased_at->utc()->toIso8601String())->toBe('2026-12-10T17:30:00+00:00')
        ->and($p->customer->cpf)->toBe('52998224725')
        ->and($p->items)->toHaveCount(1)
        ->and($p->items->first()->quantity)->toBe(2)
        ->and($p->items->first()->unit_price_cents)->toBe(13500)
        ->and($p->items->first()->total_cents)->toBe(27000);
});

it('ignores purchase whose reference already exists', function () {
    handler()->handle(purchaseData());

    expect(handler()->handle(purchaseData(['amount' => '999.00'])))->toBe(RegisterPurchaseResult::Duplicate)
        ->and(Purchase::count())->toBe(1)
        ->and(Purchase::sole()->amount_cents)->toBe(25000)
        ->and(PurchaseItem::count())->toBe(1);
});

it('reuses customer by cpf and updates name and email', function () {
    handler()->handle(purchaseData());
    handler()->handle(purchaseData([
        'reference' => 'PED-1002',
        'customer' => ['name' => 'Maria S. Souza', 'email' => 'maria.nova@example.com', 'cpf' => '52998224725'],
    ]));

    $customer = Customer::sole();
    expect($customer->name)->toBe('Maria S. Souza')
        ->and($customer->email)->toBe('maria.nova@example.com')
        ->and(Purchase::count())->toBe(2);
});

it('reuses product regardless of case and spacing', function () {
    handler()->handle(purchaseData(['products' => [
        ['name' => 'Camiseta ', 'quantity' => 1, 'unit_price' => '100.00'],
        ['name' => 'camiseta', 'quantity' => 1, 'unit_price' => '170.00'],
    ]]));

    expect(Product::count())->toBe(1)
        ->and(Product::sole()->name)->toBe('Camiseta')
        ->and(PurchaseItem::count())->toBe(2);
});

it('rejects discount greater than items total', function () {
    expect(fn () => handler()->handle(purchaseData(['discount' => '300.00'])))->toThrow(InvalidPurchase::class)
        ->and(Purchase::count())->toBe(0);
});

it('rejects purchase without items', function () {
    expect(fn () => handler()->handle(purchaseData(['products' => []])))->toThrow(InvalidPurchase::class);
});

it('does not persist anything when item insert fails', function () {
    // quantity exceeds the integer column range, so the item insert fails after the purchase insert
    expect(fn () => handler()->handle(purchaseData(['products' => [
        ['name' => 'Parafuso', 'quantity' => 3_000_000_000, 'unit_price' => '0.01'],
    ]])))->toThrow(QueryException::class);

    expect(Purchase::count())->toBe(0)
        ->and(Customer::count())->toBe(0)
        ->and(Product::count())->toBe(0);
});
