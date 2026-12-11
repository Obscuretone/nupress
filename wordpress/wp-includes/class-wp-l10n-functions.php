<?php
/**
 * Implements functions declared in l10n.php.
 *
 * @package WordPress
 */

class WP_L10n_Functions {
	/** @see get_locale() */
	public static function get_locale( &$locale, &$wp_local_package ) {
		if ( isset( $locale ) ) {
			if ( empty( $locale ) || ! is_string( $locale ) ) {
				$locale = 'en_US';
			}

			/** This filter is documented in wp-includes/l10n.php */
			$filtered_locale = apply_filters( 'locale', $locale );

			if ( empty( $filtered_locale ) || ! is_string( $filtered_locale ) ) {
				return $locale;
			}

			return $filtered_locale;
		}

		if ( isset( $wp_local_package ) ) {
			$locale = $wp_local_package;
		}

		// WPLANG was defined in wp-config.
		if ( defined( 'WPLANG' ) ) {
			$locale = WPLANG;
		}

		// If multisite, check options.
		if ( WP_Load_Functions::is_multisite() ) {
			// Don't check blog option when installing.
			if ( WP_Load_Functions::wp_installing() ) {
				$ms_locale = WP_Option_Functions::get_site_option( 'WPLANG' );
			} else {
				$ms_locale = WP_Option_Functions::get_option( 'WPLANG' );
				if ( false === $ms_locale ) {
					$ms_locale = WP_Option_Functions::get_site_option( 'WPLANG' );
				}
			}

			if ( false !== $ms_locale ) {
				$locale = $ms_locale;
			}
		} else {
			$db_locale = WP_Option_Functions::get_option( 'WPLANG' );
			if ( false !== $db_locale ) {
				$locale = $db_locale;
			}
		}

		if ( empty( $locale ) || ! is_string( $locale ) ) {
			$locale = 'en_US';
		}

		/**
		 * Filters the locale ID of the WordPress installation.
		 *
		 * A non-string or empty value is ignored.
		 *
		 * @since 1.5.0
		 *
		 * @param string $locale The locale ID.
		 */
		$filtered_locale = apply_filters( 'locale', $locale );

		if ( empty( $filtered_locale ) || ! is_string( $filtered_locale ) ) {
			return $locale;
		}

		return $filtered_locale;
	}

	/** @see get_user_locale() */
	public static function get_user_locale( $user = 0 ) {
		$user_object = false;

		if ( 0 === $user && function_exists( 'wp_get_current_user' ) ) {
			$user_object = wp_get_current_user();
		} elseif ( $user instanceof WP_User ) {
			$user_object = $user;
		} elseif ( $user && is_numeric( $user ) ) {
			$user_object = get_user_by( 'id', $user );
		}

		if ( ! $user_object ) {
			return \get_locale();
		}

		$locale = $user_object->locale;

		if ( empty( $locale ) || ! is_string( $locale ) ) {
			return \get_locale();
		}

		return $locale;
	}

	/** @see determine_locale() */
	public static function determine_locale( &$wp_dependency_pagenow, &$request_get, &$request_cookies, &$request_parameters, &$wp_dependency_wp_local_package, &$locale, &$wp_local_package ) {
		/**
		 * Filters the locale for the current request prior to the default determination process.
		 *
		 * Using this filter allows to override the default logic, effectively short-circuiting the function.
		 *
		 * @since 5.0.0
		 *
		 * @param string|null $locale The locale to return and short-circuit. Default null.
		 */
		$determined_locale = apply_filters( 'pre_determine_locale', null );

		if ( $determined_locale && is_string( $determined_locale ) ) {
			return $determined_locale;
		}

		if (
			isset( $wp_dependency_pagenow ) && 'wp-login.php' === $wp_dependency_pagenow &&
			( ! empty( $request_get['wp_lang'] ) || ! empty( $request_cookies['wp_lang'] ) )
		) {
			if ( ! empty( $request_get['wp_lang'] ) ) {
				$determined_locale = WP_Formatting_Functions::sanitize_locale_name( $request_get['wp_lang'] );
			} else {
				$determined_locale = WP_Formatting_Functions::sanitize_locale_name( $request_cookies['wp_lang'] );
			}
		} elseif (
			WP_Load_Functions::is_admin() ||
			( isset( $request_get['_locale'] ) && 'user' === $request_get['_locale'] && WP_Load_Functions::wp_is_json_request() )
		) {
			$determined_locale = WP_L10n_Functions::get_user_locale();
		} elseif (
			( ! empty( $request_parameters['language'] ) || isset( $wp_dependency_wp_local_package ) )
			&& WP_Load_Functions::wp_installing()
		) {
			if ( ! empty( $request_parameters['language'] ) ) {
				$determined_locale = WP_Formatting_Functions::sanitize_locale_name( $request_parameters['language'] );
			} else {
				$determined_locale = $wp_dependency_wp_local_package;
			}
		}

		if ( empty( $determined_locale ) || ! is_string( $determined_locale ) ) {
			$determined_locale = WP_L10n_Functions::get_locale( $locale, $wp_local_package );
		}

		/**
		 * Filters the locale for the current request.
		 *
		 * A non-string or empty value is ignored.
		 *
		 * @since 5.0.0
		 *
		 * @param string $determined_locale The locale.
		 */
		$filtered_locale = apply_filters( 'determine_locale', $determined_locale );

		if ( empty( $filtered_locale ) || ! is_string( $filtered_locale ) ) {
			return $determined_locale;
		}

		return $filtered_locale;
	}

	/** @see translate() */
	public static function translate( $text, $domain = 'default' ) {
		$translations = \get_translations_for_domain( $domain );
		$translation  = $translations->translate( $text );

		/**
		 * Filters text with its translation.
		 *
		 * @since 2.0.11
		 *
		 * @param string $translation Translated text.
		 * @param string $text        Text to translate.
		 * @param string $domain      Text domain. Unique identifier for retrieving translated strings.
		 */
		$translation = apply_filters( 'gettext', $translation, $text, $domain );

		/**
		 * Filters text with its translation for a domain.
		 *
		 * The dynamic portion of the hook name, `$domain`, refers to the text domain.
		 *
		 * @since 5.5.0
		 *
		 * @param string $translation Translated text.
		 * @param string $text        Text to translate.
		 * @param string $domain      Text domain. Unique identifier for retrieving translated strings.
		 */
		$translation = apply_filters( "gettext_{$domain}", $translation, $text, $domain );

		return $translation;
	}

