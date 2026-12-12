<?php
/**
 * Constructs the translation controller and translation files.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Translation_Factory {
	public static function create_controller(): WP_Translation_Controller {
		return new WP_Translation_Controller();
	}

	/** @return WP_Translation_File|false */
	public static function create_file( string $file, ?string $filetype ) {
		switch ( $filetype ) {
			case 'mo':
				$class = WP_Translation_File_MO::class;
				break;
			case 'php':
				$class = WP_Translation_File_PHP::class;
				break;
			default:
				return false;
		}

		// Preserve the translation file classes' protected constructor.
		static $create = null;
		$create ??= Closure::bind(
			static function ( string $class, string $file ): WP_Translation_File {
				return new $class( $file );
			},
			null,
			WP_Translation_File::class
		);

		return $create( $class, $file );
	}

	public static function create_translations( WP_Translation_Controller $controller, string $domain ): WP_Translations {
		return new WP_Translations( $controller, $domain );
	}

	public static function create_noop_translations(): NOOP_Translations {
		return new NOOP_Translations();
	}
}
