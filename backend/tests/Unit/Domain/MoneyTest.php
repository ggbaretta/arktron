<?php

use App\Domain\Shared\Money;

it('parses decimal strings into cents', function () {
    expect(Money::fromDecimal('199.90')->cents())->toBe(19990)
        ->and(Money::fromDecimal('10')->cents())->toBe(1000)
        ->and(Money::fromDecimal('0.5')->cents())->toBe(50)
        ->and(Money::fromDecimal(12.3)->cents())->toBe(1230)
        ->and(Money::fromDecimal(7)->cents())->toBe(700);
});

it('formats cents as a two decimal string', function () {
    expect(Money::fromDecimal('10')->toDecimal())->toBe('10.00')
        ->and(Money::fromCents(5)->toDecimal())->toBe('0.05')
        ->and(Money::fromCents(123456)->toDecimal())->toBe('1234.56');
});

it('adds and multiplies', function () {
    expect(Money::fromCents(150)->add(Money::fromCents(50))->cents())->toBe(200)
        ->and(Money::fromCents(1350)->multiply(3)->cents())->toBe(4050);
});

it('rejects invalid amounts', function (mixed $value) {
    expect(fn () => Money::fromDecimal($value))->toThrow(InvalidArgumentException::class);
})->with(['-1', '1.999', 'abc', '', '1,50', -5]);

it('rejects results that overflow', function () {
    expect(fn () => Money::fromCents(PHP_INT_MAX)->multiply(2))->toThrow(InvalidArgumentException::class)
        ->and(fn () => Money::fromCents(PHP_INT_MAX)->add(Money::fromCents(1)))->toThrow(InvalidArgumentException::class);
});

it('rejects negative cents', function () {
    expect(fn () => Money::fromCents(-1))->toThrow(InvalidArgumentException::class);
});
