#!/bin/sh
# Démarrage du conteneur : migrations, puis php-fpm et nginx.
# Une erreur arrête tout : mieux vaut un conteneur mort qu'une base à moitié
# migrée servie en silence.
set -e
cd /srv
mkdir -p var/donnees/medias
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

# ponytail: deux processus sans superviseur ; si php-fpm meurt, nginx reste
# et le healthcheck passe au rouge. Un superviseur (s6, supervisord) le jour
# où il faudra redémarrer php-fpm sans redémarrer le conteneur.
php-fpm -D
exec nginx -e /dev/stderr -g 'daemon off;'
