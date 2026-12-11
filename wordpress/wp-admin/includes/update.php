<?php
/**
 * WordPress Administration Update API
 *
 * @package WordPress
 * @subpackage Administration
 */

/**
 * Selects the first update version from the update_core option.
 *
 * @since 2.7.0
 *
 * @return object|false The response from the API on success, false on failure.
 */
function get_preferred_from_update_core() {
	return WP_Admin_Update_Functions::get_preferred_from_update_core();
}

/**
 * Gets available core updates.
 *
 * @since 2.7.0
 *
 * @param array $options Set $options['dismissed'] to true to show dismissed upgrades too,
 *                       set $options['available'] to false to skip not-dismissed updates.
 * @return array<object>|false Array of the update objects on success, false on failure.
 */
function get_core_updates( $options = array() ) {
	return WP_Admin_Update_Functions::get_core_updates( $options );
}

/**
 * Gets the best available (and enabled) Auto-Update for WordPress core.
 *
 * If there's 1.2.3 and 1.3 on offer, it'll choose 1.3 if the installation allows it, else, 1.2.3.
 *
 * @since 3.7.0
 *
 * @return object|false The core update offering on success, false on failure.
 */
function find_core_auto_update() {
	$updates = get_site_transient( 'update_core' );

	if ( ! $updates || empty( $updates->updates ) ) {
		return false;
	}

	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

	$auto_update = false;
	$upgrader    = new WP_Automatic_Updater();

	foreach ( $updates->updates as $update ) {
		if ( 'autoupdate' !== $update->response ) {
			continue;
		}

		if ( ! $upgrader->should_update( 'core', $update, ABSPATH ) ) {
			continue;
		}

		if ( ! $auto_update || version_compare( $update->current, $auto_update->current, '>' ) ) {
			$auto_update = $update;
		}
	}

	return $auto_update;
}

/**
 * Gets and caches the checksums for the given version of WordPress.
 *
 * @since 3.7.0
 *
 * @param string $version Version string to query.
 * @param string $locale  Locale to query.
 * @return array<string, string>|false An array of checksums on success, false on failure.
 */
function get_core_checksums( $version, $locale ) {
	$http_url = 'http://api.wordpress.org/core/checksums/1.0/?' . http_build_query( compact( 'version', 'locale' ), '', '&' );
	$url      = $http_url;

	$ssl = wp_http_supports( array( 'ssl' ) );

	if ( $ssl ) {
		$url = set_url_scheme( $url, 'https' );
	}

	$options = array(
		'timeout' => wp_doing_cron() ? 30 : 3,
	);

	$response = wp_remote_get( $url, $options );

	if ( $ssl && is_wp_error( $response ) ) {
		wp_trigger_error(
			__FUNCTION__,
			sprintf(
				/* translators: %s: Support forums URL. */
				__( 'An unexpected error occurred. Something may be wrong with WordPress.org or this server&#8217;s configuration. If you continue to have problems, please try the <a href="%s">support forums</a>.' ),
				__( 'https://wordpress.org/support/forums/' )
			) . ' ' . __( '(WordPress could not establish a secure connection to WordPress.org. Please contact your server administrator.)' ),
			headers_sent() || WP_DEBUG ? E_USER_WARNING : E_USER_NOTICE
		);

		$response = wp_remote_get( $http_url, $options );
	}

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return false;
	}

	$body = trim( wp_remote_retrieve_body( $response ) );
	$body = json_decode( $body, true );

	if ( ! is_array( $body ) || ! isset( $body['checksums'] ) || ! is_array( $body['checksums'] ) ) {
		return false;
	}

	return $body['checksums'];
}

/**
 * Dismisses core update.
 *
 * @since 2.7.0
 *
 * @param object $update
 * @return bool True if the option was updated, false otherwise.
 */
function dismiss_core_update( $update ) {
	return WP_Admin_Update_Functions::dismiss_core_update( $update );
}

