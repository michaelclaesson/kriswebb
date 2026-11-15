# syntax=docker/dockerfile:1
# Pinned versions: update deliberately, never use floating tags.

FROM composer:2.9.8 AS composer-bin

# ---------- Theme assets (Vite) ----------
FROM node:26.13.1-alpine AS theme-build
WORKDIR /theme
COPY web/app/themes/kriswebb/package.json web/app/themes/kriswebb/package-lock.json ./
RUN npm ci
COPY web/app/themes/kriswebb/ ./
RUN npm run build

# ---------- PHP base ----------
FROM php:8.5.12-fpm-alpine3.24 AS php-base
RUN apk add --no-cache freetype icu-libs libjpeg-turbo libpng libwebp libzip mariadb-client su-exec \
 && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS freetype-dev icu-dev libjpeg-turbo-dev libpng-dev libwebp-dev libzip-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" exif gd intl mysqli zip \
 && apk del .build-deps
COPY docker/php/common.ini $PHP_INI_DIR/conf.d/10-kriswebb.ini
COPY docker/php/setup.sh /usr/local/bin/setup
RUN chmod +x /usr/local/bin/setup && ln -s /var/www/html/vendor/bin/wp /usr/local/bin/wp
WORKDIR /var/www/html

# ---------- Development: code is bind-mounted, opcache revalidates on every request ----------
FROM php-base AS dev
COPY --from=composer-bin /usr/bin/composer /usr/bin/composer
ENV COMPOSER_HOME=/tmp/composer
COPY docker/php/dev.ini $PHP_INI_DIR/conf.d/20-dev.ini

# ---------- Production: dependencies and built assets are baked into the image ----------
FROM php-base AS vendor
COPY --from=composer-bin /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader

FROM php-base AS prod
COPY docker/php/prod.ini $PHP_INI_DIR/conf.d/20-prod.ini
COPY --from=vendor /var/www/html/vendor ./vendor
COPY --from=vendor /var/www/html/web ./web
COPY composer.json composer.lock wp-cli.yml ./
COPY config ./config
COPY web/index.php web/wp-config.php ./web/
COPY web/app/themes ./web/app/themes
COPY --from=theme-build /theme/dist ./web/app/themes/kriswebb/dist
# Swedish core translation is baked into the image (matches the locked WordPress version),
# so production never downloads anything at runtime.
RUN WP_VERSION="$(php -r '$l = json_decode(file_get_contents("composer.lock"), true); foreach ($l["packages"] as $p) { if ($p["name"] === "roots/wordpress") { echo ltrim($p["version"], "v"); } }')" \
 && mkdir -p web/app/languages \
 && curl -fsSL "https://downloads.wordpress.org/translation/core/${WP_VERSION}/sv_SE.zip" -o /tmp/sv_SE.zip \
 && unzip -q /tmp/sv_SE.zip -d web/app/languages && rm /tmp/sv_SE.zip
RUN mkdir -p web/app/uploads && chown -R www-data:www-data web/app/uploads

# ---------- nginx ----------
FROM nginx:1.30.6-alpine AS nginx
RUN (getent group www-data || addgroup -g 82 -S www-data) >/dev/null \
 && (getent passwd www-data || adduser -u 82 -D -S -G www-data www-data) >/dev/null \
 && rm -f /etc/nginx/conf.d/default.conf
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/nginx/site.conf.template /etc/nginx/templates/site.conf.template
COPY docker/nginx/security-headers.conf /etc/nginx/snippets/security-headers.conf
ENV NGINX_ENVSUBST_FILTER=^APP_

FROM nginx AS nginx-prod
# Static files are served by nginx directly; uploads come from a shared volume.
COPY --from=prod /var/www/html/web /var/www/html/web
