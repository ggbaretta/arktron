<?php

declare(strict_types=1);

namespace App\Application\Purchase\Contracts;

interface ProductRepository
{
    /**
     * Resolves product ids by name, creating the missing ones.
     *
     * @param  list<string>  $names  raw product names
     * @return array<string, int> product id keyed by normalized name
     */
    public function idsForNames(array $names): array;
}
