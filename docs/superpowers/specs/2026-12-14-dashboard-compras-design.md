# Design — Dashboard de Transações de Compra (Desafio Arctron)

Data: 2026-12-14 · Prazo de entrega: sexta 18/12/2026, 12h

## 1. Intenção

Desafio técnico para a vaga de Desenvolvedor Sênior Full Cycle na Arctron. O avaliador vai olhar
**arquitetura, qualidade de código, entendimento das regras de negócio, capricho e prontidão para produção**,
e depois o Guilherme apresenta e defende as decisões ao vivo.

Por isso, cada decisão precisa ser **defensável por quem apresenta**: o Guilherme é sênior em Laravel, então o
serviço é em Laravel (permitido pelo enunciado), com a arquitetura que a Arctron valoriza (camadas, DDD leve,
Command Bus, fila, testes).

### Sucesso
- O avaliador roda `docker compose up` (+ um comando de setup), cria um pedido na loja WooCommerce e vê a compra
  aparecer no dashboard.
- O README explica como rodar, testar e usar cada endpoint, e justifica as decisões.
- O código está limpo, testado e explicável em 30 minutos de conversa.

### Não-objetivos
- Pagamentos, frete, impostos, estoque, devoluções.
- Login de usuários/multi-tenant no dashboard.
- Escala de big data (sem materialized views/OLAP; agregações em SQL com índices bastam).

### Anti-objetivos (falha mesmo funcionando)
- Projeto que o avaliador não consegue subir sem credenciais externas ou passos manuais obscuros.
- Overengineering que o Guilherme não consegue justificar (ex.: event sourcing, CQRS com bancos separados).
- Regra de negócio central (idempotência por código de referência) garantida só na aplicação.

## 2. Restrições
- Serviço em PHP/Laravel; banco PostgreSQL; frontend React. (Arctron usa Symfony; README explica a escolha.)
- Integração com uma plataforma de e-commerce que envia as compras ao serviço.
- Entrega via repositório GitHub com README.

## 3. Abordagens consideradas

| Decisão | Opções | Escolha e porquê |
|---|---|---|
| Framework | Symfony / Laravel | **Laravel** — domínio do Guilherme; defensável na apresentação. |
| E-commerce | WooCommerce em Docker / Shopify dev store / Medusa | **WooCommerce em Docker** — reproduzível sem contas nem túnel. Shopify exige ngrok e credenciais; Medusa tem setup maior. *Aguardando resposta do recrutador sobre preferência; o adapter é isolado, então trocar custa só a camada de integração.* |
| Processamento | Síncrono / Assíncrono com fila | **Validação síncrona + persistência assíncrona via RabbitMQ** — resposta rápida ao webhook, retry automático, diferencial pedido. |
| API | REST / GraphQL | **REST** — mais simples de testar e documentar no prazo; GraphQL não traz ganho real aqui. |

## 4. Arquitetura

Monorepo:
```
backend/      Laravel 12, PHP 8.4
frontend/     React + Vite + TypeScript
infra/        nginx, scripts de setup do WooCommerce, mu-plugin
docker-compose.yml
README.md
.github/workflows/ci.yml
```

Serviços do docker-compose: `nginx`, `app` (php-fpm), `worker` (queue:work rabbitmq), `postgres`, `rabbitmq`
(com management UI), `frontend` (build servido por nginx), `wordpress` + `mysql` (WooCommerce), `wp-setup`
(wp-cli, one-shot).

### Camadas do backend (DDD leve, pragmático)
```
app/Domain/        Value Objects (Cpf, Money, PurchaseReference), regras puras, exceções de domínio
app/Application/   Commands + Handlers (RegisterPurchase), DTOs (PurchaseData), Queries (SearchPurchases, Reports)
app/Infrastructure/ Eloquent models, Repositories, Jobs da fila, Adapter WooCommerce
app/Http/          Controllers finos, FormRequests, Resources, middleware (API key, HMAC)
```
Controller → valida → monta `PurchaseData` → despacha Job → Handler `RegisterPurchase` (transação) → repositórios.
O mesmo Handler serve a API direta e a integração WooCommerce (porta única de entrada no domínio).

## 5. Modelo de dados (PostgreSQL)

- `customers`: id, name, email, cpf (**unique**, só dígitos), timestamps.
  Identidade do cliente = CPF. Nome/email são atualizados com o último valor recebido.
- `products`: id, name, name_normalized (**unique**), timestamps.
  O payload só traz nome; identidade = nome normalizado (trim + lowercase + espaços colapsados).
- `purchases`: id, reference (**unique**), customer_id, purchased_at (timestamptz), amount_cents,
  discount_cents, items_total_cents, notes, source (`api`|`woocommerce`), timestamps.
- `purchase_items`: id, purchase_id, product_id, quantity, unit_price_cents, total_cents.

Dinheiro em **centavos (bigint)**; a API recebe/retorna decimais como string (`"199.90"`).
Índices: reference, customer_id, purchased_at, amount_cents, customers(email), customers(name) (trigram opcional).

## 6. Regras de negócio

1. **Idempotência**: compra com `reference` já existente é ignorada. Garantida por unique constraint +
   `INSERT ... ON CONFLICT DO NOTHING` dentro da transação; o Job trata a duplicata como sucesso (sem retry).
   Funciona mesmo com dois envios simultâneos.
2. **CPF** validado com dígitos verificadores; armazenado só com dígitos.
3. **Valores**: amount ≥ 0, discount ≥ 0, quantity ≥ 1 inteiro, unit_price ≥ 0, pelo menos 1 item.
   `discount ≤ items_total`. **Não** exigimos `amount == items_total − discount`, porque a plataforma pode incluir
   frete/taxas no valor; o valor informado é o valor da compra. (Documentado no README.)