	/** @see before_last_bar() */
	public static function before_last_bar( $text ) {
		$last_bar = strrpos( $text, '|' );
		if ( false === $last_bar ) {
			return $text;
		} else {
			return substr( $text, 0, $last_bar );
		}
	}

	/** @see translate_with_gettext_context() */
	public static function translate_with_gettext_context( $text, $context, $domain = 'default' ) {
		$translations = \get_translations_for_domain( $domain );
		$translation  = $translations->translate( $text, $context );

		/**
		 * Filters text with its translation based on context information.
		 *
		 * @since 2.8.0
		 *
		 * @param string $translation Translated text.
		 * @param string $text        Text to translate.
		 * @param string $context     Context information for the translators.
		 * @param string $domain      Text domain. Unique identifier for retrieving translated strings.
		 */
		$translation = apply_filters( 'gettext_with_context', $translation, $text, $context, $domain );

		/**
		 * Filters text with its translation based on context information for a domain.
		 *
		 * The dynamic portion of the hook name, `$domain`, refers to the text domain.
		 *
		 * @since 5.5.0
		 *
		 * @param string $translation Translated text.
		 * @param string $text        Text to translate.
		 * @param string $context     Context information for the translators.
		 * @param string $domain      Text domain. Unique identifier for retrieving translated strings.
		 */
		$translation = apply_filters( "gettext_with_context_{$domain}", $translation, $text, $context, $domain );

		return $translation;
	}

	/** @see __() */
	public static function __( $text, $domain = 'default' ) {
		return WP_L10n_Functions::translate( $text, $domain );
	}

	/** @see esc_attr__() */
	public static function esc_attr__( $text, $domain = 'default' ) {
		return WP_Formatting_Functions::esc_attr( WP_L10n_Functions::translate( $text, $domain ) );
	}

	/** @see esc_html__() */
	public static function esc_html__( $text, $domain = 'default' ) {
		return WP_Formatting_Functions::esc_html( WP_L10n_Functions::translate( $text, $domain ) );
	}

	/** @see _e() */
	public static function _e( $text, $domain = 'default' ) {
		echo WP_L10n_Functions::translate( $text, $domain );
	}

	/** @see esc_attr_e() */
	public static function esc_attr_e( $text, $domain = 'default' ) {
		echo WP_Formatting_Functions::esc_attr( WP_L10n_Functions::translate( $text, $domain ) );
	}

	/** @see esc_html_e() */
	public static function esc_html_e( $text, $domain = 'default' ) {
		echo WP_Formatting_Functions::esc_html( WP_L10n_Functions::translate( $text, $domain ) );
	}

	/** @see _x() */
	public static function _x( $text, $context, $domain = 'default' ) {
		return WP_L10n_Functions::translate_with_gettext_context( $text, $context, $domain );
	}

	/** @see _ex() */
	public static function _ex( $text, $context, $domain = 'default' ) {
		echo _x( $text, $context, $domain );
	}

	/** @see esc_attr_x() */
	public static function esc_attr_x( $text, $context, $domain = 'default' ) {
		return WP_Formatting_Functions::esc_attr( WP_L10n_Functions::translate_with_gettext_context( $text, $context, $domain ) );
	}

	/** @see esc_html_x() */
	public static function esc_html_x( $text, $context, $domain = 'default' ) {
		return WP_Formatting_Functions::esc_html( WP_L10n_Functions::translate_with_gettext_context( $text, $context, $domain ) );
	}

	/** @see _n() */
	public static function _n( $single, $plural, $number, $domain = 'default' ) {
		$translations = \get_translations_for_domain( $domain );
		$translation  = $translations->translate_plural( $single, $plural, $number );

		/**
		 * Filters the singular or plural form of a string.
		 *
		 * @since 2.2.0
		 *
		 * @param string $translation Translated text.
		 * @param string $single      The text to be used if the number is singular.
		 * @param string $plural      The text to be used if the number is plural.
		 * @param int    $number      The number to compare against to use either the singular or plural form.
		 * @param string $domain      Text domain. Unique identifier for retrieving translated strings.
		 */
		$translation = apply_filters( 'ngettext', $translation, $single, $plural, $number, $domain );

		/**
		 * Filters the singular or plural form of a string for a domain.
		 *
		 * The dynamic portion of the hook name, `$domain`, refers to the text domain.
		 *
		 * @since 5.5.0
		 *
		 * @param string $translation Translated text.
		 * @param string $single      The text to be used if the number is singular.
		 * @param string $plural      The text to be used if the number is plural.
		 * @param int    $number      The number to compare against to use either the singular or plural form.
		 * @param string $domain      Text domain. Unique identifier for retrieving translated strings.
		 */
		$translation = apply_filters( "ngettext_{$domain}", $translation, $single, $plural, $number, $domain );

		return $translation;
	}

	/** @see _nx() */
	public static function _nx( $single, $plural, $number, $context, $domain = 'default' ) {
		$translations = \get_translations_for_domain( $domain );
		$translation  = $translations->translate_plural( $single, $plural, $number, $context );

		/**
		 * Filters the singular or plural form of a string with gettext context.
		 *
		 * @since 2.8.0
		 *
		 * @param string $translation Translated text.
		 * @param string $single      The text to be used if the number is singular.
		 * @param string $plural      The text to be used if the number is plural.
		 * @param int    $number      The number to compare against to use either the singular or plural form.
		 * @param string $context     Context information for the translators.
		 * @param string $domain      Text domain. Unique identifier for retrieving translated strings.
		 */
		$translation = apply_filters( 'ngettext_with_context', $translation, $single, $plural, $number, $context, $domain );

		/**
		 * Filters the singular or plural form of a string with gettext context for a domain.
		 *
		 * The dynamic portion of the hook name, `$domain`, refers to the text domain.
		 *
		 * @since 5.5.0
		 *
		 * @param string $translation Translated text.
		 * @param string $single      The text to be used if the number is singular.
		 * @param string $plural      The text to be used if the number is plural.
		 * @param int    $number      The number to compare against to use either the singular or plural form.
		 * @param string $context     Context information for the translators.
		 * @param string $domain      Text domain. Unique identifier for retrieving translated strings.
		 */
		$translation = apply_filters( "ngettext_with_context_{$domain}", $translation, $single, $plural, $number, $context, $domain );

		return $translation;
	}

