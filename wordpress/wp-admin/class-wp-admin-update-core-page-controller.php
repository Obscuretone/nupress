<?php
/**
 * Handles actions on the WordPress Updates screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Update_Core_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function check_updates( array &$query ): void {
		\wp_version_check( array(), ! empty( $query['force-check'] ) );
	}

	public function prepare_core_upgrade( array &$post ): void {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_core' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to update this site.' ) );
		}

		($this->check_referer)( 'upgrade-core' );

		// Do the (un)dismiss actions before headers, so that they can redirect.
		if ( isset( $post['dismiss'] ) ) {
			\do_dismiss_core_update();
		} elseif ( isset( $post['undismiss'] ) ) {
			\do_undismiss_core_update();
		}
	}

	public function run_core_upgrade( &$action, array &$post ): void {
		if ( 'do-core-reinstall' === $action ) {
			$reinstall = true;
		} else {
			$reinstall = false;
		}

		if ( isset( $post['upgrade'] ) ) {
			\do_core_upgrade( $reinstall );
		}
	}

	public function bulk_upgrade_url( string $kind, array &$query, array &$post, &$items ): ?string {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_' . $kind ) ) {
			\wp_die( __( 'Sorry, you are not allowed to update this site.' ) );
		}

		($this->check_referer)( 'upgrade-core' );

		if ( isset( $query[ $kind ] ) ) {
			$items = explode( ',', $query[ $kind ] );
		} elseif ( isset( $post['checked'] ) ) {
			$items = (array) $post['checked'];
		} else {
			return null;
		}

		$action = 'themes' === $kind ? 'update-selected-themes' : 'update-selected';
		$url = 'update.php?action=' . $action . '&' . $kind . '=' . urlencode( implode( ',', $items ) );

		return WP_Functions_Functions::wp_nonce_url( $url, 'bulk-update-' . $kind );
	}

	public function select_translations( array &$query, array &$post ) {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_languages' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to update this site.' ) );
		}

		($this->check_referer)( 'upgrade-translations' );

		// Requests without the form's update identifiers must not install all translations.
		if ( isset( $post['translations'] ) ) {
			$translation_update_ids          = array_unique(
				array_map(
					'sanitize_text_field',
					WP_Formatting_Functions::wp_unslash( (array) $post['translations'] )
				)
			);
			$selected_translation_update_ids = array_unique(
				array_map(
					'sanitize_text_field',
					WP_Formatting_Functions::wp_unslash( (array) ( $post['checked'] ?? array() ) )
				)
			);
		} elseif ( isset( $query['translations'] ) && is_string( $query['translations'] ) ) {
			/*
			 * The filesystem credentials form posts back to the upgrader URL without the
			 * fields of the Updates screen form, so the URL carries the selected updates.
			 */
			$translation_update_ids          = array_unique(
				array_map(
					'sanitize_text_field',
					explode( ',', WP_Formatting_Functions::wp_unslash( $query['translations'] ) )
				)
			);
			$selected_translation_update_ids = $translation_update_ids;
		} else {
			$translation_update_ids          = array();
			$selected_translation_update_ids = array();
		}

		return WP_Admin_Update_Functions::wp_process_translation_update_selection( $translation_update_ids, $selected_translation_update_ids );
	}

	public function run_translation_upgrade( array $selected_translation_updates ) {
		$url     = 'update-core.php?action=do-translation-upgrade&translations=' . urlencode( implode( ',', array_keys( $selected_translation_updates ) ) );
		$nonce   = 'upgrade-translations';
		$title   = __( 'Update Translations' );
		$context = WP_LANG_DIR;

		$upgrader = WP_Upgrader_Factory::create_language_upgrader(
			WP_Upgrader_Factory::create_language_skin( compact( 'url', 'nonce', 'title', 'context' ) )
		);
		return $upgrader->bulk_upgrade( array_values( $selected_translation_updates ) );
	}

	public function save_auto_update_setting( array &$query ): string {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_core' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to update this site.' ) );
		}

		$redirect_url = WP_Link_Template_Functions::self_admin_url( 'update-core.php' );

		if ( isset( $query['value'] ) ) {
			($this->check_referer)( 'core-major-auto-updates-nonce' );

			if ( 'enable' === $query['value'] ) {
				WP_Option_Functions::update_site_option( 'auto_update_core_major', 'enabled' );
				$redirect_url = \add_query_arg( 'core-major-auto-updates-saved', 'enabled', $redirect_url );
			} elseif ( 'disable' === $query['value'] ) {
				WP_Option_Functions::update_site_option( 'auto_update_core_major', 'disabled' );
				$redirect_url = \add_query_arg( 'core-major-auto-updates-saved', 'disabled', $redirect_url );
			}
		}

		return $redirect_url;
	}
}
