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
}
