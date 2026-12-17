# Local development image: PHP 8.3 CLI with the extensions this app uses, Composer,
# the mysql client (Laravel loads database/schema/mysql-schema.sql with it) and ffmpeg (transcoding).
FROM php:8.3-cli-bookworm

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip default-mysql-client ffmpeg \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions pdo_mysql gd zip intl bcmath pcntl sockets exif opcache

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-mbc.ini

# Run as the same user id as the person on the host, so files the app writes
# (storage/, vendor/, public/uploads/) stay editable outside the container.
ARG UID=1000
ARG GID=1000
RUN groupadd -g ${GID} app && useradd -m -u ${UID} -g ${GID} app
USER app

WORKDIR /var/www/html
