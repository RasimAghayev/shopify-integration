COMPOSE := docker compose -f infrastructure/docker-compose.yml
COMPOSE_PROD := docker compose -f infrastructure/docker-compose.prod.yml

.PHONY: help up down build rebuild restart install migrate seed fresh logs shell tinker \
        test test-unit test-coverage lint lint-fix analyse quality setup setup-hooks \
        prod-up prod-down prod-logs prod-deploy prod-backup prod-cache-clear

help:
	@echo "Usage: make <target>"
	@echo "  up                Start dev containers"
	@echo "  down              Stop dev containers"
	@echo "  build             Build dev images"
	@echo "  rebuild           Rebuild + restart dev images"
	@echo "  install           Install backend + frontend dependencies (in containers)"
	@echo "  migrate           Run migrations"
	@echo "  seed              Seed mock products"
	@echo "  fresh             Destructive reset (requires CONFIRM_FRESH=1)"
	@echo "  logs              Tail dev logs"
	@echo "  shell             Shell in backend container"
	@echo "  tinker            Laravel tinker"
	@echo "  test              Backend + frontend tests"
	@echo "  test-unit         Backend unit suite only"
	@echo "  test-coverage     Backend tests with coverage (min 80%)"
	@echo "  lint              Pint --test + ESLint (no auto-fix)"
	@echo "  lint-fix          Pint (fix) + ESLint --fix"
	@echo "  analyse           PHPStan"
	@echo "  quality           lint + analyse + test"
	@echo "  setup             up + install + migrate + seed"
	@echo "  setup-hooks       Point git hooks at .githooks (gitleaks pre-commit)"
	@echo "  prod-up           Start production containers (digest-pinned images)"
	@echo "  prod-down         Stop production containers"
	@echo "  prod-logs         Tail production logs"
	@echo "  prod-deploy       Pull + up + migrate + cache (production compose)"
	@echo "  prod-backup       Backup production database"
	@echo "  prod-cache-clear  Clear Laravel caches (production)"

up:
	$(COMPOSE) up -d

down:
	$(COMPOSE) down

build:
	$(COMPOSE) build

rebuild:
	$(COMPOSE) build
	$(COMPOSE) up -d

restart:
	$(COMPOSE) restart

install:
	$(COMPOSE) exec backend composer install
	$(COMPOSE) exec frontend npm ci

migrate:
	$(COMPOSE) exec backend php artisan migrate

seed:
	$(COMPOSE) exec backend php artisan db:seed

fresh:
	@test "$(CONFIRM_FRESH)" = "1" || { echo "Refusing destructive reset: run as 'CONFIRM_FRESH=1 make fresh'"; exit 1; }
	$(COMPOSE) down -v
	$(COMPOSE) build
	$(COMPOSE) up -d
	sleep 10
	$(COMPOSE) exec backend php artisan migrate --force

logs:
	$(COMPOSE) logs -f

shell:
	$(COMPOSE) exec backend sh

tinker:
	$(COMPOSE) exec backend php artisan tinker

test:
	$(COMPOSE) exec backend php artisan test
	$(COMPOSE) exec frontend npm run test:unit -- --run

test-unit:
	$(COMPOSE) exec backend php artisan test --testsuite=Unit

test-coverage:
	$(COMPOSE) exec backend php artisan test --coverage --min=80

lint:
	$(COMPOSE) exec backend composer lint:check
	$(COMPOSE) exec frontend npm run lint

lint-fix:
	$(COMPOSE) exec backend composer lint
	$(COMPOSE) exec frontend npm run lint:fix

analyse:
	$(COMPOSE) exec backend composer analyse

quality: lint analyse test

setup: up install migrate seed
	@echo "Setup complete: frontend http://localhost:3000  API http://localhost/api"

setup-hooks:
	git config core.hooksPath .githooks
	@echo "Git hooks enabled (.githooks). Requires gitleaks on PATH."

prod-up:
	$(COMPOSE_PROD) config -q
	$(COMPOSE_PROD) up -d

prod-down:
	$(COMPOSE_PROD) down

prod-logs:
	$(COMPOSE_PROD) logs -f

prod-deploy:
	$(COMPOSE_PROD) config -q
	$(COMPOSE_PROD) pull
	$(COMPOSE_PROD) up -d --remove-orphans
	$(COMPOSE_PROD) exec -T backend php artisan migrate --force
	$(COMPOSE_PROD) exec -T backend php artisan config:cache
	$(COMPOSE_PROD) exec -T backend php artisan route:cache
	$(COMPOSE_PROD) restart queue-worker

prod-backup:
	./infrastructure/scripts/backup-database.sh

prod-cache-clear:
	$(COMPOSE_PROD) exec backend php artisan cache:clear
	$(COMPOSE_PROD) exec backend php artisan config:clear
	$(COMPOSE_PROD) exec backend php artisan route:clear
