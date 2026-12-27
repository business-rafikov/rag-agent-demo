# Development only: creates the synthetic dataset. Not part of the running app.
FROM php:8.5.14-cli

# Optional build inputs for networks with a proxy that has its own certificate.
RUN --mount=type=secret,id=proxy_ca,required=false set -eux; \
    apt_opts=""; \
    if [ -s /run/secrets/proxy_ca ]; then \
        cat /run/secrets/proxy_ca >> /etc/ssl/certs/ca-certificates.crt; \
        sed -i 's#http://#https://#' /etc/apt/sources.list.d/debian.sources; \
    fi; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        chromium fonts-noto-core fonts-noto-cjk \
        libfreetype-dev libicu-dev libjpeg62-turbo-dev libpng-dev libzip-dev unzip; \
    docker-php-ext-configure gd --with-jpeg --with-freetype; \
    docker-php-ext-install -j"$(nproc)" gd intl pdo_mysql zip; \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.11.4 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1 HOME=/tmp
WORKDIR /project