	/** @see _n_noop() */
	public static function _n_noop( $singular, $plural, $domain = null ) {
		return array(
			0          => $singular,
			1          => $plural,
			'singular' => $singular,
			'plural'   => $plural,
			'context'  => null,
			'domain'   => $domain,
		);
	}

	/** @see _nx_noop() */
	public static function _nx_noop( $singular, $plural, $context, $domain = null ) {
		return array(
			0          => $singular,
			1          => $plural,
			2          => $context,
			'singular' => $singular,
			'plural'   => $plural,
			'context'  => $context,
			'domain'   => $domain,
		);
	}

	/** @see translate_nooped_plural() */
	public static function translate_nooped_plural( $nooped_plural, $count, $domain = 'default' ) {
		if ( $nooped_plural['domain'] ) {
			$domain = $nooped_plural['domain'];
		}

		if ( $nooped_plural['context'] ) {
			return _nx( $nooped_plural['singular'], $nooped_plural['plural'], $count, $nooped_plural['context'], $domain );
		} else {
			return _n( $nooped_plural['singular'], $nooped_plural['plural'], $count, $domain );
		}
	}

	/** @see load_textdomain() */
	public static function load_textdomain( &$l10n, &$l10n_unloaded, &$wp_textdomain_registry, &$wp_dependency_pagenow, &$request_get, &$request_cookies, &$request_parameters, &$wp_dependency_wp_local_package, &$wp_local_package, $domain, $mofile, $locale = null ) {
		$l10n_unloaded = (array) $l10n_unloaded;

		if ( ! is_string( $domain ) ) {
			return false;
		}

		/**
		 * Filters whether to short-circuit loading .mo file.
		 *
		 * Returning a non-null value from the filter will effectively short-circuit
		 * the loading, returning the passed value instead.
		 *
		 * @since 6.3.0
		 *
		 * @param bool|null   $loaded The result of loading a .mo file. Default null.
		 * @param string      $domain Text domain. Unique identifier for retrieving translated strings.
		 * @param string      $mofile Path to the MO file.
		 * @param string|null $locale Locale.
		 */
		$loaded = apply_filters( 'pre_load_textdomain', null, $domain, $mofile, $locale );
		if ( null !== $loaded ) {
			if ( true === $loaded ) {
				unset( $l10n_unloaded[ $domain ] );
			}

			return $loaded;
		}

		/**
		 * Filters whether to override the .mo file loading.
		 *
		 * @since 2.9.0
		 * @since 6.2.0 Added the `$locale` parameter.
		 *
		 * @param bool        $override Whether to override the .mo file loading. Default false.
		 * @param string      $domain   Text domain. Unique identifier for retrieving translated strings.
		 * @param string      $mofile   Path to the MO file.
		 * @param string|null $locale   Locale.
		 */
		$plugin_override = apply_filters( 'override_load_textdomain', false, $domain, $mofile, $locale );

		if ( true === (bool) $plugin_override ) {
			unset( $l10n_unloaded[ $domain ] );

			return true;
		}

		/**
		 * Fires before the MO translation file is loaded.
		 *
		 * @since 2.9.0
		 *
		 * @param string $domain Text domain. Unique identifier for retrieving translated strings.
		 * @param string $mofile Path to the .mo file.
		 */
		do_action( 'load_textdomain', $domain, $mofile );

		/**
		 * Filters MO file path for loading translations for a specific text domain.
		 *
		 * @since 2.9.0
		 *
		 * @param string $mofile Path to the MO file.
		 * @param string $domain Text domain. Unique identifier for retrieving translated strings.
		 */
		$mofile = apply_filters( 'load_textdomain_mofile', $mofile, $domain );

		if ( ! $locale ) {
			$locale = \determine_locale();
		}

		$i18n_controller = WP_Translation_Controller::get_instance();

		// Ensures the correct locale is set as the current one, in case it was filtered.
		$i18n_controller->set_locale( $locale );

		/**
		 * Filters the preferred file format for translation files.
		 *
		 * Can be used to disable the use of PHP files for translations.
		 *
		 * @since 6.5.0
		 *
		 * @param string $preferred_format Preferred file format. Possible values: 'php', 'mo'. Default: 'php'.
		 * @param string $domain           The text domain.
		 */
		$preferred_format = apply_filters( 'translation_file_format', 'php', $domain );
		if ( ! in_array( $preferred_format, array( 'php', 'mo' ), true ) ) {
			$preferred_format = 'php';
		}

		$translation_files = array();

		if ( 'mo' !== $preferred_format ) {
			$translation_files[] = substr_replace( $mofile, ".l10n.$preferred_format", - strlen( '.mo' ) );
		}

		$translation_files[] = $mofile;

		foreach ( $translation_files as $file ) {
			/**
			 * Filters the file path for loading translations for the given text domain.
			 *
			 * Similar to the {@see 'load_textdomain_mofile'} filter with the difference that
			 * the file path could be for an MO or PHP file.
			 *
			 * @since 6.5.0
			 * @since 6.6.0 Added the `$locale` parameter.
			 *
			 * @param string $file   Path to the translation file to load.
			 * @param string $domain The text domain.
			 * @param string $locale The locale.
			 */
			$file = (string) apply_filters( 'load_translation_file', $file, $domain, $locale );

			$success = $i18n_controller->load_file( $file, $domain, $locale );

			if ( $success ) {
				if ( isset( $l10n[ $domain ] ) && $l10n[ $domain ] instanceof MO ) {
					$i18n_controller->load_file( $l10n[ $domain ]->get_filename(), $domain, $locale );
				}

				// Unset NOOP_Translations reference in get_translations_for_domain().
				unset( $l10n[ $domain ] );

				$l10n[ $domain ] = new WP_Translations( $i18n_controller, $domain );

				$wp_textdomain_registry->set( $domain, $locale, dirname( $file ) );

				return true;
			}
		}

		return false;
	}

