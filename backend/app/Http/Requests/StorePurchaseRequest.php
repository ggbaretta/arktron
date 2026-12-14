<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Customer\Cpf;
use App\Domain\Shared\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

final class StorePurchaseRequest extends FormRequest
{
    public const MONEY = 'regex:/^\d{1,12}(\.\d{1,2})?$/';

    /** ISO-8601 with an explicit offset, so the instant is never ambiguous. */
    private const ISO_8601 = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2}(\.\d{1,6})?)?(Z|[+-]\d{2}:?\d{2})$/';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:64'],
            'purchased_at' => ['required', 'string', 'regex:'.self::ISO_8601, 'date'],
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

    /** @return list<Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                try {
                    $itemsTotal = Money::zero();
                    foreach ((array) $this->input('products') as $item) {
                        $itemsTotal = $itemsTotal->add(Money::fromDecimal($item['unit_price'])->multiply((int) $item['quantity']));
                    }
                } catch (InvalidArgumentException) {
                    $validator->errors()->add('products', 'The products total is too large.');

                    return;
                }

                if ($this->input('discount') !== null && Money::fromDecimal($this->input('discount'))->greaterThan($itemsTotal)) {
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
