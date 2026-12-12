<?php
/**
 * Constructs upgraders and skins for update operations.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Upgrader_Factory {
	/** Makes all legacy upgrader and skin classes available to update hooks. */
	public static function load_legacy_classes(): void {
		class_exists( WP_Upgrader_Skin::class );
		class_exists( Plugin_Upgrader_Skin::class );
		class_exists( Theme_Upgrader_Skin::class );
		class_exists( Bulk_Upgrader_Skin::class );
		class_exists( Bulk_Plugin_Upgrader_Skin::class );
		class_exists( Bulk_Theme_Upgrader_Skin::class );
		class_exists( Plugin_Installer_Skin::class );
		class_exists( Theme_Installer_Skin::class );
		class_exists( Language_Pack_Upgrader_Skin::class );
		class_exists( Automatic_Upgrader_Skin::class );
		class_exists( WP_Ajax_Upgrader_Skin::class );
		class_exists( WP_Upgrader::class );
		class_exists( Plugin_Upgrader::class );
		class_exists( Theme_Upgrader::class );
		class_exists( Language_Pack_Upgrader::class );
		class_exists( Core_Upgrader::class );
		class_exists( File_Upload_Upgrader::class );
		class_exists( WP_Automatic_Updater::class );
	}

	public static function create_default_skin(): WP_Upgrader_Skin {
		return new WP_Upgrader_Skin();
	}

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

	public static function create_ajax_skin(): WP_Ajax_Upgrader_Skin {
		return new WP_Ajax_Upgrader_Skin();
	}

	public static function create_plugin_upgrader( $skin ): Plugin_Upgrader {
		return new Plugin_Upgrader( $skin, _wp_compose_instance_dependencies( array( 'wp_filesystem' ) ) );
	}

	public static function create_theme_upgrader( $skin ): Theme_Upgrader {
		return new Theme_Upgrader( $skin, _wp_compose_instance_dependencies( array( 'wp_filesystem' ) ) );
	}

	public static function create_core_upgrader( $skin ): Core_Upgrader {
		return new Core_Upgrader( $skin, _wp_compose_instance_dependencies( array( '@empty', '@read', 'wp_filesystem', 'wp_local_package', 'wp_version' ) ) );
	}

	/** @param class-string<WP_Upgrader_Skin> $class */
	public static function create_skin( string $class, array $options ): WP_Upgrader_Skin {
		return new $class( $options );
	}

	public static function create_plugin_installer_skin( array $options ): Plugin_Installer_Skin {
		return new Plugin_Installer_Skin( $options, _wp_compose_instance_dependencies( array( '@request' ) ) );
	}

	public static function create_file_upload( string $form, string $urlholder ): File_Upload_Upgrader {
		return new File_Upload_Upgrader( $form, $urlholder, _wp_request_environment() );
	}
}
