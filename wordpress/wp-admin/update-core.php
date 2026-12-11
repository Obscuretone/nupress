<?php
/**
 * Update Core administration panel.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'plugin-install' );
WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'plugin-install' );
WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'updates' );
WP_General_Template_Functions::add_thickbox();

if ( WP_Load_Functions::is_multisite() && ! WP_Load_Functions::is_network_admin() ) {
	wp_redirect( WP_Link_Template_Functions::network_admin_url( 'update-core.php' ) );
	exit;
}

if ( ! WP_Capabilities_Functions::current_user_can( 'update_core' ) && ! WP_Capabilities_Functions::current_user_can( 'update_themes' ) && ! WP_Capabilities_Functions::current_user_can( 'update_plugins' ) && ! WP_Capabilities_Functions::current_user_can( 'update_languages' ) ) {
	WP_Functions_Functions::wp_die( __( 'Sorry, you are not allowed to update this site.' ) );
}

/**
 * Lists available core updates.
 *
 * @since 2.7.0
 *
 * @global string $wp_local_package Locale code of the package.
 * @global wpdb   $wpdb             WordPress database abstraction object.
 *
 * @param object $update
 */
function list_core_update( $update ) {
	return WP_Admin_Page_Update_Core_Functions::list_core_update( $update );
}

/**
 * Display dismissed updates.
 *
 * @since 2.7.0
 */
function dismissed_updates() {
	return WP_Admin_Page_Update_Core_Functions::dismissed_updates();
}

/**
 * Display upgrade WordPress for downloading latest or upgrading automatically form.
 *
 * @since 2.7.0
 */
function core_upgrade_preamble() {
	return WP_Admin_Page_Update_Core_Functions::core_upgrade_preamble();
}

/**
 * Display WordPress auto-updates settings.
 *
 * @since 5.6.0
 */
function core_auto_updates_settings() {
	return WP_Admin_Page_Update_Core_Functions::core_auto_updates_settings();
}

/**
 * Display the upgrade plugins form.
 *
 * @since 2.9.0
 */
function list_plugin_updates() {
	return WP_Admin_Page_Update_Core_Functions::list_plugin_updates();
}

/**
 * Display the upgrade themes form.
 *
 * @since 2.9.0
 */
function list_theme_updates() {
	return WP_Admin_Page_Update_Core_Functions::list_theme_updates();
}

/**
 * Display the update translations form.
 *
 * @since 3.7.0
 */
function list_translation_updates() {
	return WP_Admin_Page_Update_Core_Functions::list_translation_updates();
}

/**
 * Upgrades WordPress core display.
 *
 * @since 2.7.0
 *
 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
 *
 * @param bool $reinstall Optional. Whether to reinstall WordPress. Default false.
 */
function do_core_upgrade( $reinstall = false ) {
	return WP_Admin_Page_Update_Core_Functions::do_core_upgrade( $reinstall );
}

/**
 * Dismiss a core update.
 *
 * @since 2.7.0
 */
function do_dismiss_core_update() {
	return WP_Admin_Page_Update_Core_Functions::do_dismiss_core_update();
}

/**
 * Undismiss a core update.
 *
 * @since 2.7.0
 */
function do_undismiss_core_update() {
	return WP_Admin_Page_Update_Core_Functions::do_undismiss_core_update();
}

$action = $_GET['action'] ?? 'upgrade-core';

$upgrade_error = false;
if ( ( 'do-theme-upgrade' === $action || ( 'do-plugin-upgrade' === $action && ! isset( $_GET['plugins'] ) ) )
	&& ! isset( $_POST['checked'] ) ) {
	$upgrade_error = ( 'do-theme-upgrade' === $action ) ? 'themes' : 'plugins';
	$action        = 'upgrade-core';
}

$title       = __( 'WordPress Updates' );
$parent_file = 'index.php';

$updates_overview  = '<p>' . __( 'On this screen, you can update to the latest version of WordPress, as well as update your themes, plugins, and translations.' ) . '</p>';
$updates_overview .= '<p>' . __( 'If an update is available, you&#8127;ll see a notification appear in the Toolbar and navigation menu.' ) . ' ' . __( 'Keeping your site updated is important for security. It also makes the internet a safer place for you and your readers.' ) . '</p>';

WP_Admin_Screen_Functions::get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' => $updates_overview,
	)
);

