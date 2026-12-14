FROM php:8.4-fpm-alpine

# fcgi: lets the healthcheck talk to php-fpm's /ping endpoint directly.
RUN apk add --no-cache fcgi git unzip \
    && git config --system --add safe.directory /var/www/html

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
# gd: store images (logo, banner) are checked and, from chunk 11, resized.
RUN install-php-extensions pdo_mysql intl zip bcmath pcntl opcache gd

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY www.conf /usr/local/etc/php-fpm.d/zz-www.conf
COPY entrypoint.sh /usr/local/bin/entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint && chmod +x /usr/local/bin/entrypoint

WORKDIR /var/www/html

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]
