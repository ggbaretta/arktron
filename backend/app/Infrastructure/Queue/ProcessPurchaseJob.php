<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Application\Purchase\PurchaseData;
use App\Application\Purchase\RegisterPurchaseHandler;
use App\Domain\Purchase\InvalidPurchase;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Persists a purchase asynchronously. Transient failures (database down, deadlock) are retried with backoff;
 * business rule violations fail immediately because retrying cannot fix them.
 */
final class ProcessPurchaseJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 30, 60, 120];

    public function __construct(public readonly PurchaseData $purchase) {}

    public function handle(RegisterPurchaseHandler $handler): void
    {
        $context = ['reference' => $this->purchase->reference, 'source' => $this->purchase->source->value];

        try {
            $result = $handler->handle($this->purchase);
        } catch (InvalidPurchase $e) {
            Log::warning('purchase rejected', $context + ['reason' => $e->getMessage()]);
            $this->fail($e);

            return;
        }

        Log::info('purchase processed', $context + ['result' => $result->name]);
    }
}
