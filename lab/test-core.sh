#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
. ./lab/docker.sh

fixtures=$PWD/.lab-tests
mkdir -p "$fixtures"

checkout() {
    if [ ! -d "$3/.git" ]; then
        git -c advice.detachedHead=false clone --depth 1 --branch "$2" "$1" "$3"
    fi
    test "$(git -C "$3" rev-parse HEAD)" = "$4"
    test -z "$(git -C "$3" status --porcelain)"
}

checkout https://github.com/WordPress/wordpress-develop.git 7.2.0 "$fixtures/wordpress-develop" 790d8bafc313b3d151e7bb8f0e87749a56c2038e

wordpress_image=${WP_TEST_IMAGE:-$(wp_lab_compose images -q wordpress)}
mysql_image=$(wp_lab_compose images -q mysql)
test -n "$wordpress_image"
test -n "$mysql_image"

(
    if [ "$wp_lab_host" = Darwin ]; then
        # Descriptor 9 stays open in this shell until setup completes.
        python3 -c 'import fcntl; fcntl.flock(9, fcntl.LOCK_EX)'
    else
        flock 9
    fi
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
    wp_lab_docker stop -t 5 "$run-db" >/dev/null 2>&1 || :
    wp_lab_docker network rm "$run" >/dev/null 2>&1 || :
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

wp_lab_docker run -d --rm --name "$run-db" --network "$run" --network-alias mysql-test \
    --cpus 2 --tmpfs /var/lib/mysql \
    -e MYSQL_ROOT_PASSWORD=disposable-root-fixture -e MYSQL_DATABASE=wordpress_test \
    -e MYSQL_USER=wordpress_test -e MYSQL_PASSWORD=disposable-test-fixture "$mysql_image" >/dev/null

ready=false
for attempt in $(seq 1 60); do
    if wp_lab_docker exec -e MYSQL_PWD=disposable-test-fixture "$run-db" \
        mysql --protocol=TCP -h 127.0.0.1 -u wordpress_test wordpress_test -e 'SELECT 1' >/dev/null 2>&1; then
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
    --add-host example.com:172.66.147.243 --add-host example.org:104.20.26.136 \
    --tmpfs /tmp:exec,size=1g --entrypoint /bin/sh \
    -v "$fixtures:/fixtures:ro" -v "$PWD/wordpress:/candidate:ro" \
    -v "$PWD/lab/core-tests/chapter04-test-source-paths.php:/test-source-paths.php:ro" \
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
        cp /test-config.php /tmp/suite/wp-tests-config.php
        ln -s /fixtures/vendor /tmp/suite/vendor
        cd /tmp/suite
        php /test-source-paths.php
        exec php -d memory_limit=512M ./vendor/bin/phpunit --do-not-cache-result "$@"
    ' sh "$@"
