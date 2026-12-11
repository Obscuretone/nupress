<?php
/**
 * Link/Bookmark API
 *
 * @package WordPress
 * @subpackage Bookmark
 */

/**
 * Retrieves bookmark data.
 *
 * @since 2.1.0
 *
 * @global object $link Current link object.
 * @global wpdb   $wpdb WordPress database abstraction object.
 *
 * @param int|stdClass $bookmark
 * @param string       $output   Optional. The required return type. One of OBJECT, ARRAY_A, or ARRAY_N, which
 *                               correspond to an stdClass object, an associative array, or a numeric array,
 *                               respectively. Default OBJECT.
 * @param string       $filter   Optional. How to sanitize bookmark fields. Default 'raw'.
 * @return array|object|null Type returned depends on $output value.
 *
 * @phpstan-param 'OBJECT'|'ARRAY_A'|'ARRAY_N' $output
 * @phpstan-return null|(
 *     $output is 'ARRAY_A' ? array<string, mixed> : (
 *         $output is 'ARRAY_N' ? array<int, mixed> : stdClass
 *     )
 * )
 */
function get_bookmark( $bookmark, $output = OBJECT, $filter = 'raw' ) {
	return WP_Bookmark_Functions::get_bookmark( $bookmark, $output, $filter );
}

/**
 * Retrieves single bookmark data item or field.
 *
 * @since 2.3.0
 *
 * @param string $field    The name of the data field to return.
 * @param int    $bookmark The bookmark ID to get field.
 * @param string $context  Optional. The context of how the field will be used. Default 'display'.
 * @return string|WP_Error
 */
function get_bookmark_field( $field, $bookmark, $context = 'display' ) {
	return WP_Bookmark_Functions::get_bookmark_field( $field, $bookmark, $context );
}

/**
 * Retrieves the list of bookmarks.
 *
 * Attempts to retrieve from the cache first based on MD5 hash of arguments. If
 * that fails, then the query will be built from the arguments and executed. The
 * results will be stored to the cache.
 *
 * @since 2.1.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 *
 * @param string|array $args {
 *     Optional. String or array of arguments to retrieve bookmarks.
 *
 *     @type string     $orderby        How to order the links by. Accepts 'id', 'link_id', 'name', 'link_name',
 *                                      'url', 'link_url', 'visible', 'link_visible', 'rating', 'link_rating',
 *                                      'owner', 'link_owner', 'updated', 'link_updated', 'notes', 'link_notes',
 *                                      'description', 'link_description', 'length' and 'rand'.
 *                                      When `$orderby` is 'length', orders by the character length of
 *                                      'link_name'. Default 'name'.
 *     @type string     $order          Whether to order bookmarks in ascending or descending order.
 *                                      Accepts 'ASC' (ascending) or 'DESC' (descending). Default 'ASC'.
 *     @type int        $limit          Amount of bookmarks to display. Accepts any positive number or
 *                                      -1 for all.  Default -1.
 *     @type int|string $category       A category ID, or a comma-separated list of category IDs to include
 *                                      links from. Ignored if `$category_name` is passed. Default empty.
 *     @type string     $category_name  Category to retrieve links for by name. Takes precedence over
 *                                      `$category`. Default empty.
 *     @type int|bool   $hide_invisible Whether to show or hide links marked as 'invisible'. Accepts
 *                                      1|true or 0|false. Default 1|true.
 *     @type int|bool   $show_updated   Whether to display the time the bookmark was last updated.
 *                                      Accepts 1|true or 0|false. Default 0|false.
 *     @type string     $include        Comma-separated list of bookmark IDs to include. Default empty.
 *     @type string     $exclude        Comma-separated list of bookmark IDs to exclude. Default empty.
 *     @type string     $search         Search terms. Will be SQL-formatted with wildcards before and after
 *                                      and searched in 'link_url', 'link_name' and 'link_description'.
 *                                      Default empty.
 * }
 * @return object[] List of bookmark row objects.
 */
function get_bookmarks( $args = '' ) {
	return WP_Bookmark_Functions::get_bookmarks( $args );
}

/**
 * Sanitizes all bookmark fields.
 *
 * @since 2.3.0
 *
 * @param stdClass|array $bookmark Bookmark row.
 * @param string         $context  Optional. How to filter the fields. Default 'display'.
 * @return stdClass|array Same type as $bookmark but with fields sanitized.
 */
function sanitize_bookmark( $bookmark, $context = 'display' ) {
	return WP_Bookmark_Functions::sanitize_bookmark( $bookmark, $context );
}

/**
 * Sanitizes a bookmark field.
 *
 * Sanitizes the bookmark fields based on what the field name is. If the field
 * has a strict value set, then it will be tested for that, else a more generic
 * filtering is applied. After the more strict filter is applied, if the `$context`
 * is 'raw' then the value is immediately return.
 *
 * Hooks exist for the more generic cases. With the 'edit' context, the {@see 'edit_$field'}
 * filter will be called and passed the `$value` and `$bookmark_id` respectively.
 *
 * With the 'db' context, the {@see 'pre_$field'} filter is called and passed the value.
 * The 'display' context is the final context and has the `$field` has the filter name
 * and is passed the `$value`, `$bookmark_id`, and `$context`, respectively.
 *
 * @since 2.3.0
 *
 * @param string $field       The bookmark field.
 * @param mixed  $value       The bookmark field value.
 * @param int    $bookmark_id Bookmark ID.
 * @param string $context     How to filter the field value. Accepts 'raw', 'edit', 'db',
 *                            'display', 'attribute', or 'js'. Default 'display'.
 * @return mixed The filtered value.
 */
function sanitize_bookmark_field( $field, $value, $bookmark_id, $context ) {
	return WP_Bookmark_Functions::sanitize_bookmark_field( $field, $value, $bookmark_id, $context );
}

/**
 * Deletes the bookmark cache.
 *
 * @since 2.7.0
 *
 * @param int $bookmark_id Bookmark ID.
 */
function clean_bookmark_cache( $bookmark_id ) {
	WP_Bookmark_Functions::clean_bookmark_cache( $bookmark_id );
}
