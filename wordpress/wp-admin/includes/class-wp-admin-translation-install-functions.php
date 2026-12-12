<?php
/**
 * Implements functions declared in translation-install.php.
 *
 * @package WordPress
 */

class WP_Admin_Translation_Install_Functions {
	/** @see wp_get_available_translations() */
	public static function wp_get_available_translations() {
		if ( ! WP_Load_Functions::wp_installing() ) {
			$translations = WP_Option_Functions::get_site_transient( 'available_translations' );
			if ( false !== $translations ) {
				return $translations;
			}
		}

		$api = WP_Admin_Translation_Install_Functions::translations_api( 'core', array( 'version' => WP_Functions_Functions::wp_get_wp_version() ) );

		if ( WP_Load_Functions::is_wp_error( $api ) || empty( $api['translations'] ) ) {
			return array();
		}

		$translations = array();
		// Key the array with the language code.
		foreach ( $api['translations'] as $translation ) {
			$translations[ $translation['language'] ] = $translation;
		}

		if ( ! defined( 'WP_INSTALLING' ) ) {
			WP_Option_Functions::set_site_transient( 'available_translations', $translations, 3 * HOUR_IN_SECONDS );
		}

		return $translations;
	}

	/** @see wp_install_language_form() */
	public static function wp_install_language_form( &$wp_local_package, $languages ) {
		$installed_languages = \get_available_languages();

		echo "<label for='language'>Select a default language</label>\n";
		echo "<select size='14' name='language' id='language'>\n";
		echo '<option value="" lang="en" selected="selected" data-continue="Continue" data-installed="1">English (United States)</option>';
		echo "\n";

		if ( ! empty( $wp_local_package ) && isset( $languages[ $wp_local_package ] ) ) {
			if ( isset( $languages[ $wp_local_package ] ) ) {
				$language = $languages[ $wp_local_package ];
				printf(
					'<option value="%s" lang="%s" data-continue="%s"%s>%s</option>' . "\n",
					WP_Formatting_Functions::esc_attr( $language['language'] ),
					WP_Formatting_Functions::esc_attr( current( $language['iso'] ) ),
					WP_Formatting_Functions::esc_attr( $language['strings']['continue'] ? $language['strings']['continue'] : 'Continue' ),
					in_array( $language['language'], $installed_languages, true ) ? ' data-installed="1"' : '',
					WP_Formatting_Functions::esc_html( $language['native_name'] )
				);

				unset( $languages[ $wp_local_package ] );
			}
		}

		foreach ( $languages as $language ) {
			printf(
				'<option value="%s" lang="%s" data-continue="%s"%s>%s</option>' . "\n",
				WP_Formatting_Functions::esc_attr( $language['language'] ),
				WP_Formatting_Functions::esc_attr( current( $language['iso'] ) ),
				WP_Formatting_Functions::esc_attr( $language['strings']['continue'] ? $language['strings']['continue'] : 'Continue' ),
				in_array( $language['language'], $installed_languages, true ) ? ' data-installed="1"' : '',
				WP_Formatting_Functions::esc_html( $language['native_name'] )
			);
		}
		echo "</select>\n";
		echo '<p class="step"><span class="spinner"></span><input id="language-continue" type="submit" class="button button-primary button-large" value="Continue" /></p>';
	}

