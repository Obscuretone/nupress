<?php
/**
 * Handles plugin and theme upgrader actions.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Update_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function bulk_selection( string $kind, array &$query, array &$post ): array {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_' . $kind ) ) {
			if ( 'themes' === $kind ) {
				\wp_die( __( 'Sorry, you are not allowed to update themes for this site.' ) );
			}
			\wp_die( __( 'Sorry, you are not allowed to update plugins for this site.' ) );
		}

		($this->check_referer)( 'bulk-update-' . $kind );
		if ( isset( $query[ $kind ] ) ) {
			$items = explode( ',', stripslashes( $query[ $kind ] ) );
		} else {
			$items = (array) ( $post['checked'] ?? array() );
		}

		return array_map( 'urldecode', $items );
	}

	public function bulk_upgrade_context( string $kind, array $items ): array {
		$action = 'themes' === $kind ? 'update-selected-themes' : 'update-selected';
		$url    = 'update.php?action=' . $action . '&amp;' . $kind . '=' . urlencode( implode( ',', $items ) );

		return array( $url, 'bulk-update-' . $kind );
	}

	public function bulk_upgrade( string $kind, array $items, $url, $nonce ): void {
		$theme_update = 'themes' === $kind;
		$skin = WP_Upgrader_Factory::create_skin(
			$theme_update ? Bulk_Theme_Upgrader_Skin::class : Bulk_Plugin_Upgrader_Skin::class,
			compact( 'nonce', 'url' )
		);
		$upgrader = $theme_update ? WP_Upgrader_Factory::create_theme_upgrader( $skin ) : WP_Upgrader_Factory::create_plugin_upgrader( $skin );
		$upgrader->bulk_upgrade( $items );
	}

	public function reactivate_plugin( &$plugin, array &$query ): bool {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_plugins' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to update plugins for this site.' ) );
		}

		($this->check_referer)( 'activate-plugin_' . $plugin );
		if ( ! isset( $query['failure'] ) && ! isset( $query['success'] ) ) {
			wp_redirect( WP_Link_Template_Functions::admin_url( 'update.php?action=activate-plugin&failure=true&plugin=' . urlencode( $plugin ) . '&_wpnonce=' . $query['_wpnonce'] ) );
			\activate_plugin( $plugin, '', ! empty( $query['networkwide'] ), true );
			wp_redirect( WP_Link_Template_Functions::admin_url( 'update.php?action=activate-plugin&success=true&plugin=' . urlencode( $plugin ) . '&_wpnonce=' . $query['_wpnonce'] ) );
			return true;
		}

		return false;
	}

	public function authorize_plugin_upgrade( &$plugin ): void {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_plugins' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to update plugins for this site.' ) );
		}

		($this->check_referer)( 'upgrade-plugin_' . $plugin );
	}

	public function upgrade_plugin( &$plugin, &$title ): void {
		$nonce = 'upgrade-plugin_' . $plugin;
		$url   = 'update.php?action=upgrade-plugin&plugin=' . urlencode( $plugin );

		$upgrader = WP_Upgrader_Factory::create_plugin_upgrader(
			WP_Upgrader_Factory::create_skin( Plugin_Upgrader_Skin::class, compact( 'title', 'nonce', 'url', 'plugin' ) )
		);
		$upgrader->upgrade( $plugin );
	}

	public function authorize_theme_upgrade( &$theme ): void {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_themes' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to update themes for this site.' ) );
		}

		($this->check_referer)( 'upgrade-theme_' . $theme );
	}

	public function upgrade_theme( &$theme, &$title ): void {
		$nonce = 'upgrade-theme_' . $theme;
		$url   = 'update.php?action=upgrade-theme&theme=' . urlencode( $theme );

		$upgrader = WP_Upgrader_Factory::create_theme_upgrader(
			WP_Upgrader_Factory::create_skin( Theme_Upgrader_Skin::class, compact( 'title', 'nonce', 'url', 'theme' ) )
		);
		$upgrader->upgrade( $theme );
	}
}
