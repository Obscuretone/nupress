<?php
/**
 * Implements functions declared in translation-install.php.
 *
 * @package WordPress
 */

class WP_Admin_Translation_Install_Functions {
	/** @see wp_get_available_translations() */
	public static function wp_get_available_translations() {
		if ( ! wp_installing() ) {
			$translations = get_site_transient( 'available_translations' );
			if ( false !== $translations ) {
				return $translations;
			}
		}

		$api = translations_api( 'core', array( 'version' => wp_get_wp_version() ) );

		if ( is_wp_error( $api ) || empty( $api['translations'] ) ) {
			return array();
		}

		$translations = array();
		// Key the array with the language code.
		foreach ( $api['translations'] as $translation ) {
			$translations[ $translation['language'] ] = $translation;
		}

		if ( ! defined( 'WP_INSTALLING' ) ) {
			set_site_transient( 'available_translations', $translations, 3 * HOUR_IN_SECONDS );
		}

		return $translations;
	}

	/** @see wp_install_language_form() */
	public static function wp_install_language_form( $languages ) {
		global $wp_local_package;

		$installed_languages = get_available_languages();

		echo "<label for='language'>Select a default language</label>\n";
		echo "<select size='14' name='language' id='language'>\n";
		echo '<option value="" lang="en" selected="selected" data-continue="Continue" data-installed="1">English (United States)</option>';
		echo "\n";

		if ( ! empty( $wp_local_package ) && isset( $languages[ $wp_local_package ] ) ) {
			if ( isset( $languages[ $wp_local_package ] ) ) {
				$language = $languages[ $wp_local_package ];
				printf(
					'<option value="%s" lang="%s" data-continue="%s"%s>%s</option>' . "\n",
					esc_attr( $language['language'] ),
					esc_attr( current( $language['iso'] ) ),
					esc_attr( $language['strings']['continue'] ? $language['strings']['continue'] : 'Continue' ),
					in_array( $language['language'], $installed_languages, true ) ? ' data-installed="1"' : '',
					esc_html( $language['native_name'] )
				);

				unset( $languages[ $wp_local_package ] );
			}
		}

		foreach ( $languages as $language ) {
			printf(
				'<option value="%s" lang="%s" data-continue="%s"%s>%s</option>' . "\n",
				esc_attr( $language['language'] ),
				esc_attr( current( $language['iso'] ) ),
				esc_attr( $language['strings']['continue'] ? $language['strings']['continue'] : 'Continue' ),
				in_array( $language['language'], $installed_languages, true ) ? ' data-installed="1"' : '',
				esc_html( $language['native_name'] )
			);
		}
		echo "</select>\n";
		echo '<p class="step"><span class="spinner"></span><input id="language-continue" type="submit" class="button button-primary button-large" value="Continue" /></p>';
	}
}
