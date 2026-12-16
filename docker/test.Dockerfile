FROM php:8.3-cli
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libonig-dev libzip-dev \
    && docker-php-ext-install pdo_pgsql mbstring zip \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /app
COPY server/ server/
COPY tests/ tests/
CMD ["php", "tests/regression.php"]
