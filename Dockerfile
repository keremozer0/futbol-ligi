# ---- Stage 1: composer bağımlılıkları + frontend asset'lerini derle ----
FROM php:8.5-fpm AS build

WORKDIR /var/www/html

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libsqlite3-dev \
    sqlite3 \
    ca-certificates \
    curl \
    gnupg \
    && curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y nodejs \
    && docker-php-ext-install pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

COPY . .

RUN composer install --optimize-autoloader --no-interaction
RUN npm install && npm run build

# ---- Stage 2: uygulama (php-fpm) ----
FROM php:8.5-fpm AS app

WORKDIR /var/www/html

# MySQL için pdo_mysql gerekli (PHP kaynağında gömülü, ek apt paketi gerekmez)
RUN docker-php-ext-install pdo_mysql

# Derlenmiş uygulamayı (vendor + public/build dahil) build stage'inden al
COPY --from=build /var/www/html /var/www/html

# Konteyner açılışında MySQL'i bekleyip migrate/seed eden entrypoint
COPY docker/app-entrypoint.sh /usr/local/bin/app-entrypoint.sh

RUN chmod +x /usr/local/bin/app-entrypoint.sh \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && php artisan key:generate --force

# php-fpm 9000'i tüm arayüzlerde dinler; nginx konteyneri app:9000 ile erişir
EXPOSE 9000

# Migrate/seed artık build sırasında değil, MySQL hazır olunca runtime'da çalışır
ENTRYPOINT ["app-entrypoint.sh"]
CMD ["php-fpm"]

# ---- Stage 3: web sunucusu (nginx) ----
FROM nginx:alpine AS web

WORKDIR /var/www/html

# Static asset'ler (public/build, index.php, favicon...) nginx tarafından servis edilir
COPY --from=build /var/www/html/public /var/www/html/public

COPY docker/nginx.conf /etc/nginx/conf.d/default.conf

EXPOSE 80
