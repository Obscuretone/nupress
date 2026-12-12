<?php
/**
 * Constructs upgraders and skins for update operations.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Upgrader_Factory {
	public static function create_automatic_updater(): WP_Automatic_Updater {
		return new WP_Automatic_Updater( _wp_compose_instance_dependencies( array( '@request', 'upgrading', 'wpdb' ) ) );
	}

	public static function create_automatic_skin(): Automatic_Upgrader_Skin {
		return new Automatic_Upgrader_Skin();
	}

	public static function create_language_upgrader( $skin ): Language_Pack_Upgrader {
		return new Language_Pack_Upgrader( $skin, _wp_compose_instance_dependencies( array( 'wp_filesystem' ) ) );
	}

	public static function create_language_skin( $options ): Language_Pack_Upgrader_Skin {
		return new Language_Pack_Upgrader_Skin( $options );
	}
}
