# Dashboard de Compras (Desafio Arctron) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Serviço Laravel que recebe compras (API e WooCommerce), garante idempotência por código de referência, expõe busca e relatórios, e um dashboard React que os consome.

**Architecture:** Monorepo com `backend/` (Laravel em camadas Domain/Application/Infrastructure/Http), `frontend/` (React+Vite+TS) e `infra/` (nginx, WooCommerce). Ingestão valida sincronamente e enfileira no RabbitMQ; o worker executa `RegisterPurchaseHandler`, que persiste com `ON CONFLICT DO NOTHING`. Tudo orquestrado por `docker-compose.yml`.

**Tech Stack:** PHP 8.4, Laravel 12, PostgreSQL 17, RabbitMQ 4 (`vladimir-yuldashev/laravel-queue-rabbitmq`), Pest, Larastan, Pint; React 19, Vite, TypeScript, TanStack Query, React Router, Recharts, Tailwind, Vitest; WordPress + WooCommerce + wp-cli.

**Spec:** `docs/superpowers/specs/2026-12-14-dashboard-compras-design.md`

## Global Constraints

- Dinheiro armazenado em centavos (`bigint`); API recebe e devolve strings decimais com 2 casas (`"199.90"`).
- Todas as rotas sob `/api/v1`, exceto `GET /api/health`.
- Ingestão (`POST /api/v1/purchases`) exige header `X-Api-Key` igual a `INGESTION_API_KEY`; leitura é aberta.
- `reference` único no banco; duplicata = ignorada, resposta 202.
- CPF validado por dígitos verificadores e armazenado com 11 dígitos.
- Datas armazenadas em UTC (`timestamptz`), aceitas em ISO-8601.
- Portas no host: API `8080`, frontend `3000`, WordPress `8081`, RabbitMQ UI `15672`, Postgres `5432`.
- Testes rodam com `docker compose exec app php artisan test`, em PostgreSQL (banco `arktron_test`) e `QUEUE_CONNECTION=sync`.
- Commits pequenos, mensagem em inglês no padrão Conventional Commits, com a linha `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

## Review Focus

1. **Duplicata processada depois da primeira (ou em paralelo)** → exatamente 1 linha em `purchases`, Job termina com sucesso sem retry. Teste em Task 3 (`ignores purchase whose reference already exists`) e Task 4 (`second post with same reference does not duplicate`).
2. **Mesmo produto com caixa/espaços diferentes** (`"Camiseta "` e `"camiseta"`) → um único `product`; relatórios por produto somam os dois itens. Teste em Task 3 e Task 6.
3. **Filtros inválidos na busca** (`amount_min=abc`, `date_to` < `date_from`, `per_page=1000`) → 422, nunca 500. Teste em Task 5.
4. **Relatórios com banco vazio ou período sem compras** → zeros (`"0.00"`, `0`), nunca `null` ou divisão por zero. Teste em Task 6.
5. **Ping do WooCommerce na criação do webhook** (corpo `webhook_id=1`, form-encoded, sem tópico de pedido) → 200 sem tentar mapear. Teste em Task 7.

---

## File Structure

```
docker-compose.yml, .env.example, Makefile
infra/nginx/default.conf            proxy /api → app:9000 (php-fpm)
infra/postgres/init.sql             cria arktron_test
infra/woocommerce/mu-plugins/arktron.php    campo CPF + libera hosts internos
infra/woocommerce/setup.sh          wp-cli: instala, produtos, webhook, pedidos demo
backend/ (Laravel)
  app/Domain/Shared/Money.php
  app/Domain/Customer/Cpf.php
  app/Domain/Product/ProductName.php
  app/Domain/Purchase/InvalidPurchase.php
  app/Domain/Purchase/{CustomerRepository,ProductRepository,PurchaseRepository}.php   (interfaces)
  app/Application/Purchase/{PurchaseData,CustomerData,PurchaseItemData,PurchaseSource,RegisterPurchaseHandler,RegisterPurchaseResult}.php
  app/Application/Purchase/Search/{PurchaseFilters,SearchPurchases}.php
  app/Application/Reports/{DateRange,SummaryReport,CustomerReport,ProductReport}.php
  app/Infrastructure/Persistence/Eloquent/{Customer,Product,Purchase,PurchaseItem}.php (models)
  app/Infrastructure/Persistence/{EloquentCustomerRepository,EloquentProductRepository,EloquentPurchaseRepository}.php
  app/Infrastructure/Queue/ProcessPurchaseJob.php
  app/Infrastructure/WooCommerce/{WebhookSignature,WooCommerceOrderMapper}.php
  app/Http/Controllers/{HealthController,PurchaseController,ReportController,WooCommerceWebhookController}.php
  app/Http/Requests/{StorePurchaseRequest,SearchPurchasesRequest,ReportRequest}.php
  app/Http/Resources/PurchaseResource.php
  app/Http/Middleware/RequireApiKey.php
  database/migrations/*, database/seeders/DemoSeeder.php
  tests/Unit/..., tests/Feature/...
frontend/ (Vite React TS)
  src/api/{client.ts,types.ts}  src/lib/format.ts
  src/pages/{DashboardPage,PurchasesPage}.tsx  src/components/...
docs/openapi.yaml, README.md, .github/workflows/ci.yml
```

---

### Task 1: Repositório, Docker e esqueleto Laravel com health check

**Files:**
- Create: `.gitignore`, `docker-compose.yml`, `.env.example`, `Makefile`, `infra/nginx/default.conf`, `infra/postgres/init.sql`, `backend/Dockerfile`
- Create: `backend/` via `composer create-project laravel/laravel backend`
- Create: `backend/app/Http/Controllers/HealthController.php`, `backend/routes/api.php`
- Test: `backend/tests/Feature/HealthTest.php`

**Interfaces:**
- Produces: serviços compose `nginx`, `app`, `worker`, `postgres`, `rabbitmq`; `GET /api/health` → `{"status":"ok","checks":{"database":"ok","queue":"ok"}}` (503 com `"fail"` no check que falhou).

- [ ] **Step 1:** `git init`; criar Laravel 12 em `backend/`; instalar `pestphp/pest`, `pestphp/pest-plugin-laravel`, `vladimir-yuldashev/laravel-queue-rabbitmq`; `php artisan install:api`.
- [ ] **Step 2:** `backend/Dockerfile` (php:8.4-fpm-alpine + pdo_pgsql, sockets, bcmath, opcache, composer). Compose: `app`, `worker` (`php artisan queue:work rabbitmq --tries=5`), `nginx` (8080), `postgres:17` (com `init.sql` criando `arktron_test`), `rabbitmq:4-management`. Conexão `rabbitmq` em `config/queue.php`; `QUEUE_CONNECTION=rabbitmq` no `.env.example`; `phpunit.xml` com `DB_DATABASE=arktron_test`, `QUEUE_CONNECTION=sync`.
- [ ] **Step 3: Teste que falha**

```php
it('reports healthy dependencies', function () {
    $this->getJson('/api/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok', 'checks' => ['database' => 'ok', 'queue' => 'ok']]);
});
```
(Em teste, o check de fila verifica a conexão configurada; com `sync` retorna `ok`.)

- [ ] **Step 4:** `docker compose up -d --build && docker compose exec app php artisan test` → FAIL (404).
- [ ] **Step 5:** Implementar `HealthController` (DB: `select 1`; fila: `Queue::connection()->size()` em try/catch).
- [ ] **Step 6:** Rodar testes → PASS. `curl localhost:8080/api/health` → 200.
- [ ] **Step 7:** Commit `chore: bootstrap docker environment and laravel api`.

---

### Task 2: Value Objects de domínio

**Files:**
- Create: `backend/app/Domain/Shared/Money.php`, `backend/app/Domain/Customer/Cpf.php`, `backend/app/Domain/Product/ProductName.php`, `backend/app/Domain/Purchase/InvalidPurchase.php`
- Test: `backend/tests/Unit/Domain/{MoneyTest,CpfTest,ProductNameTest}.php`

**Interfaces:**
- Produces:
  - `final readonly class Money { static fromDecimal(string|int|float $v): self; static fromCents(int $c): self; cents(): int; toDecimal(): string; add(Money): Money; }` — lança `InvalidArgumentException` para negativo ou mais de 2 casas.
  - `final readonly class Cpf { static fromString(string $v): self; value(): string /* 11 dígitos */; formatted(): string /* 000.000.000-00 */ }` — lança `InvalidArgumentException`.
  - `final class ProductName { static normalize(string $name): string }`
  - `final class InvalidPurchase extends DomainException`

- [ ] **Step 1: Testes que falham**

```php
// Money
expect(Money::fromDecimal('199.90')->cents())->toBe(19990);
expect(Money::fromDecimal('10')->toDecimal())->toBe('10.00');
expect(Money::fromCents(5)->toDecimal())->toBe('0.05');
expect(fn () => Money::fromDecimal('-1'))->toThrow(InvalidArgumentException::class);
expect(fn () => Money::fromDecimal('1.999'))->toThrow(InvalidArgumentException::class);
// Cpf
expect(Cpf::fromString('529.982.247-25')->value())->toBe('52998224725');
expect(Cpf::fromString('52998224725')->formatted())->toBe('529.982.247-25');
expect(fn () => Cpf::fromString('111.111.111-11'))->toThrow(InvalidArgumentException::class);
expect(fn () => Cpf::fromString('529.982.247-24'))->toThrow(InvalidArgumentException::class);
// ProductName
expect(ProductName::normalize('  Camiseta   Azul '))->toBe('camiseta azul');
expect(ProductName::normalize('CAMISETA azul'))->toBe('camiseta azul');
```

- [ ] **Step 2:** Rodar `php artisan test tests/Unit/Domain` → FAIL.
- [ ] **Step 3:** Implementar (Money parseia via string, sem float; `mb_strtolower` em ProductName).
- [ ] **Step 4:** Rodar → PASS.
- [ ] **Step 5:** Commit `feat(domain): add money, cpf and product name value objects`.

---

### Task 3: Schema, repositórios e `RegisterPurchaseHandler` idempotente

**Files:**
- Create: migrations `customers`, `products`, `purchases`, `purchase_items` (colunas e índices da spec §5)
- Create: models em `app/Infrastructure/Persistence/Eloquent/`, interfaces em `app/Domain/Purchase/`, implementações `app/Infrastructure/Persistence/Eloquent*Repository.php`, binding em `AppServiceProvider`
- Create: `app/Application/Purchase/{PurchaseData,CustomerData,PurchaseItemData,PurchaseSource,RegisterPurchaseHandler,RegisterPurchaseResult}.php`
- Create: `database/factories/*`
- Test: `backend/tests/Feature/Application/RegisterPurchaseHandlerTest.php`

**Interfaces:**
- Consumes: `Money`, `Cpf`, `ProductName`, `InvalidPurchase` (Task 2).
- Produces:
  - `enum PurchaseSource: string { case Api = 'api'; case WooCommerce = 'woocommerce'; }`
  - `final readonly class CustomerData(string $name, string $email, Cpf $cpf)`
  - `final readonly class PurchaseItemData(string $name, int $quantity, Money $unitPrice) { total(): Money }`
  - `final readonly class PurchaseData(string $reference, CarbonImmutable $purchasedAt, Money $amount, Money $discount, ?string $notes, CustomerData $customer, array $items /* list<PurchaseItemData> */, PurchaseSource $source) { static fromArray(array $validated, PurchaseSource $source): self; itemsTotal(): Money }` — `fromArray` aceita o formato do payload da spec §7.
  - `enum RegisterPurchaseResult { case Created; case Duplicate; }`
  - `RegisterPurchaseHandler::handle(PurchaseData $data): RegisterPurchaseResult` — lança `InvalidPurchase` se `discount > itemsTotal` ou sem itens.
  - `CustomerRepository::upsertByCpf(CustomerData): int`; `ProductRepository::idsByNormalizedName(list<string> $names): array<string,int>` (cria os que faltam); `PurchaseRepository::createIfAbsent(PurchaseData, int $customerId, array<string,int> $productIds): bool` (false = duplicata).
  - Models: `Purchase` (`customer()`, `items()`), `PurchaseItem` (`product()`), `Customer`, `Product`.

- [ ] **Step 1: Testes que falham** (helper `purchaseData(array $overrides = [])` no `tests/Pest.php`, payload padrão = exemplo da spec §7)

```php
it('creates purchase, customer, products and items', function () {
    expect(app(RegisterPurchaseHandler::class)->handle(purchaseData()))->toBe(RegisterPurchaseResult::Created);
    $p = Purchase::with('items', 'customer')->sole();
    expect($p->reference)->toBe('PED-1001')
        ->and($p->amount_cents)->toBe(25000)->and($p->discount_cents)->toBe(2000)
        ->and($p->items_total_cents)->toBe(27000)
        ->and($p->customer->cpf)->toBe('52998224725')
        ->and($p->items->first()->total_cents)->toBe(27000);
});
it('ignores purchase whose reference already exists', function () {
    $h = app(RegisterPurchaseHandler::class);
    $h->handle(purchaseData());
    expect($h->handle(purchaseData(['amount' => '999.00'])))->toBe(RegisterPurchaseResult::Duplicate);
    expect(Purchase::count())->toBe(1)->and(Purchase::sole()->amount_cents)->toBe(25000);
});
it('reuses customer by cpf and updates name and email', /* 2 compras, mesmo CPF, email novo → 1 customer com email novo */);
it('reuses product regardless of case and spacing', /* itens "Camiseta " e "camiseta" → Product::count() === 1, 2 purchase_items */);
it('rejects discount greater than items total', /* discount 300.00 → InvalidPurchase, Purchase::count() === 0 */);
it('does not persist anything when item insert fails', /* transação: nenhuma linha órfã */);
```

- [ ] **Step 2:** Rodar → FAIL.
- [ ] **Step 3:** Migrations + models + repositórios + handler. Handler roda tudo em `DB::transaction`. `createIfAbsent` usa `insertOrIgnore`-equivalente com `ON CONFLICT (reference) DO NOTHING RETURNING id` (via `DB::selectOne`); sem id retornado → `false`, e os itens não são inseridos. Upsert de customer com `upsert(..., ['cpf'], ['name','email','updated_at'])`.
- [ ] **Step 4:** Rodar → PASS.
- [ ] **Step 5:** Commit `feat(purchase): persist purchases idempotently by reference`.

---

### Task 4: Endpoint de ingestão com API key e fila

**Files:**
- Create: `app/Http/Middleware/RequireApiKey.php`, `app/Http/Requests/StorePurchaseRequest.php`, `app/Http/Controllers/PurchaseController.php` (`store`), `app/Infrastructure/Queue/ProcessPurchaseJob.php`
- Modify: `routes/api.php`, `config/services.php` (`ingestion.api_key`), `bootstrap/app.php` (rate limiter `ingestion`: 120/min por IP; logs JSON no canal `stderr`)
- Test: `backend/tests/Feature/Api/StorePurchaseTest.php`

**Interfaces:**
- Consumes: `PurchaseData::fromArray`, `RegisterPurchaseHandler::handle` (Task 3).
- Produces: `ProcessPurchaseJob(PurchaseData $data)` — `$tries = 5`, `$backoff = [10, 30, 60, 120]`; `InvalidPurchase` → loga warning e `fail()` sem retry. `POST /api/v1/purchases` → 202 `{"reference":"PED-1001","status":"queued"}`.

- [ ] **Step 1: Testes que falham**

```php
it('requires api key', fn () => $this->postJson('/api/v1/purchases', payload())->assertUnauthorized());
it('queues valid purchase', function () {
    Queue::fake();
    $this->withHeader('X-Api-Key', 'test-key')->postJson('/api/v1/purchases', payload())
        ->assertAccepted()->assertExactJson(['reference' => 'PED-1001', 'status' => 'queued']);
    Queue::assertPushed(ProcessPurchaseJob::class);
});
it('persists through the queue', /* sem fake (sync) → Purchase::count() === 1 */);
it('second post with same reference does not duplicate', /* 2x POST → ambos 202, Purchase::count() === 1 */);
it('validates payload', function (array $override, string $field) {
    $this->withHeader('X-Api-Key', 'test-key')->postJson('/api/v1/purchases', payload($override))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    [['reference' => ''], 'reference'],
    [['customer' => ['name' => 'A', 'email' => 'x', 'cpf' => '52998224725']], 'customer.email'],
    [['customer' => ['name' => 'A', 'email' => 'a@a.com', 'cpf' => '12345678900']], 'customer.cpf'],
    [['products' => []], 'products'],
    [['products' => [['name' => 'X', 'quantity' => 0, 'unit_price' => '1.00']]], 'products.0.quantity'],
    [['amount' => '-1'], 'amount'],
    [['amount' => '1.234'], 'amount'],
    [['discount' => '300.00'], 'discount'],   // > soma dos itens
    [['purchased_at' => 'ontem'], 'purchased_at'],
]);
```
(`payload()` = exemplo da spec §7; `INGESTION_API_KEY=test-key` no `phpunit.xml`.)

- [ ] **Step 2:** Rodar → FAIL.
- [ ] **Step 3:** Implementar. Regras: `reference` string 1–64; valores `regex:/^\d+(\.\d{1,2})?$/`; CPF via regra que usa `Cpf::fromString`; desconto ≤ soma em `after()` do FormRequest. Comparação de API key com `hash_equals`.
- [ ] **Step 4:** Rodar → PASS. Manual: `curl` com payload, conferir na UI do RabbitMQ e no banco.
- [ ] **Step 5:** Commit `feat(api): add queued purchase ingestion endpoint`.

---

### Task 5: Busca de compras

**Files:**
- Create: `app/Application/Purchase/Search/{PurchaseFilters,SearchPurchases}.php`, `app/Http/Requests/SearchPurchasesRequest.php`, `app/Http/Resources/PurchaseResource.php`
- Modify: `PurchaseController` (`index`, `show`), `routes/api.php`
- Test: `backend/tests/Feature/Api/SearchPurchasesTest.php`

**Interfaces:**
- Produces:
  - `final readonly class PurchaseFilters(?string $reference, ?string $customerName, ?string $customerEmail, ?string $customerCpf, ?CarbonImmutable $dateFrom, ?CarbonImmutable $dateTo, ?Money $amountMin, ?Money $amountMax) { static fromArray(array $validated): self }` — `customerCpf` normalizado para dígitos; `dateTo` inclusivo até 23:59:59 se só data.
  - `SearchPurchases::handle(PurchaseFilters $f, string $sort = '-purchased_at', int $perPage = 20): LengthAwarePaginator<Purchase>`
  - `PurchaseResource` JSON: `{reference, purchased_at (ISO), amount, discount, items_total, notes, source, customer:{name,email,cpf (formatado)}, items:[{name, quantity, unit_price, total}]}`.
  - `GET /api/v1/purchases`, `GET /api/v1/purchases/{reference}` (404 se não existe).

- [ ] **Step 1: Testes que falham** (seed de 3 compras com factories)

```php
it('filters by reference', /* ?reference=PED-2 → data.*.reference === ['PED-2'] */);
it('filters by customer name case-insensitively', /* ?customer_name=mar → só compras da Maria */);
it('filters by customer email', ...); it('filters by cpf with or without mask', /* 529.982.247-25 e 52998224725 */);
it('filters by date range inclusive', /* date_from=2026-12-01&date_to=2026-12-10 inclui compra de 10/12 23:00 BRT */);
it('filters by amount range', /* amount_min=100&amount_max=200 */);
it('sorts and paginates', /* sort=amount, per_page=2 → meta.total===3, 2 itens, ordem crescente */);
it('rejects invalid filters', function (string $qs) {
    $this->getJson("/api/v1/purchases?$qs")->assertUnprocessable();
})->with(['amount_min=abc', 'date_from=2026-12-10&date_to=2026-12-01', 'per_page=1000', 'sort=password', 'customer_cpf=123']);
it('shows purchase by reference', ...); it('returns 404 for unknown reference', ...);
```

- [ ] **Step 2:** Rodar → FAIL.
- [ ] **Step 3:** Implementar com query builder + `whereHas('customer')`, `ILIKE` para nome/email; eager load `customer`, `items.product`. `sort` permitido: `purchased_at`, `-purchased_at`, `amount`, `-amount`.
- [ ] **Step 4:** Rodar → PASS.
- [ ] **Step 5:** Commit `feat(api): add purchase search with filters`.

---

### Task 6: Relatórios agregados

**Files:**
- Create: `app/Application/Reports/{DateRange,SummaryReport,CustomerReport,ProductReport}.php`, `app/Http/Requests/ReportRequest.php`, `app/Http/Controllers/ReportController.php`
- Test: `backend/tests/Feature/Api/ReportsTest.php`

**Interfaces:**
- Produces:
  - `final readonly class DateRange(?CarbonImmutable $from, ?CarbonImmutable $to)`
  - `GET /api/v1/reports/summary` → `{purchases_count, purchases_total, purchases_average, discounts_total, discounts_average, products_total, products_average_unit_price, units_sold}` (valores monetários como string decimal).
  - `GET /api/v1/reports/customers?sort=-total&per_page=10` → paginado `{customer:{name,email,cpf}, purchases_count, total, average}`; `sort` ∈ `total,-total,purchases_count,-purchases_count,average,-average`.
  - `GET /api/v1/reports/products?sort=-total&per_page=10` → paginado `{product, units, total, average_per_purchase}`; `sort` ∈ `total,-total,units,-units`.
  - Médias arredondadas ao centavo (`ROUND(AVG(...))` em centavos).

- [ ] **Step 1: Testes que falham** com fixture fixa:
  - A: Maria, 2026-12-01, amount 250.00, desconto 20.00, itens Camiseta 2×135.00
  - B: Maria, 2026-12-05, amount 100.00, desconto 0, itens Caneca 1×50.00 + "camiseta " 1×50.00
  - C: João, 2026-12-10, amount 60.00, desconto 10.00, itens Caneca 2×35.00

```php
it('summarizes all purchases', function () {
    $this->getJson('/api/v1/reports/summary')->assertOk()->assertExactJson([
        'purchases_count' => 3, 'purchases_total' => '410.00', 'purchases_average' => '136.67',
        'discounts_total' => '30.00', 'discounts_average' => '10.00',
        'products_total' => '440.00', 'products_average_unit_price' => '73.33', 'units_sold' => 6,
    ]);
});
it('summarizes within date range', /* date_from=2026-12-05 → count 2, total '160.00' */);
it('returns zeros when there are no purchases', /* banco vazio → count 0, todos '0.00', units 0 */);
it('aggregates by customer', /* sort=-total → Maria total '350.00' avg '175.00' count 2; João '60.00' */);
it('aggregates by product merging normalized names', /* Camiseta: units 3, total '320.00', average_per_purchase '160.00'; Caneca: units 3, total '120.00', average '60.00' */);
```

- [ ] **Step 2:** Rodar → FAIL.
- [ ] **Step 3:** Implementar com SQL agregado (`COUNT`, `SUM`, `AVG`, `COALESCE(...,0)`), `products_*` a partir de `purchase_items` com join no filtro de data de `purchases`. Produto: `average_per_purchase = total / COUNT(DISTINCT purchase_id)`.
- [ ] **Step 4:** Rodar → PASS.
- [ ] **Step 5:** Commit `feat(api): add aggregated purchase reports`.

---

### Task 7: Webhook WooCommerce (lado do serviço)

**Files:**
- Create: `app/Infrastructure/WooCommerce/{WebhookSignature,WooCommerceOrderMapper}.php`, `app/Http/Controllers/WooCommerceWebhookController.php`
- Modify: `routes/api.php`, `config/services.php` (`woocommerce.webhook_secret`)
- Test: `backend/tests/Unit/WooCommerce/WooCommerceOrderMapperTest.php`, `backend/tests/Feature/Api/WooCommerceWebhookTest.php`, fixture `backend/tests/Fixtures/woocommerce-order.json` (pedido real da API v3: `number`, `status`, `date_created_gmt`, `total`, `discount_total`, `customer_note`, `billing{first_name,last_name,email}`, `meta_data[{key:"_billing_cpf"}]`, `line_items[{name,quantity,price}]`)

**Interfaces:**
- Consumes: `PurchaseData`, `PurchaseSource::WooCommerce`, `ProcessPurchaseJob` (Tasks 3–4).
- Produces:
  - `WebhookSignature::isValid(string $rawBody, ?string $signature, string $secret): bool` — `base64_encode(hash_hmac('sha256', $body, $secret, true))`, `hash_equals`.
  - `WooCommerceOrderMapper::map(array $order): ?PurchaseData` — `null` se status ∉ {`processing`,`completed`}; lança `InvalidPurchase` se CPF ausente/inválido. Mapeamento da spec §8; `reference = 'WC-' . $order['number']`; `line_items.price` pode vir número → converter com 2 casas.
  - `POST /api/v1/integrations/woocommerce/webhook`: assinatura inválida → 401; sem header `X-WC-Webhook-Topic` (ping) → 200 `{"status":"pong"}`; status ignorado → 200 `{"status":"ignored"}`; `InvalidPurchase` → 200 `{"status":"rejected"}` + log warning (evita WooCommerce desativar o webhook após falhas); válido → enfileira, 202 `{"status":"queued","reference":"WC-123"}`.

- [ ] **Step 1: Testes que falham**

```php
// mapper
$data = app(WooCommerceOrderMapper::class)->map(fixture());
expect($data->reference)->toBe('WC-123')->and($data->amount->toDecimal())->toBe('250.00')
    ->and($data->customer->cpf->value())->toBe('52998224725')->and($data->source)->toBe(PurchaseSource::WooCommerce);
