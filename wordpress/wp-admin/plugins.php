<?php
/**
 * Plugins administration panel.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

/**
 * @global string $status   Current plugin status view, set by WP_Plugins_List_Table.
 * @global int    $page     Current page number, set by WP_Plugins_List_Table.
 * @global array  $plugins  Set by WP_Plugins_List_Table::prepare_items().
 * @global int    $user_ID  ID of the current user, set during authentication.
 */
global $status, $page, $plugins, $user_ID;

if ( ! WP_Capabilities_Functions::current_user_can( 'activate_plugins' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to manage plugins for this site.' ) );
}

$wp_list_table = \_get_list_table( 'WP_Plugins_List_Table' );
$pagenum       = $wp_list_table->get_pagenum();

$action = $wp_list_table->current_action();

$plugin = isset( $_REQUEST['plugin'] ) ? WP_Formatting_Functions::wp_unslash( $_REQUEST['plugin'] ) : '';
$s      = isset( $_REQUEST['s'] ) ? urlencode( WP_Formatting_Functions::wp_unslash( $_REQUEST['s'] ) ) : '';

// Clean up request URI from temporary args for screen options/paging uri's to work as expected.
$query_args_to_remove = array(
	'error',
	'deleted',
	'activate',
	'activate-multi',
	'deactivate',
	'deactivate-multi',
	'enabled-auto-update',
	'disabled-auto-update',
	'enabled-auto-update-multi',
	'disabled-auto-update-multi',
	'_error_nonce',
);

$_SERVER['REQUEST_URI'] = WP_Functions_Functions::remove_query_arg( $query_args_to_remove, $_SERVER['REQUEST_URI'] );

WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'updates' );

WP_Plugin_Dependencies::initialize();

if ( $action ) {
	$controller = WP_Page_Controller_Factories::for_page( __FILE__, 'admin-plugins', $_lab_page_factory ?? null )();

	switch ( $action ) {
		case 'activate':
			$controller->activate( $plugin, $status, $page, $s, $_GET );
			exit;

		case 'activate-selected':
			$controller->activate_selected( $plugin, $plugins, $status, $page, $s, $_POST );
			exit;

		case 'update-selected':
			$plugins = $controller->update_selection( $_GET, $_POST );

			// Used in the HTML title tag.
			$title       = __( 'Update Plugins' );
			$parent_file = 'plugins.php';

			WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'updates' );
			require_once ABSPATH . 'wp-admin/admin-header.php';

			$response = $controller->update_response( $title, $plugins );
			global $hook_suffix;
			return WP_Admin_Template_Functions::with_admin_footer( $response, $hook_suffix )->finish( __FILE__, true );

		case 'error_scrape':
			$controller->error_scrape( $plugin );
			exit;

		case 'deactivate':
			$controller->deactivate( $plugin, $status, $page, $s );
			exit;

		case 'deactivate-selected':
			$controller->deactivate_selected( $plugin, $plugins, $status, $page, $s, $_POST );
			exit;

		case 'delete-selected':
			if ( ! $controller->select_for_deletion( $_REQUEST, $plugins, $status, $page, $s ) ) {
				exit;
			}

			require ABSPATH . 'wp-admin/update.php';

			$parent_file = 'plugins.php';

			if ( ! isset( $_REQUEST['verify-delete'] ) ) {
				WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'jquery' );
				require_once ABSPATH . 'wp-admin/admin-header.php';

				$response = $controller->delete_confirmation( $plugins, $plugin );
				global $hook_suffix;
				return WP_Admin_Template_Functions::with_admin_footer( $response, $hook_suffix )->finish( __FILE__, true );
			} else {
				$plugins_to_delete = count( $plugins );
			} // End if verify-delete.

			$controller->delete_selected( $plugins, $plugins_to_delete, $user_ID, $status, $page, $s );
			exit;
		case 'clear-recent-list':
			$controller->clear_recent_list();
			break;

		case 'resume':
			if ( WP_Load_Functions::is_multisite() ) {
				return;
			}

			$controller->resume( $plugin, $status, $page, $s );
			exit;

		case 'enable-auto-update':
		case 'disable-auto-update':
		case 'enable-auto-update-selected':
		case 'disable-auto-update-selected':
			$controller->update_auto_updates( $action, $plugin, $plugins, $status, $page, $s, $_POST );
			exit;

		default:
			if ( isset( $_POST['checked'] ) ) {
				$controller->custom_bulk_action( $action, $plugins, $_POST );
				exit;
			}
			break;
	}
}

$wp_list_table->prepare_items();

WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'plugin-install' );
WP_General_Template_Functions::add_thickbox();

