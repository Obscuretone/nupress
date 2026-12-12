<?php
/**
 * Edit plugin file editor administration panel.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( WP_Load_Functions::is_multisite() && ! \is_network_admin() ) {
	wp_redirect( WP_Link_Template_Functions::network_admin_url( 'plugin-editor.php' ) );
	exit;
}

if ( ! WP_Capabilities_Functions::current_user_can( 'edit_plugins' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to edit plugins for this site.' ) );
}

// Used in the HTML title tag.
$title       = __( 'Edit Plugins' );
$parent_file = 'plugins.php';

$plugins = WP_Admin_Plugin_Functions::get_plugins();

if ( empty( $plugins ) ) {
	require_once ABSPATH . 'wp-admin/admin-header.php';
	$response = WP_Page_Response::for_view(
		ABSPATH . 'views/wp-admin/plugin-editor-empty.php',
		array( 'title' => &$title )
	);
	$response->send();
	exit;
}

$file   = '';
$plugin = '';
if ( isset( $_REQUEST['file'] ) ) {
	$file = WP_Formatting_Functions::wp_unslash( $_REQUEST['file'] );
}

if ( isset( $_REQUEST['plugin'] ) ) {
	$plugin = WP_Formatting_Functions::wp_unslash( $_REQUEST['plugin'] );
}

if ( empty( $plugin ) ) {
	if ( $file ) {

		// Locate the plugin for a given plugin file being edited.
		$file_dirname = dirname( $file );
		foreach ( array_keys( $plugins ) as $plugin_candidate ) {
			if ( $plugin_candidate === $file || ( '.' !== $file_dirname && dirname( $plugin_candidate ) === $file_dirname ) ) {
				$plugin = $plugin_candidate;
				break;
			}
		}

		// Fallback to the file as the plugin.
		if ( empty( $plugin ) ) {
			$plugin = $file;
		}
	} else {
		$plugin = array_key_first( $plugins );
	}
}

$plugin_files = WP_Admin_Plugin_Functions::get_plugin_files( $plugin );

if ( empty( $file ) ) {
	$file = $plugin_files[0];
}

$file      = WP_Admin_File_Functions::validate_file_to_edit( $file, $plugin_files );
$real_file = WP_PLUGIN_DIR . '/' . $file;

$plugin_data = WP_Admin_Plugin_Functions::get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin_files[0] );
$plugin_name = $plugin_data['Name'];

// Handle fallback editing of file when JavaScript is not available.
$edit_error     = null;
$posted_content = null;

if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
	$edit_result = \wp_edit_theme_plugin_file( WP_Formatting_Functions::wp_unslash( $_POST ) );

	if ( WP_Load_Functions::is_wp_error( $edit_result ) ) {
		$edit_error = $edit_result;

		if ( check_ajax_referer( 'edit-plugin_' . $file, 'nonce', false ) && isset( $_POST['newcontent'] ) ) {
			$posted_content = WP_Formatting_Functions::wp_unslash( $_POST['newcontent'] );
		}
	} else {
		wp_redirect(
			\add_query_arg(
				array(
					'a'      => 1, // This means "success" for some reason.
					'plugin' => $plugin,
					'file'   => $file,
				),
				WP_Link_Template_Functions::admin_url( 'plugin-editor.php' )
			)
		);
		exit;
	}
}

// List of allowable extensions.
$editable_extensions = WP_Admin_File_Functions::wp_get_plugin_file_editable_extensions( $plugin );

if ( ! is_file( $real_file ) ) {
	\wp_die( sprintf( '<p>%s</p>', __( 'File does not exist! Please double check the name and try again.' ) ) );
} else {
	// Get the extension of the file.
	if ( preg_match( '/\.([^.]+)$/', $real_file, $matches ) ) {
		$extension = strtolower( $matches[1] );

		// If extension is not in the acceptable list, skip it.
		if ( ! in_array( $extension, $editable_extensions, true ) ) {
			\wp_die( sprintf( '<p>%s</p>', __( 'Files of this type are not editable.' ) ) );
		}
	}
}

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' =>
				'<p>' . __( 'You can use the plugin file editor to make changes to any of your plugins&#8217; individual PHP files. Be aware that if you make changes, plugins updates will overwrite your customizations.' ) . '</p>' .
				'<p>' . __( 'Choose a plugin to edit from the dropdown menu and click the Select button. Click once on any file name to load it in the editor, and make your changes. Do not forget to save your changes (Update File) when you are finished.' ) . '</p>' .
				'<p>' . __( 'The documentation menu below the editor lists the PHP functions recognized in the plugin file. Clicking Look Up takes you to a web page about that particular function.' ) . '</p>' .
				'<p id="editor-keyboard-trap-help-1">' . __( 'When using a keyboard to navigate:' ) . '</p>' .
				'<ul>' .
				'<li id="editor-keyboard-trap-help-2">' . __( 'In the editing area, the Tab key enters a tab character.' ) . '</li>' .
				'<li id="editor-keyboard-trap-help-3">' . __( 'To move away from this area, press the Esc key followed by the Tab key.' ) . '</li>' .
				'<li id="editor-keyboard-trap-help-4">' . __( 'Screen reader users: when in forms mode, you may need to press the Esc key twice.' ) . '</li>' .
				'</ul>' .
				'<p>' . __( 'If you want to make changes but do not want them to be overwritten when the plugin is updated, you may be ready to think about writing your own plugin. For information on how to edit plugins, write your own from scratch, or just better understand their anatomy, check out the links below.' ) . '</p>' .
				( \is_network_admin() ? '<p>' . __( 'Any edits to files from this screen will be reflected on all sites in the network.' ) . '</p>' : '' ),
	)
);

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://developer.wordpress.org/advanced-administration/plugins/editor-screen/">Documentation on Editing Plugins</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://developer.wordpress.org/plugins/">Documentation on Writing Plugins</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>'
);

$settings = array(
	'codeEditor' => WP_General_Template_Functions::wp_enqueue_code_editor( array( 'file' => $real_file ) ),
);
WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'wp-theme-plugin-editor' );
WP_Functions_Wp_Scripts_Functions::wp_add_inline_script( 'wp-theme-plugin-editor', sprintf( 'jQuery( function( $ ) { wp.themePluginEditor.init( $( "#template" ), %s ); } )', WP_Functions_Functions::wp_json_encode( $settings, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) ) );
WP_Functions_Wp_Scripts_Functions::wp_add_inline_script( 'wp-theme-plugin-editor', 'wp.themePluginEditor.themeOrPlugin = "plugin";' );

require_once ABSPATH . 'wp-admin/admin-header.php';

WP_Admin_Misc_Functions::update_recently_edited( WP_PLUGIN_DIR . '/' . $file );

if ( ! empty( $posted_content ) ) {
	$content = $posted_content;
} else {
	$content = file_get_contents( $real_file );
}

if ( str_ends_with( $real_file, '.php' ) ) {
	$functions = WP_Admin_Misc_Functions::wp_doc_link_parse( $content );

	if ( ! empty( $functions ) ) {
		$docs_select  = '<select name="docs-list" id="docs-list">';
		$docs_select .= '<option value="">' . esc_html__( 'Function Name&hellip;' ) . '</option>';

		foreach ( $functions as $function ) {
			$docs_select .= '<option value="' . WP_Formatting_Functions::esc_attr( $function ) . '">' . WP_Formatting_Functions::esc_html( $function ) . '()</option>';
		}

		$docs_select .= '</select>';
	}
}

$content = WP_Formatting_Functions::esc_textarea( $content );

$plugin_editable_files = array();
foreach ( $plugin_files as $plugin_file ) {
	if ( preg_match( '/\.([^.]+)$/', $plugin_file, $matches ) && in_array( $matches[1], $editable_extensions, true ) ) {
		$plugin_editable_files[] = $plugin_file;
	}
}

$dismissed_pointers = explode( ',', (string) WP_User_Functions::get_user_meta( WP_User_Functions::get_current_user_id(), 'dismissed_wp_pointers', true ) );
$show_editor_warning = ! in_array( 'plugin_editor_notice', $dismissed_pointers, true );
$return_url = '';
if ( $show_editor_warning ) {
	// Get a back URL.
	$referer = \wp_get_referer();

	$excluded_referer_basenames = array( 'plugin-editor.php', 'wp-login.php' );

	$return_url = WP_Link_Template_Functions::admin_url( '/' );
	if ( $referer ) {
		$referer_path = parse_url( $referer, PHP_URL_PATH );
		if ( is_string( $referer_path ) && ! in_array( basename( $referer_path ), $excluded_referer_basenames, true ) ) {
			$return_url = $referer;
		}
	}
}

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/plugin-editor.php',
	array(
		'title'                 => &$title,
		'file_updated'          => isset( $_GET['a'] ),
		'edit_error'            => $edit_error,
		'plugin_active'         => WP_Admin_Plugin_Functions::is_plugin_active( $plugin ),
		'file_writable'         => is_writable( $real_file ),
		'plugin_name'           => $plugin_name,
		'file'                  => $file,
		'plugin'                => $plugin,
		'plugins'               => $plugins,
		'plugin_editable_files' => $plugin_editable_files,
		'content'               => $content,
		'docs_select'           => $docs_select ?? '',
		'show_editor_warning'   => $show_editor_warning,
		'return_url'            => $return_url,
	)
);
$response->send();