expect(app(WooCommerceOrderMapper::class)->map(fixture(['status' => 'pending'])))->toBeNull();
// webhook
it('rejects invalid signature', /* header errado → 401 */);
it('answers ping', /* body 'webhook_id=1', assinatura válida, sem topic → 200 pong */);
it('queues paid order', /* topic order.created, status processing → 202, Purchase::count()===1 (sync) */);
it('ignores unpaid order', /* status pending → 200 ignored, count 0 */);
it('rejects order without cpf', /* → 200 rejected, count 0 */);
it('does not duplicate on order.updated', /* created + updated mesmo pedido → count 1 */);
```

- [ ] **Step 2:** Rodar → FAIL.
- [ ] **Step 3:** Implementar (ler corpo cru com `$request->getContent()` para o HMAC).
- [ ] **Step 4:** Rodar → PASS.
- [ ] **Step 5:** Commit `feat(integration): receive woocommerce order webhooks`.

---

### Task 8: WooCommerce no Docker (lado da loja)

**Files:**
- Create: `infra/woocommerce/mu-plugins/arktron.php`, `infra/woocommerce/setup.sh`
- Modify: `docker-compose.yml` (serviços `wordpress` porta 8081, `wp-db` mysql:8, `wp-setup` com imagem `wordpress:cli`, `depends_on`), `.env.example` (`WOOCOMMERCE_WEBHOOK_SECRET`, `WP_ADMIN_USER/PASSWORD`), `Makefile` (`make woo-setup`)

**Interfaces:**
- Consumes: endpoint da Task 7 em `http://nginx/api/v1/integrations/woocommerce/webhook`.
- Produces: loja em `http://localhost:8081` com produtos e checkout com campo CPF; `make woo-setup` idempotente (pode rodar 2×).