	/** @see unload_textdomain() */
	public static function unload_textdomain( &$l10n, &$l10n_unloaded, $domain, $reloadable = false ) {
		$l10n_unloaded = (array) $l10n_unloaded;

		/**
		 * Filters whether to override the text domain unloading.
		 *
		 * @since 3.0.0
		 * @since 6.1.0 Added the `$reloadable` parameter.
		 *
		 * @param bool   $override   Whether to override the text domain unloading. Default false.
		 * @param string $domain     Text domain. Unique identifier for retrieving translated strings.
		 * @param bool   $reloadable Whether the text domain can be loaded just-in-time again.
		 */
		$plugin_override = apply_filters( 'override_unload_textdomain', false, $domain, $reloadable );

		if ( $plugin_override ) {
			if ( ! $reloadable ) {
				$l10n_unloaded[ $domain ] = true;
			}

			return true;
		}

		/**
		 * Fires before the text domain is unloaded.
		 *
		 * @since 3.0.0
		 * @since 6.1.0 Added the `$reloadable` parameter.
		 *
		 * @param string $domain     Text domain. Unique identifier for retrieving translated strings.
		 * @param bool   $reloadable Whether the text domain can be loaded just-in-time again.
		 */
		do_action( 'unload_textdomain', $domain, $reloadable );

		// Since multiple locales are supported, reloadable text domains don't actually need to be unloaded.
		if ( ! $reloadable ) {
			WP_Translation_Controller::get_instance()->unload_textdomain( $domain );
		}

		if ( isset( $l10n[ $domain ] ) ) {
			if ( $l10n[ $domain ] instanceof NOOP_Translations ) {
				unset( $l10n[ $domain ] );

				return false;
			}

			unset( $l10n[ $domain ] );

			if ( ! $reloadable ) {
				$l10n_unloaded[ $domain ] = true;
			}

			return true;
		}

		return false;
	}

	/** @see load_default_textdomain() */
	public static function load_default_textdomain( $locale = null ) {
		if ( null === $locale ) {
			$locale = \determine_locale();
		}

		// Unload previously loaded strings so we can switch translations.
		\unload_textdomain( 'default', true );

		$return = \load_textdomain( 'default', WP_LANG_DIR . "/$locale.mo", $locale );

		if ( ( WP_Load_Functions::is_multisite() || ( defined( 'WP_INSTALLING_NETWORK' ) && WP_INSTALLING_NETWORK ) ) && ! file_exists( WP_LANG_DIR . "/admin-$locale.mo" ) ) {
			\load_textdomain( 'default', WP_LANG_DIR . "/ms-$locale.mo", $locale );
			return $return;
		}

		if ( WP_Load_Functions::is_admin() || WP_Load_Functions::wp_installing() || ( defined( 'WP_REPAIRING' ) && WP_REPAIRING ) || WP_Plugin_Functions::doing_action( 'wp_maybe_auto_update' ) ) {
			\load_textdomain( 'default', WP_LANG_DIR . "/admin-$locale.mo", $locale );
		}

		if ( WP_Load_Functions::is_network_admin() || ( defined( 'WP_INSTALLING_NETWORK' ) && WP_INSTALLING_NETWORK ) ) {
			\load_textdomain( 'default', WP_LANG_DIR . "/admin-network-$locale.mo", $locale );
		}

		return $return;
	}

	/** @see load_plugin_textdomain() */
	public static function load_plugin_textdomain( &$wp_textdomain_registry, &$l10n, $domain, $deprecated = false, $plugin_rel_path = false ) {
		if ( ! is_string( $domain ) ) {
			return false;
		}

		if ( false !== $plugin_rel_path ) {
			$path = WP_PLUGIN_DIR . '/' . trim( $plugin_rel_path, '/' );
		} elseif ( false !== $deprecated ) {
			WP_Functions_Functions::_deprecated_argument( 'load_plugin_textdomain', '2.7.0' );
			$path = ABSPATH . trim( $deprecated, '/' );
		} else {
			$path = WP_PLUGIN_DIR;
		}

		$wp_textdomain_registry->set_custom_path( $domain, $path );

		// If just-in-time loading was triggered before, reset the entry so it can be tried again.
		if ( isset( $l10n[ $domain ] ) && $l10n[ $domain ] instanceof NOOP_Translations ) {
			unset( $l10n[ $domain ] );
		}

		return true;
	}

	/** @see load_muplugin_textdomain() */
	public static function load_muplugin_textdomain( &$wp_textdomain_registry, &$l10n, $domain, $mu_plugin_rel_path = '' ) {
		if ( ! is_string( $domain ) ) {
			return false;
		}

		$path = WPMU_PLUGIN_DIR . '/' . ltrim( $mu_plugin_rel_path, '/' );

		$wp_textdomain_registry->set_custom_path( $domain, $path );

		// If just-in-time loading was triggered before, reset the entry so it can be tried again.
		if ( isset( $l10n[ $domain ] ) && $l10n[ $domain ] instanceof NOOP_Translations ) {
			unset( $l10n[ $domain ] );
		}

		return true;
	}

	/** @see load_theme_textdomain() */
	public static function load_theme_textdomain( &$wp_textdomain_registry, &$l10n, $domain, $path = false ) {
		if ( ! is_string( $domain ) ) {
			return false;
		}

		if ( ! $path ) {
			$path = WP_Theme_Functions::get_template_directory();
		}

		$wp_textdomain_registry->set_custom_path( $domain, $path );

		// If just-in-time loading was triggered before, reset the entry so it can be tried again.
		if ( isset( $l10n[ $domain ] ) && $l10n[ $domain ] instanceof NOOP_Translations ) {
			unset( $l10n[ $domain ] );
		}

		return true;
	}

	/** @see load_child_theme_textdomain() */
	public static function load_child_theme_textdomain( $domain, $path = false ) {
		if ( ! $path ) {
			$path = WP_Theme_Functions::get_stylesheet_directory();
		}
		return \load_theme_textdomain( $domain, $path );
	}

	/** @see load_script_textdomain() */
	public static function load_script_textdomain( $handle, $domain = 'default', $path = '' ) {
		$wp_scripts = \wp_scripts();

		if ( ! isset( $wp_scripts->registered[ $handle ] ) ) {
			return false;
		}

		$src = $wp_scripts->registered[ $handle ]->src;

		if ( ! preg_match( '|^(https?:)?//|', $src ) && ! ( $wp_scripts->content_url && str_starts_with( $src, $wp_scripts->content_url ) ) ) {
			$src = $wp_scripts->base_url . $src;
		}

		return \_load_script_textdomain_from_src( $handle, $src, $domain, $path, false );
	}