4. Data obrigatória (ISO-8601); armazenada em UTC.

## 7. API REST

Ingestão (protegida por header `X-Api-Key`):
- `POST /api/v1/purchases` → valida sincronamente (422 com erros) → enfileira → **202 Accepted**
  `{reference, status: "queued"}`. Duplicatas também recebem 202 (comportamento idempotente).

Payload:
```json
{
  "reference": "PED-1001",
  "purchased_at": "2026-12-10T14:30:00-03:00",
  "amount": "250.00",
  "discount": "20.00",
  "notes": "Produto enviado para o cliente por SEDEX",
  "customer": {"name": "Maria Silva", "email": "maria@example.com", "cpf": "529.982.247-25"},
  "products": [{"name": "Camiseta", "quantity": 2, "unit_price": "135.00"}]
}
```

Consulta (leitura):
- `GET /api/v1/purchases` — filtros: `reference`, `customer_name` (ILIKE), `customer_email`, `customer_cpf`,
  `date_from`, `date_to`, `amount_min`, `amount_max`; `page`, `per_page` (máx 100), `sort` (`purchased_at`,
  `amount`, com `-` para desc). Retorna compra + cliente + itens.
- `GET /api/v1/purchases/{reference}`

Relatórios (aceitam os mesmos filtros de data):
- `GET /api/v1/reports/summary` — quantidade de compras, valor total/médio de compras, total/médio de descontos,
  valor total de produtos (soma de qty × preço) e valor médio de produto (total ÷ unidades vendidas),
  unidades vendidas.
- `GET /api/v1/reports/customers` — por cliente: nº de compras, valor total, valor médio (paginado, ordenável).
- `GET /api/v1/reports/products` — por produto: unidades, valor total, valor médio por compra que o contém
  (paginado, ordenável).

Integração:
- `POST /api/v1/integrations/woocommerce/webhook` — valida assinatura HMAC-SHA256 (`X-WC-Webhook-Signature`)
  com o segredo do webhook; responde ao ping inicial do WooCommerce; mapeia o pedido e usa o mesmo Command.

Operação: `GET /api/health` (DB + fila), rate limiting na ingestão, logs estruturados (JSON) com reference,
OpenAPI spec em `docs/openapi.yaml`.

Leitura do dashboard sem autenticação (não-objetivo), documentado como ponto a endurecer em produção.

## 8. Integração WooCommerce

- Webhook nos tópicos `order.created` e `order.updated`; o adapter só registra pedidos com status
  `processing` ou `completed` (pedido pago/confirmado). Idempotência evita duplicar no `updated`.
- Mapeamento: reference = `WC-{order_number}`; amount = `total`; discount = `discount_total`;
  purchased_at = `date_created_gmt`; notes = `customer_note`; customer = billing first+last name, email, CPF;
  produtos = `line_items` (name, quantity, price).
- CPF: WooCommerce não tem campo nativo. Um **mu-plugin** adiciona `billing_cpf` ao checkout e ao pedido.
  Pedido sem CPF válido é rejeitado e logado (não entra no dashboard).
- O mesmo mu-plugin libera envio de webhook para hosts internos do Docker
  (filtro `http_request_host_is_external`), necessário porque o WP bloqueia URLs privadas.
- `wp-setup` (wp-cli): instala WordPress + WooCommerce, cria produtos de exemplo, cria o webhook apontando
  para `http://nginx/api/v1/integrations/woocommerce/webhook` com o segredo do `.env`, e cria alguns pedidos de
  demonstração.

## 9. Frontend

React + Vite + TS, TanStack Query, React Router, Recharts, Tailwind. Servido via nginx no compose.
- **Dashboard**: filtro de período; cards (nº compras, total, ticket médio, total/médio descontos, total/médio
  produtos); gráfico de barras top clientes e top produtos; tabelas por cliente e por produto.
- **Compras**: formulário com os filtros da seção 7, tabela paginada e ordenável, detalhe da compra (itens,
  cliente, observações). Filtros refletidos na URL.
- Estados de loading/erro/vazio tratados; valores em BRL e datas em pt-BR.

## 10. Testes e qualidade

- Backend (Pest): unit para Value Objects (CPF, Money) e Handler; feature para ingestão (validação, 202,
  idempotência incl. duplicata), busca (cada filtro), relatórios (números conferidos à mão), webhook (HMAC
  válido/inválido, mapeamento, status ignorados). Testes rodam em PostgreSQL e fila `sync`.
- Larastan (nível alto) + Pint.
- Frontend: Vitest em formatadores e num componente-chave (leve).
- GitHub Actions: lint + análise estática + testes.
- Seeder com dados de demonstração (`php artisan db:seed`).

## 11. Cronograma
- Seg/Ter: infra Docker, modelo, ingestão + fila + idempotência, testes.
- Ter/Qua: busca, relatórios, testes; WooCommerce + webhook.
- Qua/Qui: frontend.
- Qui/Sex manhã: README, OpenAPI, CI, revisão final e ensaio da apresentação.

## 12. Decisões tomadas pelo builder (revisar)
- Identidade do cliente = CPF; do produto = nome normalizado.
- Não validar `amount == itens − desconto` (frete/taxas).
- Dinheiro em centavos; API em strings decimais.
- Duplicata responde 202 (não 409), já que o enunciado diz "ignorado".
- Só pedidos `processing`/`completed` do WooCommerce viram compra.
- Leitura do dashboard sem autenticação; ingestão com API key.
- Laravel 12 / PHP 8.4 / Pest / Tailwind / Recharts.
