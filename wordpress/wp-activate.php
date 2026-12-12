<?php
/**
 * Confirms that the activation key that is sent in an email after a user signs
 * up for a new site matches the key for that user and then displays confirmation.
 *
 * @package WordPress
 */

define( 'WP_INSTALLING', true );

/** Sets up the WordPress Environment. */
require __DIR__ . '/wp-load.php';

require __DIR__ . '/wp-blog-header.php';

if ( ! WP_Load_Functions::is_multisite() ) {
	wp_redirect( WP_General_Template_Functions::wp_registration_url() );
	die();
}

$valid_error_codes = array( 'already_active', 'blog_taken' );

list( $activate_path ) = explode( '?', WP_Formatting_Functions::wp_unslash( $_SERVER['REQUEST_URI'] ) );
$activate_cookie       = 'wp-activate-' . COOKIEHASH;

$key    = '';
$result = null;

if ( isset( $_GET['key'] ) && isset( $_POST['key'] ) && $_GET['key'] !== $_POST['key'] ) {
	\wp_die( __( 'A key value mismatch has been detected. Please follow the link provided in your activation email.' ), __( 'An error occurred during the activation' ), 400 );
} elseif ( ! empty( $_GET['key'] ) ) {
	$key = WP_Formatting_Functions::sanitize_text_field( $_GET['key'] );
} elseif ( ! empty( $_POST['key'] ) ) {
	$key = WP_Formatting_Functions::sanitize_text_field( $_POST['key'] );
}

if ( $key ) {
	$redirect_url = WP_Functions_Functions::remove_query_arg( 'key' );

	if ( WP_Functions_Functions::remove_query_arg( false ) !== $redirect_url ) {
		WP_Page_Response::for_headers(
			cookies: array( array( $activate_cookie, $key, 0, $activate_path, COOKIE_DOMAIN, \is_ssl(), true ) )
		)->send();
		wp_safe_redirect( $redirect_url );
		exit;
	} else {
		$result = \wpmu_activate_signup( $key );
	}
}

if ( null === $result && isset( $_COOKIE[ $activate_cookie ] ) ) {
	$key    = $_COOKIE[ $activate_cookie ];
	$result = \wpmu_activate_signup( $key );
	WP_Page_Response::for_headers(
		cookies: array( array( $activate_cookie, ' ', time() - YEAR_IN_SECONDS, $activate_path, COOKIE_DOMAIN, \is_ssl(), true ) )
	)->send();
}

if ( null === $result || ( WP_Load_Functions::is_wp_error( $result ) && 'invalid_key' === $result->get_error_code() ) ) {
	WP_Functions_Functions::status_header( 404 );
} elseif ( WP_Load_Functions::is_wp_error( $result ) ) {
	$error_code = $result->get_error_code();

	if ( ! in_array( $error_code, $valid_error_codes, true ) ) {
		WP_Functions_Functions::status_header( 400 );
	}
}

WP_Functions_Functions::nocache_headers();

/**
 * @global WP_Query $wp_query WordPress Query object.
 */
global $wp_query;

// Fix for page title.
$wp_query->is_404 = false;

/**
 * Fires before the Site Activation page is loaded.
 *
 * @since 3.0.0
 */
do_action( 'activate_header' );

/**
 * Adds an action hook specific to this page.
 *
 * Fires on {@see 'wp_head'}.
 *
 * @since MU (3.0.0)
 */
function do_activate_header() {
	return WP_Page_Wp_Activate_Functions::do_activate_header();
}
WP_Plugin_Functions::add_action( 'wp_head', 'do_activate_header' );

/**
 * Loads styles specific to this page.
 *
 * @since MU (3.0.0)
 */
function wpmu_activate_stylesheet() {
	return WP_Page_Wp_Activate_Functions::wpmu_activate_stylesheet();
}
WP_Plugin_Functions::add_action( 'wp_head', 'wpmu_activate_stylesheet' );
WP_Plugin_Functions::add_action( 'wp_head', 'wp_strict_cross_origin_referrer' );
\add_filter( 'wp_robots', 'wp_robots_sensitive_page' );

WP_General_Template_Functions::get_header( 'wp-activate' );

/** @var WP_Site $blog_details */
$blog_details = WP_MS_Site_Functions::get_site();

$url = '';
$user = null;
$show_site_link = false;
$login_url = '';
if ( $key && null !== $result && ! WP_Load_Functions::is_wp_error( $result ) ) {
	$url  = isset( $result['blog_id'] ) ? WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_home_url( (int) $result['blog_id'] ) ) : '';
	$user = get_userdata( (int) $result['user_id'] );

	$show_site_link = $url && WP_Link_Template_Functions::network_home_url( '', 'http' ) !== $url;
	if ( $show_site_link ) {
		\switch_to_blog( (int) $result['blog_id'] );
		$login_url = WP_General_Template_Functions::wp_login_url();
		\restore_current_blog();
	}
}

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-activate.php',
	array(
		'key'               => $key,
		'result'            => $result,
		'valid_error_codes' => $valid_error_codes,
		'blog_details'      => $blog_details,
		'url'               => $url,
		'user'              => $user,
		'show_site_link'    => $show_site_link,
		'login_url'         => $login_url,
	)
);
$response->send();
