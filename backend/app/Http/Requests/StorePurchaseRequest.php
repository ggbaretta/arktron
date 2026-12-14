<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Customer\Cpf;
use App\Domain\Shared\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class StorePurchaseRequest extends FormRequest
{
    public const MONEY = 'regex:/^\d{1,12}(\.\d{1,2})?$/';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:64'],
            'purchased_at' => ['required', 'date'],
            'amount' => ['required', self::MONEY],
            'discount' => ['nullable', self::MONEY],
            'notes' => ['nullable', 'string', 'max:2000'],
            'customer' => ['required', 'array'],
            'customer.name' => ['required', 'string', 'max:255'],
            'customer.email' => ['required', 'email', 'max:255'],
            'customer.cpf' => ['required', 'string', $this->validCpf(...)],
            'products' => ['required', 'array', 'min:1', 'max:500'],
            'products.*.name' => ['required', 'string', 'max:255'],
            'products.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'products.*.unit_price' => ['required', self::MONEY],
        ];
    }

    /** Business rule checked after field validation: discount cannot exceed the products total. */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->input('discount') === null) {
                    return;
                }

                $itemsTotal = 0;
                foreach ((array) $this->input('products') as $item) {
                    $itemsTotal += Money::fromDecimal($item['unit_price'])->cents() * (int) $item['quantity'];
                }

                if (Money::fromDecimal($this->input('discount'))->cents() > $itemsTotal) {
                    $validator->errors()->add('discount', 'The discount cannot exceed the products total.');
                }
            },
        ];
    }

    private function validCpf(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Cpf::isValid(preg_replace('/\D/', '', $value) ?? '')) {
            $fail('The :attribute is not a valid CPF.');
        }
    }
}
