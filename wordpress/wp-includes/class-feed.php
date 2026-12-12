<?php
/**
 * Feed API
 *
 * @package WordPress
 * @subpackage Feed
 * @deprecated 4.7.0
 */

WP_Functions_Functions::_deprecated_file( basename( __FILE__ ), '4.7.0', 'fetch_feed()' );

_wp_load_simplepie_library();

class_exists( WP_Feed_Cache::class );
class_exists( WP_Feed_Cache_Transient::class );
class_exists( WP_SimplePie_File::class );
class_exists( WP_SimplePie_Sanitize_KSES::class );