	/** @see translations_api() */
	public static function translations_api( $type, $args = null, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( ! in_array( $type, array( 'plugins', 'themes', 'core' ), true ) ) {
			return $create_error( 'invalid_type', __( 'Invalid translation type.' ) );
		}

		/**
		 * Allows a plugin to override the WordPress.org Translation Installation API entirely.
		 *
		 * @since 4.0.0
		 *
		 * @param false|array $result The result array. Default false.
		 * @param string      $type   The type of translations being requested.
		 * @param object      $args   Translation API arguments.
		 */
		$res = apply_filters( 'translations_api', false, $type, $args );

		if ( false === $res ) {
			$url      = 'http://api.wordpress.org/translations/' . $type . '/1.0/';
			$http_url = $url;
			$ssl      = WP_HTTP_Functions::wp_http_supports( array( 'ssl' ) );
			if ( $ssl ) {
				$url = WP_Link_Template_Functions::set_url_scheme( $url, 'https' );
			}

			$options = array(
				'timeout' => 3,
				'body'    => array(
					'wp_version' => WP_Functions_Functions::wp_get_wp_version(),
					'locale'     => \get_locale(),
					'version'    => $args['version'], // Version of plugin, theme or core.
				),
			);

			if ( 'core' !== $type ) {
				$options['body']['slug'] = $args['slug']; // Plugin or theme slug.
			}

			$request = WP_HTTP_Functions::wp_remote_post( $url, $options );

			if ( $ssl && WP_Load_Functions::is_wp_error( $request ) ) {
				WP_Functions_Functions::wp_trigger_error(
					'translations_api',
					sprintf(
						/* translators: %s: Support forums URL. */
						__( 'An unexpected error occurred. Something may be wrong with WordPress.org or this server&#8217;s configuration. If you continue to have problems, please try the <a href="%s">support forums</a>.' ),
						__( 'https://wordpress.org/support/forums/' )
					) . ' ' . __( '(WordPress could not establish a secure connection to WordPress.org. Please contact your server administrator.)' ),
					headers_sent() || WP_DEBUG ? E_USER_WARNING : E_USER_NOTICE
				);

				$request = WP_HTTP_Functions::wp_remote_post( $http_url, $options );
			}

			if ( WP_Load_Functions::is_wp_error( $request ) ) {
				$res = $create_error(
					'translations_api_failed',
					sprintf(
						/* translators: %s: Support forums URL. */
						__( 'An unexpected error occurred. Something may be wrong with WordPress.org or this server&#8217;s configuration. If you continue to have problems, please try the <a href="%s">support forums</a>.' ),
						__( 'https://wordpress.org/support/forums/' )
					),
					$request->get_error_message()
				);
			} else {
				$res = json_decode( WP_HTTP_Functions::wp_remote_retrieve_body( $request ), true );
				if ( ! is_object( $res ) && ! is_array( $res ) ) {
					$res = $create_error(
						'translations_api_failed',
						sprintf(
							/* translators: %s: Support forums URL. */
							__( 'An unexpected error occurred. Something may be wrong with WordPress.org or this server&#8217;s configuration. If you continue to have problems, please try the <a href="%s">support forums</a>.' ),
							__( 'https://wordpress.org/support/forums/' )
						),
						WP_HTTP_Functions::wp_remote_retrieve_body( $request )
					);
				}
			}
		}

		/**
		 * Filters the Translation Installation API response results.
		 *
		 * @since 4.0.0
		 *
		 * @param array|WP_Error $res  {
		 *     On success an associative array of translations, WP_Error on failure.
		 *
		 *     @type array $translations {
		 *         List of translations, each an array of data.
		 *
		 *         @type array ...$0 {
		 *             @type string   $language     Language code.
		 *             @type string   $version      WordPress version.
		 *             @type string   $updated      Date the translation was last updated, in MySQL datetime format.
		 *             @type string   $english_name English name of the language.
		 *             @type string   $native_name  Native name of the language.
		 *             @type string   $package      URL to download the translation package.
		 *             @type string[] $iso          Array of ISO language codes.
		 *             @type array    $strings      Array of translated strings used in the installation process.
		 *         }
		 *     }
		 * }
		 * @param string         $type The type of translations being requested.
		 * @param object         $args Translation API arguments.
		 */
		return apply_filters( 'translations_api_result', $res, $type, $args );
	}

	/** @see wp_download_language_pack() */
	public static function wp_download_language_pack( $download, ?callable $create_automatic_skin = null, ?callable $create_language_upgrader = null ) {
		$create_automatic_skin ??= array( WP_Upgrader_Factory::class, 'create_automatic_skin' );
		$create_language_upgrader ??= array( WP_Upgrader_Factory::class, 'create_language_upgrader' );

		// Check if the translation is already installed.
		if ( in_array( $download, \get_available_languages(), true ) ) {
			return $download;
		}

		if ( ! WP_Load_Functions::wp_is_file_mod_allowed( 'download_language_pack' ) ) {
			return false;
		}

		// Confirm the translation is one we can download.
		$translations = WP_Admin_Translation_Install_Functions::wp_get_available_translations();
		if ( ! $translations ) {
			return false;
		}
		foreach ( $translations as $translation ) {
			if ( $translation['language'] === $download ) {
				$translation_to_load = true;
				break;
			}
		}

		if ( empty( $translation_to_load ) ) {
			return false;
		}
		$translation = (object) $translation;

		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$skin              = $create_automatic_skin();
		$upgrader          = $create_language_upgrader( $skin );
		$translation->type = 'core';
		$result            = $upgrader->upgrade( $translation, array( 'clear_update_cache' => false ) );

		if ( ! $result || WP_Load_Functions::is_wp_error( $result ) ) {
			return false;
		}

		return $translation->language;
	}

