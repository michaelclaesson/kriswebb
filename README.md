# Kriswebb

A crisis information website for an organisation such as a municipality: the place residents go when something has happened and the ordinary website may be slow or down.

It is WordPress (Bedrock, managed with Composer) with a custom theme, packaged with Docker so that a complete site is installed with one command.

## What it solves

- **Stays up under load.** Visitors are served from an nginx page cache and never reach PHP or the database. If PHP or the database goes down, the last good page is still served.
- **Easy to update under pressure.** Editors change the site on the page itself: turn a module on or off, move it, edit its texts. Every change is published when it is saved and can be rolled back with WordPress revisions.
- **Accessible.** WCAG is a requirement, not an afterthought: native HTML controls, nothing that only works with hover, four display modes (light, dark, and high contrast of each) with text contrast guaranteed whatever brand colors are chosen.
- **Predictable to run.** Every version is pinned (WordPress, plugins, PHP, nginx, MariaDB, Node). Nothing is downloaded or updated at runtime in production.

## What you get

- **Pages built from modules:** hero, banner (notice, warning, all clear), news list, columns with cards, image, accordion and rich text. A new module is a folder with a JSON file and a template.
- **Front-end editor** for logged-in editors: add, edit, move, hide, duplicate and remove modules; create pages and news posts; manage news categories; publish, unpublish and trash.
- **News** as ordinary WordPress posts under `/nyhet/`, with categories, an archive page and breadcrumbs.
- **Brand colors** chosen in the Customizer. Link, button, hover and surface colors are derived from them so that text reaches WCAG AA (AAA in high contrast).
- **Display settings** for visitors (color scheme and contrast), stored in the browser so cached pages stay identical for everyone.
- **Security headers** on every response and a Content-Security-Policy without inline scripts for visitors.
- **Swedish translation** of everything editors and visitors see. Code and source strings are in English.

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

Changes to `docker/nginx/` need a rebuild of the nginx container: `docker compose up -d --build --no-deps nginx`.

## Production

```bash
make prod-env   # creates .env with random secrets; edit WP_HOME and WP_ADMIN_EMAIL
make prod       # docker compose -f compose.prod.yaml up -d --build
```

- Code, dependencies and built theme assets are baked into the image. Deploy = rebuild and `up -d`.
- TLS is terminated outside this stack. Point your proxy/load balancer at `WEB_PORT` and send `X-Forwarded-Proto`. HSTS is only sent for requests that arrived over HTTPS.
- Volumes: `db-data`, `uploads`, `fastcgi-cache`. Back up `db-data` and `uploads`.
- `setup` runs on every `up` and is idempotent (installs WordPress on first run, activates theme/plugin, enables cache purging).

## Code quality

```bash
composer lint                                  # Pint (formatting, PER) and phpcs (WordPress security and i18n checks)
composer lint:fix                              # let Pint reformat
docker compose exec node npm run lint          # eslint for the theme's JavaScript
docker compose exec node npm run lint:fix
```

Both must pass before a commit. There is no CI yet, and no automated tests beyond a placeholder (`composer test`).

## Updating dependencies

Everything is locked. Change a version deliberately (`composer require vendor/pkg:x.y.z`, `npm install --save-exact pkg@x.y.z` in the theme), or bump the image tags in `Dockerfile` and the compose files, then rebuild.

## Documentation

| Document | Contents |
|----------|----------|
| [`docs/DEVELOPMENT.md`](docs/DEVELOPMENT.md) | How the solution is built and how to extend it: repository layout, modules, fields, the editor, caching, security, code style. Start here. |
| [`docs/ARKITEKTUR.md`](docs/ARKITEKTUR.md) | The principles and decisions behind the design (Swedish). |
| [`docs/CSS-VARIABLER.md`](docs/CSS-VARIABLER.md) | CSS variables each module exposes for adjusting its look (Swedish). |
| [`docs/GRANSKNING.md`](docs/GRANSKNING.md) | Code review of 2026-11-15: findings, how each was fixed, what is still open (Swedish). |
| [`docs/NASTA-STEG.md`](docs/NASTA-STEG.md) | Status and planned next steps (Swedish). |
| [`docs/MODULER-NYHETER-OCH-KOLUMNER.md`](docs/MODULER-NYHETER-OCH-KOLUMNER.md) | Planning notes for the news and columns modules (Swedish). |
