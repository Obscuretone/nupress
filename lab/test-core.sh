#!/bin/sh
set -eu
cd "$(dirname "$0")/.."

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
checkout https://github.com/Yoast/PHPUnit-Polyfills.git 1.1.5 "$fixtures/polyfills" 41aaac462fbd80feb8dd129e489f4bbc53fe26b0

phar=phpunit-9.6.39.phar
if [ ! -f "$fixtures/$phar" ]; then
    curl -fsSL "https://phar.phpunit.de/$phar" -o "$fixtures/$phar.part"
    mv "$fixtures/$phar.part" "$fixtures/$phar"
fi
printf '%s  %s\n' '4c744cafd21b1a1f85f2a05e764fadba001a7e0758e2369fff71748988aa2187' "$fixtures/$phar" | sha256sum --check --status

wordpress_image=$(sudo -n docker-compose images -q wordpress)
mysql_image=$(sudo -n docker-compose images -q mysql)
test -n "$wordpress_image"
test -n "$mysql_image"

run=wpcms-core-test-$(openssl rand -hex 6)
sudo -n docker network create --internal "$run" >/dev/null
cleanup() {
    sudo -n docker stop -t 5 "$run-db" >/dev/null 2>&1 || :
    sudo -n docker network rm "$run" >/dev/null 2>&1 || :
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

sudo -n docker run -d --rm --name "$run-db" --network "$run" --network-alias mysql-test \
    --cpus 2 --tmpfs /var/lib/mysql \
    -e MYSQL_ROOT_PASSWORD=disposable-root-fixture -e MYSQL_DATABASE=wordpress_test \
    -e MYSQL_USER=wordpress_test -e MYSQL_PASSWORD=disposable-test-fixture "$mysql_image" >/dev/null

ready=false
for attempt in $(seq 1 60); do
    if sudo -n docker exec -e MYSQL_PWD=disposable-test-fixture "$run-db" \
        mysql --protocol=TCP -h 127.0.0.1 -u wordpress_test wordpress_test -e 'SELECT 1' >/dev/null 2>&1; then
        ready=true
        break
    fi
    sleep 1
done
if [ "$ready" != true ]; then
    sudo -n docker logs --tail 20 "$run-db" >&2
    exit 1
fi

sudo -n docker run --rm --network "$run" --cpus 2 --tmpfs /tmp:exec,size=1g --entrypoint /bin/sh \
    -v "$fixtures:/fixtures:ro" -v "$PWD/wordpress:/candidate:ro" \
    -v "$PWD/lab/wp-tests-config.php:/test-config.php:ro" "$wordpress_image" -ec '
        mkdir -p /tmp/suite/src
        cp -a /candidate/. /tmp/suite/src/
        cp -a /fixtures/wordpress-develop/tests /tmp/suite/
        cp /fixtures/wordpress-develop/phpunit.xml.dist /tmp/suite/
        cp /test-config.php /tmp/suite/wp-tests-config.php
        cd /tmp/suite
        exec php -d memory_limit=512M "/fixtures/$0" --do-not-cache-result "$@"
    ' "$phar" "$@"