$updates_howto  = '<p>' . __( '<strong>WordPress</strong> &mdash; Updating your WordPress installation is a simple one-click procedure: just <strong>click on the &#8220;Update now&#8221; button</strong> when you are notified that a new version is available.' ) . ' ' . __( 'In most cases, WordPress will automatically apply maintenance and security updates in the background for you.' ) . '</p>';
$updates_howto .= '<p>' . __( '<strong>Themes and Plugins</strong> &mdash; To update individual themes or plugins from this screen, use the checkboxes to make your selection, then <strong>click on the appropriate &#8220;Update&#8221; button</strong>. To update all of your themes or plugins at once, you can check the box at the top of the section to select all before clicking the update button.' ) . '</p>';

if ( 'en_US' !== WP_L10n_Functions::get_locale() ) {
	$updates_howto .= '<p>' . __( '<strong>Translations</strong> &mdash; Translation updates are selected for installation by default. Leave any translation updates unchecked if you want to install them later, then <strong>click the &#8220;Update Translations&#8221;</strong> button. Translation updates you leave unchecked will remain available until you select them.' ) . '</p>';
}

WP_Admin_Screen_Functions::get_current_screen()->add_help_tab(
	array(
		'id'      => 'how-to-update',
		'title'   => __( 'How to Update' ),
		'content' => $updates_howto,
	)
);

$help_sidebar_autoupdates = '';

if ( ( WP_Capabilities_Functions::current_user_can( 'update_themes' ) && WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( 'theme' ) ) || ( WP_Capabilities_Functions::current_user_can( 'update_plugins' ) && WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( 'plugin' ) ) ) {
	$help_tab_autoupdates  = '<p>' . __( 'Auto-updates can be enabled or disabled for WordPress major versions and for each individual theme or plugin. Themes or plugins with auto-updates enabled will display the estimated date of the next auto-update. Auto-updates depends on the WP-Cron task scheduling system.' ) . '</p>';
	$help_tab_autoupdates .= '<p>' . __( 'Please note: Third-party themes and plugins, or custom code, may override WordPress scheduling.' ) . '</p>';

	WP_Admin_Screen_Functions::get_current_screen()->add_help_tab(
		array(
			'id'      => 'plugins-themes-auto-updates',
			'title'   => __( 'Auto-updates' ),
			'content' => $help_tab_autoupdates,
		)
	);

	$help_sidebar_autoupdates = '<p>' . __( '<a href="https://wordpress.org/documentation/article/plugins-themes-auto-updates/">Documentation on Auto-updates</a>' ) . '</p>';
}

$help_sidebar_rollback = '';

if ( WP_Capabilities_Functions::current_user_can( 'update_themes' ) || WP_Capabilities_Functions::current_user_can( 'update_plugins' ) ) {
	$rollback_help = '<p>' . __( 'This feature will create a temporary backup of a plugin or theme before it is upgraded. This backup is used to restore the plugin or theme back to its previous state if there is an error during the update process.' ) . '</p>';

	$rollback_help .= '<p>' . __( 'On systems with fewer resources, this may lead to server timeouts or resource limits being reached. If you encounter an issue during the update process, please create a support forum topic and reference <strong>Rollback</strong> in the issue title.' ) . '</p>';

	WP_Admin_Screen_Functions::get_current_screen()->add_help_tab(
		array(
			'id'      => 'rollback-plugins-themes',
			'title'   => __( 'Restore Plugin or Theme' ),
			'content' => $rollback_help,
		)
	);

	$help_sidebar_rollback = '<p>' . __( '<a href="https://developer.wordpress.org/advanced-administration/wordpress/common-errors/">Common Errors</a>' ) . '</p>';
}

WP_Admin_Screen_Functions::get_current_screen()->set_help_sidebar(
	'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/dashboard-updates-screen/">Documentation on Updating WordPress</a>' ) . '</p>' .
	$help_sidebar_autoupdates .
	'<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>' .
	$help_sidebar_rollback
);