/**
 * Undismisses core update.
 *
 * @since 2.7.0
 *
 * @param string $version
 * @param string $locale
 * @return bool True if the option was updated, false otherwise.
 */
function undismiss_core_update( $version, $locale ) {
	return WP_Admin_Update_Functions::undismiss_core_update( $version, $locale );
}

/**
 * Finds the available update for WordPress core.
 *
 * @since 2.7.0
 *
 * @param string $version Version string to find the update for.
 * @param string $locale  Locale to find the update for.
 * @return object|false The core update offering on success, false on failure.
 */
function find_core_update( $version, $locale ) {
	return WP_Admin_Update_Functions::find_core_update( $version, $locale );
}

/**
 * Returns core update footer message.
 *
 * @since 2.3.0
 *
 * @param string $msg
 * @return string The core update footer message.
 */
function core_update_footer( $msg = '' ) {
	return WP_Admin_Update_Functions::core_update_footer( $msg );
}

/**
 * Returns core update notification message.
 *
 * @since 2.3.0
 *
 * @global string $pagenow The filename of the current screen.
 * @return void|false Void on success, false if the update nag should not be displayed.
 */
function update_nag() {
	return WP_Admin_Update_Functions::update_nag();
}

/**
 * Displays WordPress version and active theme in the 'At a Glance' dashboard widget.
 *
 * @since 2.5.0
 */
function update_right_now_message() {
	return WP_Admin_Update_Functions::update_right_now_message();
}

/**
 * Retrieves plugins with updates available.
 *
 * @since 2.9.0
 *
 * @return array<string, object> Array of plugin objects with available updates.
 */
function get_plugin_updates() {
	return WP_Admin_Update_Functions::get_plugin_updates();
}

/**
 * Adds a callback to display update information for plugins with updates available.
 *
 * @since 2.9.0
 */
function wp_plugin_update_rows() {
	return WP_Admin_Update_Functions::wp_plugin_update_rows();
}

/**
 * Displays update information for a plugin.
 *
 * @since 2.3.0
 *
 * @param string $file        Plugin basename.
 * @param array  $plugin_data Plugin information.
 * @return void|false Void on success, false if the plugin update is not available.
 */
function wp_plugin_update_row( $file, $plugin_data ) {
	return WP_Admin_Update_Functions::wp_plugin_update_row( $file, $plugin_data );
}

/**
 * Retrieves themes with updates available.
 *
 * @since 2.9.0
 *
 * @return array<string, WP_Theme> Array of theme objects with available updates.
 */
function get_theme_updates() {
	return WP_Admin_Update_Functions::get_theme_updates();
}

/**
 * Gets plugin names for translation updates.
 *
 * @since 7.2.0
 *
 * @return string[] Plugin names keyed by plugin file, directory, basename, and slug.
 */
function wp_get_translation_update_plugin_names() {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';

	$plugin_names  = array();
	$all_plugins   = get_plugins();
	$plugin_update = get_site_transient( 'update_plugins' );

	/*
	 * Keys are added from the least to the most reliable, so a later key replaces an
	 * earlier one: main file names, then plugin files and directories, then the slugs
	 * from the plugin update data. Otherwise a plugin whose main file is named after
	 * another plugin's slug would show that plugin's name.
	 */
	foreach ( $all_plugins as $plugin_file => $plugin_data ) {
		if ( isset( $plugin_data['Name'] ) ) {
			$plugin_names[ basename( $plugin_file, '.php' ) ] = $plugin_data['Name'];
		}
	}

	foreach ( $all_plugins as $plugin_file => $plugin_data ) {
		$plugin_basename = dirname( $plugin_file );

		if ( isset( $plugin_data['Name'] ) ) {
			$plugin_names[ $plugin_file ] = $plugin_data['Name'];

			if ( '.' !== $plugin_basename ) {
				$plugin_names[ $plugin_basename ] = $plugin_data['Name'];
			}
		}
	}

	if ( is_object( $plugin_update ) ) {
		$plugin_updates = array();

		if ( ! empty( $plugin_update->response ) && is_array( $plugin_update->response ) ) {
			$plugin_updates = array_merge( $plugin_updates, $plugin_update->response );
		}

		if ( ! empty( $plugin_update->no_update ) && is_array( $plugin_update->no_update ) ) {
			$plugin_updates = array_merge( $plugin_updates, $plugin_update->no_update );
		}

		foreach ( $plugin_updates as $plugin_file => $plugin_data ) {
			$plugin_data = (object) $plugin_data;

			if ( ! empty( $plugin_data->slug ) && ! empty( $all_plugins[ $plugin_file ]['Name'] ) ) {
				$plugin_names[ $plugin_data->slug ] = $all_plugins[ $plugin_file ]['Name'];
			}
		}
	}

	return $plugin_names;
}

