<?php
/**
 * Themes administration panel.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( ! WP_Capabilities_Functions::current_user_can( 'switch_themes' ) && ! WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) ) {
	\wp_die(
		'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
		'<p>' . __( 'Sorry, you are not allowed to edit theme options on this site.' ) . '</p>',
		403
	);
}

if ( WP_Capabilities_Functions::current_user_can( 'switch_themes' ) && isset( $_GET['action'] ) ) {
	if ( 'activate' === $_GET['action'] ) {
		check_admin_referer( 'switch-theme_' . $_GET['stylesheet'] );
		$theme = \wp_get_theme( $_GET['stylesheet'] );

		if ( ! $theme->exists() || ! $theme->is_allowed() ) {
			\wp_die(
				'<h1>' . __( 'An error occurred.' ) . '</h1>' .
				'<p>' . __( 'The requested theme does not exist.' ) . '</p>',
				403
			);
		}

		\switch_theme( $theme->get_stylesheet() );
		wp_redirect( WP_Link_Template_Functions::admin_url( 'themes.php?activated=true' ) );
		exit;
	} elseif ( 'resume' === $_GET['action'] ) {
		check_admin_referer( 'resume-theme_' . $_GET['stylesheet'] );
		$theme = \wp_get_theme( $_GET['stylesheet'] );

		if ( ! WP_Capabilities_Functions::current_user_can( 'resume_theme', $_GET['stylesheet'] ) ) {
			\wp_die(
				'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
				'<p>' . __( 'Sorry, you are not allowed to resume this theme.' ) . '</p>',
				403
			);
		}

		$result = \resume_theme( $theme->get_stylesheet(), WP_Link_Template_Functions::self_admin_url( 'themes.php?error=resuming' ) );

		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			\wp_die( $result );
		}

		wp_redirect( WP_Link_Template_Functions::admin_url( 'themes.php?resumed=true' ) );
		exit;
	} elseif ( 'delete' === $_GET['action'] ) {
		check_admin_referer( 'delete-theme_' . $_GET['stylesheet'] );
		$theme = \wp_get_theme( $_GET['stylesheet'] );

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_themes' ) ) {
			\wp_die(
				'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
				'<p>' . __( 'Sorry, you are not allowed to delete this item.' ) . '</p>',
				403
			);
		}

		if ( ! $theme->exists() ) {
			\wp_die(
				'<h1>' . __( 'An error occurred while deleting the theme.' ) . '</h1>' .
				'<p>' . __( 'The requested theme does not exist.' ) . '</p>',
				403
			);
		}

		$active = \wp_get_theme();
		if ( $active->get( 'Template' ) === $_GET['stylesheet'] ) {
			wp_redirect( WP_Link_Template_Functions::admin_url( 'themes.php?delete-active-child=true' ) );
		} else {
			\delete_theme( $_GET['stylesheet'] );
			wp_redirect( WP_Link_Template_Functions::admin_url( 'themes.php?deleted=true' ) );
		}
		exit;
	} elseif ( 'enable-auto-update' === $_GET['action'] ) {
		if ( ! ( WP_Capabilities_Functions::current_user_can( 'update_themes' ) && WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( 'theme' ) ) ) {
			\wp_die( __( 'Sorry, you are not allowed to enable themes automatic updates.' ) );
		}

		check_admin_referer( 'updates' );

		$all_items    = \wp_get_themes();
		$auto_updates = (array) WP_Option_Functions::get_site_option( 'auto_update_themes', array() );

		$auto_updates[] = $_GET['stylesheet'];
		$auto_updates   = array_unique( $auto_updates );
		// Remove themes that have been deleted since the site option was last updated.
		$auto_updates = array_intersect( $auto_updates, array_keys( $all_items ) );

		WP_Option_Functions::update_site_option( 'auto_update_themes', $auto_updates );

		wp_redirect( WP_Link_Template_Functions::admin_url( 'themes.php?enabled-auto-update=true' ) );

		exit;
	} elseif ( 'disable-auto-update' === $_GET['action'] ) {
		if ( ! ( WP_Capabilities_Functions::current_user_can( 'update_themes' ) && WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( 'theme' ) ) ) {
			\wp_die( __( 'Sorry, you are not allowed to disable themes automatic updates.' ) );
		}

		check_admin_referer( 'updates' );

		$all_items    = \wp_get_themes();
		$auto_updates = (array) WP_Option_Functions::get_site_option( 'auto_update_themes', array() );

		$auto_updates = array_diff( $auto_updates, array( $_GET['stylesheet'] ) );
		// Remove themes that have been deleted since the site option was last updated.
		$auto_updates = array_intersect( $auto_updates, array_keys( $all_items ) );

		WP_Option_Functions::update_site_option( 'auto_update_themes', $auto_updates );

		wp_redirect( WP_Link_Template_Functions::admin_url( 'themes.php?disabled-auto-update=true' ) );

		exit;
	}
}

// Used in the HTML title tag.
$title       = __( 'Themes' );
$parent_file = 'themes.php';

// Help tab: Overview.
if ( WP_Capabilities_Functions::current_user_can( 'switch_themes' ) ) {
	$help_overview = '<p>' . __( 'This screen is used for managing your installed themes. Aside from the default theme(s) included with your WordPress installation, themes are designed and developed by third parties.' ) . '</p>' .
		'<p>' . __( 'From this screen you can:' ) . '</p>' .
		'<ul><li>' . __( 'Hover or tap to see Activate and Live Preview buttons.' ) . '</li>' .
		'<li>' . __( 'Click Customize for the active theme or Live Preview for any other theme to see a live preview.' ) . '</li>' .
		'<li>' . __( 'Click on a theme to open the Theme Details dialog and see the theme name, version, author, description, tags, and the Delete link.' ) . '</li>' .
		'<li>' . __( 'Use the buttons at the top of the dialog, or <code>alt</code>/<code>option</code> plus the left or right arrow keys on your keyboard, to navigate between themes quickly.' ) . '</li></ul>' .
		'<p>' . __( 'The active theme is displayed highlighted as the first theme.' ) . '</p>' .
		'<p>' . __( 'The search for installed themes will search for terms in their name, description, author, or tag.' ) . ' <span id="live-search-desc">' . __( 'The search results will be updated as you type.' ) . '</span></p>';

	\get_current_screen()->add_help_tab(
		array(
			'id'      => 'overview',
			'title'   => __( 'Overview' ),
			'content' => $help_overview,
		)
	);
} // End if 'switch_themes'.

// Help tab: Adding Themes.
if ( WP_Capabilities_Functions::current_user_can( 'install_themes' ) ) {
	if ( WP_Load_Functions::is_multisite() ) {
		$help_install = '<p>' . __( 'Installing themes on Multisite can only be done from the Network Admin section.' ) . '</p>';
	} else {
		$help_install = '<p>' . sprintf(
			/* translators: %s: https://wordpress.org/themes/ */
			__( 'If you would like to see more themes to choose from, click on the &#8220;Add Theme&#8221; button and you will be able to browse or search for additional themes from the <a href="%s">WordPress Theme Directory</a>. Themes in the WordPress Theme Directory are designed and developed by third parties, and are compatible with the license WordPress uses. Oh, and they are free!' ),
			__( 'https://wordpress.org/themes/' )
		) . '</p>';
	}

	\get_current_screen()->add_help_tab(
		array(
			'id'      => 'adding-themes',
			'title'   => __( 'Adding Themes' ),
			'content' => $help_install,
		)
	);
} // End if 'install_themes'.

