<?php

use App\Domain\Product\ProductName;

it('normalizes case and whitespace', function () {
    expect(ProductName::normalize('  Camiseta   Azul '))->toBe('camiseta azul')
        ->and(ProductName::normalize('CAMISETA azul'))->toBe('camiseta azul')
        ->and(ProductName::normalize('Caneca ÁGUA'))->toBe('caneca água');
});
