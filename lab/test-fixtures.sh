#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
. ./lab/docker.sh

WP_TEST_IMAGE=${WP_TEST_IMAGE:-$(wp_lab_docker build --quiet --target test-runtime ./lab)}
export WP_TEST_IMAGE

result=0
check() {
    fixture=$1
    label=$2
    shift 2
    printf '\n== %s ==\n' "$label"
    WP_TEST_FIXTURE="$fixture" ./lab/test-core.sh --verbose --colors=never --fail-on-skipped "$@" || result=1
}

multisite=tests/phpunit/multisite.xml
runtime_tests='Tests_Sitemaps_wpSitemapsRenderer|test_locale_floats|test_wp_bind_sets_float_value_independently_of_the_locale'
runtime_tests="$runtime_tests|Tests_Query_RandomContentRedirectHeaders|Tests_REST_API_RestOutputLinkHeader|Tests_Functions_SendFrameOptionsHeader|Tests_oEmbed_HTTP_Headers"
runtime_tests="$runtime_tests|test_saving_post_emoji_uses_the_storage_charset|test_wp_finalize_template_enhancement_output_buffer_with_errors_while_processing"
cache_tests='test_get_option_does_not_hit_the_external_cache_multiple_times_for_the_same_option|test_wp_get_random_content_sample_ids_caches_the_highest_post_id_in_a_persistent_object_cache'
mariadb_tests='test_mariadb_supports_utf8mb4_520|test_integer_column_with_non_default_display_width_still_causes_an_alter_query|test_schema_update_preserves_an_existing_191_character_index_prefix'
subdomain_tests='test_get_blog_details_.*_subdomain|test_ms_sites_list_table_subdomain_'

check default 'Single-site runtime fixtures' --filter "$runtime_tests"
check default 'Multisite runtime fixtures' -c "$multisite" --filter "$runtime_tests|test_default_do_not_propagate_network_user_spam_to_blogs_on_multisite"
check default 'Single-site AJAX' --group ajax
check default 'Multisite AJAX' -c "$multisite" --group ajax
check cache 'Single-site persistent object cache' --filter "$cache_tests"
check cache 'Multisite persistent object cache' -c "$multisite" --filter "$cache_tests"
check mariadb 'MariaDB compatibility' --filter "$mariadb_tests"
check legacy-charset 'Post saves with utf8mb3 columns' --filter test_saving_post_emoji_uses_the_storage_charset
check subdomains 'Multisite subdomain routing' -c "$multisite" --filter "$subdomain_tests"
check default 'Legacy multisite file rewriting' -c "$multisite" --group ms-files
check debug-log 'Legacy file requests with debug logging' --filter test_ms_files_logs_but_doesnt_display_errors
check unlimited-memory 'Unlimited PHP memory' --filter test_wp_raise_memory_limit

exit "$result"
