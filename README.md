# Kriswebb

Crisis information site. Bedrock (WordPress with Composer) + custom theme, run with Docker.
Principles: see `docs/ARKITEKTUR.md` (Swedish draft).

## Stack (all versions pinned)

| Component | Version |
|-----------|---------|
| nginx (FastCGI page cache) | 1.30.6 (stable) |
| PHP-FPM | 8.5.12 |
| MariaDB | 12.3.3 (LTS) |
| Node (theme build) | 26.13.1 (LTS) |
| Composer | 2.9.8 |
| WordPress, plugins, WP-CLI | exact versions in `composer.json`/`composer.lock` |

Page cache purging uses the nginx-helper plugin (purge by unlinking cache files on a volume shared by nginx and PHP).

## Development

```bash
make dev        # docker compose up --build
```

Open http://localhost:8080 (admin: `admin` / `admin`, http://localhost:8080/wp/wp-admin).
Code is bind-mounted and PHP revalidates on every request. Vite rebuilds theme CSS/JS on change (reload the browser).
The page cache is bypassed in development.

Useful: `make wp ARGS="plugin list"`, `make logs`, `make shell`, `make down`.
Linux hosts: files in the bind mount must be writable by uid 82 (www-data).

## Production

```bash
make prod-env   # creates .env with random secrets; edit WP_HOME and WP_ADMIN_EMAIL
make prod       # docker compose -f compose.prod.yaml up -d --build
```

- Code, dependencies and built theme assets are baked into the image. Deploy = rebuild and `up -d`.
- TLS is terminated outside this stack. Point your proxy/load balancer at `WEB_PORT` and send `X-Forwarded-Proto`.
- Volumes: `db-data`, `uploads`, `fastcgi-cache`. Back up `db-data` and `uploads`.
- `setup` runs on every `up` and is idempotent (installs WordPress on first run, activates theme/plugin, enables cache purging).

## Updating dependencies

Everything is locked. Change a version deliberately (`composer require vendor/pkg:x.y.z`, `npm install pkg@x.y.z` in the theme), or bump the image tags in `Dockerfile` and the compose files, then rebuild.
