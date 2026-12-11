<?php
/**
 * Implements functions declared in credits.php.
 *
 * @package WordPress
 */

class WP_Admin_Credits_Functions {
	/** @see wp_credits() */
	public static function wp_credits( $version = '', $locale = '' ) {
		if ( ! $version ) {
			$version = WP_Functions_Functions::wp_get_wp_version();
		}

		if ( ! $locale ) {
			$locale = WP_L10n_Functions::get_user_locale();
		}

		$results = WP_Option_Functions::get_site_transient( 'wordpress_credits_' . $locale );

		if ( ! is_array( $results )
			|| str_contains( $version, '-' )
			|| ( isset( $results['data']['version'] ) && ! str_starts_with( $version, $results['data']['version'] ) )
		) {
			$url     = "http://api.wordpress.org/core/credits/1.1/?version={$version}&locale={$locale}";
			$options = array( 'user-agent' => 'WordPress/' . $version . '; ' . WP_Link_Template_Functions::home_url( '/' ) );

			if ( WP_HTTP_Functions::wp_http_supports( array( 'ssl' ) ) ) {
				$url = WP_Link_Template_Functions::set_url_scheme( $url, 'https' );
			}

			$response = WP_HTTP_Functions::wp_remote_get( $url, $options );

			if ( WP_Load_Functions::is_wp_error( $response ) || 200 !== WP_HTTP_Functions::wp_remote_retrieve_response_code( $response ) ) {
				return false;
			}

			$results = json_decode( WP_HTTP_Functions::wp_remote_retrieve_body( $response ), true );

			if ( ! is_array( $results ) ) {
				return false;
			}

			WP_Option_Functions::set_site_transient( 'wordpress_credits_' . $locale, $results, DAY_IN_SECONDS );
		}

		return $results;
	}

	/** @see wp_credits_section_title() */
	public static function wp_credits_section_title( $group_data = array() ) {
		if ( ! count( $group_data ) ) {
			return;
		}

		if ( $group_data['name'] ) {
			if ( 'Translators' === $group_data['name'] ) {
				// Considered a special slug in the API response. (Also, will never be returned for en_US.)
				$title = _x( 'Translators', 'Translate this to be the equivalent of English Translators in your language for the credits page Translators section' );
			} elseif ( isset( $group_data['placeholders'] ) ) {
				// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction,WordPress.WP.I18n.NonSingularStringLiteralText
				$title = vsprintf( WP_L10n_Functions::translate( $group_data['name'] ), $group_data['placeholders'] );
			} else {
				// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction,WordPress.WP.I18n.NonSingularStringLiteralText
				$title = WP_L10n_Functions::translate( $group_data['name'] );
			}

			echo '<h2 class="wp-people-group-title">' . WP_Formatting_Functions::esc_html( $title ) . "</h2>\n";
		}
	}

