# Le service : nginx + php-fpm + Symfony.

# Les dépendances, sans scripts ni autoloader : `src/` n'est pas encore là.
# ext-intl manque à l'image composer ; elle est bien dans l'image finale.
FROM composer:2 AS deps
WORKDIR /srv
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction \
      --ignore-platform-req=ext-intl

FROM php:8.4.28-fpm-alpine
RUN apk add --no-cache nginx icu-libs \
 && apk add --no-cache --virtual .construction icu-dev \
 && docker-php-ext-install intl opcache \
 && apk del .construction
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/fpm.conf /usr/local/etc/php-fpm.d/zzz-418.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/418.ini
COPY --from=deps /usr/bin/composer /usr/local/bin/composer

WORKDIR /srv
COPY --from=deps /srv/vendor/ vendor/
COPY composer.json composer.lock symfony.lock .env ./
COPY bin/ bin/
COPY config/ config/
COPY migrations/ migrations/
COPY public/ public/
COPY src/ src/
COPY templates/ templates/
COPY data/ data/
COPY docker/demarrer.sh docker/
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
 && php bin/console assets:install public --no-interaction \
 && mkdir -p var/cache var/donnees/medias \
 && chown -R www-data:www-data var

# Pas de root : nginx écoute sur 8418 et écrit dans /tmp. Le cache est
# préchauffé par www-data, hors du volume (monté sur var/donnees) : chaque
# image apporte son propre cache.
USER www-data
RUN php bin/console cache:warmup
EXPOSE 8418

# `/sante` passe par nginx ET php-fpm, interroge la base et relit le
# catalogue : si l'un tombe, le conteneur est déclaré malade. 30 s pour
# laisser les migrations tourner au démarrage.
HEALTHCHECK --interval=30s --timeout=3s --start-period=30s --retries=3 \
  CMD wget -qO /dev/null http://127.0.0.1:8418/sante || exit 1

# `sh` explicite : le bit exécutable ne survit pas à un dépôt cloné sous Windows.
CMD ["sh", "/srv/docker/demarrer.sh"]
