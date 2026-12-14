DC = docker compose
EXEC = $(DC) exec -T app

.PHONY: up down setup test lint seed shell logs woo-setup

up: ## Build and start all services
	@test -f .env || cp .env.example .env
	$(DC) up -d --build

down: ## Stop all services
	$(DC) down

setup: ## Install backend dependencies, generate the app key and run migrations
	@test -f backend/.env || printf '# Configuration comes from the root .env (injected by docker compose).\n' > backend/.env
	$(EXEC) composer install --no-interaction
	@grep -q '^APP_KEY=base64' .env || ./infra/scripts/generate-app-key.sh
	$(EXEC) php artisan migrate --force

test: ## Run the backend test suite
	$(EXEC) php artisan test

lint: ## Static analysis and code style
	$(EXEC) vendor/bin/pint --test
	$(EXEC) vendor/bin/phpstan analyse --memory-limit=1G

seed: ## Load demo data
	$(EXEC) php artisan db:seed --force

shell:
	$(DC) exec app sh

logs:
	$(DC) logs -f app worker

woo-setup: ## Provision the WooCommerce demo store (products, CPF field, webhooks, demo orders)
	$(DC) run --rm wp-cli
