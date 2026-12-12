<?php
/**
 * About This Version administration panel.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

// Used in the HTML title tag.
/* translators: Page title of the About WordPress page in the admin. */
$title = _x( 'About', 'page title' );

list( $display_version ) = explode( '-', WP_Functions_Functions::wp_get_wp_version() );
$display_major_version   = '7.2';

$release_notes_url = sprintf(
	/* translators: %s: WordPress version number. */
	__( 'https://wordpress.org/documentation/wordpress-version/version-%s/' ),
	WP_Formatting_Functions::sanitize_title( $display_major_version )
);

$field_guide_url = sprintf(
	/* translators: %s: WordPress version number. */
	__( 'https://make.wordpress.org/core/wordpress-%s-field-guide/' ),
	WP_Formatting_Functions::sanitize_title( $display_major_version )
);

$release_page_url = sprintf(
	/* translators: %s: WordPress version number. */
	__( 'https://wordpress.org/download/releases/%s/' ),
	WP_Formatting_Functions::sanitize_title( $display_major_version )
);

$version_text = sprintf(
	/* translators: %s: Version number. */
	__( 'WordPress %s' ),
	$display_version
);

require_once ABSPATH . 'wp-admin/admin-header.php';

$show_updates_link = isset( $_GET['updated'] ) && WP_Capabilities_Functions::current_user_can( 'update_core' );

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/about.php',
	array(
		'version_text'          => $version_text,
		'display_major_version' => $display_major_version,
		'release_page_url'      => $release_page_url,
		'release_notes_url'     => $release_notes_url,
		'field_guide_url'       => $field_guide_url,
		'show_updates_link'     => $show_updates_link,
	)
);
return $response->finish( __FILE__ );
