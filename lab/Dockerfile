FROM wordpress:7.2.0-php8.4-apache@sha256:02455f508d81449410453411396cdaadf630c5f950c062af4bd195e8301a22e4

COPY composer.json composer.lock /opt/nupress-runtime/
RUN set -eu; \
    curl -fsSL --retry 3 https://getcomposer.org/download/2.11.4/composer.phar -o /tmp/nupress-composer.phar; \
    printf '%s  %s\n' 564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de /tmp/nupress-composer.phar | sha256sum --check --status; \
    COMPOSER_ALLOW_SUPERUSER=1 php /tmp/nupress-composer.phar --no-cache install \
        --working-dir=/opt/nupress-runtime --no-dev --prefer-dist --no-interaction --no-plugins --no-scripts; \
    rm /tmp/nupress-composer.phar; \
    ln -s /lab/src /opt/nupress-runtime/src