	/** @see load_script_module_textdomain() */
	public static function load_script_module_textdomain( string $id, string $domain = 'default', string $path = '' ) {
		$module = \wp_script_modules()->get_registered( $id );
		if ( null === $module ) {
			return false;
		}
		$src = $module['src'];

		// Ensure src is an absolute URL for path resolution.
		if ( ! preg_match( '|^(https?:)?//|', $src ) ) {
			$src = WP_Link_Template_Functions::site_url( $src );
		}

		return \_load_script_textdomain_from_src( $id, $src, $domain, $path, true );
	}

	/** @see _load_script_textdomain_from_src() */
	public static function _load_script_textdomain_from_src( &$wp_textdomain_registry, &$wp_dependency_pagenow, &$request_get, &$request_cookies, &$request_parameters, &$wp_dependency_wp_local_package, &$wp_local_package, string $handle, string $src, string $domain, string $path, bool $is_module ) {
		$locale = \determine_locale();

		if ( ! $path ) {
			$path = $wp_textdomain_registry->get( $domain, $locale );
		}

		if ( $path ) {
			$path = WP_Formatting_Functions::untrailingslashit( $path );
		}

		// If a path was given and the handle file exists simply return it.
		$file_base       = 'default' === $domain ? $locale : $domain . '-' . $locale;
		$handle_filename = $file_base . '-' . $handle . '.json';

		if ( $path ) {
			$translations = WP_L10n_Functions::load_script_translations( $path . '/' . $handle_filename, $handle, $domain );

			if ( $translations ) {
				return $translations;
			}
		}

		$relative       = false;
		$languages_path = WP_LANG_DIR;

		$src_url = WP_HTTP_Functions::wp_parse_url( $src );
		if ( ! $src_url ) {
			return WP_L10n_Functions::load_script_translations( false, $handle, $domain );
		}
		$src_url['path'] ??= '';

		$content_url = WP_HTTP_Functions::wp_parse_url( WP_Link_Template_Functions::content_url() );
		if ( ! $content_url ) {
			return WP_L10n_Functions::load_script_translations( false, $handle, $domain );
		}

		$plugins_url = WP_HTTP_Functions::wp_parse_url( WP_Link_Template_Functions::plugins_url() );
		$site_url    = WP_HTTP_Functions::wp_parse_url( WP_Link_Template_Functions::site_url() );
		$theme_root  = WP_Theme_Functions::get_theme_root();

		// If the host is the same or it's a relative URL.
		if (
			( ! isset( $content_url['path'] ) || str_starts_with( $src_url['path'], $content_url['path'] ) ) &&
			( ! isset( $src_url['host'] ) || ! isset( $content_url['host'] ) || $src_url['host'] === $content_url['host'] )
		) {
			// Make the src relative the specific plugin or theme.
			if ( isset( $content_url['path'] ) ) {
				$relative = substr( $src_url['path'], strlen( $content_url['path'] ) );
			} else {
				$relative = $src_url['path'];
			}
			$relative = trim( $relative, '/' );
			$relative = explode( '/', $relative );

			/*
			 * Ensure correct languages path when using a custom `WP_PLUGIN_DIR` / `WP_PLUGIN_URL` configuration,
			 * a custom theme root, and/or using Multisite with subdirectories.
			 * See https://core.trac.wordpress.org/ticket/60891 and https://core.trac.wordpress.org/ticket/62016.
			 */

			$theme_dir = array_slice( explode( '/', $theme_root ), -1 );
			$dirname   = $theme_dir[0] === $relative[0] ? 'themes' : 'plugins';

			$languages_path = WP_LANG_DIR . '/' . $dirname;

			$relative = array_slice( $relative, 2 ); // Remove plugins/<plugin name> or themes/<theme name>.
			$relative = implode( '/', $relative );
		} elseif (
			( ! isset( $plugins_url['path'] ) || str_starts_with( $src_url['path'], $plugins_url['path'] ) ) &&
			( ! isset( $src_url['host'] ) || ! isset( $plugins_url['host'] ) || $src_url['host'] === $plugins_url['host'] )
		) {
			// Make the src relative the specific plugin.
			if ( isset( $plugins_url['path'] ) ) {
				$relative = substr( $src_url['path'], strlen( $plugins_url['path'] ) );
			} else {
				$relative = $src_url['path'];
			}
			$relative = trim( $relative, '/' );
			$relative = explode( '/', $relative );

			$languages_path = WP_LANG_DIR . '/plugins';

			$relative = array_slice( $relative, 1 ); // Remove <plugin name>.
			$relative = implode( '/', $relative );
		} elseif ( ! isset( $src_url['host'] ) || ! isset( $site_url['host'] ) || $src_url['host'] === $site_url['host'] ) {
			if ( ! isset( $site_url['path'] ) ) {
				$relative = trim( $src_url['path'], '/' );
			} elseif ( str_starts_with( $src_url['path'], WP_Formatting_Functions::trailingslashit( $site_url['path'] ) ) ) {
				// Make the src relative to the WP root.
				$relative = substr( $src_url['path'], strlen( $site_url['path'] ) );
				$relative = trim( $relative, '/' );
			}
		}

		/**
		 * Filters the relative path of scripts used for finding translation files.
		 *
		 * @since 5.0.2
		 * @since 7.0.0 The `$is_module` parameter was added.
		 *
		 * @param string|false $relative  The relative path of the script. False if it could not be determined.
		 * @param string       $src       The full source URL of the script.
		 * @param bool         $is_module Whether the source belongs to a script module (true) or a classic script (false).
		 */
		$relative = apply_filters( 'load_script_textdomain_relative_path', $relative, $src, $is_module );

		// If the source is not from WP.
		if ( ! is_string( $relative ) ) {
			return WP_L10n_Functions::load_script_translations( false, $handle, $domain );
		}

		// Translations are always based on the unminified filename.
		if ( str_ends_with( $relative, '.min.js' ) ) {
			$relative = substr( $relative, 0, -7 ) . '.js';
		}

		$md5_filename = $file_base . '-' . md5( $relative ) . '.json';

		if ( $path ) {
			$translations = WP_L10n_Functions::load_script_translations( $path . '/' . $md5_filename, $handle, $domain );

			if ( $translations ) {
				return $translations;
			}
		}

		$translations = WP_L10n_Functions::load_script_translations( $languages_path . '/' . $md5_filename, $handle, $domain );

		if ( $translations ) {
			return $translations;
		}

		return WP_L10n_Functions::load_script_translations( false, $handle, $domain );
	}