/**
 * Gets the display name for a translation update.
 *
 * @since 7.2.0
 *
 * @param object        $update       Translation update object.
 * @param string[]|null $plugin_names Optional. Plugin names keyed by plugin file, directory,
 *                                    basename, and slug. Default null.
 * @return string The translation update name.
 */
function wp_get_translation_update_name( $update, $plugin_names = null ) {
	return WP_Admin_Update_Functions::wp_get_translation_update_name( $update, $plugin_names );
}

/**
 * Gets the display language for a translation update.
 *
 * @since 7.2.0
 *
 * @param string $locale Translation update locale.
 * @return string The translation update language.
 */
function wp_get_translation_update_language( $locale ) {
	return WP_Admin_Update_Functions::wp_get_translation_update_language( $locale );
}

/**
 * Gets display data for available translation updates.
 *
 * @since 7.2.0
 *
 * @return array[] {
 *     An array of translation update display data.
 *
 *     @type bool   $checked       Whether the translation update is selected for installation.
 *     @type bool   $deferred      Whether the translation update has been deferred.
 *     @type string $id            Translation update identifier.
 *     @type string $language      Translation update language.
 *     @type string $language_code Translation update locale.
 *     @type string $name          Translation update name.
 *     @type string $slug          Translation update slug.
 *     @type string $type          Translation update type.
 *     @type string $version       Translation update version.
 * }
 */
function wp_get_translation_update_data() {
	return WP_Admin_Update_Functions::wp_get_translation_update_data();
}

/**
 * Processes a translation update selection and stores the deferred updates.
 *
 * Only currently available updates included in the submitted form can be selected
 * or deferred. Previously deferred updates outside the form remain deferred, while
 * newly available updates outside the form are left unchanged.
 *
 * The caller must check capabilities and the nonce before calling this function.
 *
 * @since 7.2.0
 *
 * @param string[] $translation_update_ids          Sanitized identifiers of updates included in the form.
 * @param string[] $selected_translation_update_ids Sanitized identifiers of selected updates.
 * @return object[]|false Selected current translation updates keyed by identifier, an empty array
 *                        if all updates in the form were deferred, or false if the form contains
 *                        no currently available updates. On false, stored deferrals are unchanged.
 */
function wp_process_translation_update_selection( $translation_update_ids, $selected_translation_update_ids ) {
	return WP_Admin_Update_Functions::wp_process_translation_update_selection( $translation_update_ids, $selected_translation_update_ids );
}

/**
 * Adds a callback to display update information for themes with updates available.
 *
 * @since 3.1.0
 */
function wp_theme_update_rows() {
	return WP_Admin_Update_Functions::wp_theme_update_rows();
}

/**
 * Displays update information for a theme.
 *
 * @since 3.1.0
 *
 * @param string   $theme_key Theme stylesheet.
 * @param WP_Theme $theme     Theme object.
 * @return void|false Void on success, false if the theme update is not available.
 */
function wp_theme_update_row( $theme_key, $theme ) {
	return WP_Admin_Update_Functions::wp_theme_update_row( $theme_key, $theme );
}

/**
 * Displays maintenance nag HTML message.
 *
 * @since 2.7.0
 *
 * @global int $upgrading
 *
 * @return void|false Void on success, false if the maintenance nag should not be displayed.
 */
