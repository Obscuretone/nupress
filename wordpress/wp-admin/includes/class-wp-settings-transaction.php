<?php
/**
 * Admin settings operations.
 *
 * @package WordPress
 */

class WP_Settings_Transaction {
	public static function normalize_general_settings( &$values ) {
		// Handle custom date/time formats.
		if ( ! empty( $values['date_format'] ) && isset( $values['date_format_custom'] )
			&& '\c\u\s\t\o\m' === WP_Formatting_Functions::wp_unslash( $values['date_format'] )
		) {
			$values['date_format'] = $values['date_format_custom'];
		}

		if ( ! empty( $values['time_format'] ) && isset( $values['time_format_custom'] )
			&& '\c\u\s\t\o\m' === WP_Formatting_Functions::wp_unslash( $values['time_format'] )
		) {
			$values['time_format'] = $values['time_format_custom'];
		}

		// Map UTC+- timezones to gmt_offsets and set timezone_string to empty.
		if ( ! empty( $values['timezone_string'] ) && preg_match( '/^UTC[+-]/', $values['timezone_string'] ) ) {
			$values['gmt_offset']      = $values['timezone_string'];
			$values['gmt_offset']      = preg_replace( '/UTC\+?/', '', $values['gmt_offset'] );
			$values['timezone_string'] = '';
		} elseif ( isset( $values['timezone_string'] ) && ! in_array( $values['timezone_string'], timezone_identifiers_list( DateTimeZone::ALL_WITH_BC ), true ) ) {
			// Reset to the current value.
			$current_timezone_string = \get_option( 'timezone_string' );

			if ( ! empty( $current_timezone_string ) ) {
				$values['timezone_string'] = $current_timezone_string;
			} else {
				$values['gmt_offset']      = \get_option( 'gmt_offset' );
				$values['timezone_string'] = '';
			}

			\add_settings_error(
				'general',
				'settings_updated',
				__( 'The timezone you have entered is not valid. Please select a valid timezone.' ),
				'error'
			);
		}

		// Handle translation installation.
		if ( ! empty( $values['WPLANG'] ) && WP_Capabilities_Functions::current_user_can( 'install_languages' ) ) {
			WP_Admin_Translation_Install_Functions::register_legacy_functions();

			if ( WP_Admin_Translation_Install_Functions::wp_can_install_language_pack() ) {
				$language = WP_Admin_Translation_Install_Functions::wp_download_language_pack( $values['WPLANG'] );
				if ( $language ) {
					$values['WPLANG'] = $language;
				}
			}
		}
	}

	public static function save( $options, &$values, $unregistered ) {
		foreach ( $options as $option ) {
			if ( $unregistered ) {
				WP_Functions_Functions::_deprecated_argument(
					'options.php',
					'2.7.0',
					sprintf(
						/* translators: 1: The option/setting, 2: Documentation URL. */
						__( 'The %1$s setting is unregistered. Unregistered settings are deprecated. See <a href="%2$s">documentation on the Settings API</a>.' ),
						'<code>' . WP_Formatting_Functions::esc_html( $option ) . '</code>',
						__( 'https://developer.wordpress.org/plugins/settings/settings-api/' )
					)
				);
			}

			$option = trim( $option );
			$value  = null;
			if ( isset( $values[ $option ] ) ) {
				$value = $values[ $option ];
				if ( ! is_array( $value ) ) {
					$value = trim( $value );
				}
				$value = WP_Formatting_Functions::wp_unslash( $value );
			}
			\update_option( $option, $value );
		}
	}

	public static function list_settings( $wpdb ) {
		return WP_Option_Gateway::find_all_ordered_by_name( $wpdb );
	}

	public static function list_site_settings( $wpdb, $site_id ) {
		return WP_Option_Gateway::find_site_settings( $wpdb, $site_id );
	}

	public static function save_site_settings( $site_id, $values ) {
		\switch_to_blog( $site_id );
		try {
			$skip_options = array( 'allowedthemes' ); // Don't update these options since they are handled elsewhere in the form.
			foreach ( $values as $key => $val ) {
				$key = WP_Formatting_Functions::wp_unslash( $key );
				$val = WP_Formatting_Functions::wp_unslash( $val );
				if ( 0 === $key || is_array( $val ) || in_array( $key, $skip_options, true ) ) {
					continue; // Avoids "0 is a protected WP option and may not be modified" error when editing blog options.
				}
				\update_option( $key, $val );
			}

			/**
			 * Fires after the site options are updated.
			 *
			 * @since 3.0.0
			 * @since 4.4.0 Added `$site_id` parameter.
			 *
			 * @param int $site_id The ID of the site being updated.
			 */
			do_action( 'wpmu_update_blog_options', $site_id );
		} finally {
			\restore_current_blog();
		}
	}
}