	/** @see load_script_translations() */
	public static function load_script_translations( $file, $handle, $domain ) {
		/**
		 * Pre-filters script translations for the given file, script handle and text domain.
		 *
		 * Returning a non-null value allows to override the default logic, effectively short-circuiting the function.
		 *
		 * @since 5.0.2
		 *
		 * @param string|false|null $translations JSON-encoded translation data. Default null.
		 * @param string|false      $file         Path to the translation file to load. False if there isn't one.
		 * @param string            $handle       Name of the script to register a translation domain to.
		 * @param string            $domain       The text domain.
		 */
		$translations = apply_filters( 'pre_load_script_translations', null, $file, $handle, $domain );

		if ( null !== $translations ) {
			return $translations;
		}

		/**
		 * Filters the file path for loading script translations for the given script handle and text domain.
		 *
		 * @since 5.0.2
		 *
		 * @param string|false $file   Path to the translation file to load. False if there isn't one.
		 * @param string       $handle Name of the script to register a translation domain to.
		 * @param string       $domain The text domain.
		 */
		$file = apply_filters( 'load_script_translation_file', $file, $handle, $domain );

		if ( ! $file || ! is_readable( $file ) ) {
			return false;
		}

		$translations = file_get_contents( $file );

		/**
		 * Filters script translations for the given file, script handle and text domain.
		 *
		 * @since 5.0.2
		 *
		 * @param string $translations JSON-encoded translation data.
		 * @param string $file         Path to the translation file that was loaded.
		 * @param string $handle       Name of the script to register a translation domain to.
		 * @param string $domain       The text domain.
		 */
		return apply_filters( 'load_script_translations', $translations, $file, $handle, $domain );
	}

	/** @see _load_textdomain_just_in_time() */
	public static function _load_textdomain_just_in_time( &$l10n_unloaded, &$wp_textdomain_registry, &$wp_dependency_pagenow, &$request_get, &$request_cookies, &$request_parameters, &$wp_dependency_wp_local_package, &$wp_local_package, &$l10n, $domain ) {
		$l10n_unloaded = (array) $l10n_unloaded;

		// Short-circuit if domain is 'default' which is reserved for core.
		if ( 'default' === $domain || isset( $l10n_unloaded[ $domain ] ) ) {
			return false;
		}

		if ( ! $wp_textdomain_registry->has( $domain ) ) {
			return false;
		}

		$locale = \determine_locale();
		$path   = $wp_textdomain_registry->get( $domain, $locale );
		if ( ! $path ) {
			return false;
		}

		if ( ! WP_Plugin_Functions::doing_action( 'after_setup_theme' ) && ! WP_Plugin_Functions::did_action( 'after_setup_theme' ) ) {
			WP_Functions_Functions::_doing_it_wrong(
				'_load_textdomain_just_in_time',
				sprintf(
					/* translators: 1: The text domain. 2: 'init'. */
					__( 'Translation loading for the %1$s domain was triggered too early. This is usually an indicator for some code in the plugin or theme running too early. Translations should be loaded at the %2$s action or later.' ),
					'<code>' . $domain . '</code>',
					'<code>init</code>'
				),
				'6.7.0'
			);
		}

		// Themes with their language directory outside of WP_LANG_DIR have a different file name.
		$template_directory   = WP_Formatting_Functions::trailingslashit( WP_Theme_Functions::get_template_directory() );
		$stylesheet_directory = WP_Formatting_Functions::trailingslashit( WP_Theme_Functions::get_stylesheet_directory() );
		if ( str_starts_with( $path, $template_directory ) || str_starts_with( $path, $stylesheet_directory ) ) {
			$mofile = "{$path}{$locale}.mo";
		} else {
			$mofile = "{$path}{$domain}-{$locale}.mo";
		}

		return WP_L10n_Functions::load_textdomain( $l10n, $l10n_unloaded, $wp_textdomain_registry, $wp_dependency_pagenow, $request_get, $request_cookies, $request_parameters, $wp_dependency_wp_local_package, $wp_local_package, $domain, $mofile, $locale );
	}

	/** @see get_translations_for_domain() */
	public static function get_translations_for_domain( &$l10n, &$l10n_unloaded, &$wp_textdomain_registry, &$wp_dependency_pagenow, &$request_get, &$request_cookies, &$request_parameters, &$wp_dependency_wp_local_package, &$wp_local_package, $domain ) {
		if ( isset( $l10n[ $domain ] ) || ( WP_L10n_Functions::_load_textdomain_just_in_time( $l10n_unloaded, $wp_textdomain_registry, $wp_dependency_pagenow, $request_get, $request_cookies, $request_parameters, $wp_dependency_wp_local_package, $wp_local_package, $l10n, $domain ) && isset( $l10n[ $domain ] ) ) ) {
			return $l10n[ $domain ];
		}

		static $noop_translations = null;
		if ( null === $noop_translations ) {
			$noop_translations = new NOOP_Translations();
		}

		$l10n[ $domain ] = &$noop_translations;

		return $noop_translations;
	}

	/** @see is_textdomain_loaded() */
	public static function is_textdomain_loaded( &$l10n, $domain ) {
		return isset( $l10n[ $domain ] ) && ! $l10n[ $domain ] instanceof NOOP_Translations;
	}

	/** @see translate_user_role() */
	public static function translate_user_role( $name, $domain = 'default' ) {
		return WP_L10n_Functions::translate_with_gettext_context( WP_L10n_Functions::before_last_bar( $name ), 'User role', $domain );
	}

	/** @see get_available_languages() */
	public static function get_available_languages( &$wp_textdomain_registry, $dir = null ) {
		$languages = array();

		$path       = $dir ?? WP_LANG_DIR;
		$lang_files = $wp_textdomain_registry->get_language_files_from_path( $path );

		if ( $lang_files ) {
			foreach ( $lang_files as $lang_file ) {
				$lang_file = basename( $lang_file, '.mo' );
				$lang_file = basename( $lang_file, '.l10n.php' );

				if ( ! str_starts_with( $lang_file, 'continents-cities' ) && ! str_starts_with( $lang_file, 'ms-' ) &&
					! str_starts_with( $lang_file, 'admin-' ) ) {
					$languages[] = $lang_file;
				}
			}
		}

		/**
		 * Filters the list of available language codes.
		 *
		 * @since 4.7.0
		 *
		 * @param string[] $languages An array of available language codes.
		 * @param string   $dir       The directory where the language files were found.
		 */
		return apply_filters( 'get_available_languages', array_unique( $languages ), $dir );
	}

