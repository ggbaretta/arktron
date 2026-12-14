<?php

declare(strict_types=1);

namespace App\Domain\Product;

/**
 * Products are identified by name only (the purchase payload carries no SKU),
 * so names are normalized before being used as identity.
 */
final class ProductName
{
    public static function normalize(string $name): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($name)) ?? '';

        return mb_strtolower($collapsed, 'UTF-8');
    }
}