- [ ] **Step 1:** mu-plugin: campo `billing_cpf` obrigatório no checkout clássico (`woocommerce_billing_fields`), salvo como meta `_billing_cpf`; filtro `http_request_host_is_external` → true para host `nginx`; `woocommerce_webhook_deliver_async` → false (entrega imediata, sem depender do cron do WP).
- [ ] **Step 2:** `setup.sh` (wp-cli): `core install` se não instalado, `plugin install woocommerce --activate`, moeda BRL, pagamento "cheque"/COD habilitado, checkout clássico (shortcode), 5 produtos, webhooks `order.created` e `order.updated` com o segredo do `.env` (só cria se não existir), 3 pedidos demo com `_billing_cpf` e status `processing`.
- [ ] **Step 3: Verificação manual E2E:** `docker compose up -d && make woo-setup` → `curl localhost:8080/api/v1/purchases?reference=WC-` mostra os 3 pedidos. Criar um pedido pelo checkout em `localhost:8081` (CPF `529.982.247-25`) → aparece na API em segundos. Mudar status para "concluído" → não duplica.
- [ ] **Step 4:** Commit `feat(integration): provision woocommerce store with webhook`.

---

### Task 9: Frontend — base e página Dashboard

**Files:**
- Create: `frontend/` (`npm create vite@latest frontend -- --template react-ts`), Tailwind, `frontend/Dockerfile` (build + nginx, proxy `/api` → `nginx`), `src/api/{client.ts,types.ts}`, `src/lib/format.ts`, `src/components/{Layout,StatCard,DateRangeFilter,BarChartCard,DataTable,States}.tsx`, `src/pages/DashboardPage.tsx`, `src/main.tsx` (Router + QueryClient)
- Modify: `docker-compose.yml` (serviço `frontend`, porta 3000)
- Test: `frontend/src/lib/format.test.ts`

