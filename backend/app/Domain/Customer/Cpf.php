<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use InvalidArgumentException;

/**
 * Brazilian individual taxpayer id. Accepts masked or unmasked input and validates check digits.
 */
final readonly class Cpf
{
    private function __construct(private string $digits) {}

    public static function fromString(string $value): self
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        if (! self::isValid($digits)) {
            throw new InvalidArgumentException('Invalid CPF.');
        }

        return new self($digits);
    }

    public static function isValid(string $digits): bool
    {
        if (preg_match('/^\d{11}$/', $digits) !== 1 || preg_match('/^(\d)\1{10}$/', $digits) === 1) {
            return false;
        }

        foreach ([9, 10] as $position) {
            $sum = 0;
            for ($i = 0; $i < $position; $i++) {
                $sum += (int) $digits[$i] * ($position + 1 - $i);
            }
            $check = ($sum * 10) % 11 % 10;
            if ($check !== (int) $digits[$position]) {
                return false;
            }
        }

        return true;
    }

    public function value(): string
    {
        return $this->digits;
    }

    public function formatted(): string
    {
        return vsprintf('%s.%s.%s-%s', [
            substr($this->digits, 0, 3),
            substr($this->digits, 3, 3),
            substr($this->digits, 6, 3),
            substr($this->digits, 9, 2),
        ]);
    }
}
