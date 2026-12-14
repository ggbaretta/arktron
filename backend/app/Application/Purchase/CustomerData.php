<?php

declare(strict_types=1);

namespace App\Application\Purchase;

use App\Domain\Customer\Cpf;

final readonly class CustomerData
{
    public function __construct(
        public string $name,
        public string $email,
        public Cpf $cpf,
    ) {}
}
