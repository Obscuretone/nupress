<?php
/**
 * Constructs containers for core data processing.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Object_Factory {
	public static function create_std_class(): stdClass {
		return new stdClass();
	}

	public static function create_list_util( $list ): WP_List_Util {
		return new WP_List_Util( $list );
	}
}
