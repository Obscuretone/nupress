<?php
/**
 * Plugin activation and deactivation workflows.
 *
 * @package WordPress
 */

class WP_Plugin_Activation_Transaction {
	public static function activate( &$request_get, $plugin, $network_wide, $silent, callable $before_load, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$plugin = \plugin_basename( trim( $plugin ) );

		if ( WP_Load_Functions::is_multisite() && ( $network_wide || WP_Admin_Plugin_Functions::is_network_only_plugin( $plugin ) ) ) {
			$network_wide        = true;
			$current             = WP_Option_Functions::get_site_option( 'active_sitewide_plugins', array() );
			$request_get['networkwide'] = 1; // Back compat for plugins looking for this value.
		} else {
			$current = \get_option( 'active_plugins', array() );
		}

		$valid = WP_Admin_Plugin_Functions::validate_plugin( $plugin, create_error: $create_error );
		if ( WP_Load_Functions::is_wp_error( $valid ) ) {
			return $valid;
		}

		$requirements = WP_Admin_Plugin_Functions::validate_plugin_requirements( $plugin, create_error: $create_error );
		if ( WP_Load_Functions::is_wp_error( $requirements ) ) {
			return $requirements;
		}

		if ( $network_wide && ! isset( $current[ $plugin ] )
			|| ! $network_wide && ! in_array( $plugin, $current, true )
		) {
			$before_load( $plugin );

			ob_start();

			// Load the plugin to test whether it throws any errors.
			WP_Admin_Plugin_Functions::plugin_sandbox_scrape( $plugin );

			if ( ! $silent ) {
				/**
				 * Fires before a plugin is activated.
				 *
				 * If a plugin is silently activated (such as during an update),
				 * this hook does not fire.
				 *
				 * @since 2.9.0
				 *
				 * @param string $plugin       Path to the plugin file relative to the plugins directory.
				 * @param bool   $network_wide Whether to enable the plugin for all sites in the network
				 *                             or just the current site. Multisite only. Default false.
				 */
				do_action( 'activate_plugin', $plugin, $network_wide );

				/**
				 * Fires as a specific plugin is being activated.
				 *
				 * This hook is the "activation" hook used internally by register_activation_hook().
				 * The dynamic portion of the hook name, `$plugin`, refers to the plugin basename.
				 *
				 * If a plugin is silently activated (such as during an update), this hook does not fire.
				 *
				 * @since 2.0.0
				 *
				 * @param bool $network_wide Whether to enable the plugin for all sites in the network
				 *                           or just the current site. Multisite only. Default false.
				 */
				do_action( "activate_{$plugin}", $network_wide );
			}

			if ( $network_wide ) {
				$current            = WP_Option_Functions::get_site_option( 'active_sitewide_plugins', array() );
				$current[ $plugin ] = time();
				WP_Option_Functions::update_site_option( 'active_sitewide_plugins', $current );
			} else {
				$current   = \get_option( 'active_plugins', array() );
				$current[] = $plugin;
				sort( $current );
				\update_option( 'active_plugins', $current );
			}

			if ( ! $silent ) {
				/**
				 * Fires after a plugin has been activated.
				 *
				 * If a plugin is silently activated (such as during an update),
				 * this hook does not fire.
				 *
				 * @since 2.9.0
				 *
				 * @param string $plugin       Path to the plugin file relative to the plugins directory.
				 * @param bool   $network_wide Whether to enable the plugin for all sites in the network
				 *                             or just the current site. Multisite only. Default false.
				 */
				do_action( 'activated_plugin', $plugin, $network_wide );
			}

			if ( ob_get_length() > 0 ) {
				$output = ob_get_clean();
				return $create_error( 'unexpected_output', __( 'The plugin generated unexpected output.' ), $output );
			}

			ob_end_clean();
		}

		return null;
	}

	public static function deactivate( $plugins, $silent = false, $network_wide = null ) {
		if ( WP_Load_Functions::is_multisite() ) {
			$network_current = WP_Option_Functions::get_site_option( 'active_sitewide_plugins', array() );
		}
		$current    = \get_option( 'active_plugins', array() );
		$do_blog    = false;
		$do_network = false;

		foreach ( (array) $plugins as $plugin ) {
			$plugin = \plugin_basename( trim( $plugin ) );
			if ( ! WP_Admin_Plugin_Functions::is_plugin_active( $plugin ) ) {
				continue;
			}

			$network_deactivating = ( false !== $network_wide ) && WP_Admin_Plugin_Functions::is_plugin_active_for_network( $plugin );

			if ( ! $silent ) {
				/**
				 * Fires before a plugin is deactivated.
				 *
				 * If a plugin is silently deactivated (such as during an update),
				 * this hook does not fire.
				 *
				 * @since 2.9.0
				 *
				 * @param string $plugin               Path to the plugin file relative to the plugins directory.
				 * @param bool   $network_deactivating Whether the plugin is deactivated for all sites in the network
				 *                                     or just the current site. Multisite only. Default false.
				 */
				do_action( 'deactivate_plugin', $plugin, $network_deactivating );
			}

			if ( false !== $network_wide ) {
				if ( WP_Admin_Plugin_Functions::is_plugin_active_for_network( $plugin ) ) {
					$do_network = true;
					unset( $network_current[ $plugin ] );
				} elseif ( $network_wide ) {
					continue;
				}
			}

			if ( true !== $network_wide ) {
				$key = array_search( $plugin, $current, true );
				if ( false !== $key ) {
					$do_blog = true;
					unset( $current[ $key ] );
				}
			}

			if ( $do_blog && WP_Load_Functions::wp_is_recovery_mode() ) {
				list( $extension ) = explode( '/', $plugin );
				WP_Error_Protection_Functions::wp_paused_plugins()->delete( $extension );
			}

			if ( ! $silent ) {
				/**
				 * Fires as a specific plugin is being deactivated.
				 *
				 * This hook is the "deactivation" hook used internally by register_deactivation_hook().
				 * The dynamic portion of the hook name, `$plugin`, refers to the plugin basename.
				 *
				 * If a plugin is silently deactivated (such as during an update), this hook does not fire.
				 *
				 * @since 2.0.0
				 *
				 * @param bool $network_deactivating Whether the plugin is deactivated for all sites in the network
				 *                                   or just the current site. Multisite only. Default false.
				 */
				do_action( "deactivate_{$plugin}", $network_deactivating );

				/**
				 * Fires after a plugin is deactivated.
				 *
				 * If a plugin is silently deactivated (such as during an update),
				 * this hook does not fire.
				 *
				 * @since 2.9.0
				 *
				 * @param string $plugin               Path to the plugin file relative to the plugins directory.
				 * @param bool   $network_deactivating Whether the plugin is deactivated for all sites in the network
				 *                                     or just the current site. Multisite only. Default false.
				 */
				do_action( 'deactivated_plugin', $plugin, $network_deactivating );
			}
		}

		if ( $do_blog ) {
			\update_option( 'active_plugins', $current );
		}
		if ( $do_network ) {
			WP_Option_Functions::update_site_option( 'active_sitewide_plugins', $network_current );
		}
	}
}
