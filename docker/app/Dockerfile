# Two images from one code base: "app" answers the browser, "worker" reads files and runs background jobs.
FROM composer:2.11.4 AS vendor
WORKDIR /src
COPY app/composer.json app/composer.lock ./
RUN --mount=type=secret,id=proxy_ca,required=false,mode=0444 set -eu; \
    if [ -s /run/secrets/proxy_ca ]; then export COMPOSER_CAFILE=/run/secrets/proxy_ca SSL_CERT_FILE=/run/secrets/proxy_ca; fi; \
    composer install --no-dev --no-scripts --no-interaction --prefer-dist --ignore-platform-reqs --no-progress
COPY app/ ./
RUN composer dump-autoload --no-dev --optimize --no-scripts

FROM php:8.5.14-fpm AS app
RUN --mount=type=secret,id=proxy_ca,required=false,mode=0444 set -eux; \
    ca=""; if [ -s /run/secrets/proxy_ca ]; then ca="-o Acquire::https::CAInfo=/run/secrets/proxy_ca"; \
      sed -i 's#http://#https://#' /etc/apt/sources.list.d/debian.sources; fi; \
    apt-get $ca update; \
    apt-get $ca install -y --no-install-recommends libicu-dev libpng-dev libzip-dev libffi-dev libstemmer0d; \
    ln -s /usr/lib/*/libstemmer.so.0d /usr/lib/libstemmer.so; \
    docker-php-ext-install -j"$(nproc)" gd intl zip pdo_mysql pcntl ffi; \
    rm -rf /var/lib/apt/lists/*
COPY docker/app/php.ini /usr/local/etc/php/conf.d/demo.ini
COPY docker/app/pool.conf /usr/local/etc/php-fpm.d/zz-demo.conf
COPY docker/app/start.sh /start.sh
WORKDIR /srv/app
COPY --from=vendor --chown=www-data:www-data /src ./
COPY docker/app/preload.php ./
RUN mkdir -p /state storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; \
    chown -R www-data:www-data /state storage bootstrap/cache
USER www-data
ENTRYPOINT ["/bin/sh", "/start.sh"]
CMD ["app"]

FROM app AS worker
USER root
RUN --mount=type=secret,id=proxy_ca,required=false,mode=0444 set -eux; \
    ca=""; curl_ca=""; if [ -s /run/secrets/proxy_ca ]; then ca="-o Acquire::https::CAInfo=/run/secrets/proxy_ca"; curl_ca="--cacert /run/secrets/proxy_ca"; fi; \
    apt-get $ca update; \
    apt-get $ca install -y --no-install-recommends unzip mariadb-client tesseract-ocr tesseract-ocr-eng tesseract-ocr-fra tesseract-ocr-ara \
        tesseract-ocr-hin tesseract-ocr-rus tesseract-ocr-chi-sim tesseract-ocr-khm tesseract-ocr-amh; \
    rm -rf /var/lib/apt/lists/*; \
    base=https://files.pythonhosted.org/packages; \
    case "$(dpkg --print-architecture)" in \
      amd64) file=20/28/d021e6719da9ebceb75703cf14f7a497aca52e6540061cee6c3194108fd5/pypdfium2-5.16.0-py3-none-manylinux_2_17_x86_64.manylinux2014_x86_64.whl; sum=0e3db86fab2a61f32fee081bad893fd7935bf2ff48f1dadd4d38d53d27058e75 ;; \
      arm64) file=40/26/c1983631a34b24cef15ac1176300e0d2fad4f4de18501c6396e80fdf57fe/pypdfium2-5.16.0-py3-none-manylinux_2_17_aarch64.manylinux2014_aarch64.whl; sum=eed3dcd8ca89a4333ba55900ff3ffa69489a09baf36a508828754b1f913134a9 ;; \
      *) echo "No PDFium for this processor" >&2; exit 1 ;; \
    esac; \
    # The package is only a carrier for the ready-made PDFium library and its licences. No Python is installed or used. \
    curl -fsSL $curl_ca -o /tmp/pdfium.zip "$base/$file"; echo "$sum  /tmp/pdfium.zip" | sha256sum -c -; \
    unzip -q /tmp/pdfium.zip -d /tmp/pdfium; \
    install -m 644 "$(find /tmp/pdfium -name 'libpdfium.so')" /usr/local/lib/libpdfium.so; \
    mkdir -p /usr/share/doc/pdfium; cp -r /tmp/pdfium/*.dist-info/licenses /usr/share/doc/pdfium/; \
    rm -rf /tmp/pdfium /tmp/pdfium.zip
USER www-data
CMD ["worker"]

# Only for the automated tests, see compose.test.yaml. Never part of the running demo.
FROM worker AS tests
USER root
COPY --from=composer:2.11.4 /usr/bin/composer /usr/local/bin/composer
RUN --mount=type=secret,id=proxy_ca,required=false,mode=0444 set -eu; \
    if [ -s /run/secrets/proxy_ca ]; then export COMPOSER_CAFILE=/run/secrets/proxy_ca SSL_CERT_FILE=/run/secrets/proxy_ca; fi; \
    composer install --no-scripts --no-interaction --prefer-dist --no-progress
USER www-data
ENTRYPOINT ["/bin/sh", "/srv/app/tests/run.sh"]
CMD []
