#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
. ./lab/docker.sh

fixtures=$PWD/.lab-tests
mkdir -p "$fixtures"

fixture=${WP_TEST_FIXTURE:-default}
case "$fixture" in
    default|cache|mariadb|legacy-charset|subdomains|debug-log|unlimited-memory) ;;
    *) printf 'Unknown WordPress test fixture: %s\n' "$fixture" >&2; exit 2 ;;
esac

case "$fixture" in
    mariadb|legacy-charset)
        db_image=mariadb:11.4@sha256:221c31c85c2243416cd7067326bc803694243bcf1d1edd3e655bee3e3124a476
        db_client=mariadb
        ;;
    *)
        db_image=$(wp_lab_compose images -q mysql)
        db_client=mysql
        ;;
esac
test -n "$db_image"

checkout() {
    if [ ! -d "$3/.git" ]; then
        if [ -e "$3" ]; then
            printf 'The fixture checkout path already exists: %s\n' "$3" >&2
            return 1
        fi
        (
            staging=$(mktemp -d "$fixtures/upstream.XXXXXXXX")
            trap 'if [ -d "$staging/checkout" ]; then rm -r "$staging/checkout"; fi; rmdir "$staging"' EXIT
            git -c advice.detachedHead=false clone --depth 1 --branch "$2" "$1" "$staging/checkout"
            test "$(git -C "$staging/checkout" rev-parse HEAD)" = "$4"
            mv "$staging/checkout" "$3"
        )
    fi
    test "$(git -C "$3" rev-parse HEAD)" = "$4"
    test -z "$(git -C "$3" status --porcelain)"
}

wordpress_image=${WP_TEST_IMAGE:-$(wp_lab_docker build --quiet --target test-runtime ./lab)}
test -n "$wordpress_image"

(
    if [ "$wp_lab_host" = Darwin ]; then
        # Descriptor 9 stays open in this shell until setup completes.
        python3 -c 'import fcntl; fcntl.flock(9, fcntl.LOCK_EX)'
    else
        flock 9
    fi
    checkout https://github.com/WordPress/wordpress-develop.git 7.2.0 "$fixtures/wordpress-develop" 790d8bafc313b3d151e7bb8f0e87749a56c2038e
    if [ ! -f "$fixtures/composer-2.11.4.phar" ]; then
        curl -fsSL https://getcomposer.org/download/2.11.4/composer.phar -o "$fixtures/composer-2.11.4.phar.part"
        mv "$fixtures/composer-2.11.4.phar.part" "$fixtures/composer-2.11.4.phar"
    fi
    composer_checksum=564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de
    if [ "$wp_lab_host" = Darwin ]; then
        printf '%s  %s\n' "$composer_checksum" "$fixtures/composer-2.11.4.phar" | shasum -a 256 --check --status
    else
        printf '%s  %s\n' "$composer_checksum" "$fixtures/composer-2.11.4.phar" | sha256sum --check --status
    fi

    if [ ! -f "$fixtures/vendor/autoload.php" ] || ! cmp -s lab/core-tests/composer.lock "$fixtures/dependencies.lock"; then
        wp_lab_docker run --rm --user "$(id -u):$(id -g)" --entrypoint php \
            -e COMPOSER_HOME=/fixtures/composer-home -e COMPOSER_VENDOR_DIR=/fixtures/vendor \
            -v "$fixtures:/fixtures" -v "$PWD/lab/core-tests:/manifest:ro" -w /manifest \
            "$wordpress_image" /fixtures/composer-2.11.4.phar install --no-interaction --no-plugins --no-scripts
        cp lab/core-tests/composer.lock "$fixtures/dependencies.lock"
    fi
) 9>"$fixtures/dependencies.flock"

