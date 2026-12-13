#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
. ./lab/docker.sh

image=$(wp_lab_compose images -q wordpress)
wp_lab_docker run --rm -i --network none -v "$PWD/wordpress:/core:ro" --entrypoint sh "$image" <<'SH'
set -eu
root=$(mktemp -d)
ln -s /core/wp-includes "$root/wp-includes"
ln -s /core/wp-admin "$root/wp-admin"
export WPCMS_PREFLIGHT_ROOT="$root/"

request='define( "ABSPATH", getenv( "WPCMS_PREFLIGHT_ROOT" ) );
$_SERVER["HTTP_HOST"] = "wpcms.test";
$_SERVER["SERVER_PROTOCOL"] = "HTTP/1.1";
$_SERVER["REQUEST_METHOD"] = "GET";
$_SERVER["SCRIPT_FILENAME"] = ABSPATH . "wp-admin/setup-config.php";
$_SERVER["REQUEST_URI"] = "/wp-admin/setup-config.php";
require "/core/wp-load.php";'

status=0
php -d display_errors=stderr -r "$request" > "$root/setup.html" 2> "$root/setup.err" || status=$?
test "$status" -eq 0
test ! -s "$root/setup.err"
grep -q 'Create a Configuration File' "$root/setup.html"
printf '%s\n' 'PASS missing configuration is reported by the setup entry point.'

status=0
php -n -d display_errors=stderr -r "$request" > "$root/mysql.html" 2> "$root/mysql.err" || status=$?
test "$status" -eq 1
test ! -s "$root/mysql.err"
grep -q 'missing the MySQL extension' "$root/mysql.html"
printf '%s\n' 'PASS missing mysqli produces the WordPress requirements page.'

php -d display_errors=stderr -r '
require "/core/wp-includes/plugin.php";
add_filter( "lab_preflight", static function ( $value ) { return $value . "-filtered"; } );
if ( "initial-filtered" !== apply_filters( "lab_preflight", "initial" ) ) { exit( 1 ); }
'
printf '%s\n' 'PASS standalone plugin hooks can register and apply a filter.'

php -d display_errors=stderr -r '
require "/core/wp-includes/load.php";
require "/core/wp-includes/l10n.php";
$_SERVER["SERVER_PROTOCOL"] = "HTTP/2";
if ( "HTTP/2" !== wp_get_server_protocol() || "posts" !== _n_noop( "post", "posts" )["plural"] ) { exit( 1 ); }
'
printf '%s\n' 'PASS standalone bootstrap and translation helpers load.'

php -d display_errors=stderr -r '
register_shutdown_function( static function () {
    if ( ! class_exists( "WP_Page_Wp_Cron_Functions", false ) || defined( "ABSPATH" ) ) {
        fwrite( STDERR, "The cron request did not stop before bootstrap.\n" );
        exit( 1 );
    }
} );
$_POST = array( "fixture" => "cron" );
require "/core/wp-cron.php";
exit( 1 );
'
printf '%s\n' 'PASS direct cron POST loads its class and stops before bootstrap.'

php -d display_errors=stderr -r '
require "/core/wp-includes/autoload.php";
if ( ! class_exists( "WP_Bookmark_Functions" ) || function_exists( "get_bookmarks" ) ) { exit( 1 ); }
require "/core/wp-includes/bookmark.php";
require "/core/wp-includes/bookmark.php";
require "/core/wp-admin/includes/ajax-actions.php";
require "/core/wp-admin/includes/ajax-actions.php";
if ( ! function_exists( "get_bookmarks" ) || ! function_exists( "wp_ajax_nopriv_heartbeat" ) ) { exit( 1 ); }
'
printf '%s\n' 'PASS legacy content and AJAX paths can register their functions twice.'

for asset in scripts styles; do
    php -d display_errors=stderr "/core/wp-admin/load-$asset.php" > "$root/$asset.html" 2> "$root/$asset.err"
    test ! -s "$root/$asset.err"
    grep -q 'are no longer concatenated' "$root/$asset.html"
done
printf '%s\n' 'PASS legacy asset endpoints render without loading WordPress.'
SH
