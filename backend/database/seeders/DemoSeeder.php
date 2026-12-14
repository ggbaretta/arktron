<?php

namespace Database\Seeders;

use App\Application\Purchase\PurchaseData;
use App\Application\Purchase\PurchaseSource;
use App\Application\Purchase\RegisterPurchaseHandler;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;

/**
 * Demo data generated through the real use case (RegisterPurchaseHandler), so every business rule applies.
 * Deterministic (fixed seed) and idempotent: references are stable, re-running inserts nothing new.
 */
class DemoSeeder extends Seeder
{
    private const PURCHASES = 200;

    private const CUSTOMERS = 30;

    private const DAYS = 90;

    /** @var array<string, string> */
    private const PRODUCTS = [
        'Camiseta Básica' => '59.90',
        'Calça Jeans' => '189.90',
        'Tênis Esportivo' => '349.90',
        'Mochila Executiva' => '249.00',
        'Caneca Térmica' => '49.90',
        'Garrafa Inox' => '89.50',
        'Boné Bordado' => '59.90',
        'Fone Bluetooth' => '199.00',
        'Relógio Digital' => '279.00',
        'Óculos de Sol' => '159.90',
        'Carteira de Couro' => '119.00',
        'Meia Esportiva (3 pares)' => '39.90',
        'Jaqueta Corta-vento' => '299.90',
        'Cinto de Couro' => '89.90',
        'Agenda 2027' => '44.90',
    ];

    private const NOTES = [
        'Produto enviado para o cliente por SEDEX',
        'Entrega via PAC',
        'Retirada na loja',
        'Embalagem para presente',
        null, null, null,
    ];

    public function run(RegisterPurchaseHandler $handler): void
    {
        $faker = Faker::create('pt_BR');
        $faker->seed(2026);

        $customers = [];
        for ($i = 0; $i < self::CUSTOMERS; $i++) {
            $name = $faker->name();
            $customers[] = [
                'name' => $name,
                'email' => strtolower(str_replace(' ', '.', $faker->unique()->userName())).'@example.com',
                'cpf' => self::cpf($faker->numerify('#########')),
            ];
        }

        $productNames = array_keys(self::PRODUCTS);
        $created = 0;

        for ($i = 1; $i <= self::PURCHASES; $i++) {
            $items = [];
            foreach ($faker->randomElements($productNames, $faker->numberBetween(1, 4)) as $name) {
                $items[] = ['name' => $name, 'quantity' => $faker->numberBetween(1, 3), 'unit_price' => self::PRODUCTS[$name]];
            }
            $itemsTotal = array_sum(array_map(fn ($it) => (int) round((float) $it['unit_price'] * 100) * $it['quantity'], $items));
            $discount = $faker->boolean(35) ? (int) round($itemsTotal * $faker->randomElement([0.05, 0.10, 0.15])) : 0;
            $shipping = $faker->boolean(50) ? $faker->randomElement([1500, 2290, 3490]) : 0;

            $result = $handler->handle(PurchaseData::fromArray([
                'reference' => sprintf('DEMO-%04d', $i),
                'purchased_at' => now()->subDays($faker->numberBetween(0, self::DAYS - 1))->setTime($faker->numberBetween(8, 22), $faker->numberBetween(0, 59))->toIso8601String(),
                'amount' => self::decimal($itemsTotal - $discount + $shipping),
                'discount' => self::decimal($discount),
                'notes' => $faker->randomElement(self::NOTES),
                'customer' => $faker->randomElement($customers),
                'products' => $items,
            ], PurchaseSource::Api));

            $created += $result->name === 'Created' ? 1 : 0;
        }

        $this->command?->info("Demo purchases created: {$created} (of ".self::PURCHASES.')');
    }

    private static function decimal(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    /** Appends the two CPF check digits to 9 base digits. */
    private static function cpf(string $base): string
    {
        $digits = $base;
        foreach ([9, 10] as $position) {
            $sum = 0;
            for ($i = 0; $i < $position; $i++) {
                $sum += (int) $digits[$i] * ($position + 1 - $i);
            }
            $digits .= (string) (($sum * 10) % 11 % 10);
        }

        return $digits;
    }
}
