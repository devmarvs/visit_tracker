FROM dunglas/frankenphp:1.14.1-php8.6

RUN install-php-extensions pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /app
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/php.ini /usr/local/etc/php/conf.d/tracker.ini
COPY src ./src
COPY public ./public
COPY tests ./tests
