<?php

declare(strict_types=1);

namespace App\Application\Purchase\Contracts;

use App\Application\Purchase\PurchaseData;

interface PurchaseRepository
{
    /**
     * Inserts the purchase and its items unless the reference already exists.
     *
     * @param  array<string, int>  $productIds  keyed by normalized product name
     * @return bool false when the reference already existed (nothing written)
     */
    public function createIfAbsent(PurchaseData $purchase, int $customerId, array $productIds): bool;
}
