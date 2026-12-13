#!/bin/bash
set -euo pipefail
cd "$(dirname "$0")/.."
. ./lab/docker.sh

# Use the lab's Docker images and a disposable database. The running site's data is unchanged.
fixture_db="nupress_http_$(openssl rand -hex 5)"
fixture_password=$(openssl rand -hex 24)
cleanup() {
    wp_lab_compose exec -T mysql sh -c '
        MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root -e "DROP DATABASE IF EXISTS \`$1\`; DROP USER IF EXISTS \`$1\`@\`%\`;"
    ' cleanup "$fixture_db" >&2
}
trap cleanup EXIT
wp_lab_compose exec -T mysql bash -s -- "$fixture_db" "$fixture_password" <<'MYSQL'
set -euo pipefail
export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"
mysql -u root -e "CREATE DATABASE \`$1\`; CREATE USER \`$1\`@\`%\` IDENTIFIED BY '$2'; GRANT ALL ON \`$1\`.* TO \`$1\`@\`%\`;"
MYSQL

wp_lab_compose exec -T \
    -e WORDPRESS_DB_NAME="$fixture_db" \
    -e WORDPRESS_DB_USER="$fixture_db" \
    -e WORDPRESS_DB_PASSWORD="$fixture_password" \
    -e WORDPRESS_CONFIG_EXTRA="define('WP_HTTP_BLOCK_EXTERNAL', true);" \
    wordpress sh -s <<'WORDPRESS'
set -eu
site=$(mktemp -d /tmp/nupress-http.XXXXXX)
stock_pid=
candidate_pid=
apache_pid=
cleanup_http() {
    result=$?
    if [ "$result" -ne 0 ] && [ -f "$site/apache.log" ]; then
        tail -18 "$site/apache.log" >&2
    fi
    if [ -f "$site/apache.pid" ]; then
        kill "$(cat "$site/apache.pid")" 2>/dev/null || true
    fi
    for pid in "$stock_pid" "$candidate_pid" "$apache_pid"; do
        if [ -n "$pid" ]; then
            kill "$pid" 2>/dev/null || true
            wait "$pid" 2>/dev/null || true
        fi
    done
    rm -r "$site"
}
trap cleanup_http EXIT

