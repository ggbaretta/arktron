<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Application\Purchase\Search\SearchPurchases;
use App\Domain\Customer\Cpf;
use App\Domain\Shared\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SearchPurchasesRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reference' => ['nullable', 'string', 'max:64'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_email' => ['nullable', 'string', 'max:255'],
            'customer_cpf' => ['bail', 'nullable', 'string', function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || ! Cpf::isValid(preg_replace('/\D/', '', $value) ?? '')) {
                    $fail('The :attribute is not a valid CPF.');
                }
            }],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'amount_min' => ['nullable', StorePurchaseRequest::MONEY],
            'amount_max' => ['nullable', StorePurchaseRequest::MONEY],
            'sort' => ['nullable', Rule::in(array_keys(SearchPurchases::SORTS))],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return list<Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->filled('amount_min') || ! $this->filled('amount_max')) {
                    return;
                }
                if (Money::fromDecimal((string) $this->input('amount_min'))->greaterThan(Money::fromDecimal((string) $this->input('amount_max')))) {
                    $validator->errors()->add('amount_max', 'The amount max must be greater than or equal to amount min.');
                }
            },
        ];
    }
}
