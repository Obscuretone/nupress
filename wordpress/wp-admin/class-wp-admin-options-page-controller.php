<?php
/**
 * Handles site settings submissions and administrator email changes.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Options_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function handle_admin_email( array &$query ): ?string {
		if ( ! empty( $query['adminhash'] ) ) {
			$new_admin_details = \get_option( 'adminhash' );
			$redirect          = \add_query_arg( array( 'updated' => 'false' ), 'options-general.php' );

			if ( is_array( $new_admin_details )
				&& hash_equals( $new_admin_details['hash'], $query['adminhash'] )
				&& ! empty( $new_admin_details['newemail'] )
			) {
				\update_option( 'admin_email', $new_admin_details['newemail'] );
				\delete_option( 'adminhash' );
				\delete_option( 'new_admin_email' );
				$redirect = \add_query_arg(
					array(
						'updated'             => 'true',
						'admin_email_updated' => 'true',
					),
					'options-general.php',
				);
			}

			return $redirect;
		} elseif ( ! empty( $query['dismiss'] ) && 'new_admin_email' === $query['dismiss'] ) {
			($this->check_referer)( 'dismiss-' . \get_current_blog_id() . '-new_admin_email' );
			\delete_option( 'adminhash' );
			\delete_option( 'new_admin_email' );
			return 'options-general.php?updated=true';
		}

		return null;
	}

	public function save_settings( &$option_page, &$allowed_options, array &$post ): string {
		if ( 'options' === $option_page && ! isset( $post['option_page'] ) ) { // This is for back compat and will eventually be removed.
			$unregistered = true;
			($this->check_referer)( 'update-options' );
		} else {
			$unregistered = false;
			($this->check_referer)( $option_page . '-options' );
		}

		if ( ! isset( $allowed_options[ $option_page ] ) ) {
			\wp_die(
				sprintf(
					/* translators: %s: The options page name. */
					__( '<strong>Error:</strong> The %s options page is not in the allowed options list.' ),
					'<code>' . WP_Formatting_Functions::esc_html( $option_page ) . '</code>'
				)
			);
		}

		if ( 'options' === $option_page ) {
			if ( WP_Load_Functions::is_multisite() && ! WP_Capabilities_Functions::current_user_can( 'manage_network_options' ) ) {
				\wp_die( __( 'Sorry, you are not allowed to modify unregistered settings for this site.' ) );
			}
			$options = isset( $post['page_options'] ) ? explode( ',', WP_Formatting_Functions::wp_unslash( $post['page_options'] ) ) : null;
		} else {
			$options = $allowed_options[ $option_page ];
		}

		if ( 'general' === $option_page ) {
			WP_Settings_Transaction::normalize_general_settings( $post );
		}

		if ( $options ) {
			$user_language_old = WP_L10n_Functions::get_user_locale();

			WP_Settings_Transaction::save( $options, $post, $unregistered );

			/*
			 * Switch translation in case WPLANG was changed.
			 * The global $locale is used in get_locale() which is
			 * used as a fallback in get_user_locale().
			 */
			unset( $GLOBALS['locale'] );
			$user_language_new = WP_L10n_Functions::get_user_locale();
			if ( $user_language_old !== $user_language_new ) {
				WP_L10n_Functions::load_default_textdomain( $user_language_new );
			}
		} else {
			\add_settings_error( 'general', 'settings_updated', __( 'Settings save failed.' ), 'error' );
		}

		/*
		 * Handle settings errors and return to options page.
		 */

		// If no settings errors were registered add a general 'updated' message.
		if ( ! count( \get_settings_errors() ) ) {
			\add_settings_error( 'general', 'settings_updated', __( 'Settings saved.' ), 'success' );
		}

		WP_Option_Functions::set_transient( 'settings_errors', \get_settings_errors(), 30 ); // 30 seconds.

		// Redirect back to the settings page that was submitted.
		return \add_query_arg( 'settings-updated', 'true', \wp_get_referer() );
	}
}