WP_Admin_Screen_Functions::add_screen_option( 'per_page', array( 'default' => 999 ) );

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' =>
				'<p>' . __( 'Plugins extend and expand the functionality of WordPress. Once a plugin is installed, you may activate it or deactivate it here.' ) . '</p>' .
				'<p>' . __( 'The search for installed plugins will search for terms in their name, description, or author.' ) . ' <span id="live-search-desc" class="hide-if-no-js">' . __( 'The search results will be updated as you type.' ) . '</span></p>' .
				'<p>' . sprintf(
					/* translators: %s: WordPress Plugin Directory URL. */
					__( 'If you would like to see more plugins to choose from, click on the &#8220;Add Plugin&#8221; button and you will be able to browse or search for additional plugins from the <a href="%s">WordPress Plugin Directory</a>. Plugins in the WordPress Plugin Directory are designed and developed by third parties, and are compatible with the license WordPress uses. Oh, and they are free!' ),
					__( 'https://wordpress.org/plugins/' )
				) . '</p>',
	)
);
\get_current_screen()->add_help_tab(
	array(
		'id'      => 'compatibility-problems',
		'title'   => __( 'Troubleshooting' ),
		'content' =>
				'<p>' . __( 'Most of the time, plugins play nicely with the core of WordPress and with other plugins. Sometimes, though, a plugin&#8217;s code will get in the way of another plugin, causing compatibility issues. If your site starts doing strange things, this may be the problem. Try deactivating all your plugins and re-activating them in various combinations until you isolate which one(s) caused the issue.' ) . '</p>' .
				'<p>' . sprintf(
					/* translators: %s: WP_PLUGIN_DIR constant value. */
					__( 'If something goes wrong with a plugin and you cannot use WordPress, delete or rename that file in the %s directory and it will be automatically deactivated.' ),
					'<code>' . WP_PLUGIN_DIR . '</code>'
				) . '</p>',
	)
);

$help_sidebar_autoupdates = '';

if ( WP_Capabilities_Functions::current_user_can( 'update_plugins' ) && WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( 'plugin' ) ) {
	\get_current_screen()->add_help_tab(
		array(
			'id'      => 'plugins-themes-auto-updates',
			'title'   => __( 'Auto-updates' ),
			'content' =>
					'<p>' . __( 'Auto-updates can be enabled or disabled for each individual plugin. Plugins with auto-updates enabled will display the estimated date of the next auto-update. Auto-updates depends on the WP-Cron task scheduling system.' ) . '</p>' .
					'<p>' . __( 'Auto-updates are only available for plugins recognized by WordPress.org, or that include a compatible update system.' ) . '</p>' .
					'<p>' . __( 'Please note: Third-party themes and plugins, or custom code, may override WordPress scheduling.' ) . '</p>',
		)
	);

	$help_sidebar_autoupdates = '<p>' . __( '<a href="https://wordpress.org/documentation/article/plugins-themes-auto-updates/">Documentation on Auto-updates</a>' ) . '</p>';
}

if ( WP_Capabilities_Functions::current_user_can( 'install_plugins' ) ) {
	\get_current_screen()->add_help_tab(
		array(
			'id'      => 'plugins-dependencies',
			'title'   => __( 'Dependencies' ),
			'content' =>
				'<p>' . __( 'Plugin Dependencies aims to make the process of installing and activating add-ons (dependents) and the plugins they rely on (dependencies) consistent and easy.' ) . '</p>' .
				'<p>' . __( 'If a required plugin is deleted, a notice will be displayed on the Plugin administration screen informing the user that there is some missing dependencies to install and/or activate. Additionally, each plugin whose dependencies are not met will have an error notice on their plugin row.' ) . '</p>' .
				'<p>' . __( 'If a dependent plugin is missing some dependencies, its activation button will be disabled until the required dependencies are activated.' ) . '</p>',
		)
	);
}

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/manage-plugins/">Documentation on Managing Plugins</a>' ) . '</p>' .
	$help_sidebar_autoupdates .
	'<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>'
);

\get_current_screen()->set_screen_reader_content(
	array(
		'heading_views'      => __( 'Filter plugins list' ),
		'heading_pagination' => __( 'Plugins list navigation' ),
		'heading_list'       => __( 'Plugins list' ),
	)
);

// Used in the HTML title tag.
$title       = __( 'Plugins' );
$parent_file = 'plugins.php';

require_once ABSPATH . 'wp-admin/admin-header.php';

$invalid = WP_Admin_Plugin_Functions::validate_active_plugins();
$list_query = array_intersect_key( $_GET, array_flip( array( '_error_nonce', 'activate', 'activate-multi', 'charsout', 'deactivate', 'deactivate-multi', 'deleted', 'disabled-auto-update', 'disabled-auto-update-multi', 'enabled-auto-update', 'enabled-auto-update-multi', 'error', 'main', 'resume' ) ) );

$consume_delete_result = static function () use ( $user_ID ) {
	$option = 'plugins_delete_result_' . $user_ID;
	$result = \get_option( $option );
	\delete_option( $option );

	return $result;
};

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/plugins.php',
	array(
		'title'                 => &$title,
		'invalid'               => $invalid,
		'list_query'            => $list_query,
		'consume_delete_result' => $consume_delete_result,
		'plugin'                => $plugin,
		'plugins'               => $plugins,
		's'                     => $s,
		'status'                => $status,
		'page'                  => $page,
		'wp_list_table'         => $wp_list_table,
	)
);
return $response->finish( __FILE__ );