**Interfaces:**
- Consumes: endpoints das Tasks 5–6 (formato JSON exato lá definido).
- Produces: `types.ts` espelha os JSONs (`Purchase`, `Summary`, `CustomerReportRow`, `ProductReportRow`, `Paginated<T>`); `client.ts`: `getSummary(range)`, `getCustomerReport(range, sort)`, `getProductReport(range, sort)`, `searchPurchases(params)`, `getPurchase(reference)`; `format.ts`: `formatBRL(decimal: string): string`, `formatDateTime(iso: string): string`, `formatCpf(digits: string): string`.

- [ ] **Step 1: Teste que falha**

```ts
expect(formatBRL('1234.5')).toBe('R$ 1.234,50');   // normalizar NBSP do Intl na comparação
expect(formatDateTime('2026-12-10T17:30:00Z')).toBe('10/12/2026 14:30'); // America/Sao_Paulo
expect(formatCpf('52998224725')).toBe('529.982.247-25');
```
- [ ] **Step 2:** `npm test` → FAIL. **Step 3:** implementar. **Step 4:** → PASS.
- [ ] **Step 5:** Dashboard: filtro de período (sincronizado com a URL), 8 cards do `summary`, barras top 10 clientes e top 10 produtos por total, tabelas paginadas de clientes e produtos. Estados loading/erro/vazio.
- [ ] **Step 6: Verificação:** `docker compose up -d --build frontend` → `localhost:3000` mostra números iguais a `curl /api/v1/reports/summary`. `npm run build` sem erros de tipo.
- [ ] **Step 7:** Commit `feat(frontend): add dashboard page`.

