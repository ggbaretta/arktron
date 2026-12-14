<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Purchase\Contracts\CustomerRepository;
use App\Application\Purchase\CustomerData;
use Illuminate\Support\Facades\DB;

final class EloquentCustomerRepository implements CustomerRepository
{
    public function upsertByCpf(CustomerData $customer): int
    {
        $now = now()->toIso8601String();

        /** @var object{id: int} $row */
        $row = DB::selectOne(
            'INSERT INTO customers (name, email, cpf, created_at, updated_at) VALUES (?, ?, ?, ?, ?)
             ON CONFLICT (cpf) DO UPDATE SET name = EXCLUDED.name, email = EXCLUDED.email, updated_at = EXCLUDED.updated_at
             RETURNING id',
            [$customer->name, $customer->email, $customer->cpf->value(), $now, $now],
        );

        return (int) $row->id;
    }
}
