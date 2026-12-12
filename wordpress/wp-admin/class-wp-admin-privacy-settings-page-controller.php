<?php
/**
 * Handles Privacy Settings form submissions.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Privacy_Settings_Page_Controller {
	public function __construct(
		private Closure $check_referer,
		private Closure $insert_post
	) {}

	public function update_policy( &$action, array &$post ): ?string {
		if ( empty( $action ) ) {
			return null;
		}

		($this->check_referer)( $action );

		if ( 'set-privacy-page' === $action ) {
			$previous_privacy_policy_page_id = (int) \get_option( 'wp_page_for_privacy_policy' );
			$privacy_policy_page_id          = isset( $post['page_for_privacy_policy'] ) ? (int) $post['page_for_privacy_policy'] : 0;
			\update_option( 'wp_page_for_privacy_policy', $privacy_policy_page_id );

			$privacy_page_message_type = 'success';

			if ( $privacy_policy_page_id ) {
				$privacy_page_updated_message = __( 'Privacy Policy page updated successfully.' );

				/*
				 * Don't always link to the menu customizer:
				 *
				 * - Unpublished pages can't be selected by default.
				 * - `WP_Customize_Nav_Menus::__construct()` checks the user's capabilities.
				 * - Themes might not "officially" support menus.
				 */
				if (
					'publish' === WP_Post_Functions::get_post_status( $privacy_policy_page_id )
					&& WP_Capabilities_Functions::current_user_can( 'edit_theme_options' )
					&& \current_theme_supports( 'menus' )
				) {
					$privacy_page_updated_message = sprintf(
						/* translators: %s: URL to Customizer -> Menus. */
						__( 'Privacy Policy page setting updated successfully. Remember to <a href="%s">update your menus</a>!' ),
						WP_Formatting_Functions::esc_url( \add_query_arg( 'autofocus[panel]', 'nav_menus', WP_Link_Template_Functions::admin_url( 'customize.php' ) ) )
					);
				}
			} elseif ( $previous_privacy_policy_page_id ) {
				// A previously set Privacy Policy page was cleared.
				$privacy_page_updated_message = __( 'Privacy Policy page removed.' );
			} else {
				// No Privacy Policy page was set before, and none is set now.
				$privacy_page_updated_message = __( 'No Privacy Policy page is currently set.' );
				$privacy_page_message_type    = 'info';
			}

			\add_settings_error( 'page_for_privacy_policy', 'page_for_privacy_policy', $privacy_page_updated_message, $privacy_page_message_type );
		} elseif ( 'create-privacy-page' === $action ) {

			if ( ! class_exists( 'WP_Privacy_Policy_Content' ) ) {
				class_exists( 'WP_Privacy_Policy_Content' );
			}

			$privacy_policy_page_content = WP_Privacy_Policy_Content::get_default_content();
			$privacy_policy_page_id      = ($this->insert_post)(
				array(
					'post_title'   => __( 'Privacy Policy' ),
					'post_status'  => 'draft',
					'post_type'    => 'page',
					'post_content' => $privacy_policy_page_content,
				),
				true
			);

			if ( WP_Load_Functions::is_wp_error( $privacy_policy_page_id ) ) {
				\add_settings_error(
					'page_for_privacy_policy',
					'page_for_privacy_policy',
					__( 'Unable to create a Privacy Policy page.' ),
					'error'
				);
			} else {
				\update_option( 'wp_page_for_privacy_policy', $privacy_policy_page_id );

				return WP_Link_Template_Functions::admin_url( 'post.php?post=' . $privacy_policy_page_id . '&action=edit' );
			}
		}

		return null;
	}
}
