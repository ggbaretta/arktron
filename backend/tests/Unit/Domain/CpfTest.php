<?php

use App\Domain\Customer\Cpf;

it('normalizes a valid cpf to digits', function () {
    expect(Cpf::fromString('529.982.247-25')->value())->toBe('52998224725');
});

it('formats a cpf', function () {
    expect(Cpf::fromString('52998224725')->formatted())->toBe('529.982.247-25');
});

it('rejects invalid cpfs', function (string $value) {
    expect(fn () => Cpf::fromString($value))->toThrow(InvalidArgumentException::class);
})->with(['111.111.111-11', '529.982.247-24', '123', '', '5299822472500']);
