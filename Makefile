.PHONY: setup dev test lint pint cache health prod-config prod-up prod-down prod-logs deploy

PHP ?= $(shell command -v php 2>/dev/null || echo /Applications/XAMPP/xamppfiles/bin/php)

setup:
	composer run setup

dev:
	composer run dev

test:
	./scripts/run-tests.sh

lint:
	find app config database routes tests -name "*.php" -print0 | xargs -0 -n1 $(PHP) -l >/dev/null
	@echo "PHP syntax OK."

pint:
	$(PHP) ./vendor/bin/pint --test

pint-fix:
	$(PHP) ./vendor/bin/pint

cache:
	$(PHP) artisan optimize

health:
	$(PHP) artisan app:health

prod-config:
	docker compose -f compose.prod.yaml --env-file .env.production.example config >/dev/null
	@echo "compose.prod.yaml syntax OK."

prod-up:
	docker compose -f compose.prod.yaml --env-file .env.production up -d --build

prod-down:
	docker compose -f compose.prod.yaml --env-file .env.production down

prod-logs:
	docker compose -f compose.prod.yaml --env-file .env.production logs -f

deploy:
	./scripts/deploy.sh
