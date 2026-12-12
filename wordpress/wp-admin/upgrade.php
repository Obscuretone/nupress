<?php
/**
 * Upgrade WordPress Page.
 *
 * @package WordPress
 * @subpackage Administration
 */

/**
 * We are upgrading WordPress.
 *
 * @since 1.5.1
 * @var bool
 */
define( 'WP_INSTALLING', true );

/** Load WordPress Bootstrap */
require dirname( __DIR__ ) . '/wp-load.php';

WP_Functions_Functions::nocache_headers();

require_once ABSPATH . 'wp-admin/includes/upgrade.php';

WP_Option_Functions::delete_site_transient( 'update_core' );

$step = $_GET['step'] ?? 0;

// Do it. No output.
if ( 'upgrade_db' === $step ) {
	wp_upgrade();
	die( '0' );
}

/**
 * @global string   $wp_version              The WordPress version string.
 * @global string   $required_php_version    The minimum required PHP version string.
 * @global string[] $required_php_extensions The names of required PHP extensions.
 * @global string   $required_mysql_version  The minimum required MySQL version string.
 * @global wpdb     $wpdb                    WordPress database abstraction object.
 */
global $wp_version, $required_php_version, $required_php_extensions, $required_mysql_version, $wpdb;

$step = (int) $step;

$php_version   = PHP_VERSION;
$mysql_version = $wpdb->db_version();
$php_compat    = version_compare( $php_version, $required_php_version, '>=' );
if ( file_exists( WP_CONTENT_DIR . '/db.php' ) && empty( $wpdb->is_mysql ) ) {
	$mysql_compat = true;
} else {
	$mysql_compat = version_compare( $mysql_version, $required_mysql_version, '>=' );
}

$version_url = sprintf(
/* translators: %s: WordPress version. */
WP_Formatting_Functions::esc_url( __( 'https://wordpress.org/documentation/wordpress-version/version-%s/' ) ),
WP_Formatting_Functions::sanitize_title( $wp_version )
);

$missing_extensions = array();

if ( isset( $required_php_extensions ) && is_array( $required_php_extensions ) ) {
	foreach ( $required_php_extensions as $extension ) {
		if ( extension_loaded( $extension ) ) {
			continue;
		}

		$missing_extensions[] = sprintf(
			/* translators: 1: URL to WordPress release notes, 2: WordPress version number, 3: The PHP extension name needed. */
			__( 'You cannot upgrade because <a href="%1$s">WordPress %2$s</a> requires the %3$s PHP extension.' ),
			$version_url,
			$wp_version,
			$extension
		);
	}
}

WP_Page_Response::for_headers( array( 'Content-Type: ' . \get_option( 'html_type' ) . '; charset=' . \get_option( 'blog_charset' ) ) )->send();

$up_to_date            = (int) \get_option( 'db_version' ) === $wp_db_version || ! \is_blog_installed();
$compatibility_message = null;
$home                  = '';
$goback                = '';
$backto                = '';
$upgrade_output        = '';

if ( ! $up_to_date && ( ! $php_compat || ! $mysql_compat ) ) {
	$php_update_message = '</p><p>' . sprintf(
		/* translators: %s: URL to Update PHP page. */
		__( '<a href="%s">Learn more about updating PHP</a>.' ),
		WP_Formatting_Functions::esc_url( WP_Functions_Functions::wp_get_update_php_url() )
	);

	$annotation = WP_Functions_Functions::wp_get_update_php_annotation();

	if ( $annotation ) {
		$php_update_message .= '</p><p><em>' . $annotation . '</em>';
	}

	if ( ! $mysql_compat && ! $php_compat ) {
		$compatibility_message = sprintf(
			/* translators: 1: URL to WordPress release notes, 2: WordPress version number, 3: Minimum required PHP version number, 4: Minimum required MySQL version number, 5: Current PHP version number, 6: Current MySQL version number. */
			__( 'You cannot update because <a href="%1$s">WordPress %2$s</a> requires PHP version %3$s or higher and MySQL version %4$s or higher. You are running PHP version %5$s and MySQL version %6$s.' ),
			$version_url,
			$wp_version,
			$required_php_version,
			$required_mysql_version,
			$php_version,
			$mysql_version
		) . $php_update_message;
	} elseif ( ! $php_compat ) {
		$compatibility_message = sprintf(
			/* translators: 1: URL to WordPress release notes, 2: WordPress version number, 3: Minimum required PHP version number, 4: Current PHP version number. */
			__( 'You cannot update because <a href="%1$s">WordPress %2$s</a> requires PHP version %3$s or higher. You are running version %4$s.' ),
			$version_url,
			$wp_version,
			$required_php_version,
			$php_version
		) . $php_update_message;
	} elseif ( ! $mysql_compat ) {
		$compatibility_message = sprintf(
			/* translators: 1: URL to WordPress release notes, 2: WordPress version number, 3: Minimum required MySQL version number, 4: Current MySQL version number. */
			__( 'You cannot update because <a href="%1$s">WordPress %2$s</a> requires MySQL version %3$s or higher. You are running version %4$s.' ),
			$version_url,
			$wp_version,
			$required_mysql_version,
			$mysql_version
		);
	}

} elseif ( $up_to_date ) {
	$home = \get_option( 'home' );
} elseif ( ! $missing_extensions ) {
	switch ( $step ) {
		case 0:
			$goback = \wp_get_referer();
			if ( $goback ) {
				$goback = WP_Formatting_Functions::sanitize_url( $goback );
				$goback = urlencode( $goback );
			}
			break;
		case 1:
			ob_start();
			wp_upgrade();
			$upgrade_output = ob_get_clean();

			$backto = ! empty( $_GET['backto'] ) ? WP_Formatting_Functions::wp_unslash( urldecode( $_GET['backto'] ) ) : \__get_option( 'home' ) . '/';
			$backto = WP_Formatting_Functions::esc_url( $backto );
			$backto = wp_validate_redirect( $backto, \__get_option( 'home' ) . '/' );
			break;
	}
}

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/upgrade.php',
	array(
		'up_to_date'            => $up_to_date,
		'compatibility_message' => $compatibility_message,
		'missing_extensions'    => $missing_extensions,
		'home'                  => $home,
		'step'                  => $step,
		'goback'                => $goback,
		'backto'                => $backto,
		'upgrade_output'        => $upgrade_output,
	)
);
$response->send();
