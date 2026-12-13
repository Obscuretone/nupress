<?php
/**
 * Retrieves and creates the wp-config.php file.
 *
 * The permissions for the base directory must allow for writing files in order
 * for the wp-config.php to be created using this page.
 *
 * @package WordPress
 * @subpackage Administration
 */

/**
 * We are installing.
 */
define( 'WP_INSTALLING', true );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

/*
 * Check whether a wp-config.php file already exists, either in the WordPress root
 * or one level above it (but not as part of another installation).
 * This mirrors the lookup in wp-load.php.
 */
if ( file_exists( ABSPATH . 'wp-config.php' ) ) {
	$existing_config_location = 'root';
} elseif ( @file_exists( dirname( ABSPATH ) . '/wp-config.php' ) && ! @file_exists( dirname( ABSPATH ) . '/wp-settings.php' ) ) {
	$existing_config_location = 'parent';
} else {
	$existing_config_location = '';
}

if ( $existing_config_location ) {
	/*
	 * A configuration file already exists, so there is nothing to set up here.
	 * Load WordPress through that file, like any other request would, so that the
	 * site's locale is known and the message below can be translated.
	 */
	require_once ABSPATH . 'wp-load.php';

	WP_Functions_Functions::nocache_headers();

	if ( 'root' === $existing_config_location ) {
		$message = sprintf(
			/* translators: 1: wp-config.php, 2: install.php */
			__( 'The file %1$s already exists. If you need to reset any of the configuration items in this file, please delete it first. You may try <a href="%2$s">installing now</a>.' ),
			'<code>wp-config.php</code>',
			'install.php'
		);
	} else {
		$message = sprintf(
			/* translators: 1: wp-config.php, 2: install.php */
			__( 'The file %1$s already exists one level above your WordPress installation. If you need to reset any of the configuration items in this file, please delete it first. You may try <a href="%2$s">installing now</a>.' ),
			'<code>wp-config.php</code>',
			'install.php'
		);
	}

	\wp_die( '<p>' . $message . '</p>', 409 );
}

/**
 * We are blissfully unaware of anything.
 */
define( 'WP_SETUP_CONFIG', true );

/**
 * Disable error reporting
 *
 * Set this to error_reporting( -1 ) for debugging
 */
error_reporting( 0 );

require ABSPATH . 'wp-settings.php';

/** Load WordPress Administration Upgrade API */
require_once ABSPATH . 'wp-admin/includes/upgrade.php';

/** Load WordPress Translation Installation API */
WP_Admin_Translation_Install_Functions::register_legacy_functions();

WP_Functions_Functions::nocache_headers();

// Support wp-config-sample.php one level up, for the develop repo.
if ( file_exists( ABSPATH . 'wp-config-sample.php' ) ) {
	$config_file = file( ABSPATH . 'wp-config-sample.php' );
} elseif ( file_exists( dirname( ABSPATH ) . '/wp-config-sample.php' ) ) {
	$config_file = file( dirname( ABSPATH ) . '/wp-config-sample.php' );
} else {
	\wp_die(
		sprintf(
			/* translators: %s: wp-config-sample.php */
			__( 'Sorry, I need a %s file to work from. Please re-upload this file to your WordPress installation.' ),
			'<code>wp-config-sample.php</code>'
		)
	);
}

$step = isset( $_GET['step'] ) ? (int) $_GET['step'] : -1;

/**
 * Display setup wp-config.php file header.
 *
 * @ignore
 * @since 2.3.0
 *
 * @param string|string[] $body_classes Class attribute values for the body tag.
 */
function setup_config_display_header( $body_classes = array() ) {
	return WP_Admin_Page_Setup_Config_Functions::setup_config_display_header( $body_classes );
} // End function setup_config_display_header();

/**
 * @global string    $wp_local_package Locale code of the package.
 * @global WP_Locale $wp_locale        WordPress date and time locale object.
 */
$language = '';
if ( ! empty( $_REQUEST['language'] ) ) {
	$language = preg_replace( '/[^a-zA-Z0-9_]/', '', $_REQUEST['language'] );
} elseif ( isset( $GLOBALS['wp_local_package'] ) ) {
	$language = $GLOBALS['wp_local_package'];
}

switch ( $step ) {
	case -1:
		if ( WP_Admin_Translation_Install_Functions::wp_can_install_language_pack() && empty( $language ) ) {
			$languages = WP_Admin_Translation_Install_Functions::wp_get_available_translations();
			if ( $languages ) {
				WP_Admin_Page_Setup_Config_Functions::setup_config_display_header( 'language-chooser' );
				echo '<h1 class="screen-reader-text">Welcome to WordPress</h1>';
				echo '<form id="setup" method="post" action="?step=0">';
				\wp_install_language_form( $languages );
				echo '</form>';
				break;
			}
		}

		// Deliberately fall through if we can't reach the translations API.

	case 0:
		if ( ! empty( $language ) ) {
			$loaded_language = WP_Admin_Translation_Install_Functions::wp_download_language_pack( $language );
			if ( $loaded_language ) {
				WP_L10n_Functions::load_default_textdomain( $loaded_language );
				$GLOBALS['wp_locale'] = WP_Bootstrap_Factory::create_locale();
			}
		}

		WP_Admin_Page_Setup_Config_Functions::setup_config_display_header();
		$step_1 = 'setup-config.php?step=1';
		if ( isset( $_REQUEST['noapi'] ) ) {
			$step_1 .= '&amp;noapi';
		}
		if ( ! empty( $loaded_language ) ) {
			$step_1 .= '&amp;language=' . $loaded_language;
		}
		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/setup-config-welcome.php',
			array( 'step_1' => $step_1 )
		);
		$response->send();
		break;

	case 1:
		WP_L10n_Functions::load_default_textdomain( $language );
		$GLOBALS['wp_locale'] = WP_Bootstrap_Factory::create_locale();

		WP_Admin_Page_Setup_Config_Functions::setup_config_display_header();

		$autofocus = \wp_is_mobile() ? '' : ' autofocus';
		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/setup-config-form.php',
			array( 'autofocus' => $autofocus, 'noapi' => isset( $_GET['noapi'] ), 'language' => $language )
		);
		$response->send();
		\wp_print_scripts( 'password-toggle' );
		break;

	case 2:
		$controller = WP_Page_Controller_Factories::for_page( __FILE__, 'admin-setup-config', $_lab_page_factory ?? null )();
		$controller->configure( $_POST, $_REQUEST, $config_file, $language );
		break;
} // End of the steps switch.
?>
<?php \wp_print_scripts( 'language-chooser' ); ?>
</body>
</html>
