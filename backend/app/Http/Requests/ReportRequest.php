<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Application\Reports\CustomerReport;
use App\Application\Reports\DateRange;
use App\Application\Reports\ProductReport;
use App\Support\DateFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ReportRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $sorts = match ($this->route()?->getName()) {
            'reports.customers' => CustomerReport::SORTS,
            'reports.products' => ProductReport::SORTS,
            default => [],
        };

        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort' => ['nullable', Rule::in($sorts)],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function dateRange(): DateRange
    {
        return new DateRange(
            DateFilter::start($this->validated('date_from')),
            DateFilter::end($this->validated('date_to')),
        );
    }

    public function sort(): string
    {
        return (string) $this->validated('sort', '-total');
    }

    public function perPage(): int
    {
        return (int) $this->validated('per_page', 10);
    }
}
