#!/bin/sh
set -eu

php /lab/stage-document-root.php /var/www/html /var/www/public /lab/public-php-routes.txt
cp /lab/wordpress-apache.conf /etc/apache2/sites-available/000-default.conf
a2enmod rewrite >/dev/null

exec docker-entrypoint.sh apache2-foreground
