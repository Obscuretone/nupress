<?php
/**
 * Implements functions declared in ms-deprecated.php.
 *
 * @package WordPress
 */

class WP_Admin_MS_Deprecated_Functions {
	/** @see wpmu_menu() */
	public static function wpmu_menu() {
		WP_Functions_Functions::_deprecated_function( 'wpmu_menu', '3.0.0' );
		// Deprecated. See #11763.
	}

	/** @see wpmu_checkAvailableSpace() */
	public static function wpmu_checkAvailableSpace() {
		WP_Functions_Functions::_deprecated_function( 'wpmu_checkAvailableSpace', '3.0.0', 'is_upload_space_available()' );

		if ( ! WP_MS_Functions_Functions::is_upload_space_available() ) {
			WP_Functions_Functions::wp_die( sprintf(
				/* translators: %s: Allowed space allocation. */
				__( 'Sorry, you have used your space allocation of %s. Please delete some files to upload more files.' ),
				WP_Functions_Functions::size_format( WP_MS_Functions_Functions::get_space_allowed() * MB_IN_BYTES )
			) );
		}
	}

	/** @see mu_options() */
	public static function mu_options( $options ) {
		WP_Functions_Functions::_deprecated_function( 'mu_options', '3.0.0' );
		return $options;
	}

	/** @see activate_sitewide_plugin() */
	public static function activate_sitewide_plugin() {
		WP_Functions_Functions::_deprecated_function( 'activate_sitewide_plugin', '3.0.0', 'activate_plugin()' );
		return false;
	}

	/** @see deactivate_sitewide_plugin() */
	public static function deactivate_sitewide_plugin( $plugin = false ) {
		WP_Functions_Functions::_deprecated_function( 'deactivate_sitewide_plugin', '3.0.0', 'deactivate_plugin()' );
	}

	/** @see is_wpmu_sitewide_plugin() */
	public static function is_wpmu_sitewide_plugin( $file ) {
		WP_Functions_Functions::_deprecated_function( 'is_wpmu_sitewide_plugin', '3.0.0', 'is_network_only_plugin()' );
		return WP_Admin_Plugin_Functions::is_network_only_plugin( $file );
	}

	/** @see get_site_allowed_themes() */
	public static function get_site_allowed_themes() {
		WP_Functions_Functions::_deprecated_function( 'get_site_allowed_themes', '3.4.0', 'WP_Theme::get_allowed_on_network()' );
		return array_map( 'intval', WP_Theme::get_allowed_on_network() );
	}

	/** @see wpmu_get_blog_allowedthemes() */
	public static function wpmu_get_blog_allowedthemes( $blog_id = 0 ) {
		WP_Functions_Functions::_deprecated_function( 'wpmu_get_blog_allowedthemes', '3.4.0', 'WP_Theme::get_allowed_on_site()' );
		return array_map( 'intval', WP_Theme::get_allowed_on_site( $blog_id ) );
	}

	/** @see ms_deprecated_blogs_file() */
	public static function ms_deprecated_blogs_file() {}

	/** @see sync_category_tag_slugs() */
	public static function sync_category_tag_slugs( $term, $taxonomy ) {
		WP_Functions_Functions::_deprecated_function( 'sync_category_tag_slugs', '6.1.0' );

		return $term;
	}

	/** @see install_global_terms() */
	public static function install_global_terms() {
		WP_Functions_Functions::_deprecated_function( 'install_global_terms', '6.1.0' );
	}
}
