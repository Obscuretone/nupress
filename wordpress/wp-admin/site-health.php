<?php
/**
 * Tools Administration Screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

$action = ! empty( $_REQUEST['action'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['action'] ) : '';

$tabs = array(
	/* translators: Tab heading for Site Health Status page. */
	''      => _x( 'Status', 'Site Health' ),
	/* translators: Tab heading for Site Health Info page. */
	'debug' => _x( 'Info', 'Site Health' ),
);

/**
 * Filters the extra tabs for the Site Health navigation bar.
 *
 * Add a custom page to the Site Health screen, based on a tab slug and label.
 * The label you provide will also be used as part of the site title.
 *
 * @since 5.8.0
 *
 * @param string[] $tabs An associative array of tab labels keyed by their slug.
 */
$tabs = apply_filters( 'site_health_navigation_tabs', $tabs );

$wrapper_classes = array(
	'health-check-tabs-wrapper',
	'hide-if-no-js',
	'tab-count-' . count( $tabs ),
);

$current_tab = $_GET['tab'] ?? '';

$title = sprintf(
	// translators: %s: The currently displayed tab.
	__( 'Site Health - %s' ),
	( isset( $tabs[ $current_tab ] ) ? WP_Formatting_Functions::esc_html( $tabs[ $current_tab ] ) : WP_Formatting_Functions::esc_html( reset( $tabs ) ) )
);

if ( ! WP_Capabilities_Functions::current_user_can( 'view_site_health_checks' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to access site health information.' ), '', 403 );
}

WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'site-health' );
WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'site-health' );

if ( ! class_exists( 'WP_Site_Health' ) ) {
	class_exists( 'WP_Site_Health' );
}

if ( 'update_https' === $action ) {
	check_admin_referer( 'wp_update_https' );

	if ( ! WP_Capabilities_Functions::current_user_can( 'update_https' ) ) {
		\wp_die( __( 'Sorry, you are not allowed to update this site to HTTPS.' ), 403 );
	}

	if ( ! WP_HTTPS_Detection_Functions::wp_is_https_supported() ) {
		\wp_die( __( 'It looks like HTTPS is not supported for your website at this point.' ) );
	}

	$result = WP_HTTPS_Migration_Functions::wp_update_urls_to_https();

	wp_redirect( \add_query_arg( 'https_updated', (int) $result, \wp_get_referer() ) );
	exit;
}

$health_check_site_status = WP_Site_Health::get_instance();

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' =>
				'<p>' . __( 'This screen allows you to obtain a health diagnosis of your site, and displays an overall rating of the status of your installation.' ) . '</p>' .
				'<p>' . __( 'In the Status tab, you can see critical information about your WordPress configuration, along with anything else that requires your attention.' ) . '</p>' .
				'<p>' . __( 'In the Info tab, you will find all the details about the configuration of your WordPress site, server, and database. There is also an export feature that allows you to copy all of the information about your site to the clipboard, to help solve problems on your site when obtaining support.' ) . '</p>',
	)
);

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/site-health-screen/">Documentation on Site Health tool</a>' ) . '</p>'
);

// Start by checking if this is a special request checking for the existence of certain filters.
$health_check_site_status->check_wp_version_check_exists();

require_once ABSPATH . 'wp-admin/admin-header.php';

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/site-health.php',
	array(
		'current_tab'     => $current_tab,
		'requested_tab'   => $_GET['tab'] ?? null,
		'https_updated'   => $_GET['https_updated'] ?? null,
		'tabs'            => $tabs,
		'wrapper_classes' => $wrapper_classes,
	)
);
$response->send();