	/** @see wp_can_install_language_pack() */
	public static function wp_can_install_language_pack( ?callable $create_automatic_skin = null, ?callable $create_language_upgrader = null ) {
		$create_automatic_skin ??= array( WP_Upgrader_Factory::class, 'create_automatic_skin' );
		$create_language_upgrader ??= array( WP_Upgrader_Factory::class, 'create_language_upgrader' );

		if ( ! WP_Load_Functions::wp_is_file_mod_allowed( 'can_install_language_pack' ) ) {
			return false;
		}

		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$skin     = $create_automatic_skin();
		$upgrader = $create_language_upgrader( $skin );
		$upgrader->init();

		$check = $upgrader->fs_connect( array( WP_CONTENT_DIR, WP_LANG_DIR ) );

		if ( ! $check || WP_Load_Functions::is_wp_error( $check ) ) {
			return false;
		}

		return true;
	}

	/** Registers the public functions declared by translation-install.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Retrieve translations from WordPress Translation API.
		 *
		 * @since 4.0.0
		 *
		 * @param string       $type Type of translations. Accepts 'plugins', 'themes', 'core'.
		 * @param array|object $args Translation API arguments. Optional.
		 * @return array|WP_Error {
		 *     On success an associative array of translations, WP_Error on failure.
		 *
		 *     @type array $translations {
		 *         List of translations, each an array of data.
		 *
		 *         @type array ...$0 {
		 *             @type string   $language     Language code.
		 *             @type string   $version      WordPress version.
		 *             @type string   $updated      Date the translation was last updated, in MySQL datetime format.
		 *             @type string   $english_name English name of the language.
		 *             @type string   $native_name  Native name of the language.
		 *             @type string   $package      URL to download the translation package.
		 *             @type string[] $iso          Array of ISO language codes.
		 *             @type array    $strings      Array of translated strings used in the installation process.
		 *         }
		 *     }
		 * }
		 */
		function translations_api( $type, $args = null ) {
			return WP_Admin_Translation_Install_Functions::translations_api( $type, $args );
		}

		/**
		 * Get available translations from the WordPress.org API.
		 *
		 * @since 4.0.0
		 *
		 * @see translations_api()
		 *
		 * @return array {
		 *     Array of translations keyed by the language code, each an associative array of data.
		 *     If the API response results in an error, an empty array will be returned.
		 *
		 *     @type array ...$0 {
		 *         @type string   $language     Language code.
		 *         @type string   $version      WordPress version.
		 *         @type string   $updated      Date the translation was last updated, in MySQL datetime format.
		 *         @type string   $english_name English name of the language.
		 *         @type string   $native_name  Native name of the language.
		 *         @type string   $package      URL to download the translation package.
		 *         @type string[] $iso          Array of ISO language codes.
		 *         @type array    $strings      Array of translated strings used in the installation process.
		 *     }
		 * }
		 */
		function wp_get_available_translations() {
			return WP_Admin_Translation_Install_Functions::wp_get_available_translations();
		}

		/**
		 * Output the select form for the language selection on the installation screen.
		 *
		 * @since 4.0.0
		 *
		 * @global string $wp_local_package Locale code of the package.
		 *
		 * @param array[] $languages Array of available languages (populated via the Translation API).
		 */
		function wp_install_language_form( $languages ) {
			global $wp_local_package;

			return WP_Admin_Translation_Install_Functions::wp_install_language_form( $wp_local_package, $languages );
		}

		/**
		 * Download a language pack.
		 *
		 * @since 4.0.0
		 *
		 * @see wp_get_available_translations()
		 *
		 * @param string $download Language code to download.
		 * @return string|false Returns the language code if successfully downloaded
		 *                      (or already installed), or false on failure.
		 */
		function wp_download_language_pack( $download ) {
			return WP_Admin_Translation_Install_Functions::wp_download_language_pack( $download );
		}

		/**
		 * Check if WordPress has access to the filesystem without asking for
		 * credentials.
		 *
		 * @since 4.0.0
		 *
		 * @return bool Returns true on success, false on failure.
		 */
		function wp_can_install_language_pack() {
			return WP_Admin_Translation_Install_Functions::wp_can_install_language_pack();
		}
	}
}
