<?php

declare(strict_types=1);

namespace App\Application\Purchase\Search;

use App\Domain\Shared\Money;
use App\Support\DateFilter;
use Carbon\CarbonImmutable;

final readonly class PurchaseFilters
{
    public function __construct(
        public ?string $reference = null,
        public ?string $customerName = null,
        public ?string $customerEmail = null,
        public ?string $customerCpf = null,
        public ?CarbonImmutable $dateFrom = null,
        public ?CarbonImmutable $dateTo = null,
        public ?Money $amountMin = null,
        public ?Money $amountMax = null,
    ) {}

    /** @param array<string, mixed> $input validated query parameters */
    public static function fromArray(array $input): self
    {
        $string = fn (string $key): ?string => isset($input[$key]) && trim((string) $input[$key]) !== '' ? trim((string) $input[$key]) : null;
        $money = fn (string $key): ?Money => ($v = $string($key)) === null ? null : Money::fromDecimal($v);
        $cpf = $string('customer_cpf');

        return new self(
            reference: $string('reference'),
            customerName: $string('customer_name'),
            customerEmail: $string('customer_email'),
            customerCpf: $cpf === null ? null : preg_replace('/\D/', '', $cpf),
            dateFrom: DateFilter::start($string('date_from')),
            dateTo: DateFilter::end($string('date_to')),
            amountMin: $money('amount_min'),
            amountMax: $money('amount_max'),
        );
    }
}
