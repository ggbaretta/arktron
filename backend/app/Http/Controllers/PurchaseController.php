<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Purchase\PurchaseData;
use App\Application\Purchase\PurchaseSource;
use App\Http\Requests\StorePurchaseRequest;
use App\Infrastructure\Queue\ProcessPurchaseJob;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class PurchaseController
{
    public function store(StorePurchaseRequest $request): JsonResponse
    {
        /** @phpstan-ignore argument.type (shape guaranteed by StorePurchaseRequest) */
        $purchase = PurchaseData::fromArray($request->validated(), PurchaseSource::Api);

        ProcessPurchaseJob::dispatch($purchase);

        // Duplicates are also accepted: the reference is ignored downstream, which keeps the endpoint idempotent.
        return response()->json(
            ['reference' => $purchase->reference, 'status' => 'queued'],
            Response::HTTP_ACCEPTED,
        );
    }
}