function maintenance_nag() {
	return WP_Admin_Update_Functions::maintenance_nag();
}

/**
 * Prints the JavaScript templates for update admin notices.
 *
 * @since 4.6.0
 *
 * Template takes one argument with four values:
 *
 *     param {object} data {
 *         Arguments for admin notice.
 *
 *         @type string id        ID of the notice.
 *         @type string className Class names for the notice.
 *         @type string message   The notice's message.
 *         @type string type      The type of update the notice is for. Either 'plugin' or 'theme'.
 *     }
 */
function wp_print_admin_notice_templates() {
	?>
	<script id="tmpl-wp-updates-admin-notice" type="text/html">
		<div <# if ( data.id ) { #>id="{{ data.id }}"<# } #> class="notice {{ data.className }}"><p>{{{ data.message }}}</p></div>
	</script>
	<script id="tmpl-wp-bulk-updates-admin-notice" type="text/html">
		<div id="{{ data.id }}" class="{{ data.className }} notice <# if ( data.errorMessage ) { #>notice-error<# } else { #>notice-success<# } #>">
			<p>
				<# if ( data.successMessage ) { #>
					{{{ data.successMessage }}}
				<# } #>
				<# if ( data.errorMessage ) { #>
					<button class="button-link bulk-action-errors-collapsed" aria-expanded="false">
						{{{ data.errorMessage }}}
						<span class="screen-reader-text">
							<?php
							/* translators: Hidden accessibility text. */
							_e( 'Show more details' );
							?>
						</span>
						<span class="toggle-indicator" aria-hidden="true"></span>
					</button>
				<# } #>
			</p>
			<# if ( data.errorMessages ) { #>
				<ul class="bulk-action-errors hidden">
					<# _.each( data.errorMessages, function( errorMessage ) { #>
						<li>{{ errorMessage }}</li>
					<# } ); #>
				</ul>
			<# } #>
		</div>
	</script>
	<?php
}

/**
 * Prints the JavaScript templates for update and deletion rows in list tables.
 *
 * @since 4.6.0
 *
 * The update template takes one argument with four values:
 *
 *     param {object} data {
 *         Arguments for the update row
 *
 *         @type string slug    Plugin slug.
 *         @type string plugin  Plugin base name.
 *         @type string colspan The number of table columns this row spans.
 *         @type string content The row content.
 *     }
 *
 * The delete template takes one argument with four values:
 *
 *     param {object} data {
 *         Arguments for the update row
 *
 *         @type string slug    Plugin slug.
 *         @type string plugin  Plugin base name.
 *         @type string name    Plugin name.
 *         @type string colspan The number of table columns this row spans.
 *     }
 */
function wp_print_update_row_templates() {
	?>
	<script id="tmpl-item-update-row" type="text/template">
		<tr class="plugin-update-tr update" id="{{ data.slug }}-update" data-slug="{{ data.slug }}" <# if ( data.plugin ) { #>data-plugin="{{ data.plugin }}"<# } #>>
			<td colspan="{{ data.colspan }}" class="plugin-update colspanchange">
				{{{ data.content }}}
			</td>
		</tr>
	</script>
	<script id="tmpl-item-deleted-row" type="text/template">
		<tr class="plugin-deleted-tr inactive deleted" id="{{ data.slug }}-deleted" data-slug="{{ data.slug }}" <# if ( data.plugin ) { #>data-plugin="{{ data.plugin }}"<# } #>>
			<td colspan="{{ data.colspan }}" class="plugin-update colspanchange">
				<# if ( data.plugin ) { #>
					<?php
					printf(
						/* translators: %s: Plugin name. */
						_x( '%s was successfully deleted.', 'plugin' ),
						'<strong>{{{ data.name }}}</strong>'
					);
					?>
				<# } else { #>
					<?php
					printf(
						/* translators: %s: Theme name. */
						_x( '%s was successfully deleted.', 'theme' ),
						'<strong>{{{ data.name }}}</strong>'
					);
					?>
				<# } #>
			</td>
		</tr>
	</script>
	<?php
}

