.PHONY: dev down logs wp shell prod prod-down prod-env

dev:            ## Start the development stack
	docker compose up --build

down:           ## Stop the development stack
	docker compose down

logs:
	docker compose logs -f

wp:             ## Run WP-CLI: make wp ARGS="plugin list"
	docker compose exec -u www-data php wp $(ARGS)

shell:
	docker compose exec -u www-data php sh

prod:           ## Build and start the production stack
	docker compose -f compose.prod.yaml up -d --build

prod-down:
	docker compose -f compose.prod.yaml down

prod-env:       ## Create .env with random secrets (refuses to overwrite)
	@test ! -e .env || (echo ".env already exists" && exit 1)
	@cp .env.example .env
	@for k in AUTH_KEY SECURE_AUTH_KEY LOGGED_IN_KEY NONCE_KEY AUTH_SALT SECURE_AUTH_SALT LOGGED_IN_SALT NONCE_SALT; do \
		sed -i.bak "s|^$$k=.*|$$k=$$(openssl rand -base64 48 | tr -d '\n/+=')|" .env; done
	@sed -i.bak "s|^DB_PASSWORD=.*|DB_PASSWORD=$$(openssl rand -hex 16)|; s|^WP_ADMIN_PASSWORD=.*|WP_ADMIN_PASSWORD=$$(openssl rand -hex 12)|" .env
	@rm -f .env.bak
	@echo "Created .env. Edit WP_HOME and WP_ADMIN_EMAIL before 'make prod'."
