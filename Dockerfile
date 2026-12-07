# Le service : nginx + php-fpm.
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
