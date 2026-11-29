FROM php:8.4-fpm-alpine

RUN --mount=type=cache,target=/var/cache/apk \
    apk --cache-dir /var/cache/apk add libpq oniguruma \
    && apk --cache-dir /var/cache/apk add \
        --virtual .build-deps \
        $PHPIZE_DEPS libpq-dev oniguruma-dev \
    && docker-php-ext-install -j4 pdo_pgsql mbstring \
    && apk --cache-dir /var/cache/apk del .build-deps

COPY --chown=www-data:www-data public/uploads/ /uploads/
RUN mkdir -p /php_sessions /uploads/games && chown -R www-data:www-data /php_sessions /uploads

COPY ./src/php.ini /usr/local/etc/php/conf.d/app.ini
COPY --chown=www-data:www-data ./src /app
WORKDIR /app

USER www-data

EXPOSE 9000
CMD ["sh", "entrypoint.sh"]
