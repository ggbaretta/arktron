<?php

declare(strict_types=1);

namespace App\Application\Purchase\Contracts;

use App\Application\Purchase\CustomerData;

interface CustomerRepository
{
    /** Creates the customer or updates name/email of the one with the same CPF. Returns its id. */
    public function upsertByCpf(CustomerData $customer): int;
}
