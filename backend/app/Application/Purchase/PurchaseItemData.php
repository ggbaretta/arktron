<?php

declare(strict_types=1);

namespace App\Application\Purchase;

use App\Domain\Shared\Money;

final readonly class PurchaseItemData
{
    public function __construct(
        public string $name,
        public int $quantity,
        public Money $unitPrice,
    ) {}

    public function total(): Money
    {
        return $this->unitPrice->multiply($this->quantity);
    }
}
