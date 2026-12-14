<?php

declare(strict_types=1);

namespace App\Domain\Shared;

use InvalidArgumentException;

/**
 * Non-negative monetary amount in BRL, stored as integer cents to avoid floating point errors.
 */
final readonly class Money
{
    private const DECIMAL_PATTERN = '/^(\d+)(?:\.(\d{1,2}))?$/';

    private function __construct(private int $cents) {}

    public static function fromCents(int $cents): self
    {
        if ($cents < 0) {
            throw new InvalidArgumentException('Money cannot be negative.');
        }

        return new self($cents);
    }

    public static function fromDecimal(string|int|float $value): self
    {
        $string = is_string($value) ? trim($value) : (string) $value;

        if (preg_match(self::DECIMAL_PATTERN, $string, $m) !== 1) {
            throw new InvalidArgumentException("Invalid monetary amount: \"{$string}\".");
        }

        $fraction = str_pad($m[2] ?? '', 2, '0');

        return new self(((int) $m[1]) * 100 + (int) $fraction);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function toDecimal(): string
    {
        return sprintf('%d.%02d', intdiv($this->cents, 100), $this->cents % 100);
    }

    public function add(self $other): self
    {
        if ($other->cents > PHP_INT_MAX - $this->cents) {
            throw new InvalidArgumentException('Monetary amount is too large.');
        }

        return new self($this->cents + $other->cents);
    }

    public function multiply(int $factor): self
    {
        if ($factor < 0) {
            throw new InvalidArgumentException('Factor cannot be negative.');
        }
        if ($factor > 0 && $this->cents > intdiv(PHP_INT_MAX, $factor)) {
            throw new InvalidArgumentException('Monetary amount is too large.');
        }

        return new self($this->cents * $factor);
    }

    public function greaterThan(self $other): bool
    {
        return $this->cents > $other->cents;
    }
}
