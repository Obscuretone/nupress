<?php
/**
 * Theme file editor administration panel.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( WP_Load_Functions::is_multisite() && ! \is_network_admin() ) {
	wp_redirect( WP_Link_Template_Functions::network_admin_url( 'theme-editor.php' ) );
	exit;
}

if ( ! WP_Capabilities_Functions::current_user_can( 'edit_themes' ) ) {
	\wp_die( '<p>' . __( 'Sorry, you are not allowed to edit templates for this site.' ) . '</p>' );
}

// Used in the HTML title tag.
$title       = __( 'Edit Themes' );
$parent_file = 'themes.php';

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' =>
				'<p>' . __( 'You can use the theme file editor to edit the individual CSS and PHP files which make up your theme.' ) . '</p>' .
				'<p>' . __( 'Begin by choosing a theme to edit from the dropdown menu and clicking the Select button. A list then appears of the theme&#8217;s template files. Clicking once on any file name causes the file to appear in the large Editor box.' ) . '</p>' .
				'<p>' . __( 'For PHP files, you can use the documentation dropdown to select from functions recognized in that file. Look Up takes you to a web page with reference material about that particular function.' ) . '</p>' .
				'<p id="editor-keyboard-trap-help-1">' . __( 'When using a keyboard to navigate:' ) . '</p>' .
				'<ul>' .
				'<li id="editor-keyboard-trap-help-2">' . __( 'In the editing area, the Tab key enters a tab character.' ) . '</li>' .
				'<li id="editor-keyboard-trap-help-3">' . __( 'To move away from this area, press the Esc key followed by the Tab key.' ) . '</li>' .
				'<li id="editor-keyboard-trap-help-4">' . __( 'Screen reader users: when in forms mode, you may need to press the Esc key twice.' ) . '</li>' .
				'</ul>' .
				'<p>' . __( 'After typing in your edits, click Update File.' ) . '</p>' .
				'<p>' . __( '<strong>Advice:</strong> Think very carefully about your site crashing if you are live-editing the theme currently in use.' ) . '</p>' .
				'<p>' . sprintf(
					/* translators: %s: Link to documentation on child themes. */
					__( 'Upgrading to a newer version of the same theme will override changes made here. To avoid this, consider creating a <a href="%s">child theme</a> instead.' ),
					__( 'https://developer.wordpress.org/themes/advanced-topics/child-themes/' )
				) . '</p>' .
				( \is_network_admin() ? '<p>' . __( 'Any edits to files from this screen will be reflected on all sites in the network.' ) . '</p>' : '' ),
	)
);

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://developer.wordpress.org/themes/">Documentation on Theme Development</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/appearance-theme-file-editor-screen/">Documentation on Editing Themes</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://developer.wordpress.org/advanced-administration/wordpress/edit-files/">Documentation on Editing Files</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://developer.wordpress.org/themes/basics/template-tags/">Documentation on Template Tags</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>'
);