	/** @see wp_credits_section_list() */
	public static function wp_credits_section_list( $credits = array(), $slug = '' ) {
		$group_data   = $credits['groups'][ $slug ] ?? array();
		$credits_data = $credits['data'];
		if ( ! count( $group_data ) ) {
			return;
		}

		if ( ! empty( $group_data['shuffle'] ) ) {
			shuffle( $group_data['data'] ); // We were going to sort by ability to pronounce "hierarchical," but that wouldn't be fair to Matt.
		}

		switch ( $group_data['type'] ) {
			case 'list':
				array_walk( $group_data['data'], '_wp_credits_add_profile_link', $credits_data['profiles'] );
				echo '<p class="wp-credits-list">' . WP_Formatting_Functions::wp_sprintf( '%l.', $group_data['data'] ) . "</p>\n\n";
				break;
			case 'libraries':
				array_walk( $group_data['data'], '_wp_credits_build_object_link' );
				echo '<p class="wp-credits-list">' . WP_Formatting_Functions::wp_sprintf( '%l.', $group_data['data'] ) . "</p>\n\n";
				break;
			default:
				$compact = 'compact' === $group_data['type'];
				$classes = 'wp-people-group ' . ( $compact ? 'compact' : '' );
				echo '<ul class="' . $classes . '" id="wp-people-group-' . $slug . '">' . "\n";
				foreach ( $group_data['data'] as $person_data ) {
					echo '<li class="wp-person" id="wp-person-' . WP_Formatting_Functions::esc_attr( $person_data[2] ) . '">' . "\n\t";
					echo '<a href="' . WP_Formatting_Functions::esc_url( sprintf( $credits_data['profiles'], $person_data[2] ) ) . '" class="web">';
					$size   = $compact ? 80 : 160;
					$data   = WP_Link_Template_Functions::get_avatar_data( $person_data[1] . '@sha256.gravatar.com', array( 'size' => $size ) );
					$data2x = WP_Link_Template_Functions::get_avatar_data( $person_data[1] . '@sha256.gravatar.com', array( 'size' => $size * 2 ) );
					echo '<span class="wp-person-avatar"><img src="' . WP_Formatting_Functions::esc_url( $data['url'] ) . '" srcset="' . WP_Formatting_Functions::esc_url( $data2x['url'] ) . ' 2x" class="gravatar" alt="" /></span>' . "\n";
					echo WP_Formatting_Functions::esc_html( $person_data[0] ) . "</a>\n\t";
					if ( ! $compact && ! empty( $person_data[3] ) ) {
						// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction,WordPress.WP.I18n.NonSingularStringLiteralText
						echo '<span class="title">' . WP_L10n_Functions::translate( $person_data[3] ) . "</span>\n";
					}
					echo "</li>\n";
				}
				echo "</ul>\n";
				break;
		}
	}

	/** @see _wp_credits_add_profile_link() */
	public static function _wp_credits_add_profile_link( &$display_name, $username, $profiles ) {
		$display_name = '<a href="' . WP_Formatting_Functions::esc_url( sprintf( $profiles, $username ) ) . '">' . WP_Formatting_Functions::esc_html( $display_name ) . '</a>';
	}

	/** @see _wp_credits_build_object_link() */
	public static function _wp_credits_build_object_link( &$data ) {
		$data = '<a href="' . WP_Formatting_Functions::esc_url( $data[1] ) . '">' . WP_Formatting_Functions::esc_html( $data[0] ) . '</a>';
	}

	/** Registers the public functions declared by credits.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Retrieves the contributor credits.
		 *
		 * @since 3.2.0
		 * @since 5.6.0 Added the `$version` and `$locale` parameters.
		 *
		 * @param string $version WordPress version. Defaults to the current version.
		 * @param string $locale  WordPress locale. Defaults to the current user's locale.
		 * @return array|false A list of all of the contributors, or false on error.
		 */
		function wp_credits( $version = '', $locale = '' ) {
			return WP_Admin_Credits_Functions::wp_credits( $version, $locale );
		}

		/**
		 * Retrieves the link to a contributor's WordPress.org profile page.
		 *
		 * @access private
		 * @since 3.2.0
		 *
		 * @param string $display_name  The contributor's display name (passed by reference).
		 * @param string $username      The contributor's username.
		 * @param string $profiles      URL to the contributor's WordPress.org profile page.
		 */
		function _wp_credits_add_profile_link( &$display_name, $username, $profiles ) {
			return WP_Admin_Credits_Functions::_wp_credits_add_profile_link( $display_name, $username, $profiles );
		}

		/**
		 * Retrieves the link to an external library used in WordPress.
		 *
		 * @access private
		 * @since 3.2.0
		 *
		 * @param string $data External library data (passed by reference).
		 */
		function _wp_credits_build_object_link( &$data ) {
			return WP_Admin_Credits_Functions::_wp_credits_build_object_link( $data );
		}

		/**
		 * Displays the title for a given group of contributors.
		 *
		 * @since 5.3.0
		 *
		 * @param array $group_data The current contributor group.
		 */
		function wp_credits_section_title( $group_data = array() ) {
			return WP_Admin_Credits_Functions::wp_credits_section_title( $group_data );
		}

		/**
		 * Displays a list of contributors for a given group.
		 *
		 * @since 5.3.0
		 *
		 * @param array  $credits The credits groups returned from the API.
		 * @param string $slug    The current group to display.
		 */
		function wp_credits_section_list( $credits = array(), $slug = '' ) {
			return WP_Admin_Credits_Functions::wp_credits_section_list( $credits, $slug );
		}
	}
}
