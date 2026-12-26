# Public demo of Au Grin: fictional data in SQLite, built into the image. Not meant for a real restaurant.
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources resources
RUN npm run build

FROM php:8.4-apache-bookworm
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions exif gd intl opcache zip \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2enmod rewrite headers deflate
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist
COPY . .
COPY --from=assets /app/public/build public/build

# The QR codes of the tables contain this address.
ARG APP_URL=https://au-grin.onrender.com
ENV APP_URL=$APP_URL \
    APP_NAME="Au Grin" \
    APP_ENV=production \
    APP_DEBUG=false \
    APP_DEMO=true \
    TRUSTED_PROXIES=* \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/var/www/html/database/demo.sqlite \
    SESSION_DRIVER=file \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=file \
    QUEUE_CONNECTION=sync \
    MAIL_MAILER=log \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=warning

RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --no-interaction \
    && touch database/demo.sqlite \
    && php artisan migrate --seed --force \
    && php artisan storage:link

# Prepared here, because the free plan starts with a tenth of a processor.
# docker/start.sh replaces the placeholder.
RUN APP_KEY=AU_GRIN_KEY php artisan config:cache \
    && php artisan route:cache \
    && php artisan view:cache \
    && chown -R www-data:www-data storage bootstrap/cache database

EXPOSE 80
CMD ["sh", "docker/start.sh"]
