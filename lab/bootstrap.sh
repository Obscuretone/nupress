#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
umask 077

if [ ! -f .env ]; then
    db_password=$(openssl rand -hex 32)
    db_root_password=$(openssl rand -hex 32)
    printf 'WPCMS_DB_PASSWORD=%s\nWPCMS_DB_ROOT_PASSWORD=%s\n' "$db_password" "$db_root_password" > .env
fi

mkdir -p .lab-secrets
if [ ! -f .lab-secrets/wordpress.env ]; then
    salts=$(
        for name in AUTH_KEY SECURE_AUTH_KEY LOGGED_IN_KEY NONCE_KEY AUTH_SALT SECURE_AUTH_SALT LOGGED_IN_SALT NONCE_SALT; do
            value=$(openssl rand -hex 32) || exit 1
            printf 'WORDPRESS_%s=%s\n' "$name" "$value"
        done
    )
    printf '%s\n' "$salts" > .lab-secrets/wordpress.env
fi

if [ ! -f .lab-secrets/admin-password ]; then
    openssl rand -hex 32 > .lab-secrets/admin-password
fi

sudo -n docker-compose config --quiet
sudo -n docker-compose up -d --wait --wait-timeout 120
sudo -n docker-compose exec -T wordpress chown www-data:www-data /var/www/html/wp-content/uploads
sudo -n docker-compose exec -T wordpress php /lab/install.php < .lab-secrets/admin-password
