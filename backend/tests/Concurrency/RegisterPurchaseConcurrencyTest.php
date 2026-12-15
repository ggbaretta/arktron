<?php

use App\Infrastructure\Persistence\Eloquent\Customer;
use App\Infrastructure\Persistence\Eloquent\Product;
use App\Infrastructure\Persistence\Eloquent\Purchase;
use App\Infrastructure\Persistence\Eloquent\PurchaseItem;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

/*
 * Each delivery runs in its own process, and they commit for real, so these tests cannot use
 * RefreshDatabase's wrapping transaction. The tables are emptied afterwards for the other suites.
 */
afterEach(function () {
    DB::statement('TRUNCATE purchase_items, purchases, products, customers RESTART IDENTITY CASCADE');
});

/**
 * Registers all payloads at the same time. A table lock holds every process inside its
 * transaction until the last one has arrived, so the overlap does not depend on timing.
 *
 * @param  list<array<string, mixed>>  $payloads
 * @return list<string> sorted result names
 */
function registerSimultaneously(array $payloads): array
{
    $connection = DB::connection();
    $env = [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => $connection->getName(),
        'DB_DATABASE' => $connection->getDatabaseName(),
        'LOG_CHANNEL' => 'stderr',
    ];

    $processes = array_map(fn (array $payload) => new Process(
        [PHP_BINARY, base_path('tests/Support/register-purchase.php')],
        env: $env,
        input: json_encode($payload, JSON_THROW_ON_ERROR),
        timeout: 30,
    ), $payloads);

    $connection->beginTransaction();

    try {
        // EXCLUSIVE blocks writes but not reads: a "check, then insert" implementation would get past its check.
        $connection->statement('LOCK TABLE purchases IN EXCLUSIVE MODE');
        foreach ($processes as $process) {
            $process->start();
        }
        waitUntilBlocked($processes);
    } catch (Throwable $e) {
        foreach ($processes as $process) {
            $process->stop(0);
        }
        throw $e;
    } finally {
        $connection->rollBack(); // releases everyone at once
    }

    $results = [];
    foreach ($processes as $process) {
        $process->wait();
        $results[] = $process->isSuccessful() ? trim($process->getOutput()) : 'Failed: '.$process->getErrorOutput().$process->getOutput();
    }
    sort($results);

    return $results;
}

/** @param  list<Process>  $processes */
function waitUntilBlocked(array $processes): void
{
    $deadline = microtime(true) + 20;

    do {
        foreach ($processes as $process) {
            if (! $process->isRunning()) {
                throw new RuntimeException('Process ended before the race: '.$process->getErrorOutput().$process->getOutput());
            }
        }

        DB::select('SELECT pg_stat_clear_snapshot()'); // pg_stat_activity is cached inside a transaction
        $blocked = (int) DB::scalar(
            "SELECT COUNT(*) FROM pg_stat_activity WHERE datname = current_database() AND wait_event_type = 'Lock'"
        );
        if ($blocked === count($processes)) {
            return;
        }
        usleep(20_000);
    } while (microtime(true) < $deadline);

    throw new RuntimeException('Timed out waiting for all processes to reach the database lock.');
}

it('registers one purchase when the same delivery arrives several times at once', function () {
    $results = registerSimultaneously(array_fill(0, 5, purchasePayload()));

    expect($results)->toBe(['Created', 'Duplicate', 'Duplicate', 'Duplicate', 'Duplicate'])
        ->and(Purchase::count())->toBe(1)
        ->and(PurchaseItem::count())->toBe(1)
        ->and(Customer::count())->toBe(1)
        ->and(Product::count())->toBe(1);
});

it('keeps only the winner when different purchases race for the same reference', function () {
    // Distinct customers and products: nothing but the reference itself makes these collide.
    $cpfs = ['529.982.247-25', '111.444.777-35', '390.533.447-05'];
    $payloads = array_map(fn (string $cpf, int $i) => purchasePayload([
        'customer' => ['name' => "Cliente {$i}", 'email' => "cliente{$i}@example.com", 'cpf' => $cpf],
        'products' => [['name' => "Produto {$i}", 'quantity' => 2, 'unit_price' => '135.00']],
    ]), $cpfs, array_keys($cpfs));

    expect(registerSimultaneously($payloads))->toBe(['Created', 'Duplicate', 'Duplicate']);

    $purchase = Purchase::with('customer', 'items')->sole();
    expect(Customer::sole()->id)->toBe($purchase->customer->id)
        ->and(Product::sole()->id)->toBe($purchase->items->sole()->product_id);
});