// Help tab: Previewing and Customizing.
if ( WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) && WP_Capabilities_Functions::current_user_can( 'customize' ) ) {
	$help_customize =
		'<p>' . __( 'Tap or hover on any theme then click the Live Preview button to see a live preview of that theme and change theme options in a separate, full-screen view. You can also find a Live Preview button at the bottom of the theme details screen. Any installed theme can be previewed and customized in this way.' ) . '</p>' .
		'<p>' . __( 'The theme being previewed is fully interactive &mdash; navigate to different pages to see how the theme handles posts, archives, and other page templates. The settings may differ depending on what theme features the theme being previewed supports. To accept the new settings and activate the theme all in one step, click the Activate &amp; Publish button above the menu.' ) . '</p>' .
		'<p>' . __( 'When previewing on smaller monitors, you can use the collapse icon at the bottom of the left-hand pane. This will hide the pane, giving you more room to preview your site in the new theme. To bring the pane back, click on the collapse icon again.' ) . '</p>';

	\get_current_screen()->add_help_tab(
		array(
			'id'      => 'customize-preview-themes',
			'title'   => __( 'Previewing and Customizing' ),
			'content' => $help_customize,
		)
	);
} // End if 'edit_theme_options' && 'customize'.

$help_sidebar_autoupdates = '';