stock=/usr/src/wordpress
mkdir "$site/stock" "$site/public"
cp "$stock"/*.php "$site/stock/"
ln -s "$stock/wp-admin" "$site/stock/"
ln -s "$stock/wp-includes" "$site/stock/"
mkdir "$site/stock/wp-content"
ln -s "$stock/wp-content/themes" "$site/stock/wp-content/"
cp /var/www/html/wp-config.php "$site/stock/"
php /lab/stage-document-root.php /var/www/html "$site/public" /lab/public-php-routes.txt

# Run both implementations against fresh fixture records and the same HTTP host.
php -r '
$_SERVER["HTTP_HOST"]="127.0.0.1:8789";
$_SERVER["REQUEST_URI"]="/";
$_SERVER["PHP_SELF"]="/index.php";
define("WP_INSTALLING", true);
require $argv[1]."/wp-load.php";
if (!str_starts_with(DB_NAME, "nupress_http_")) {
    throw new RuntimeException("Isolated HTTP fixture required.");
}
require ABSPATH."wp-admin/includes/upgrade.php";
add_filter("pre_wp_mail", "__return_true");
wp_install("NuPress HTTP fixture", "fixture-admin", "fixture@example.test", true, "", bin2hex(random_bytes(24)));
update_option("home","http://127.0.0.1:8789");
update_option("siteurl","http://127.0.0.1:8789");
$wp_rewrite->set_permalink_structure("/%postname%/");
flush_rewrite_rules(false);
' "$site/stock"

php -S 127.0.0.1:18644 -t "$site/stock" "$site/stock/index.php" > "$site/stock.log" 2>&1 &
stock_pid=$!
php -S 127.0.0.1:18645 -t "$site/public" "$site/public/index.php" > "$site/nupress.log" 2>&1 &
candidate_pid=$!
sleep 1
kill -0 "$stock_pid" "$candidate_pid"
compare_paths() {
  for path in "$@"; do
    stock_result=$(curl -sS --max-time 10 -H 'Host: 127.0.0.1:8789' -o /dev/null -w '%{http_code} %{redirect_url}' "http://127.0.0.1:18644$path")
    nupress_result=$(curl -sS --max-time 10 -H 'Host: 127.0.0.1:8789' -o /dev/null -w '%{http_code} %{redirect_url}' "http://127.0.0.1:18645$path")
    if [ "$stock_result" != "$nupress_result" ]; then
        printf '%s differs. Stock: %s. NuPress: %s\n' "$path" "$stock_result" "$nupress_result" >&2
        exit 1
    fi
    printf 'PASS %s %s\n' "$path" "$nupress_result"
  done
}
compare_paths / /hello-world/ /wp-rss.php /wp-rss2.php /wp-feed.php '/wp-feed.php?test=query' /wp-register.php /wp-atom.php /wp-commentsrss2.php /feed/ /wp-json/wp/v2/posts /wp-rdf.php /wp-app.php
php -r '
$_SERVER["HTTP_HOST"]="127.0.0.1:8789";
$_SERVER["REQUEST_URI"]="/";
$_SERVER["PHP_SELF"]="/index.php";
require $argv[1]."/wp-load.php";
if (!str_starts_with(DB_NAME, "nupress_http_")) {
    throw new RuntimeException("Isolated HTTP fixture required.");
}
$wp_rewrite->set_permalink_structure("");
flush_rewrite_rules(false);
' "$site/stock"
printf '%s\n' 'Plain permalinks'
compare_paths / '/?rest_route=/wp/v2/posts' /wp-rss2.php /wp-register.php /wp-app.php
private_result=$(curl -sS --max-time 10 -H 'Host: 127.0.0.1:8789' -o /dev/null -w '%{http_code}' "http://127.0.0.1:18645/wp-includes/load.php")
test "$private_result" = 404
printf 'PASS private PHP stays unavailable\n'

# Upgrade the disposable site and exercise the old upload paths through Apache.
php -r '
$_SERVER["HTTP_HOST"]="fixture.test";
$_SERVER["REQUEST_URI"]="/";
$_SERVER["PHP_SELF"]="/index.php";
require $argv[1]."/wp-load.php";
require ABSPATH."wp-admin/includes/upgrade.php";
if (!str_starts_with(DB_NAME, "nupress_http_")) {
    throw new RuntimeException("Isolated HTTP fixture required.");
}
update_option("home", "http://fixture.test");
update_option("siteurl", "http://fixture.test");
foreach ($wpdb->tables("ms_global") as $table=>$prefixed_table) {
    $wpdb->$table=$prefixed_table;
}
install_network();
$network=populate_network(1,"fixture.test","fixture@example.test","Fixture network","/",false);
if (is_wp_error($network)) { throw new RuntimeException($network->get_error_message()); }
' "$site/stock"
mkdir "$site/content"
ln -s /var/www/html/wp-content/themes "$site/content/"
export WORDPRESS_CONFIG_EXTRA="define('WP_HTTP_BLOCK_EXTERNAL', true); define('WP_CONTENT_DIR', '$site/content'); define('MULTISITE', true); define('SUBDOMAIN_INSTALL', false); define('DOMAIN_CURRENT_SITE', 'fixture.test'); define('PATH_CURRENT_SITE', '/'); define('SITE_ID_CURRENT_SITE', 1); define('BLOG_ID_CURRENT_SITE', 1);"
php -r '
$_SERVER["HTTP_HOST"]="fixture.test";
$_SERVER["REQUEST_URI"]="/";
$_SERVER["PHP_SELF"]="/index.php";
require "/var/www/html/wp-load.php";
if (!str_starts_with(DB_NAME, "nupress_http_")) {
    throw new RuntimeException("Isolated HTTP fixture required.");
}
update_site_option("ms_files_rewriting",true);
'
php -r '
$_SERVER["HTTP_HOST"]="fixture.test";
$_SERVER["REQUEST_URI"]="/";
$_SERVER["PHP_SELF"]="/index.php";
$_SERVER["REMOTE_ADDR"]="127.0.0.1";
require "/var/www/html/wp-load.php";
if (!str_starts_with(DB_NAME, "nupress_http_") || !get_site_option("ms_files_rewriting")) {
    throw new RuntimeException("Legacy network fixture required.");
}
add_filter("pre_wp_mail", "__return_true");
$main_media=WP_CONTENT_DIR."/blogs.dir/1/files";
mkdir($main_media,0755,true);
file_put_contents("$main_media/root.txt","Main site media fixture");
foreach (["child"=>"Fixture child", "other"=>"Other child"] as $slug=>$title) {
    $site_id=wpmu_create_blog("fixture.test","/$slug/",$title,1);
    if (is_wp_error($site_id)) { throw new RuntimeException($site_id->get_error_message()); }
    if ("child" === $slug) {
        $dir=WP_CONTENT_DIR."/blogs.dir/$site_id/files";
        mkdir($dir,0755,true);
        file_put_contents("$dir/fixture.txt","Child media fixture");
    }
}
'
chmod 0755 "$site"
export APACHE_RUN_USER=www-data APACHE_RUN_GROUP=www-data
export APACHE_RUN_DIR="$site" APACHE_LOCK_DIR="$site" APACHE_PID_FILE="$site/apache.pid"
{
    printf '%s\n' 'ServerRoot /etc/apache2' 'ServerName fixture.test' 'Listen 127.0.0.1:18646'
    printf '%s\n' 'IncludeOptional mods-enabled/*.load' 'IncludeOptional mods-enabled/*.conf'
    printf '%s\n' 'Include conf-enabled/docker-php.conf'
    printf 'User www-data\nGroup www-data\nPidFile "%s/apache.pid"\nErrorLog "%s/apache.log"\n' "$site" "$site"
    sed -e 's/<VirtualHost \*:80>/<VirtualHost 127.0.0.1:18646>/' \
        -e "s|/var/www/public|$site/public|g" /lab/wordpress-apache.conf
} > "$site/httpd.conf"
setsid apache2 -f "$site/httpd.conf" -DFOREGROUND &
apache_pid=$!
sleep 1
kill -0 "$apache_pid"
http() {
    curl -sS --max-time 15 -H 'Host: fixture.test' "$@" "http://127.0.0.1:18646$path"
}
path=/child/
result=$(http -o "$site/child.html" -w '%{http_code} %{redirect_url}')
printf 'Apache child home %s\n' "$result"
test "$result" = '200 '
grep -q 'Fixture child' "$site/child.html"
path=/child/index.php
result=$(http -o "$site/child-index.html" -w '%{http_code} %{redirect_url}')
printf 'Apache child index %s\n' "$result"
case "$result" in
    '200 ') grep -q 'Fixture child' "$site/child-index.html" ;;
    '301 http://fixture.test/child/') ;;
    *) printf 'Unexpected child index response: %s\n' "$result" >&2; exit 1 ;;
esac
path=/child/xmlrpc.php
result=$(http -o /dev/null -w '%{http_code}')
printf 'Apache child XML-RPC %s\n' "$result"
test "$result" = 405
path=/child/wp-login.php
result=$(http -o /dev/null -w '%{http_code}')
printf 'Apache child login %s\n' "$result"
test "$result" = 200
path=/child/files/fixture.txt
result=$(http -o "$site/media.txt" -w '%{http_code}')
printf 'Apache legacy media %s\n' "$result"
test "$result" = 200
test "$(cat "$site/media.txt")" = "Child media fixture"
path=/other/files/fixture.txt
test "$(http -o /dev/null -w '%{http_code}')" = 404
path=/files/root.txt
test "$(http --fail)" = "Main site media fixture"
path=/unregistered/files/root.txt
test "$(http)" != "Main site media fixture"
printf '%s\n' 'PASS Apache child index, login, XML-RPC, legacy media and site isolation'
WORDPRESS
