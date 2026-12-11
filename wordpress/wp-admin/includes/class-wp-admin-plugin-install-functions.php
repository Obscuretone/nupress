<?php
/**
 * Implements functions declared in plugin-install.php.
 *
 * @package WordPress
 */

class WP_Admin_Plugin_Install_Functions {
	/** @see install_popular_tags() */
	public static function install_popular_tags( $args = array() ) {
		$key  = md5( serialize( $args ) );
		$tags = get_site_transient( 'poptags_' . $key );
		if ( false !== $tags ) {
			return $tags;
		}

		$tags = plugins_api( 'hot_tags', $args );

		if ( is_wp_error( $tags ) ) {
			return $tags;
		}

		set_site_transient( 'poptags_' . $key, $tags, 3 * HOUR_IN_SECONDS );

		return $tags;
	}

	/** @see install_plugin_install_status() */
	public static function install_plugin_install_status( $api, $loop = false ) {
		// This function is called recursively, $loop prevents further loops.
		if ( is_array( $api ) ) {
			$api = (object) $api;
		}

		// Default to a "new" plugin.
		$status      = 'install';
		$url         = false;
		$update_file = false;
		$version     = '';

		/*
		 * Check to see if this plugin is known to be installed,
		 * and has an update awaiting it.
		 */
		$update_plugins = get_site_transient( 'update_plugins' );
		if ( isset( $update_plugins->response ) ) {
			foreach ( (array) $update_plugins->response as $file => $plugin ) {
				if ( $plugin->slug === $api->slug ) {
					$status      = 'update_available';
					$update_file = $file;
					$version     = $plugin->new_version;
					if ( current_user_can( 'update_plugins' ) ) {
						$url = wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . $update_file ), 'upgrade-plugin_' . $update_file );
					}
					break;
				}
			}
		}

		if ( 'install' === $status ) {
			if ( is_dir( WP_PLUGIN_DIR . '/' . $api->slug ) ) {
				$installed_plugin = get_plugins( '/' . $api->slug );
				if ( empty( $installed_plugin ) ) {
					if ( current_user_can( 'install_plugins' ) ) {
						$url = wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . $api->slug ), 'install-plugin_' . $api->slug );
					}
				} else {
					$key = array_keys( $installed_plugin );
					/*
					 * Use the first plugin regardless of the name.
					 * Could have issues for multiple plugins in one directory if they share different version numbers.
					 */
					$key = reset( $key );

					$update_file = $api->slug . '/' . $key;
					if ( version_compare( $api->version, $installed_plugin[ $key ]['Version'], '=' ) ) {
						$status = 'latest_installed';
					} elseif ( version_compare( $api->version, $installed_plugin[ $key ]['Version'], '<' ) ) {
						$status  = 'newer_installed';
						$version = $installed_plugin[ $key ]['Version'];
					} else {
						// If the above update check failed, then that probably means that the update checker has out-of-date information, force a refresh.
						if ( ! $loop ) {
							delete_site_transient( 'update_plugins' );
							wp_update_plugins();
							return install_plugin_install_status( $api, true );
						}
					}
				}
			} else {
				// "install" & no directory with that slug.
				if ( current_user_can( 'install_plugins' ) ) {
					$url = wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=' . $api->slug ), 'install-plugin_' . $api->slug );
				}
			}
		}
		if ( isset( $_GET['from'] ) ) {
			$url .= '&amp;from=' . urlencode( wp_unslash( $_GET['from'] ) );
		}

		$file = $update_file;
		return compact( 'status', 'url', 'version', 'file' );
	}

	/** @see wp_get_plugin_action_button() */
	public static function wp_get_plugin_action_button( $name, $data, $compatible_php, $compatible_wp ) {
		$button           = '';
		$data             = (object) $data;
		$status           = install_plugin_install_status( $data );
		$requires_plugins = $data->requires_plugins ?? array();

		// Determine the status of plugin dependencies.
		$installed_plugins                   = get_plugins();
		$active_plugins                      = get_option( 'active_plugins', array() );
		$plugin_dependencies_count           = count( $requires_plugins );
		$installed_plugin_dependencies_count = 0;
		$active_plugin_dependencies_count    = 0;
		foreach ( $requires_plugins as $dependency ) {
			foreach ( array_keys( $installed_plugins ) as $installed_plugin_file ) {
				if ( str_contains( $installed_plugin_file, '/' ) && explode( '/', $installed_plugin_file )[0] === $dependency ) {
					++$installed_plugin_dependencies_count;
				}
			}

			foreach ( $active_plugins as $active_plugin_file ) {
				if ( str_contains( $active_plugin_file, '/' ) && explode( '/', $active_plugin_file )[0] === $dependency ) {
					++$active_plugin_dependencies_count;
				}
			}
		}
		$all_plugin_dependencies_installed = $installed_plugin_dependencies_count === $plugin_dependencies_count;
		$all_plugin_dependencies_active    = $active_plugin_dependencies_count === $plugin_dependencies_count;

		if ( current_user_can( 'install_plugins' ) || current_user_can( 'update_plugins' ) ) {
			switch ( $status['status'] ) {
				case 'install':
					if ( $status['url'] ) {
						if ( $compatible_php && $compatible_wp && $all_plugin_dependencies_installed && ! empty( $data->download_link ) ) {
							$button = sprintf(
								'<a class="install-now button button-compact" data-slug="%s" href="%s" aria-label="%s" data-name="%s" role="button">%s</a>',
								esc_attr( $data->slug ),
								esc_url( $status['url'] ),
								/* translators: %s: Plugin name and version. */
								esc_attr( sprintf( _x( 'Install %s now', 'plugin' ), $name ) ),
								esc_attr( $name ),
								_x( 'Install Now', 'plugin' )
							);
						} else {
							$button = sprintf(
								'<button type="button" class="install-now button button-compact button-disabled" disabled="disabled">%s</button>',
								_x( 'Install Now', 'plugin' )
							);
						}
					}
					break;

				case 'update_available':
					if ( $status['url'] ) {
						if ( $compatible_php && $compatible_wp ) {
							$button = sprintf(
								'<a class="update-now button button-compact aria-button-if-js" data-plugin="%s" data-slug="%s" href="%s" aria-label="%s" data-name="%s" role="button">%s</a>',
								esc_attr( $status['file'] ),
								esc_attr( $data->slug ),
								esc_url( $status['url'] ),
								/* translators: %s: Plugin name and version. */
								esc_attr( sprintf( _x( 'Update %s now', 'plugin' ), $name ) ),
								esc_attr( $name ),
								_x( 'Update Now', 'plugin' )
							);
						} else {
							$button = sprintf(
								'<button type="button" class="button button-compact button-disabled" disabled="disabled">%s</button>',
								_x( 'Update Now', 'plugin' )
							);
						}
					}
					break;

				case 'latest_installed':
				case 'newer_installed':
					if ( is_plugin_active( $status['file'] ) ) {
						$button = sprintf(
							'<button type="button" class="button button-compact button-disabled" disabled="disabled">%s</button>',
							_x( 'Active', 'plugin' )
						);
					} elseif ( current_user_can( 'activate_plugin', $status['file'] ) ) {
						if ( $compatible_php && $compatible_wp && $all_plugin_dependencies_active ) {
							$button_text = _x( 'Activate', 'plugin' );
							/* translators: %s: Plugin name. */
							$button_label = _x( 'Activate %s', 'plugin' );
							$activate_url = add_query_arg(
								array(
									'_wpnonce' => wp_create_nonce( 'activate-plugin_' . $status['file'] ),
									'action'   => 'activate',
									'plugin'   => $status['file'],
								),
								network_admin_url( 'plugins.php' )
							);

							if ( is_network_admin() ) {
								$button_text = _x( 'Network Activate', 'plugin' );
								/* translators: %s: Plugin name. */
								$button_label = _x( 'Network Activate %s', 'plugin' );
								$activate_url = add_query_arg( array( 'networkwide' => 1 ), $activate_url );
							}

							$button = sprintf(
								'<a href="%1$s" data-name="%2$s" data-slug="%3$s" data-plugin="%4$s" class="button button-compact button-primary activate-now" aria-label="%5$s" role="button">%6$s</a>',
								esc_url( $activate_url ),
								esc_attr( $name ),
								esc_attr( $data->slug ),
								esc_attr( $status['file'] ),
								esc_attr( sprintf( $button_label, $name ) ),
								$button_text
							);
						} else {
							$button = sprintf(
								'<button type="button" class="button button-compact button-disabled" disabled="disabled">%s</button>',
								is_network_admin() ? _x( 'Network Activate', 'plugin' ) : _x( 'Activate', 'plugin' )
							);
						}
					} else {
						$button = sprintf(
							'<button type="button" class="button button-compact button-disabled" disabled="disabled">%s</button>',
							_x( 'Installed', 'plugin' )
						);
					}
					break;
			}
		}

		return $button;
	}
}
