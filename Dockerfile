# syntax=docker/dockerfile:1.7

FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-interaction \
    --no-dev \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

FROM composer:2 AS vendor-dev

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-interaction \
    --no-scripts \
    --prefer-dist

FROM node:24-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./

RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources

RUN npm run build

FROM php:8.4-fpm-alpine AS app

RUN apk add --no-cache icu-dev libpq-dev oniguruma-dev postgresql-client \
    && docker-php-ext-install -j"$(nproc)" bcmath intl opcache pcntl pdo_pgsql pgsql

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . .

COPY --from=assets /app/public/build ./public/build

# The host may have generated package discovery caches that reference dev-only
# packages such as Laravel Boost, which are not installed with --no-dev.
RUN rm -f bootstrap/cache/*.php \
    && mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rw storage bootstrap/cache

COPY docker/php/security.ini /usr/local/etc/php/conf.d/security.ini
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

EXPOSE 9000

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

# Test image: production app plus dev dependencies (PHPunit), used by the Compose
# "test" profile so the suite runs inside the stack against cmms_test.
FROM app AS test

COPY --from=vendor-dev /app/vendor ./vendor

FROM nginx:1.27-alpine AS web

COPY docker/nginx/forwarded-headers.conf /etc/nginx/forwarded-headers.conf
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY public /var/www/html/public
COPY --from=assets /app/public/build /var/www/html/public/build

EXPOSE 80

# Single-container deployment for Render: PHP-FPM + Nginx
FROM app AS render

RUN apk add --no-cache nginx supervisor \
    && rm -f /etc/nginx/http.d/default.conf

COPY docker/nginx/forwarded-headers.conf /etc/nginx/forwarded-headers.conf
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/render/supervisord.conf /etc/supervisord.conf

RUN sed -i \
    -e 's/listen 80;/listen 10000;/g' \
    -e 's/fastcgi_pass app:9000;/fastcgi_pass 127.0.0.1:9000;/g' \
    /etc/nginx/http.d/default.conf \
    && nginx -t

EXPOSE 10000

CMD ["supervisord", "-n", "-c", "/etc/supervisord.conf"]
