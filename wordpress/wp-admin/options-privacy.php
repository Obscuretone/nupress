<?php
/**
 * Privacy Settings Screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( ! WP_Capabilities_Functions::current_user_can( 'manage_privacy_options' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to manage privacy options on this site.' ) );
}

if ( isset( $_GET['tab'] ) && 'policyguide' === $_GET['tab'] ) {
	require_once __DIR__ . '/privacy-policy-guide.php';
	return;
}

// Used in the HTML title tag.
$title = __( 'Privacy' );

\add_filter(
	'admin_body_class',
	static function ( $body_class ) {
		$body_class .= ' privacy-settings ';

		return $body_class;
	}
);

$action = $_POST['action'] ?? '';

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' =>
				'<p>' . __( 'The Privacy screen lets you either build a new privacy-policy page or choose one you already have to show.' ) . '</p>' .
				'<p>' . __( 'This screen includes suggestions to help you write your own privacy policy. However, it is your responsibility to use these resources correctly, to provide the information required by your privacy policy, and to keep this information current and accurate.' ) . '</p>',
	)
);

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/settings-privacy-screen/">Documentation on Privacy Settings</a>' ) . '</p>'
);

if ( ! empty( $action ) ) {
	check_admin_referer( $action );

	if ( 'set-privacy-page' === $action ) {
		$previous_privacy_policy_page_id = (int) \get_option( 'wp_page_for_privacy_policy' );
		$privacy_policy_page_id          = isset( $_POST['page_for_privacy_policy'] ) ? (int) $_POST['page_for_privacy_policy'] : 0;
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
		$privacy_policy_page_id      = \wp_insert_post(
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

			wp_redirect( WP_Link_Template_Functions::admin_url( 'post.php?post=' . $privacy_policy_page_id . '&action=edit' ) );
			exit;
		}
	}
}

// If a Privacy Policy page ID is available, make sure the page actually exists. If not, display an error.
$privacy_policy_page_exists = false;
$privacy_policy_page_id     = (int) \get_option( 'wp_page_for_privacy_policy' );

if ( ! empty( $privacy_policy_page_id ) ) {

	$privacy_policy_page = \get_post( $privacy_policy_page_id );

	if ( ! $privacy_policy_page instanceof WP_Post ) {
		\add_settings_error(
			'page_for_privacy_policy',
			'page_for_privacy_policy',
			__( 'The currently selected Privacy Policy page does not exist. Please create or select a new page.' ),
			'error'
		);
	} else {
		if ( 'trash' === $privacy_policy_page->post_status ) {
			\add_settings_error(
				'page_for_privacy_policy',
				'page_for_privacy_policy',
				sprintf(
					/* translators: %s: URL to Pages Trash. */
					__( 'The currently selected Privacy Policy page is in the Trash. Please create or select a new Privacy Policy page or <a href="%s">restore the current page</a>.' ),
					'edit.php?post_status=trash&post_type=page'
				),
				'error'
			);
		} else {
			$privacy_policy_page_exists = true;
		}
	}
}

$parent_file = 'options-general.php';

WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'privacy-tools' );

require_once ABSPATH . 'wp-admin/admin-header.php';

$has_pages = (bool) WP_Post_Functions::get_posts(
	array(
		'post_type'      => 'page',
		'posts_per_page' => 1,
		'post_status'    => array(
			'publish',
			'draft',
		),
	)
);

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/options-privacy.php',
	array(
		'has_pages'                  => $has_pages,
		'privacy_policy_page_exists' => $privacy_policy_page_exists,
		'privacy_policy_page_id'     => $privacy_policy_page_id,
	)
);
$response->send();
