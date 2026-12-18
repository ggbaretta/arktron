# Dashboard de Transações de Compra

Desafio técnico Fullstack da Arctron. Um serviço recebe compras pela API e por uma loja **WooCommerce**.
Cada código de referência é processado **uma única vez**. O serviço expõe busca e relatórios agregados,
e um **dashboard React** consome esses dados.

| Camada | Tecnologia |
|---|---|
| Serviço | PHP 8.4, **Laravel 13**, REST |
| Banco | **PostgreSQL 17** |
| Mensageria | **RabbitMQ 4** (fila de processamento de compras) |
| Frontend | **React 19** + TypeScript, Vite, TanStack Query, Tailwind |
| E-commerce | **WooCommerce** (WordPress + MariaDB), provisionado automaticamente |
| Qualidade | Pest (105 testes), Larastan nível 8, Pint, Vitest, Oxlint, GitHub Actions |

```
                 POST /api/v1/purchases (X-Api-Key)
  Cliente API ───────────────────────────────┐
                                             ▼
  WooCommerce ──webhook (HMAC)──▶  nginx ─▶ Laravel (valida) ──▶ RabbitMQ ──▶ worker ──▶ PostgreSQL
  (pedido pago)                              ▲                                   │
                                             │ GET /api/v1/purchases, /reports    │ RegisterPurchaseHandler
  Dashboard React (:3000) ───────────────────┘                                   ▼ (idempotente)
```

---

## Como rodar

Pré-requisitos: **Docker** com Compose v2 e **make**. As portas 8000, 3000, 8081, 5432 e 15672 precisam
estar livres; todas podem ser trocadas no `.env`.

```bash
make up         # cria o .env a partir do .env.example, faz o build e sobe os containers
make setup      # composer install, gera APP_KEY e roda as migrations
make seed       # (opcional) 200 compras de demonstração, geradas pelo próprio caso de uso
make woo-setup  # instala e configura a loja WooCommerce: produtos, campo CPF, webhooks e pedidos demo
```

| Serviço | URL |
|---|---|
| Dashboard | http://localhost:3000 |
| API | http://localhost:8000/api/v1 · health em http://localhost:8000/api/health |
| Loja WooCommerce | http://localhost:8081 · admin em `/wp-admin` (`admin` / `admin`) |
| RabbitMQ (painel) | http://localhost:15672 (`guest` / `guest`) |

Outros comandos: `make test`, `make lint`, `make logs`, `make shell`, `make down`.

## Como testar

### Testes automatizados

```bash
make test                          # backend: 105 testes (unitários + integração em PostgreSQL real)
make lint                          # Pint (estilo) + Larastan nível 8
cd frontend && npm ci && npm test  # frontend: Vitest + Testing Library
```

Os testes do backend rodam no banco `arktron_test`, com a fila em modo `sync`, e cobrem:
- os value objects (CPF, Money);
- a idempotência, inclusive com entregas simultâneas em processos separados ([tests/Concurrency](backend/tests/Concurrency));
- a validação de cada campo;
- cada filtro da busca;
- os relatórios, com números conferidos à mão e banco vazio;
- o webhook do WooCommerce: assinatura, ping, status ignorados, pedido sem CPF e `order.updated` sem duplicar.

### Fluxo completo pela loja

1. Acesse http://localhost:8081, adicione um produto ao carrinho e finalize a compra informando um CPF
   válido (ex.: `529.982.247-25`) e a forma de pagamento "Pagamento na entrega".
2. Em instantes o pedido aparece em http://localhost:3000/compras como `WC-<número>`, com o selo "Woo".
3. No admin, mude o pedido para "Concluído": o webhook `order.updated` é entregue e **não duplica** a compra.
4. Um pedido "Pendente" (há um entre os pedidos demo) **não** vira compra, porque não foi pago.

### API pela linha de comando

```bash
# Registrar uma compra (a chave está em INGESTION_API_KEY no .env)
curl -X POST http://localhost:8000/api/v1/purchases \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -H 'X-Api-Key: change-me-ingestion-key' \
  -d '{
    "reference": "PED-1001",
    "purchased_at": "2026-12-10T14:30:00-03:00",
    "amount": "250.00",
    "discount": "20.00",
    "notes": "Produto enviado para o cliente por SEDEX",
    "customer": {"name": "Maria Silva", "email": "maria@example.com", "cpf": "529.982.247-25"},
    "products": [{"name": "Camiseta", "quantity": 2, "unit_price": "135.00"}]
  }'
# → 202 {"reference":"PED-1001","status":"queued"}. Reenviar o mesmo reference também retorna 202 e é ignorado.

# Buscar compras (todos os filtros são opcionais e combináveis)
curl 'http://localhost:8000/api/v1/purchases?customer_name=maria&date_from=2026-12-01&date_to=2026-12-31&amount_min=100&sort=-amount'
curl 'http://localhost:8000/api/v1/purchases?customer_cpf=529.982.247-25'
curl 'http://localhost:8000/api/v1/purchases/PED-1001'

# Relatórios (aceitam date_from/date_to)
curl 'http://localhost:8000/api/v1/reports/summary'
curl 'http://localhost:8000/api/v1/reports/customers?sort=-total&per_page=10'
curl 'http://localhost:8000/api/v1/reports/products?sort=-units'
```