	/** @see wp_get_installed_translations() */
	public static function wp_get_installed_translations( &$wp_textdomain_registry, $type ) {
		if ( 'themes' !== $type && 'plugins' !== $type && 'core' !== $type ) {
			return array();
		}

		$dir = 'core' === $type ? WP_LANG_DIR : WP_LANG_DIR . "/$type";

		if ( ! is_dir( $dir ) ) {
			return array();
		}

		$files = $wp_textdomain_registry->get_language_files_from_path( $dir );
		if ( ! $files ) {
			return array();
		}

		$language_data = array();

		foreach ( $files as $file ) {
			if ( ! preg_match( '/(?:(.+)-)?([a-z]{2,3}(?:_[A-Z]{2})?(?:_[a-z0-9]+)?)\.(?:mo|l10n\.php)/', basename( $file ), $match ) ) {
				continue;
			}

			list( , $textdomain, $language ) = $match;
			if ( '' === $textdomain ) {
				$textdomain = 'default';
			}

			if ( str_ends_with( $file, '.mo' ) ) {
				$pofile = substr_replace( $file, '.po', - strlen( '.mo' ) );

				if ( ! file_exists( $pofile ) ) {
					continue;
				}

				$language_data[ $textdomain ][ $language ] = WP_L10n_Functions::wp_get_pomo_file_data( $pofile );
			} else {
				$pofile = substr_replace( $file, '.po', - strlen( '.l10n.php' ) );

				// If both a PO and a PHP file exist, prefer the PO file.
				if ( file_exists( $pofile ) ) {
					continue;
				}

				$language_data[ $textdomain ][ $language ] = WP_L10n_Functions::wp_get_l10n_php_file_data( $file );
			}
		}
		return $language_data;
	}

	/** @see wp_get_pomo_file_data() */
	public static function wp_get_pomo_file_data( $po_file ) {
		$headers = WP_Functions_Functions::get_file_data(
			$po_file,
			array(
				'POT-Creation-Date'  => '"POT-Creation-Date',
				'PO-Revision-Date'   => '"PO-Revision-Date',
				'Project-Id-Version' => '"Project-Id-Version',
				'X-Generator'        => '"X-Generator',
			)
		);

		$result = array(
			'POT-Creation-Date'  => '',
			'PO-Revision-Date'   => '',
			'Project-Id-Version' => '',
			'X-Generator'        => '',
		);

		foreach ( array_keys( $result ) as $header ) {
			$value = $headers[ $header ];

			// Remove possible closing double quote and the contextual '\n' preceding it.
			if ( str_ends_with( $value, '"' ) ) {
				$value = substr( $value, 0, -1 );
				if ( str_ends_with( $value, '\n' ) ) {
					$value = substr( $value, 0, -2 );
				}
			}

			$result[ $header ] = $value;
		}

		return $result;
	}

	/** @see is_rtl() */
	public static function is_rtl( &$wp_locale ) {
		if ( ! ( $wp_locale instanceof WP_Locale ) ) {
			return false;
		}
		return $wp_locale->is_rtl();
	}

	/** @see switch_to_locale() */
	public static function switch_to_locale( &$wp_locale_switcher, $locale ) {
		/* @var WP_Locale_Switcher $wp_locale_switcher */
		if ( ! $wp_locale_switcher ) {
			return false;
		}

		return $wp_locale_switcher->switch_to_locale( $locale );
	}

	/** @see switch_to_user_locale() */
	public static function switch_to_user_locale( &$wp_locale_switcher, $user_id ) {
		/* @var WP_Locale_Switcher $wp_locale_switcher */
		if ( ! $wp_locale_switcher ) {
			return false;
		}

		return $wp_locale_switcher->switch_to_user_locale( $user_id );
	}

	/** @see restore_previous_locale() */
	public static function restore_previous_locale( &$wp_locale_switcher ) {
		/* @var WP_Locale_Switcher $wp_locale_switcher */
		if ( ! $wp_locale_switcher ) {
			return false;
		}

		return $wp_locale_switcher->restore_previous_locale();
	}

	/** @see restore_current_locale() */
	public static function restore_current_locale( &$wp_locale_switcher ) {
		/* @var WP_Locale_Switcher $wp_locale_switcher */
		if ( ! $wp_locale_switcher ) {
			return false;
		}

		return $wp_locale_switcher->restore_current_locale();
	}

	/** @see is_locale_switched() */
	public static function is_locale_switched( &$wp_locale_switcher ) {
		/* @var WP_Locale_Switcher $wp_locale_switcher */
		return $wp_locale_switcher->is_switched();
	}

	/** @see translate_settings_using_i18n_schema() */
	public static function translate_settings_using_i18n_schema( $i18n_schema, $settings, $textdomain ) {
		if ( empty( $i18n_schema ) || empty( $settings ) || empty( $textdomain ) ) {
			return $settings;
		}

		if ( is_string( $i18n_schema ) && is_string( $settings ) ) {
			return WP_L10n_Functions::translate_with_gettext_context( $settings, $i18n_schema, $textdomain );
		}
		if ( is_array( $i18n_schema ) && is_array( $settings ) ) {
			$translated_settings = array();
			foreach ( $settings as $value ) {
				$translated_settings[] = WP_L10n_Functions::translate_settings_using_i18n_schema( $i18n_schema[0], $value, $textdomain );
			}
			return $translated_settings;
		}
		if ( is_object( $i18n_schema ) && is_array( $settings ) ) {
			$group_key           = '*';
			$translated_settings = array();
			foreach ( $settings as $key => $value ) {
				if ( isset( $i18n_schema->$key ) ) {
					$translated_settings[ $key ] = WP_L10n_Functions::translate_settings_using_i18n_schema( $i18n_schema->$key, $value, $textdomain );
				} elseif ( isset( $i18n_schema->$group_key ) ) {
					$translated_settings[ $key ] = WP_L10n_Functions::translate_settings_using_i18n_schema( $i18n_schema->$group_key, $value, $textdomain );
				} else {
					$translated_settings[ $key ] = $value;
				}
			}
			return $translated_settings;
		}
		return $settings;
	}