run=wpcms-core-test-$(openssl rand -hex 6)
wp_lab_docker network create --internal "$run" >/dev/null
cleanup() {
    if [ "$fixture" = cache ]; then
        wp_lab_docker stop -t 5 "$run-cache" >/dev/null 2>&1 || :
    fi
    wp_lab_docker stop -t 5 "$run-db" >/dev/null 2>&1 || :
    wp_lab_docker network rm "$run" >/dev/null 2>&1 || :
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

wp_lab_docker run -d --rm --name "$run-db" --network "$run" --network-alias mysql-test \
    --cpus 2 --tmpfs /var/lib/mysql \
    -e MYSQL_ROOT_PASSWORD=disposable-root-fixture -e MYSQL_DATABASE=wordpress_test \
    -e MYSQL_USER=wordpress_test -e MYSQL_PASSWORD=disposable-test-fixture "$db_image" >/dev/null

if [ "$fixture" = cache ]; then
    cache_image=memcached:1.6-alpine@sha256:9924dbe5afe16c70bec5e61ff080891a2d7717c4b8ff0326982d0c3639dfd673
    wp_lab_docker run -d --rm --name "$run-cache" --network "$run" --network-alias memcached \
        "$cache_image" -m 16 -U 0 >/dev/null
fi

ready=false
for attempt in $(seq 1 60); do
    if wp_lab_docker exec -e MYSQL_PWD=disposable-test-fixture "$run-db" \
        "$db_client" --protocol=TCP -h 127.0.0.1 -u wordpress_test wordpress_test -e 'SELECT 1' >/dev/null 2>&1; then
        ready=true
        break
    fi
    sleep 1
done
if [ "$ready" != true ]; then
    wp_lab_docker logs --tail 20 "$run-db" >&2
    exit 1
fi

# The URL validation tests need example.com to resolve without giving the suite Internet access.
wp_lab_docker run --rm --network "$run" --user "$(id -u):$(id -g)" --cpus 2 \
    -e WP_TEST_FIXTURE="$fixture" -e XDG_CACHE_HOME=/tmp/nupress-test-cache -e XDEBUG_MODE=coverage \
    --add-host example.com:172.66.147.243 --add-host example.org:104.20.26.136 \
    --tmpfs /tmp:exec,size=1g --entrypoint /bin/sh \
    -v "$fixtures:/fixtures:ro" -v "$PWD/wordpress:/candidate:ro" \
    -v "$PWD/lab/core-tests/chapter04-test-source-paths.php:/test-source-paths.php:ro" \
    -v "$PWD/lab/core-tests/configure-fixture.php:/configure-fixture.php:ro" \
    -v "$PWD/lab/core-tests/tests:/nupress-tests:ro" \
    -v "$PWD/lab/wp-tests-config.php:/test-config.php:ro" "$wordpress_image" -ec '
        mkdir -p /tmp/suite/build /tmp/suite/src/wp-includes
        cp -a /candidate/. /tmp/suite/build/
        cd /fixtures/wordpress-develop
        cp -a tests /tmp/suite/
        cp -a /nupress-tests /tmp/suite/tests/phpunit/tests/nupress
        cp phpunit.xml.dist SECURITY.md package.json package-lock.json composer.json /tmp/suite/
        cp src/wp-includes/version.php /tmp/suite/src/wp-includes/
        # The upstream Atom parser test requires the class through its source-tree path.
        ln -s /tmp/suite/build/wp-includes/atomlib.php /tmp/suite/src/wp-includes/atomlib.php
        if [ "$WP_TEST_FIXTURE" = cache ]; then
            # Fail fixture setup if the real service cannot report statistics.
            php -r '\''$cache = new Memcached(); $cache->addServer("memcached", 11211);
                if (!isset($cache->getStats()["memcached:11211"]["cmd_get"])) {
                    fwrite(STDERR, "Memcached fixture is unavailable.\n"); exit(1);
                }'\''
            cp tests/phpunit/includes/object-cache.php /tmp/suite/build/wp-content/object-cache.php
        fi
        cp /test-config.php /tmp/suite/wp-tests-config.php
        ln -s /fixtures/vendor /tmp/suite/vendor
        cd /tmp/suite
        php /test-source-paths.php
        php /configure-fixture.php
        memory_limit=512M
        if [ "$WP_TEST_FIXTURE" = unlimited-memory ]; then
            memory_limit=-1
        fi
        exec php -d "memory_limit=$memory_limit" ./vendor/bin/phpunit --do-not-cache-result "$@"
    ' sh "$@"