---

### Task 10: Frontend — página Compras

**Files:**
- Create: `src/pages/PurchasesPage.tsx`, `src/components/{PurchaseFilters,PurchaseTable,PurchaseDetail,Pagination}.tsx`
- Test: `frontend/src/components/PurchaseFilters.test.tsx` (Testing Library)

**Interfaces:**
- Consumes: `searchPurchases`, `getPurchase`, `format.ts` (Task 9).

- [ ] **Step 1: Teste que falha:** preencher nome "maria" e valor mínimo "100" e submeter → `onSubmit` chamado com `{customer_name: 'maria', amount_min: '100'}` (campos vazios omitidos).
- [ ] **Step 2:** → FAIL. **Step 3:** implementar. **Step 4:** → PASS.
- [ ] **Step 5:** Página: filtros (referência, nome, email, CPF, data de/até, valor mín/máx) refletidos na query string; tabela ordenável por data e valor; paginação; clique abre detalhe (cliente, itens, observações, origem). Erros 422 da API exibidos ao lado do campo.
- [ ] **Step 6: Verificação:** filtrar por CPF com máscara retorna as compras certas; recarregar a página mantém filtros.
- [ ] **Step 7:** Commit `feat(frontend): add purchases search page`.

---

### Task 11: Qualidade, documentação e entrega

