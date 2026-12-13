FROM wordpress:7.2.0-php8.4-apache@sha256:02455f508d81449410453411396cdaadf630c5f950c062af4bd195e8301a22e4 AS runtime-base

COPY composer.json composer.lock /opt/nupress-runtime/
RUN set -eu; \
    curl -fsSL --retry 3 https://getcomposer.org/download/2.11.4/composer.phar -o /tmp/nupress-composer.phar; \
    printf '%s  %s\n' 564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de /tmp/nupress-composer.phar | sha256sum --check --status; \
    COMPOSER_ALLOW_SUPERUSER=1 php /tmp/nupress-composer.phar --no-cache install \
        --working-dir=/opt/nupress-runtime --no-dev --prefer-dist --no-interaction --no-plugins --no-scripts; \
    rm /tmp/nupress-composer.phar; \
    ln -s /lab/src /opt/nupress-runtime/src

FROM runtime-base AS test-extension-build

RUN apt-get update \
    && apt-get install -y --no-install-recommends $PHPIZE_DEPS libxslt1-dev libmemcached-dev zlib1g-dev \
    && docker-php-ext-install -j2 xsl \
    && curl -fsSL --retry 3 https://xdebug.org/files/xdebug-3.5.3.tgz -o /tmp/xdebug.tgz \
    && printf '%s  %s\n' f073de91bea046106abf4d6071c963ea71e58571df6ce58948ceca89d121cb2d /tmp/xdebug.tgz | sha256sum --check --status \
    && curl -fsSL --retry 3 https://pecl.php.net/get/memcached-3.4.0.tgz -o /tmp/memcached.tgz \
    && printf '%s  %s\n' c163434eb0da97c8f45c7ad41d979d381f8b81c49402b1b90b063987fb37972e /tmp/memcached.tgz | sha256sum --check --status \
    && mkdir /tmp/xdebug /tmp/memcached /test-extensions \
    && tar -xzf /tmp/xdebug.tgz --strip-components=1 -C /tmp/xdebug \
    && (cd /tmp/xdebug && phpize && ./configure --enable-xdebug && make -j2 && make install) \
    && tar -xzf /tmp/memcached.tgz --strip-components=1 -C /tmp/memcached \
    && (cd /tmp/memcached && phpize && ./configure --disable-memcached-sasl && make -j2 && make install) \
    && cd "$(php-config --extension-dir)" \
    && cp xsl.so xdebug.so memcached.so /test-extensions/

FROM runtime-base AS test-runtime

COPY --from=test-extension-build /test-extensions/ /tmp/test-extensions/
# Coverage mode keeps header capture available without overriding PHP error output.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libxslt1.1 libmemcached11 libmemcachedutil2 locales \
    && localedef -i de_DE -f UTF-8 de_DE.UTF-8 \
    && mv /tmp/test-extensions/*.so "$(php-config --extension-dir)/" \
    && docker-php-ext-enable xsl xdebug memcached \
    && printf '%s\n' 'xdebug.mode=coverage' > /usr/local/etc/php/conf.d/test-xdebug.ini \
    && rm -rf /var/lib/apt/lists/*

FROM runtime-base AS runtime