$action = ! empty( $_REQUEST['action'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['action'] ) : '';
$theme  = ! empty( $_REQUEST['theme'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['theme'] ) : '';
$file   = ! empty( $_REQUEST['file'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['file'] ) : '';
$error  = ! empty( $_REQUEST['error'] );

if ( $theme ) {
	$stylesheet = $theme;
} else {
	$stylesheet = WP_Theme_Functions::get_stylesheet();
}

$theme = \wp_get_theme( $stylesheet );

if ( ! $theme->exists() ) {
	\wp_die( __( 'The requested theme does not exist.' ) );
}

if ( $theme->errors() && 'theme_no_stylesheet' === $theme->errors()->get_error_code() ) {
	\wp_die( __( 'The requested theme does not exist.' ) . ' ' . $theme->errors()->get_error_message() );
}

$allowed_files = array();
$style_files   = array();

$file_types = WP_Admin_File_Functions::wp_get_theme_file_editable_extensions( $theme );

foreach ( $file_types as $type ) {
	switch ( $type ) {
		case 'php':
			$allowed_files += $theme->get_files( 'php', -1 );
			break;
		case 'css':
			$style_files                = $theme->get_files( 'css', -1 );
			$allowed_files['style.css'] = $style_files['style.css'];
			$allowed_files             += $style_files;
			break;
		default:
			$allowed_files += $theme->get_files( $type, -1 );
			break;
	}
}

// Move functions.php and style.css to the top.
if ( isset( $allowed_files['functions.php'] ) ) {
	$allowed_files = array( 'functions.php' => $allowed_files['functions.php'] ) + $allowed_files;
}
if ( isset( $allowed_files['style.css'] ) ) {
	$allowed_files = array( 'style.css' => $allowed_files['style.css'] ) + $allowed_files;
}

if ( empty( $file ) ) {
	$relative_file = 'style.css';
	$file          = $allowed_files['style.css'];
} else {
	$relative_file = WP_Formatting_Functions::wp_unslash( $file );
	$file          = $theme->get_stylesheet_directory() . '/' . $relative_file;
}

WP_Admin_File_Functions::validate_file_to_edit( $file, $allowed_files );

// Handle fallback editing of file when JavaScript is not available.
$edit_error     = null;
$posted_content = null;

if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
	$edit_result = \wp_edit_theme_plugin_file( WP_Formatting_Functions::wp_unslash( $_POST ) );

	if ( WP_Load_Functions::is_wp_error( $edit_result ) ) {
		$edit_error = $edit_result;

		if ( check_ajax_referer( 'edit-theme_' . $stylesheet . '_' . $relative_file, 'nonce', false ) && isset( $_POST['newcontent'] ) ) {
			$posted_content = WP_Formatting_Functions::wp_unslash( $_POST['newcontent'] );
		}
	} else {
		wp_redirect(
			\add_query_arg(
				array(
					'a'     => 1, // This means "success" for some reason.
					'theme' => $stylesheet,
					'file'  => $relative_file,
				),
				WP_Link_Template_Functions::admin_url( 'theme-editor.php' )
			)
		);
		exit;
	}
}

$settings = array(
	'codeEditor' => WP_General_Template_Functions::wp_enqueue_code_editor( compact( 'file' ) ),
);
WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'wp-theme-plugin-editor' );
WP_Functions_Wp_Scripts_Functions::wp_add_inline_script( 'wp-theme-plugin-editor', sprintf( 'jQuery( function( $ ) { wp.themePluginEditor.init( $( "#template" ), %s ); } )', WP_Functions_Functions::wp_json_encode( $settings, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) ) );
WP_Functions_Wp_Scripts_Functions::wp_add_inline_script( 'wp-theme-plugin-editor', 'wp.themePluginEditor.themeOrPlugin = "theme";' );

require_once ABSPATH . 'wp-admin/admin-header.php';

WP_Admin_Misc_Functions::update_recently_edited( $file );

if ( ! is_file( $file ) ) {
	$error = true;
}

$content = '';
if ( ! empty( $posted_content ) ) {
	$content = $posted_content;
} elseif ( ! $error && filesize( $file ) > 0 ) {
	$f       = fopen( $file, 'r' );
	$content = fread( $f, filesize( $file ) );

	if ( str_ends_with( $file, '.php' ) ) {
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
}

$file_show = array_search( $file, array_filter( $allowed_files ), true );

$is_stylesheet = preg_match( '/\.css$/', $file );

$dismissed_pointers = explode( ',', (string) WP_User_Functions::get_user_meta( WP_User_Functions::get_current_user_id(), 'dismissed_wp_pointers', true ) );
$show_editor_warning = ! in_array( 'theme_editor_notice', $dismissed_pointers, true );
$return_url          = '';
if ( $show_editor_warning ) {
	// Get a back URL.
	$referer = \wp_get_referer();

	$excluded_referer_basenames = array( 'theme-editor.php', 'wp-login.php' );

	$return_url = WP_Link_Template_Functions::admin_url( '/' );
	if ( $referer ) {
		$referer_path = parse_url( $referer, PHP_URL_PATH );
		if ( is_string( $referer_path ) && ! in_array( basename( $referer_path ), $excluded_referer_basenames, true ) ) {
			$return_url = $referer;
		}
	}
}

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/theme-editor.php',
	array(
		'title'                   => &$title,
		'file_updated'            => isset( $_GET['a'] ),
		'edit_error'              => $edit_error,
		'is_stylesheet'           => $is_stylesheet,
		'has_minified_stylesheet' => $is_stylesheet && file_exists( preg_replace( '/\.css$/', '.min.css', $file ) ),
		'themes'                  => \wp_get_themes( array( 'errors' => null ) ),
		'theme_active'            => \wp_get_theme()->get( 'Name' ) === $theme->display( 'Name' ),
		'theme'                   => $theme,
		'stylesheet'              => $stylesheet,
		'file_show'               => $file_show,
		'allowed_files'           => $allowed_files,
		'error'                   => $error,
		'relative_file'           => $relative_file,
		'content'                 => $content,
		'docs_select'             => $docs_select ?? '',
		'editing_parent_theme'    => \is_child_theme() && $theme->get_stylesheet() === WP_Theme_Functions::get_template(),
		'file_writable'           => is_writable( $file ),
		'show_editor_warning'     => $show_editor_warning,
		'return_url'              => $return_url,
	)
);
$response->send();
