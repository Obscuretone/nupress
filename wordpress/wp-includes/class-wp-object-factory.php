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

	public static function create_matches_map_regex( $subject, $matches ): WP_MatchesMapRegex {
		return new WP_MatchesMapRegex( $subject, $matches );
	}

	public static function create_view_config( array $config ): WP_View_Config_Data {
		return new WP_View_Config_Data( $config );
	}
}