if ( 'upgrade-core' === $action ) {
	// Force an update check when requested.
	$force_check = ! empty( $_GET['force-check'] );
	WP_Update_Functions::wp_version_check( array(), $force_check );

	require_once ABSPATH . 'wp-admin/admin-header.php';
	?>
	<div class="wrap">
	<h1><?php _e( 'WordPress Updates' ); ?></h1>
	<p><?php _e( 'Updates may take several minutes to complete. If there is no feedback after 5 minutes, or if there are errors please refer to the Help section above.' ); ?></p>

	<?php
	if ( $upgrade_error ) {
		if ( 'themes' === $upgrade_error ) {
			$theme_updates = WP_Admin_Update_Functions::get_theme_updates();
			if ( ! empty( $theme_updates ) ) {
				WP_Functions_Functions::wp_admin_notice(
					__( 'Please select one or more themes to update.' ),
					array(
						'additional_classes' => array( 'error' ),
					)
				);
			}
		} else {
			$plugin_updates = WP_Admin_Update_Functions::get_plugin_updates();
			if ( ! empty( $plugin_updates ) ) {
				WP_Functions_Functions::wp_admin_notice(
					__( 'Please select one or more plugins to update.' ),
					array(
						'additional_classes' => array( 'error' ),
					)
				);
			}
		}
	}

	$translation_updates_status = isset( $_GET['translation_updates'] ) ? WP_Formatting_Functions::wp_unslash( $_GET['translation_updates'] ) : '';
	if ( is_string( $translation_updates_status ) ) {
		$translation_updates_status = WP_Formatting_Functions::sanitize_key( $translation_updates_status );
	} else {
		$translation_updates_status = '';
	}

	if ( 'deferred' === $translation_updates_status ) {
		WP_Functions_Functions::wp_admin_notice(
			__( 'The unchecked translation updates will remain available until you select them.' ),
			array(
				'type' => 'success',
			)
		);
	}

	$last_update_check = false;
	$current           = WP_Option_Functions::get_site_transient( 'update_core' );

	if ( $current && isset( $current->last_checked ) ) {
		$last_update_check = $current->last_checked + (int) ( (float) WP_Option_Functions::get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );
	}

	echo '<h2 class="wp-current-version">';
	/* translators: Current version of WordPress. */
	printf( __( 'Current version: %s' ), WP_Formatting_Functions::esc_html( WP_Functions_Functions::wp_get_wp_version() ) );
	echo '</h2>';

	echo '<p class="update-last-checked">';

	printf(
		/* translators: 1: Date, 2: Time. */
		__( 'Last checked on %1$s at %2$s.' ),
		/* translators: Last update date format. See https://www.php.net/manual/datetime.format.php */
		WP_Functions_Functions::date_i18n( __( 'F j, Y' ), $last_update_check ),
		/* translators: Last update time format. See https://www.php.net/manual/datetime.format.php */
		WP_Functions_Functions::date_i18n( __( 'g:i a T' ), $last_update_check )
	);
	echo ' <a href="' . WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::self_admin_url( 'update-core.php?force-check=1' ) ) . '">' . __( 'Check again.' ) . '</a>';
	echo '</p>';

	if ( WP_Capabilities_Functions::current_user_can( 'update_core' ) ) {
		WP_Admin_Page_Update_Core_Functions::core_auto_updates_settings();
		WP_Admin_Page_Update_Core_Functions::core_upgrade_preamble();
	}
	if ( WP_Capabilities_Functions::current_user_can( 'update_plugins' ) ) {
		WP_Admin_Page_Update_Core_Functions::list_plugin_updates();
	}
	if ( WP_Capabilities_Functions::current_user_can( 'update_themes' ) ) {
		WP_Admin_Page_Update_Core_Functions::list_theme_updates();
	}
	if ( WP_Capabilities_Functions::current_user_can( 'update_languages' ) ) {
		WP_Admin_Page_Update_Core_Functions::list_translation_updates();
	}

	/**
	 * Fires after the core, plugin, and theme update tables.
	 *
	 * @since 2.9.0
	 */
	do_action( 'core_upgrade_preamble' );
	echo '</div>';

	WP_Functions_Wp_Scripts_Functions::wp_localize_script(
		'updates',
		'_wpUpdatesItemCounts',
		array(
			'totals' => WP_Update_Functions::wp_get_update_data(),
		)
	);

	require_once ABSPATH . 'wp-admin/admin-footer.php';

} elseif ( 'do-core-upgrade' === $action || 'do-core-reinstall' === $action ) {

	if ( ! WP_Capabilities_Functions::current_user_can( 'update_core' ) ) {
		WP_Functions_Functions::wp_die( __( 'Sorry, you are not allowed to update this site.' ) );
	}

	check_admin_referer( 'upgrade-core' );

	// Do the (un)dismiss actions before headers, so that they can redirect.
	if ( isset( $_POST['dismiss'] ) ) {
		WP_Admin_Page_Update_Core_Functions::do_dismiss_core_update();
	} elseif ( isset( $_POST['undismiss'] ) ) {
		WP_Admin_Page_Update_Core_Functions::do_undismiss_core_update();
	}

	require_once ABSPATH . 'wp-admin/admin-header.php';
	if ( 'do-core-reinstall' === $action ) {
		$reinstall = true;
	} else {
		$reinstall = false;
	}

	if ( isset( $_POST['upgrade'] ) ) {
		WP_Admin_Page_Update_Core_Functions::do_core_upgrade( $reinstall );
	}

	WP_Functions_Wp_Scripts_Functions::wp_localize_script(
		'updates',
		'_wpUpdatesItemCounts',
		array(
			'totals' => WP_Update_Functions::wp_get_update_data(),
		)
	);

	require_once ABSPATH . 'wp-admin/admin-footer.php';

} elseif ( 'do-plugin-upgrade' === $action ) {

	if ( ! WP_Capabilities_Functions::current_user_can( 'update_plugins' ) ) {
		WP_Functions_Functions::wp_die( __( 'Sorry, you are not allowed to update this site.' ) );
	}

	check_admin_referer( 'upgrade-core' );

	if ( isset( $_GET['plugins'] ) ) {
		$plugins = explode( ',', $_GET['plugins'] );
	} elseif ( isset( $_POST['checked'] ) ) {
		$plugins = (array) $_POST['checked'];
	} else {
		wp_redirect( WP_Link_Template_Functions::admin_url( 'update-core.php' ) );
		exit;
	}

	$url = 'update.php?action=update-selected&plugins=' . urlencode( implode( ',', $plugins ) );
	$url = WP_Functions_Functions::wp_nonce_url( $url, 'bulk-update-plugins' );

	// Used in the HTML title tag.
	$title = __( 'Update Plugins' );

	require_once ABSPATH . 'wp-admin/admin-header.php';
	?>
	<div class="wrap">
		<h1><?php _e( 'Update Plugins' ); ?></h1>
		<iframe src="<?php echo $url; ?>" style="width: 100%; height: 100%; min-height: 750px;" frameborder="0" title="<?php esc_attr_e( 'Update progress' ); ?>"></iframe>
	</div>
	<?php

	WP_Functions_Wp_Scripts_Functions::wp_localize_script(
		'updates',
		'_wpUpdatesItemCounts',
		array(
			'totals' => WP_Update_Functions::wp_get_update_data(),
		)
	);

	require_once ABSPATH . 'wp-admin/admin-footer.php';

} elseif ( 'do-theme-upgrade' === $action ) {

	if ( ! WP_Capabilities_Functions::current_user_can( 'update_themes' ) ) {
		WP_Functions_Functions::wp_die( __( 'Sorry, you are not allowed to update this site.' ) );
	}

	check_admin_referer( 'upgrade-core' );

	if ( isset( $_GET['themes'] ) ) {
		$themes = explode( ',', $_GET['themes'] );
	} elseif ( isset( $_POST['checked'] ) ) {
		$themes = (array) $_POST['checked'];
	} else {
		wp_redirect( WP_Link_Template_Functions::admin_url( 'update-core.php' ) );
		exit;
	}

	$url = 'update.php?action=update-selected-themes&themes=' . urlencode( implode( ',', $themes ) );
	$url = WP_Functions_Functions::wp_nonce_url( $url, 'bulk-update-themes' );

	// Used in the HTML title tag.
	$title = __( 'Update Themes' );

	require_once ABSPATH . 'wp-admin/admin-header.php';
	?>
	<div class="wrap">
		<h1><?php _e( 'Update Themes' ); ?></h1>
		<iframe src="<?php echo $url; ?>" style="width: 100%; height: 100%; min-height: 750px;" frameborder="0" title="<?php esc_attr_e( 'Update progress' ); ?>"></iframe>
	</div>
	<?php

	WP_Functions_Wp_Scripts_Functions::wp_localize_script(
		'updates',
		'_wpUpdatesItemCounts',
		array(
			'totals' => WP_Update_Functions::wp_get_update_data(),
		)
	);

	require_once ABSPATH . 'wp-admin/admin-footer.php';

} elseif ( 'do-translation-upgrade' === $action ) {

	if ( ! WP_Capabilities_Functions::current_user_can( 'update_languages' ) ) {
		WP_Functions_Functions::wp_die( __( 'Sorry, you are not allowed to update this site.' ) );
	}

	check_admin_referer( 'upgrade-translations' );

	// Requests without the form's update identifiers must not install all translations.
	if ( isset( $_POST['translations'] ) ) {
		$translation_update_ids          = array_unique(
			array_map(
				'sanitize_text_field',
				WP_Formatting_Functions::wp_unslash( (array) $_POST['translations'] )
			)
		);
		$selected_translation_update_ids = array_unique(
			array_map(
				'sanitize_text_field',
				WP_Formatting_Functions::wp_unslash( (array) ( $_POST['checked'] ?? array() ) )
			)
		);
	} elseif ( isset( $_GET['translations'] ) && is_string( $_GET['translations'] ) ) {
		/*
		 * The filesystem credentials form posts back to the upgrader URL without the
		 * fields of the Updates screen form, so the URL carries the selected updates.
		 */
		$translation_update_ids          = array_unique(
			array_map(
				'sanitize_text_field',
				explode( ',', WP_Formatting_Functions::wp_unslash( $_GET['translations'] ) )
			)
		);
		$selected_translation_update_ids = $translation_update_ids;
	} else {
		$translation_update_ids          = array();
		$selected_translation_update_ids = array();
	}

	$selected_translation_updates = WP_Admin_Update_Functions::wp_process_translation_update_selection( $translation_update_ids, $selected_translation_update_ids );

	if ( false === $selected_translation_updates ) {
		wp_redirect( WP_Link_Template_Functions::self_admin_url( 'update-core.php' ) );
		exit;
	}

	if ( empty( $selected_translation_updates ) ) {
		wp_redirect( WP_Functions_Functions::add_query_arg( 'translation_updates', 'deferred', WP_Link_Template_Functions::self_admin_url( 'update-core.php' ) ) );
		exit;
	}

	require_once ABSPATH . 'wp-admin/admin-header.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

	$url     = 'update-core.php?action=do-translation-upgrade&translations=' . urlencode( implode( ',', array_keys( $selected_translation_updates ) ) );
	$nonce   = 'upgrade-translations';
	$title   = __( 'Update Translations' );
	$context = WP_LANG_DIR;

	$upgrader = new Language_Pack_Upgrader( new Language_Pack_Upgrader_Skin( compact( 'url', 'nonce', 'title', 'context' ) ) );
	$result   = $upgrader->bulk_upgrade( array_values( $selected_translation_updates ) );

	WP_Functions_Wp_Scripts_Functions::wp_localize_script(
		'updates',
		'_wpUpdatesItemCounts',
		array(
			'totals' => WP_Update_Functions::wp_get_update_data(),
		)
	);

	require_once ABSPATH . 'wp-admin/admin-footer.php';

} elseif ( 'core-major-auto-updates-settings' === $action ) {

	if ( ! WP_Capabilities_Functions::current_user_can( 'update_core' ) ) {
		WP_Functions_Functions::wp_die( __( 'Sorry, you are not allowed to update this site.' ) );
	}

	$redirect_url = WP_Link_Template_Functions::self_admin_url( 'update-core.php' );

	if ( isset( $_GET['value'] ) ) {
		check_admin_referer( 'core-major-auto-updates-nonce' );

		if ( 'enable' === $_GET['value'] ) {
			WP_Option_Functions::update_site_option( 'auto_update_core_major', 'enabled' );
			$redirect_url = WP_Functions_Functions::add_query_arg( 'core-major-auto-updates-saved', 'enabled', $redirect_url );
		} elseif ( 'disable' === $_GET['value'] ) {
			WP_Option_Functions::update_site_option( 'auto_update_core_major', 'disabled' );
			$redirect_url = WP_Functions_Functions::add_query_arg( 'core-major-auto-updates-saved', 'disabled', $redirect_url );
		}
	}

	wp_redirect( $redirect_url );
	exit;
} else {
	/**
	 * Fires for each custom update action on the WordPress Updates screen.
	 *
	 * The dynamic portion of the hook name, `$action`, refers to the
	 * passed update action. The hook fires in lieu of all available
	 * default update actions.
	 *
	 * @since 3.2.0
	 */
	do_action( "update-core-custom_{$action}" );  // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
}
