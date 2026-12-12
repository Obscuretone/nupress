<?php
/**
 * Privacy Policy Guide Screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( ! WP_Capabilities_Functions::current_user_can( 'manage_privacy_options' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to manage privacy options on this site.' ) );
}

if ( ! class_exists( 'WP_Privacy_Policy_Content' ) ) {
	class_exists( 'WP_Privacy_Policy_Content' );
}

// Used in the HTML title tag.
$title = __( 'Privacy Policy Guide' );

\add_filter(
	'admin_body_class',
	static function ( $body_class ) {
		$body_class .= ' privacy-settings ';

		return $body_class;
	}
);

WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'privacy-tools' );

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/privacy-policy-guide.php',
	array()
);
return $response->finish( __FILE__ );
