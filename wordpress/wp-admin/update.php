<?php
/**
 * Update/Install Plugin/Theme administration panel.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( ! defined( 'IFRAME_REQUEST' )
	&& isset( $_GET['action'] ) && in_array( $_GET['action'], array( 'update-selected', 'activate-plugin', 'update-selected-themes' ), true )
) {
	define( 'IFRAME_REQUEST', true );
}

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

WP_Upgrader_Factory::load_legacy_classes();

WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'wp-a11y' );

if ( isset( $_GET['action'] ) ) {
	$plugin = isset( $_REQUEST['plugin'] ) ? trim( $_REQUEST['plugin'] ) : '';
	$theme  = isset( $_REQUEST['theme'] ) ? urldecode( $_REQUEST['theme'] ) : '';
	$action = $_REQUEST['action'] ?? '';

	$controller = WP_Page_Controller_Factories::for_page( __FILE__, 'admin-update', $_lab_page_factory ?? null )();

	if ( 'update-selected' === $action ) {
		$plugins = $controller->bulk_selection( 'plugins', $_GET, $_POST );
		list( $url, $nonce ) = $controller->bulk_upgrade_context( 'plugins', $plugins );

		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'updates' );
		\iframe_header();

		$controller->bulk_upgrade( 'plugins', $plugins, $url, $nonce );

		\iframe_footer();

	} elseif ( 'upgrade-plugin' === $action ) {
		$controller->authorize_plugin_upgrade( $plugin );

		// Used in the HTML title tag.
		$title        = __( 'Update Plugin' );
		$parent_file  = 'plugins.php';
		$submenu_file = 'plugins.php';

		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'updates' );
		require_once ABSPATH . 'wp-admin/admin-header.php';

		$controller->upgrade_plugin( $plugin, $title );

		require_once ABSPATH . 'wp-admin/admin-footer.php';

	} elseif ( 'activate-plugin' === $action ) {
		if ( $controller->reactivate_plugin( $plugin, $_GET ) ) {
			exit;
		}
		\iframe_header( __( 'Plugin Reactivation' ) );
		$failure  = isset( $_GET['failure'] );
		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/update-reactivation.php',
			array(
				'success' => isset( $_GET['success'] ),
				'failure' => $failure,
			)
		);
		$response->send();

		if ( $failure ) {
			error_reporting( E_CORE_ERROR | E_CORE_WARNING | E_COMPILE_ERROR | E_ERROR | E_WARNING | E_PARSE | E_USER_ERROR | E_USER_WARNING | E_RECOVERABLE_ERROR );
			ini_set( 'display_errors', true ); // Ensure that fatal errors are displayed.
			\wp_register_plugin_realpath( WP_PLUGIN_DIR . '/' . $plugin );
			include WP_PLUGIN_DIR . '/' . $plugin;
		}
		\iframe_footer();
	} elseif ( 'install-plugin' === $action ) {
		$api = $controller->plugin_installation( $plugin );

		// Used in the HTML title tag.
		$title        = __( 'Plugin Installation' );
		$parent_file  = 'plugins.php';
		$submenu_file = 'plugin-install.php';

		require_once ABSPATH . 'wp-admin/admin-header.php';

		$controller->install_plugin( $plugin, $api, $title, $_GET );

		require_once ABSPATH . 'wp-admin/admin-footer.php';

	} elseif ( 'upload-plugin' === $action ) {
		$file_upload = $controller->prepare_plugin_upload( $_FILES );

		// Used in the HTML title tag.
		$title        = __( 'Upload Plugin' );
		$parent_file  = 'plugins.php';
		$submenu_file = 'plugin-install.php';

		require_once ABSPATH . 'wp-admin/admin-header.php';

		$controller->upload_plugin( $file_upload, $title, $_GET );

		require_once ABSPATH . 'wp-admin/admin-footer.php';

	} elseif ( 'upload-plugin-cancel-overwrite' === $action ) {
		$controller->cancel_plugin_upload( $_GET );
		wp_redirect( WP_Link_Template_Functions::self_admin_url( 'plugin-install.php' ) );
		exit;
	} elseif ( 'upgrade-theme' === $action ) {

		$controller->authorize_theme_upgrade( $theme );

		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'updates' );

		// Used in the HTML title tag.
		$title        = __( 'Update Theme' );
		$parent_file  = 'themes.php';
		$submenu_file = 'themes.php';

		require_once ABSPATH . 'wp-admin/admin-header.php';

		$controller->upgrade_theme( $theme, $title );

		require_once ABSPATH . 'wp-admin/admin-footer.php';
	} elseif ( 'update-selected-themes' === $action ) {
		$themes = $controller->bulk_selection( 'themes', $_GET, $_POST );
		list( $url, $nonce ) = $controller->bulk_upgrade_context( 'themes', $themes );

		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'updates' );
		\iframe_header();

		$controller->bulk_upgrade( 'themes', $themes, $url, $nonce );

		\iframe_footer();

	} elseif ( 'install-theme' === $action ) {
		$api = $controller->theme_installation( $theme );

		// Used in the HTML title tag.
		$title        = __( 'Install Themes' );
		$parent_file  = 'themes.php';
		$submenu_file = 'theme-install.php';

		require_once ABSPATH . 'wp-admin/admin-header.php';

		$controller->install_theme( $theme, $plugin, $api, $title );

		require_once ABSPATH . 'wp-admin/admin-footer.php';

	} elseif ( 'upload-theme' === $action ) {
		$file_upload = $controller->prepare_theme_upload( $_FILES );

		// Used in the HTML title tag.
		$title        = __( 'Upload Theme' );
		$parent_file  = 'themes.php';
		$submenu_file = 'theme-install.php';

		require_once ABSPATH . 'wp-admin/admin-header.php';

		$controller->upload_theme( $file_upload, $title, $_GET );

		require_once ABSPATH . 'wp-admin/admin-footer.php';

	} elseif ( 'upload-theme-cancel-overwrite' === $action ) {
		$controller->cancel_theme_upload( $_GET );
		wp_redirect( WP_Link_Template_Functions::self_admin_url( 'theme-install.php' ) );
		exit;
	} else {
		/**
		 * Fires when a custom plugin or theme update request is received.
		 *
		 * The dynamic portion of the hook name, `$action`, refers to the action
		 * provided in the request for wp-admin/update.php. Can be used to
		 * provide custom update functionality for themes and plugins.
		 *
		 * @since 2.8.0
		 */
		do_action( "update-custom_{$action}" ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
	}
}