/**
 * Displays a notice when the user is in recovery mode.
 *
 * @since 5.2.0
 */
function wp_recovery_mode_nag() {
	return WP_Admin_Update_Functions::wp_recovery_mode_nag();
}

/**
 * Checks whether auto-updates are enabled.
 *
 * @since 5.5.0
 *
 * @param string $type The type of update being checked: Either 'theme' or 'plugin'.
 * @return bool True if auto-updates are enabled for `$type`, false otherwise.
 */
function wp_is_auto_update_enabled_for_type( $type ) {
	return WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( $type );
}

/**
 * Checks whether auto-updates are forced for an item.
 *
 * @since 5.6.0
 *
 * @param string    $type   The type of update being checked: Either 'theme' or 'plugin'.
 * @param bool|null $update Whether to update. The value of null is internally used
 *                          to detect whether nothing has hooked into this filter.
 * @param object    $item   The update offer.
 * @return bool True if auto-updates are forced for `$item`, false otherwise.
 */
function wp_is_auto_update_forced_for_item( $type, $update, $item ) {
	return WP_Admin_Update_Functions::wp_is_auto_update_forced_for_item( $type, $update, $item );
}

/**
 * Determines the appropriate auto-update message to be displayed.
 *
 * @since 5.5.0
 * @since 7.2.0 Added the `$type` parameter. A message is now returned when
 *              automatic updates cannot run because the filesystem requires
 *              credentials or the site appears to be under version control.
 *
 * @param string $type Optional. The type of update the message is for: 'plugin' or 'theme'.
 *                     Determines which directory is checked. Default empty, which checks ABSPATH.
 * @return string The update message to be shown.
 */
function wp_get_auto_update_message( $type = '' ) {
	// Loads Automatic_Upgrader_Skin and WP_Automatic_Updater.
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

	if ( ! function_exists( 'request_filesystem_credentials' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}

	switch ( $type ) {
		case 'plugin':
			$context = WP_PLUGIN_DIR;
			break;
		case 'theme':
			$context = get_theme_root();
			break;
		default:
			$context = ABSPATH;
	}

	/*
	 * These mirror the checks in WP_Automatic_Updater::should_update(), which skips
	 * the update regardless of the schedule if either one fails.
	 */
	$skin    = new Automatic_Upgrader_Skin();
	$updater = new WP_Automatic_Updater();

	$message = '';
	if ( ! $skin->request_filesystem_credentials( false, $context ) ) {
		$message = __( 'Automatic update will not run because WordPress needs FTP credentials to update files.' );
	} elseif ( $updater->is_vcs_checkout( $context ) ) {
		$message = __( 'Automatic update will not run because this site appears to be under version control.' );
	}

	if ( $message ) {
		if ( current_user_can( 'view_site_health_checks' ) ) {
			$message .= ' ' . sprintf(
				/* translators: %s: URL to the Site Health screen. */
				__( '<a href="%s">Learn more in Site Health</a>.' ),
				esc_url( admin_url( 'site-health.php' ) )
			);
		}

		return $message;
	}

	$next_update_time = wp_next_scheduled( 'wp_version_check' );

	// Check if the event exists.
	if ( false === $next_update_time ) {
		$message = __( 'Automatic update not scheduled. There may be a problem with WP-Cron.' );
	} else {
		$time_to_next_update = human_time_diff( (int) $next_update_time );

		// See if cron is overdue.
		$overdue = ( time() - $next_update_time ) > 0;

		if ( $overdue ) {
			$message = sprintf(
				/* translators: %s: Duration that WP-Cron has been overdue. */
				__( 'Automatic update overdue by %s. There may be a problem with WP-Cron.' ),
				$time_to_next_update
			);
		} else {
			$message = sprintf(
				/* translators: %s: Time until the next update. */
				__( 'Automatic update scheduled in %s.' ),
				$time_to_next_update
			);
		}
	}

	return $message;
}