// Help tab: Auto-updates.
if ( WP_Capabilities_Functions::current_user_can( 'update_themes' ) && WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( 'theme' ) ) {
	$help_tab_autoupdates =
		'<p>' . __( 'Auto-updates can be enabled or disabled for each individual theme. Themes with auto-updates enabled will display the estimated date of the next auto-update. Auto-updates depends on the WP-Cron task scheduling system.' ) . '</p>' .
		'<p>' . __( 'Please note: Third-party themes and plugins, or custom code, may override WordPress scheduling.' ) . '</p>';

	\get_current_screen()->add_help_tab(
		array(
			'id'      => 'plugins-themes-auto-updates',
			'title'   => __( 'Auto-updates' ),
			'content' => $help_tab_autoupdates,
		)
	);

	$help_sidebar_autoupdates = '<p>' . __( '<a href="https://wordpress.org/documentation/article/plugins-themes-auto-updates/">Documentation on Auto-updates</a>' ) . '</p>';
} // End if 'update_themes' && 'wp_is_auto_update_enabled_for_type'.

\get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/work-with-themes/">Documentation on Using Themes</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/appearance-themes-screen/">Documentation on Managing Themes</a>' ) . '</p>' .
	$help_sidebar_autoupdates .
	'<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>'
);

if ( WP_Capabilities_Functions::current_user_can( 'switch_themes' ) ) {
	$themes = \wp_prepare_themes_for_js();
} else {
	$themes = \wp_prepare_themes_for_js( array( \wp_get_theme() ) );
}

$theme  = ! empty( $_REQUEST['theme'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['theme'] ) : '';
$search = ! empty( $_REQUEST['search'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['search'] ) : '';

WP_Functions_Wp_Scripts_Functions::wp_localize_script(
	'theme',
	'_wpThemeSettings',
	array(
		'themes'   => $themes,
		'settings' => array(
			'canInstall'    => ( ! WP_Load_Functions::is_multisite() && WP_Capabilities_Functions::current_user_can( 'install_themes' ) ),
			'installURI'    => ( ! WP_Load_Functions::is_multisite() && WP_Capabilities_Functions::current_user_can( 'install_themes' ) ) ? WP_Link_Template_Functions::admin_url( 'theme-install.php' ) : null,
			'confirmDelete' => __( "Are you sure you want to delete this theme?\n\nClick 'Cancel' to go back, 'OK' to confirm the delete." ),
			'adminUrl'      => parse_url( WP_Link_Template_Functions::admin_url(), PHP_URL_PATH ),
		),
		'l10n'     => array(
			'addNew'        => __( 'Add Theme' ),
			'search'        => __( 'Search installed themes' ),
			/* translators: %d: Number of themes. */
			'themesFound'   => __( 'Number of Themes found: %d' ),
			'noThemesFound' => __( 'No themes found. Try a different search.' ),
			/* translators: %s: Theme name. */
			'themeViewed'   => __( 'Theme details: %s' ),
		),
	)
);

WP_General_Template_Functions::add_thickbox();
WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'theme' );
WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'updates' );

require_once ABSPATH . 'wp-admin/admin-header.php';

/**
 * @global string $self        The current admin page, set in wp-admin/menu-header.php.
 * @global string $parent_file The parent menu file, filtered in wp-admin/menu-header.php.
 * @global array<string, array<int, array{ 0: string, 1: string, 2: string, 3?: string, 4?: string }>> $submenu The admin submenu items keyed by parent slug, set in wp-admin/menu.php.
 */
global $self, $parent_file, $submenu;

$current_theme_valid = WP_Theme_Functions::validate_current_theme();
$theme_query = array_intersect_key( $_GET, array_flip( array( 'activated', 'broken', 'delete-active-child', 'deleted', 'disabled-auto-update', 'enabled-auto-update', 'error', 'previewed', 'resumed', 'search' ) ) );

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/themes.php',
	array(
		'themes'              => $themes,
		'current_theme_valid' => $current_theme_valid,
		'theme_query'         => $theme_query,
		'self'                => &$self,
		'parent_file'         => &$parent_file,
		'submenu'             => &$submenu,
	)
);
$response->send();