	/** @see wp_get_list_item_separator() */
	public static function wp_get_list_item_separator( &$wp_locale ) {
		if ( ! ( $wp_locale instanceof WP_Locale ) ) {
			// Default value of WP_Locale::get_list_item_separator().
			/* translators: Used between list items, there is a space after the comma. */
			return __( ', ' );
		}

		return $wp_locale->get_list_item_separator();
	}

	/** @see wp_get_word_count_type() */
	public static function wp_get_word_count_type( &$wp_locale ) {
		if ( ! ( $wp_locale instanceof WP_Locale ) ) {
			// Default value of WP_Locale::get_word_count_type().
			return 'words';
		}

		return $wp_locale->get_word_count_type();
	}

	/** @see has_translation() */
	public static function has_translation( string $singular, string $textdomain = 'default', ?string $locale = null ): bool {
		return WP_Translation_Controller::get_instance()->has_translation( $singular, $textdomain, $locale );
	}

	/** @see wp_get_l10n_php_file_data() */
	public static function wp_get_l10n_php_file_data( $php_file ) {
		$data = (array) include $php_file;

		unset( $data['messages'] );
		$headers = array(
			'POT-Creation-Date'  => 'pot-creation-date',
			'PO-Revision-Date'   => 'po-revision-date',
			'Project-Id-Version' => 'project-id-version',
			'X-Generator'        => 'x-generator',
		);

		$result = array(
			'POT-Creation-Date'  => '',
			'PO-Revision-Date'   => '',
			'Project-Id-Version' => '',
			'X-Generator'        => '',
		);

		foreach ( $headers as $po_header => $php_header ) {
			if ( isset( $data[ $php_header ] ) && is_string( $data[ $php_header ] ) ) {
				$result[ $po_header ] = $data[ $php_header ];
			}
		}

		return $result;
	}

	/** @see wp_dropdown_languages() */
	public static function wp_dropdown_languages( $args = array() ) {

		$parsed_args = WP_Functions_Functions::wp_parse_args(
			$args,
			array(
				'id'                          => 'locale',
				'name'                        => 'locale',
				'languages'                   => array(),
				'translations'                => array(),
				'selected'                    => '',
				'echo'                        => 1,
				'show_available_translations' => true,
				'show_option_site_default'    => false,
				'show_option_en_us'           => true,
				'explicit_option_en_us'       => false,
			)
		);

		// Bail if no ID or no name.
		if ( ! $parsed_args['id'] || ! $parsed_args['name'] ) {
			return;
		}

		// English (United States) uses an empty string for the value attribute.
		if ( 'en_US' === $parsed_args['selected'] && ! $parsed_args['explicit_option_en_us'] ) {
			$parsed_args['selected'] = '';
		}

		$translations = $parsed_args['translations'];
		if ( empty( $translations ) ) {
			WP_Admin_Translation_Install_Functions::register_legacy_functions();
			$translations = WP_Admin_Translation_Install_Functions::wp_get_available_translations();
		}

		/*
		 * $parsed_args['languages'] should only contain the locales. Find the locale in
		 * $translations to get the native name. Fall back to locale.
		 */
		$languages = array();
		foreach ( $parsed_args['languages'] as $locale ) {
			if ( isset( $translations[ $locale ] ) ) {
				$translation = $translations[ $locale ];
				$languages[] = array(
					'language'    => $translation['language'],
					'native_name' => $translation['native_name'],
					'lang'        => current( $translation['iso'] ),
				);

				// Remove installed language from available translations.
				unset( $translations[ $locale ] );
			} else {
				$languages[] = array(
					'language'    => $locale,
					'native_name' => $locale,
					'lang'        => '',
				);
			}
		}

		$translations_available = ( ! empty( $translations ) && $parsed_args['show_available_translations'] );

		// Holds the HTML markup.
		$structure = array();

		// List installed languages.
		if ( $translations_available ) {
			$structure[] = '<optgroup label="' . esc_attr_x( 'Installed', 'translations' ) . '">';
		}

		// Site default.
		if ( $parsed_args['show_option_site_default'] ) {
			$structure[] = sprintf(
				'<option value="site-default" data-installed="1"%s>%s</option>',
				WP_General_Template_Functions::selected( 'site-default', $parsed_args['selected'], false ),
				_x( 'Site Default', 'default site language' )
			);
		}

		if ( $parsed_args['show_option_en_us'] ) {
			$value       = ( $parsed_args['explicit_option_en_us'] ) ? 'en_US' : '';
			$structure[] = sprintf(
				'<option value="%s" lang="en" data-installed="1"%s>English (United States)</option>',
				WP_Formatting_Functions::esc_attr( $value ),
				WP_General_Template_Functions::selected( '', $parsed_args['selected'], false )
			);
		}

		// List installed languages.
		foreach ( $languages as $language ) {
			$structure[] = sprintf(
				'<option value="%s" lang="%s"%s data-installed="1">%s</option>',
				WP_Formatting_Functions::esc_attr( $language['language'] ),
				WP_Formatting_Functions::esc_attr( $language['lang'] ),
				WP_General_Template_Functions::selected( $language['language'], $parsed_args['selected'], false ),
				WP_Formatting_Functions::esc_html( $language['native_name'] )
			);
		}
		if ( $translations_available ) {
			$structure[] = '</optgroup>';
		}

		// List available translations.
		if ( $translations_available ) {
			$structure[] = '<optgroup label="' . esc_attr_x( 'Available', 'translations' ) . '">';
			foreach ( $translations as $translation ) {
				$structure[] = sprintf(
					'<option value="%s" lang="%s"%s>%s</option>',
					WP_Formatting_Functions::esc_attr( $translation['language'] ),
					WP_Formatting_Functions::esc_attr( current( $translation['iso'] ) ),
					WP_General_Template_Functions::selected( $translation['language'], $parsed_args['selected'], false ),
					WP_Formatting_Functions::esc_html( $translation['native_name'] )
				);
			}
			$structure[] = '</optgroup>';
		}

		// Combine the output string.
		$output  = sprintf( '<select name="%s" id="%s">', WP_Formatting_Functions::esc_attr( $parsed_args['name'] ), WP_Formatting_Functions::esc_attr( $parsed_args['id'] ) );
		$output .= implode( "\n", $structure );
		$output .= '</select>';

		if ( $parsed_args['echo'] ) {
			echo $output;
		}

		return $output;
	}
}
