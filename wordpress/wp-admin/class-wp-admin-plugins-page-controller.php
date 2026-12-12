<?php
/**
 * Handles the Plugins screen actions.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Plugins_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function activate( &$plugin, &$status, &$page, &$s, array &$query ): void {
		if ( ! WP_Capabilities_Functions::current_user_can( 'activate_plugin', $plugin ) ) {
			\wp_die( __( 'Sorry, you are not allowed to activate this plugin.' ) );
		}

		if ( WP_Load_Functions::is_multisite() && ! \is_network_admin() && WP_Admin_Plugin_Functions::is_network_only_plugin( $plugin ) ) {
			wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?plugin_status=$status&paged=$page&s=$s" ) );
			return;
		}

		($this->check_referer)( 'activate-plugin_' . $plugin );

		$result = \activate_plugin( $plugin, WP_Link_Template_Functions::self_admin_url( 'plugins.php?error=true&plugin=' . urlencode( $plugin ) ), \is_network_admin() );
		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			if ( 'unexpected_output' === $result->get_error_code() ) {
				$redirect = WP_Link_Template_Functions::self_admin_url( 'plugins.php?error=true&charsout=' . strlen( $result->get_error_data() ) . '&plugin=' . urlencode( $plugin ) . "&plugin_status=$status&paged=$page&s=$s" );
				wp_redirect( \add_query_arg( '_error_nonce', wp_create_nonce( 'plugin-activation-error_' . $plugin ), $redirect ) );
				return;
			} else {
				\wp_die( $result );
			}
		}

		if ( ! \is_network_admin() ) {
			$recent = (array) \get_option( 'recently_activated' );
			unset( $recent[ $plugin ] );
			\update_option( 'recently_activated', $recent, false );
		} else {
			$recent = (array) WP_Option_Functions::get_site_option( 'recently_activated' );
			unset( $recent[ $plugin ] );
			WP_Option_Functions::update_site_option( 'recently_activated', $recent );
		}

		if ( isset( $query['from'] ) && 'import' === $query['from'] ) {
			// Overrides the ?error=true one above and redirects to the Imports page, stripping the -importer suffix.
			wp_redirect( WP_Link_Template_Functions::self_admin_url( 'import.php?import=' . str_replace( '-importer', '', dirname( $plugin ) ) ) );
		} elseif ( isset( $query['from'] ) && 'press-this' === $query['from'] ) {
			wp_redirect( WP_Link_Template_Functions::self_admin_url( 'press-this.php' ) );
		} else {
			// Overrides the ?error=true one above.
			wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?activate=true&plugin_status=$status&paged=$page&s=$s" ) );
		}
	}

	public function activate_selected( &$plugin, &$plugins, &$status, &$page, &$s, array &$post ): void {
		if ( ! WP_Capabilities_Functions::current_user_can( 'activate_plugins' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to activate plugins for this site.' ) );
		}

		($this->check_referer)( 'bulk-plugins' );

		$plugins = isset( $post['checked'] ) ? (array) WP_Formatting_Functions::wp_unslash( $post['checked'] ) : array();

		if ( \is_network_admin() ) {
			foreach ( $plugins as $i => $plugin ) {
				// Only activate plugins which are not already network activated.
				if ( WP_Admin_Plugin_Functions::is_plugin_active_for_network( $plugin ) ) {
					unset( $plugins[ $i ] );
				}
			}
		} else {
			foreach ( $plugins as $i => $plugin ) {
				// Only activate plugins which are not already active and are not network-only when on Multisite.
				if ( WP_Admin_Plugin_Functions::is_plugin_active( $plugin ) || ( WP_Load_Functions::is_multisite() && WP_Admin_Plugin_Functions::is_network_only_plugin( $plugin ) ) ) {
					unset( $plugins[ $i ] );
				}
				// Only activate plugins which the user can activate.
				if ( ! WP_Capabilities_Functions::current_user_can( 'activate_plugin', $plugin ) ) {
					unset( $plugins[ $i ] );
				}
			}
		}

		if ( empty( $plugins ) ) {
			wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?plugin_status=$status&paged=$page&s=$s" ) );
			return;
		}

		WP_Admin_Plugin_Functions::activate_plugins( $plugins, WP_Link_Template_Functions::self_admin_url( 'plugins.php?error=true' ), \is_network_admin() );

		if ( ! \is_network_admin() ) {
			$recent = (array) \get_option( 'recently_activated' );
		} else {
			$recent = (array) WP_Option_Functions::get_site_option( 'recently_activated' );
		}

		foreach ( $plugins as $plugin ) {
			unset( $recent[ $plugin ] );
		}

		if ( ! \is_network_admin() ) {
			\update_option( 'recently_activated', $recent, false );
		} else {
			WP_Option_Functions::update_site_option( 'recently_activated', $recent );
		}

		wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?activate-multi=true&plugin_status=$status&paged=$page&s=$s" ) );
	}

	public function deactivate( &$plugin, &$status, &$page, &$s ): void {
		if ( ! WP_Capabilities_Functions::current_user_can( 'deactivate_plugin', $plugin ) ) {
			\wp_die( __( 'Sorry, you are not allowed to deactivate this plugin.' ) );
		}

		($this->check_referer)( 'deactivate-plugin_' . $plugin );

		if ( ! \is_network_admin() && WP_Admin_Plugin_Functions::is_plugin_active_for_network( $plugin ) ) {
			wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?plugin_status=$status&paged=$page&s=$s" ) );
			return;
		}

		WP_Admin_Plugin_Functions::deactivate_plugins( $plugin, false, \is_network_admin() );

		if ( ! \is_network_admin() ) {
			\update_option( 'recently_activated', array( $plugin => time() ) + (array) \get_option( 'recently_activated' ), false );
		} else {
			WP_Option_Functions::update_site_option( 'recently_activated', array( $plugin => time() ) + (array) WP_Option_Functions::get_site_option( 'recently_activated' ) );
		}

		if ( headers_sent() ) {
			echo "<meta http-equiv='refresh' content='" . WP_Formatting_Functions::esc_attr( "0;url=plugins.php?deactivate=true&plugin_status=$status&paged=$page&s=$s" ) . "' />";
		} else {
			wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?deactivate=true&plugin_status=$status&paged=$page&s=$s" ) );
		}
	}

	public function deactivate_selected( &$plugin, &$plugins, &$status, &$page, &$s, array &$post ): void {
		if ( ! WP_Capabilities_Functions::current_user_can( 'deactivate_plugins' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to deactivate plugins for this site.' ) );
		}

		($this->check_referer)( 'bulk-plugins' );

		$plugins = isset( $post['checked'] ) ? (array) WP_Formatting_Functions::wp_unslash( $post['checked'] ) : array();
		// Do not deactivate plugins which are already deactivated.
		if ( \is_network_admin() ) {
			$plugins = array_filter( $plugins, 'is_plugin_active_for_network' );
		} else {
			$plugins = array_filter( $plugins, 'is_plugin_active' );
			$plugins = array_diff( $plugins, array_filter( $plugins, 'is_plugin_active_for_network' ) );

			foreach ( $plugins as $i => $plugin ) {
				// Only deactivate plugins which the user can deactivate.
				if ( ! WP_Capabilities_Functions::current_user_can( 'deactivate_plugin', $plugin ) ) {
					unset( $plugins[ $i ] );
				}
			}
		}
		if ( empty( $plugins ) ) {
			wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?plugin_status=$status&paged=$page&s=$s" ) );
			return;
		}

		WP_Admin_Plugin_Functions::deactivate_plugins( $plugins, false, \is_network_admin() );

		$deactivated = array();
		foreach ( $plugins as $plugin ) {
			$deactivated[ $plugin ] = time();
		}

		if ( ! \is_network_admin() ) {
			\update_option( 'recently_activated', $deactivated + (array) \get_option( 'recently_activated' ), false );
		} else {
			WP_Option_Functions::update_site_option( 'recently_activated', $deactivated + (array) WP_Option_Functions::get_site_option( 'recently_activated' ) );
		}

		wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?deactivate-multi=true&plugin_status=$status&paged=$page&s=$s" ) );
	}

	public function update_auto_updates( &$action, &$plugin, &$plugins, &$status, &$page, &$s, array &$post ): void {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_plugins' ) || ! WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( 'plugin' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to manage plugins automatic updates.' ) );
		}

		if ( WP_Load_Functions::is_multisite() && ! \is_network_admin() ) {
			\wp_die( __( 'Please connect to your network admin to manage plugins automatic updates.' ) );
		}

		$redirect = WP_Link_Template_Functions::self_admin_url( "plugins.php?plugin_status={$status}&paged={$page}&s={$s}" );

		if ( 'enable-auto-update' === $action || 'disable-auto-update' === $action ) {
			if ( empty( $plugin ) ) {
				wp_redirect( $redirect );
				return;
			}

			($this->check_referer)( 'updates' );
		} else {
			if ( empty( $post['checked'] ) ) {
				wp_redirect( $redirect );
				return;
			}

			($this->check_referer)( 'bulk-plugins' );
		}

		$auto_updates = (array) WP_Option_Functions::get_site_option( 'auto_update_plugins', array() );

		if ( 'enable-auto-update' === $action ) {
			$auto_updates[] = $plugin;
			$auto_updates   = array_unique( $auto_updates );
			$redirect       = \add_query_arg( array( 'enabled-auto-update' => 'true' ), $redirect );
		} elseif ( 'disable-auto-update' === $action ) {
			$auto_updates = array_diff( $auto_updates, array( $plugin ) );
			$redirect     = \add_query_arg( array( 'disabled-auto-update' => 'true' ), $redirect );
		} else {
			$plugins = (array) WP_Formatting_Functions::wp_unslash( $post['checked'] );

			if ( 'enable-auto-update-selected' === $action ) {
				$new_auto_updates = array_merge( $auto_updates, $plugins );
				$new_auto_updates = array_unique( $new_auto_updates );
				$query_args       = array( 'enabled-auto-update-multi' => 'true' );
			} else {
				$new_auto_updates = array_diff( $auto_updates, $plugins );
				$query_args       = array( 'disabled-auto-update-multi' => 'true' );
			}

			// Return early if all selected plugins already have auto-updates enabled or disabled.
			// Must use non-strict comparison, so that array order is not treated as significant.
			if ( $new_auto_updates == $auto_updates ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
				wp_redirect( $redirect );
				return;
			}

			$auto_updates = $new_auto_updates;
			$redirect     = \add_query_arg( $query_args, $redirect );
		}

		/** This filter is documented in wp-admin/includes/class-wp-plugins-list-table.php */
		$all_items = apply_filters( 'all_plugins', WP_Admin_Plugin_Functions::get_plugins() );

		// Remove plugins that don't exist or have been deleted since the option was last updated.
		$auto_updates = array_intersect( $auto_updates, array_keys( $all_items ) );

		WP_Option_Functions::update_site_option( 'auto_update_plugins', $auto_updates );

		wp_redirect( $redirect );
	}

	public function update_selection( array &$query, array &$post ): array {
		($this->check_referer)( 'bulk-plugins' );

		if ( isset( $query['plugins'] ) ) {
			return explode( ',', WP_Formatting_Functions::wp_unslash( $query['plugins'] ) );
		}

		return isset( $post['checked'] ) ? (array) WP_Formatting_Functions::wp_unslash( $post['checked'] ) : array();
	}

	public function update_response( $title, array $plugins ): WP_Page_Response {
		$url = WP_Link_Template_Functions::self_admin_url( 'update.php?action=update-selected&amp;plugins=' . urlencode( implode( ',', $plugins ) ) );
		$url = WP_Functions_Functions::wp_nonce_url( $url, 'bulk-update-plugins' );

		return WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/plugins-update-progress.php',
			array( 'title' => $title, 'url' => $url )
		);
	}

	public function select_for_deletion( array &$request, &$plugins, &$status, &$page, &$s ): bool {
		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_plugins' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to delete plugins for this site.' ) );
		}

		($this->check_referer)( 'bulk-plugins' );

		// $_POST = from the plugin form; $_GET = from the FTP details screen.
		$plugins = isset( $request['checked'] ) ? (array) WP_Formatting_Functions::wp_unslash( $request['checked'] ) : array();
		if ( empty( $plugins ) ) {
			wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?plugin_status=$status&paged=$page&s=$s" ) );
			return false;
		}

		$plugins = array_filter( $plugins, 'is_plugin_inactive' ); // Do not allow to delete activated plugins.
		if ( empty( $plugins ) ) {
			wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?error=true&main=true&plugin_status=$status&paged=$page&s=$s" ) );
			return false;
		}

		// Bail on all if any paths are invalid.
		// validate_file() returns truthy for invalid files.
		$invalid_plugin_files = array_filter( $plugins, 'validate_file' );
		if ( $invalid_plugin_files ) {
			wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?plugin_status=$status&paged=$page&s=$s" ) );
			return false;
		}

		return true;
	}

	public function delete_confirmation( &$plugins, &$plugin ): WP_Page_Response {
		$plugin_info              = array();
		$have_non_network_plugins = false;

		foreach ( (array) $plugins as $plugin ) {
			$plugin_slug = dirname( $plugin );

			if ( '.' === $plugin_slug ) {
				$data = WP_Admin_Plugin_Functions::get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin );
				if ( $data ) {
					$plugin_info[ $plugin ]                     = $data;
					$plugin_info[ $plugin ]['is_uninstallable'] = WP_Admin_Plugin_Functions::is_uninstallable_plugin( $plugin );
					if ( ! $plugin_info[ $plugin ]['Network'] ) {
						$have_non_network_plugins = true;
					}
				}
			} else {
				// Get plugins list from that folder.
				$folder_plugins = WP_Admin_Plugin_Functions::get_plugins( '/' . $plugin_slug );
				if ( $folder_plugins ) {
					foreach ( $folder_plugins as $plugin_file => $data ) {
						$plugin_info[ $plugin_file ]                     = WP_Admin_Plugin_Functions::_get_plugin_data_markup_translate( $plugin_file, $data );
						$plugin_info[ $plugin_file ]['is_uninstallable'] = WP_Admin_Plugin_Functions::is_uninstallable_plugin( $plugin );
						if ( ! $plugin_info[ $plugin_file ]['Network'] ) {
							$have_non_network_plugins = true;
						}
					}
				}
			}
		}

		$plugins_to_delete = count( $plugin_info );

		return WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/plugins-confirm-delete.php',
			array(
				'plugins'                  => &$plugins,
				'plugin'                   => &$plugin,
				'plugin_info'              => $plugin_info,
				'plugins_to_delete'        => $plugins_to_delete,
				'have_non_network_plugins' => $have_non_network_plugins,
			)
		);
	}

	public function delete_selected( &$plugins, &$plugins_to_delete, &$user_ID, &$status, &$page, &$s ): void {
		$delete_result = \delete_plugins( $plugins );

		// Store the result in an option rather than a URL param due to object type & length.
		// Cannot use transient/cache, as that could get flushed if any plugin flushes data on uninstall/delete.
		\update_option( 'plugins_delete_result_' . $user_ID, $delete_result, false );
		wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?deleted=$plugins_to_delete&plugin_status=$status&paged=$page&s=$s" ) );
	}

	public function error_scrape( &$plugin ): void {
		if ( ! WP_Capabilities_Functions::current_user_can( 'activate_plugin', $plugin ) ) {
			\wp_die( __( 'Sorry, you are not allowed to activate this plugin.' ) );
		}

		($this->check_referer)( 'plugin-activation-error_' . $plugin );

		$valid = WP_Admin_Plugin_Functions::validate_plugin( $plugin );
		if ( WP_Load_Functions::is_wp_error( $valid ) ) {
			\wp_die( $valid );
		}

		if ( ! WP_DEBUG ) {
			error_reporting( E_CORE_ERROR | E_CORE_WARNING | E_COMPILE_ERROR | E_ERROR | E_WARNING | E_PARSE | E_USER_ERROR | E_USER_WARNING | E_RECOVERABLE_ERROR );
		}

		ini_set( 'display_errors', true ); // Ensure that fatal errors are displayed.
		// Go back to "sandbox" scope so we get the same errors as before.
		WP_Admin_Plugin_Functions::plugin_sandbox_scrape( $plugin );
		/** This action is documented in wp-admin/includes/plugin.php */
		do_action( "activate_{$plugin}", \is_network_admin() );
	}

	public function clear_recent_list(): void {
		if ( ! \is_network_admin() ) {
			\update_option( 'recently_activated', array(), false );
		} else {
			WP_Option_Functions::update_site_option( 'recently_activated', array() );
		}
	}

	public function resume( &$plugin, &$status, &$page, &$s ): void {
		if ( ! WP_Capabilities_Functions::current_user_can( 'resume_plugin', $plugin ) ) {
			\wp_die( __( 'Sorry, you are not allowed to resume this plugin.' ) );
		}

		($this->check_referer)( 'resume-plugin_' . $plugin );

		$result = WP_Admin_Plugin_Functions::resume_plugin( $plugin, WP_Link_Template_Functions::self_admin_url( "plugins.php?error=resuming&plugin_status=$status&paged=$page&s=$s" ) );

		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			\wp_die( $result );
		}

		wp_redirect( WP_Link_Template_Functions::self_admin_url( "plugins.php?resume=true&plugin_status=$status&paged=$page&s=$s" ) );
	}

	public function custom_bulk_action( &$action, &$plugins, array &$post ): void {
		($this->check_referer)( 'bulk-plugins' );

		$screen   = \get_current_screen()->id;
		$sendback = \wp_get_referer();
		$plugins  = isset( $post['checked'] ) ? (array) WP_Formatting_Functions::wp_unslash( $post['checked'] ) : array();

		/** This action is documented in wp-admin/edit.php */
		$sendback = apply_filters( "handle_bulk_actions-{$screen}", $sendback, $action, $plugins ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
		wp_safe_redirect( $sendback );
	}
}