**Files:**
- Create: `backend/phpstan.neon` (Larastan nível 8), `backend/pint.json`, `.github/workflows/ci.yml`, `docs/openapi.yaml`, `backend/database/seeders/DemoSeeder.php`, `README.md`
- Modify: `Makefile` (`up`, `setup`, `test`, `lint`, `seed`, `woo-setup`)

- [ ] **Step 1:** Larastan + Pint; corrigir até `vendor/bin/phpstan analyse` e `vendor/bin/pint --test` passarem.
- [ ] **Step 2:** `DemoSeeder`: ~200 compras em 90 dias, 30 clientes com CPF válido, 15 produtos, via `RegisterPurchaseHandler` (exercita a regra real).
- [ ] **Step 3:** CI: job backend (serviço postgres, composer install, pint --test, phpstan, pest) e job frontend (npm ci, lint, test, build).
- [ ] **Step 4:** `docs/openapi.yaml` com todos os endpoints, exemplos e códigos de resposta.
- [ ] **Step 5:** README (pt-BR): visão geral + diagrama do fluxo; pré-requisitos; como rodar (`cp .env.example .env && make up && make setup && make woo-setup`); URLs; como testar (`make test`, exemplos `curl` de cada endpoint, fluxo WooCommerce passo a passo); arquitetura e camadas; regras de negócio e decisões (seção 12 da spec + "por que Laravel"); o que faria para produção (auth no dashboard, observabilidade, DLQ, réplica de leitura/materialized views, secrets).
- [ ] **Step 6: Verificação final do zero:** `docker compose down -v`, clonar em pasta limpa, seguir o README literalmente → tudo sobe, `make test` verde, pedido no WooCommerce aparece no dashboard.
- [ ] **Step 7:** Commit `docs: add readme, openapi and ci`.
