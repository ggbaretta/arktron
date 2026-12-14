<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Purchase\PurchaseData;
use App\Application\Purchase\PurchaseSource;
use App\Application\Purchase\Search\PurchaseFilters;
use App\Application\Purchase\Search\SearchPurchases;
use App\Http\Requests\SearchPurchasesRequest;
use App\Http\Requests\StorePurchaseRequest;
use App\Http\Resources\PurchaseResource;
use App\Infrastructure\Persistence\Eloquent\Purchase;
use App\Infrastructure\Queue\ProcessPurchaseJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

final class PurchaseController
{
    public function index(SearchPurchasesRequest $request, SearchPurchases $search): AnonymousResourceCollection
    {
        $purchases = $search->handle(
            PurchaseFilters::fromArray($request->validated()),
            (string) $request->validated('sort', '-purchased_at'),
            (int) $request->validated('per_page', 20),
        );

        return PurchaseResource::collection($purchases);
    }

    public function show(string $reference): PurchaseResource
    {
        $purchase = Purchase::query()->with(['customer', 'items.product'])->where('reference', $reference)->firstOrFail();

        return new PurchaseResource($purchase);
    }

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
