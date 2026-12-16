FROM php:8.3-cli
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libonig-dev libzip-dev \
    && docker-php-ext-install pdo_pgsql mbstring zip \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
COPY server/ server/
COPY database/seed.php database/seed.php
RUN mkdir -p server/storage/data server/storage/documentos/contratos \
    server/storage/documentos/comprobantes server/storage/documentos/actas \
    && chown -R www-data:www-data server/storage
USER www-data
CMD ["php", "database/seed.php"]
