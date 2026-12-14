<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Purchase\Contracts\ProductRepository;
use App\Domain\Product\ProductName;
use App\Infrastructure\Persistence\Eloquent\Product;

final class EloquentProductRepository implements ProductRepository
{
    public function idsForNames(array $names): array
    {
        $now = now();
        $rows = [];
        foreach ($names as $name) {
            $normalized = ProductName::normalize($name);
            $rows[$normalized] ??= [
                'name' => preg_replace('/\s+/u', ' ', trim($name)),
                'name_normalized' => $normalized,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // ON CONFLICT DO NOTHING keeps the first display name seen and is safe under concurrency.
        Product::query()->insertOrIgnore(array_values($rows));

        /** @var array<string, int> */
        return Product::query()
            ->whereIn('name_normalized', array_keys($rows))
            ->pluck('id', 'name_normalized')
            ->all();
    }
}
