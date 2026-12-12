<?php
/**
 * Implements functions declared in cache.php.
 *
 * @package WordPress
 */

class WP_Cache_Functions {
	/** @see wp_cache_init() */
	public static function wp_cache_init( &$wp_dependency_wp_object_cache ) {
		$wp_dependency_wp_object_cache = WP_Bootstrap_Factory::create_object_cache();
	}

	/** @see wp_cache_add() */
	public static function wp_cache_add( &$wp_object_cache, $key, $data, $group = '', $expire = 0 ) {
		return $wp_object_cache->add( $key, $data, $group, (int) $expire );
	}

	/** @see wp_cache_add_multiple() */
	public static function wp_cache_add_multiple( &$wp_object_cache, array $data, $group = '', $expire = 0 ) {
		return $wp_object_cache->add_multiple( $data, $group, (int) $expire );
	}

	/** @see wp_cache_replace() */
	public static function wp_cache_replace( &$wp_object_cache, $key, $data, $group = '', $expire = 0 ) {
		return $wp_object_cache->replace( $key, $data, $group, (int) $expire );
	}

	/** @see wp_cache_set() */
	public static function wp_cache_set( &$wp_object_cache, $key, $data, $group = '', $expire = 0 ) {
		return $wp_object_cache->set( $key, $data, $group, (int) $expire );
	}

	/** @see wp_cache_set_multiple() */
	public static function wp_cache_set_multiple( &$wp_object_cache, array $data, $group = '', $expire = 0 ) {
		return $wp_object_cache->set_multiple( $data, $group, (int) $expire );
	}

	/** @see wp_cache_get() */
	public static function wp_cache_get( &$wp_object_cache, $key, $group = '', $force = false, &$found = null ) {
		return $wp_object_cache->get( $key, $group, $force, $found );
	}

	/** @see wp_cache_get_multiple() */
	public static function wp_cache_get_multiple( &$wp_object_cache, $keys, $group = '', $force = false ) {
		return $wp_object_cache->get_multiple( $keys, $group, $force );
	}

	/** @see wp_cache_delete() */
	public static function wp_cache_delete( &$wp_object_cache, $key, $group = '' ) {
		return $wp_object_cache->delete( $key, $group );
	}

	/** @see wp_cache_delete_multiple() */
	public static function wp_cache_delete_multiple( &$wp_object_cache, array $keys, $group = '' ) {
		return $wp_object_cache->delete_multiple( $keys, $group );
	}

	/** @see wp_cache_incr() */
	public static function wp_cache_incr( &$wp_object_cache, $key, $offset = 1, $group = '' ) {
		return $wp_object_cache->incr( $key, $offset, $group );
	}

	/** @see wp_cache_decr() */
	public static function wp_cache_decr( &$wp_object_cache, $key, $offset = 1, $group = '' ) {
		return $wp_object_cache->decr( $key, $offset, $group );
	}

	/** @see wp_cache_flush() */
	public static function wp_cache_flush( &$wp_object_cache ) {
		return $wp_object_cache->flush();
	}

	/** @see wp_cache_flush_runtime() */
	public static function wp_cache_flush_runtime() {
		return wp_cache_flush();
	}

	/** @see wp_cache_flush_group() */
	public static function wp_cache_flush_group( &$wp_object_cache, $group ) {
		return $wp_object_cache->flush_group( $group );
	}

	/** @see wp_cache_supports() */
	public static function wp_cache_supports( $feature ) {
		switch ( $feature ) {
			case 'add_multiple':
			case 'set_multiple':
			case 'get_multiple':
			case 'delete_multiple':
			case 'flush_runtime':
			case 'flush_group':
				return true;

			default:
				return false;
		}
	}

	/** @see wp_cache_close() */
	public static function wp_cache_close() {
		return true;
	}

	/** @see wp_cache_add_global_groups() */
	public static function wp_cache_add_global_groups( &$wp_object_cache, $groups ) {
		$wp_object_cache->add_global_groups( $groups );
	}

	/** @see wp_cache_add_non_persistent_groups() */
	public static function wp_cache_add_non_persistent_groups( $groups ) {
		// Default cache doesn't persist so nothing to do here.
	}

	/** @see wp_cache_switch_to_blog() */
	public static function wp_cache_switch_to_blog( &$wp_object_cache, $blog_id ) {
		$wp_object_cache->switch_to_blog( $blog_id );
	}

	/** @see wp_cache_reset() */
	public static function wp_cache_reset( &$wp_object_cache ) {
		WP_Functions_Functions::_deprecated_function( 'wp_cache_reset', '3.5.0', 'wp_cache_switch_to_blog()' );

		$wp_object_cache->reset();
	}
}
