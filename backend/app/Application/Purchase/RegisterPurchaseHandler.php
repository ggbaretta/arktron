<?php

declare(strict_types=1);

namespace App\Application\Purchase;

use App\Application\Purchase\Contracts\CustomerRepository;
use App\Application\Purchase\Contracts\ProductRepository;
use App\Application\Purchase\Contracts\PurchaseRepository;
use App\Domain\Purchase\InvalidPurchase;
use Illuminate\Database\ConnectionInterface;
use Throwable;

/**
 * Registers a purchase exactly once per reference. A duplicate is ignored without side effects:
 * the whole transaction (customer and product upserts included) is rolled back.
 */
final readonly class RegisterPurchaseHandler
{
    public function __construct(
        private ConnectionInterface $db,
        private CustomerRepository $customers,
        private ProductRepository $products,
        private PurchaseRepository $purchases,
    ) {}

    public function handle(PurchaseData $data): RegisterPurchaseResult
    {
        $this->assertValid($data);

        $this->db->beginTransaction();

        try {
            $customerId = $this->customers->upsertByCpf($data->customer);
            $productIds = $this->products->idsForNames(array_map(fn (PurchaseItemData $i) => $i->name, $data->items));
            $created = $this->purchases->createIfAbsent($data, $customerId, $productIds);
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        if (! $created) {
            $this->db->rollBack();

            return RegisterPurchaseResult::Duplicate;
        }

        $this->db->commit();

        return RegisterPurchaseResult::Created;
    }

    private function assertValid(PurchaseData $data): void
    {
        if ($data->items === []) {
            throw new InvalidPurchase('A purchase must have at least one product.');
        }

        foreach ($data->items as $item) {
            if ($item->quantity < 1) {
                throw new InvalidPurchase('Product quantity must be at least 1.');
            }
        }

        try {
            $itemsTotal = $data->itemsTotal();
        } catch (\InvalidArgumentException $e) {
            throw new InvalidPurchase('Products total is too large.', previous: $e);
        }

        if ($data->discount->greaterThan($itemsTotal)) {
            throw new InvalidPurchase('Discount cannot exceed the products total.');
        }
    }
}