A especificação completa está em [docs/openapi.yaml](docs/openapi.yaml) (OpenAPI 3.1). Dá para abrir
no [Swagger Editor](https://editor.swagger.io) ou na extensão OpenAPI da sua IDE.

---

## Endpoints

| Método | Rota | Descrição |
|---|---|---|
| `POST` | `/api/v1/purchases` | Registra uma compra (assíncrono, idempotente). Exige `X-Api-Key`. |
| `GET` | `/api/v1/purchases` | Busca por `reference`, `customer_name`, `customer_email`, `customer_cpf`, `date_from`, `date_to`, `amount_min`, `amount_max`; `sort`, `page`, `per_page` |
| `GET` | `/api/v1/purchases/{reference}` | Detalhe de uma compra |
| `GET` | `/api/v1/reports/summary` | Quantidade, total e média de compras; total e média de descontos; total de produtos e preço médio por unidade; unidades |
| `GET` | `/api/v1/reports/customers` | Por cliente: nº de compras, total e média |
| `GET` | `/api/v1/reports/products` | Por produto: unidades, nº de compras, total e média por compra |
| `POST` | `/api/v1/integrations/woocommerce/webhook` | Webhook de pedidos do WooCommerce (assinatura HMAC) |
| `GET` | `/api/health` | Status do banco e da fila (200/503) |

---

## Arquitetura

O backend segue um DDD leve, em camadas, com as dependências apontando para dentro:

```
backend/app/
├── Domain/           Regras puras, sem framework: Money (centavos), Cpf (dígitos verificadores),
│                     ProductName (normalização), InvalidPurchase
├── Application/      Casos de uso e contratos
│   ├── Purchase/     PurchaseData (DTO), RegisterPurchaseHandler, Contracts/*Repository (portas), Search/
│   └── Reports/      SummaryReport, CustomerReport, ProductReport (SQL agregado)
├── Infrastructure/   Adaptadores
│   ├── Persistence/  Models Eloquent + repositórios (implementam os contratos)
│   ├── Queue/        ProcessPurchaseJob (RabbitMQ, retry com backoff)
│   └── WooCommerce/  WooCommerceOrderMapper (anti-corruption layer), WebhookSignature
└── Http/             Controllers finos, FormRequests (validação), Resources (formato JSON), middleware de API key
```

- **Uma porta de entrada no domínio.** A API e o WooCommerce chegam no mesmo `RegisterPurchaseHandler`
  pelo mesmo DTO. Uma integração nova (Shopify, Magento etc.) só precisa de um mapper e de um controller.
- **Command + fila.** O controller valida e despacha o comando (`ProcessPurchaseJob`) para o RabbitMQ.
  O worker executa o handler. Falhas transitórias (banco fora, deadlock) são reprocessadas com backoff
  (10s, 30s, 60s, 120s). Violações de regra de negócio falham na hora, sem retry.
- **Contratos na camada Application.** Os repositórios recebem DTOs da aplicação, por isso as interfaces
  ficam em `Application/Purchase/Contracts`. As implementações Eloquent ficam na infraestrutura.
- **Relatórios em SQL agregado** (`SUM`, `AVG`, `COUNT DISTINCT`) com índices em `purchased_at`, `amount_cents`
  e chaves estrangeiras. Assim nenhum dado é carregado em memória para calcular.

## Regras de negócio e decisões

| Regra | Como foi resolvida |
|---|---|
| **A segunda compra com o mesmo código é ignorada** | Unique index em `purchases.reference` + `INSERT … ON CONFLICT DO NOTHING`. Vale mesmo para dois envios simultâneos. Na duplicata, a transação inteira faz rollback, sem atualizar cliente nem produto. A API responde `202` também para a duplicata, já que o enunciado diz que ela é "ignorada" e não que é um erro. |
| Identidade do cliente | **CPF**, validado pelos dígitos verificadores e guardado só com dígitos. Nome e e-mail são atualizados com o valor mais recente. |
| Identidade do produto | O payload só traz o **nome**, então a identidade é o nome normalizado: sem diferença de maiúsculas e espaços. "Camiseta " e "camiseta" são o mesmo produto. |
| Dinheiro | Guardado em **centavos (bigint)**, sem float em nenhum ponto. A API usa strings decimais (`"199.90"`). |
| Valor × itens − desconto | **Não** é exigido que `valor == soma dos itens − desconto`, porque o valor cobrado pode incluir frete ou taxas (os pedidos do WooCommerce incluem frete). Exige-se apenas `desconto ≤ soma dos itens`. |
| Datas | Armazenadas em UTC (`timestamptz`). Um filtro só com data (`2026-12-10`) cobre o dia inteiro no fuso de São Paulo (`BUSINESS_TIMEZONE`). |
| Pedidos do WooCommerce | Só viram compra os pedidos `processing` ou `completed` (pagos). A referência é `WC-{número}`. O preço unitário é o de antes do desconto (`subtotal / quantidade`), e o desconto vem de `discount_total`. Um pedido sem CPF válido é rejeitado e logado. A resposta é 200 mesmo assim, para o WooCommerce não desativar o webhook. |
| CPF no WooCommerce | O WooCommerce não tem campo de CPF. Um mu-plugin ([infra/woocommerce/mu-plugins/arktron.php](infra/woocommerce/mu-plugins/arktron.php)) adiciona e valida o campo no checkout. O mapper também lê o `billing.cpf` do plugin "Brazilian Market on WooCommerce", o mais usado no Brasil. |
| Métricas de "produtos" | *Valor total de produtos* = Σ quantidade × preço unitário. *Valor médio de produto* = total ÷ unidades vendidas. Por produto, a *média* é o total ÷ nº de compras que contêm o produto. |

### Por que Laravel, e não Symfony

O enunciado aceita os dois. Escolhi a stack em que tenho mais profundidade, para entregar com qualidade de
produção no prazo e poder defender cada decisão. Na gravação, as regras não dependem do framework:
- o domínio não importa nada do Laravel;
- o caso de uso de registrar compra depende de interfaces;
- a fila é um command bus (o equivalente ao Symfony Messenger);
- a validação, a persistência e o HTTP são adaptadores.

Portar para Symfony manteria o domínio e a lógica do registro de compras (que só usa do Laravel a conexão que
abre a transação), trocando os adaptadores (Doctrine, Messenger, Controllers e Validator). A busca e os relatórios teriam de ser reescritos: são só leitura, sem regra de negócio,
e por isso consultam o banco direto com o Eloquent e o query builder.

### Segurança

- A criação de compras exige `X-Api-Key`, comparada em tempo constante.
- O webhook valida a assinatura HMAC-SHA256 do WooCommerce. O único conteúdo aceito sem assinatura é o
  ping `webhook_id=N`, que não carrega dados.
- Há rate limiting: 600/min por IP na ingestão e 300/min na leitura.
- Toda entrada passa por FormRequest, com limites de tamanho e de quantidade para evitar overflow.
- Os logs são JSON estruturados no stderr, com `reference` e `source`.

### O que eu faria antes de ir para produção

- **Autenticação no dashboard e na leitura da API** (SSO/OIDC). Hoje a leitura é aberta, por ser fora do escopo do desafio.
- **Dead-letter queue** no RabbitMQ e alertas para jobs que falham. Hoje vão para a tabela `failed_jobs`.
- **Observabilidade**: métricas (compras/min, latência, profundidade da fila), tracing e alertas no `/api/health`.
- **Segredos** num secret manager, em vez de `.env`, e rotação da API key (ou chaves por integração).
- **Relatórios em escala**: materialized views ou tabelas de agregação atualizadas pelo worker, e réplica de leitura.
- **Reconciliação** com o WooCommerce, para recuperar webhooks perdidos.
- Imagem de produção: o `backend/Dockerfile` já tem o target `prod`, sem dev-deps, com autoloader otimizado e usuário não-root.

---

## Estrutura do repositório

```
backend/                 Serviço Laravel (API, worker, testes)
frontend/                Dashboard React (Vite + TS)
infra/nginx/             Proxy para o php-fpm
infra/postgres/          Criação do banco de testes
infra/woocommerce/       mu-plugin (CPF e webhooks), tema da loja (filho do Storefront), fotos CC0 e script de setup
docs/openapi.yaml        Especificação da API
docs/superpowers/        Design e plano de implementação
docker-compose.yml       Todos os serviços
Makefile                 Atalhos de desenvolvimento
.github/workflows/ci.yml Lint, análise estática e testes (backend e frontend)
```
