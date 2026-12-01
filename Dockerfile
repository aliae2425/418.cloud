# --- 1. La doc : le README de l'extension, rendu en HTML une fois pour toutes.
# Seul cet étage a besoin de Composer et d'une bibliothèque Markdown ; l'image
# finale n'embarque que le HTML produit.
FROM composer:2 AS docs
WORKDIR /build
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress
COPY outils/docs.php outils/
# La doc de ce qui est LIVRÉ : la branche main de l'extension. ADD d'une URL
# est revérifié à chaque build, donc « Pull and redeploy » suffit à la
# rafraîchir.
ARG DOCS_REF=main
ADD https://raw.githubusercontent.com/aliae2425/418.extension/${DOCS_REF}/README.md README-extension.md
RUN mkdir contenu && DOCS_REF=${DOCS_REF} php outils/docs.php README-extension.md contenu/docs.html

# --- 2. Le service : nginx + php-fpm.
FROM php:8.4-fpm-alpine
RUN apk add --no-cache nginx
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/fpm.conf /usr/local/etc/php-fpm.d/zzz-418.conf

WORKDIR /srv
COPY public/ public/
COPY src/ src/
COPY gabarits/ gabarits/
COPY contenu/news/ contenu/news/
COPY data/catalogue.json data/
COPY --from=docs /build/contenu/docs.html contenu/

# Pas de root : nginx écoute sur 8418 et écrit dans /tmp.
USER www-data
EXPOSE 8418

# `/api/sante` passe par nginx ET php-fpm, et relit le catalogue : si l'un
# des trois tombe, le conteneur est déclaré malade.
HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
  CMD wget -qO /dev/null http://127.0.0.1:8418/api/sante || exit 1

# ponytail: deux processus sans superviseur ; si php-fpm meurt, nginx reste
# et le healthcheck passe au rouge. Un superviseur (s6, supervisord) le jour
# où il faudra redémarrer php-fpm sans redémarrer le conteneur.
CMD ["sh", "-c", "php-fpm -D && exec nginx -e /dev/stderr -g 'daemon off;'"]
