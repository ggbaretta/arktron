<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Reports\CustomerReport;
use App\Application\Reports\ProductReport;
use App\Application\Reports\SummaryReport;
use App\Http\Requests\ReportRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

final class ReportController
{
    public function summary(ReportRequest $request, SummaryReport $report): JsonResponse
    {
        return response()->json($report->handle($request->dateRange()));
    }

    public function customers(ReportRequest $request, CustomerReport $report): AnonymousResourceCollection
    {
        return JsonResource::collection($report->handle($request->dateRange(), $request->sort(), $request->perPage()));
    }

    public function products(ReportRequest $request, ProductReport $report): AnonymousResourceCollection
    {
        return JsonResource::collection($report->handle($request->dateRange(), $request->sort(), $request->perPage()));
    }
}
