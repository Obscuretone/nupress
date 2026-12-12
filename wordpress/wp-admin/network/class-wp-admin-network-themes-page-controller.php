<?php
/**
 * Handles theme availability actions for a multisite network.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_Network_Themes_Page_Controller {
	public function __construct(
		private Closure $check_referer,
		private Closure $enable_themes,
		private Closure $disable_themes
	) {}

	public function availability( string $action, $referer, array &$query, array &$post ): array {
		$enable = 'enable' === $action || 'enable-selected' === $action;

		if ( 'enable' === $action || 'disable' === $action ) {
			($this->check_referer)( $action . '-theme_' . $query['theme'] );
			$themes = $query['theme'];
			$count  = 1;
		} else {
			($this->check_referer)( 'bulk-themes' );
			$themes = (array) ( $post['checked'] ?? array() );
			if ( empty( $themes ) ) {
				return array( 'location' => \add_query_arg( 'error', 'none', $referer ), 'safe' => true );
			}
			$count = count( $themes );
		}

		if ( $enable ) {
			($this->enable_themes)( $themes );
		} else {
			($this->disable_themes)( $themes );
		}

		if ( 'enable' === $action && ! str_contains( $referer, '/network/themes.php' ) ) {
			return array(
				'location' => WP_Link_Template_Functions::network_admin_url( 'themes.php?enabled=1' ),
				'safe'     => false,
			);
		}

		return array(
			'location' => \add_query_arg( $enable ? 'enabled' : 'disabled', $count, $referer ),
			'safe'     => true,
		);
	}

	public function update_selection( array &$query, array &$post ): array {
		($this->check_referer)( 'bulk-themes' );

		if ( isset( $query['themes'] ) ) {
			return explode( ',', $query['themes'] );
		}

		return (array) ( $post['checked'] ?? array() );
	}

	public function update_response( string $title, array $themes ): WP_Page_Response {
		$url = WP_Link_Template_Functions::self_admin_url( 'update.php?action=update-selected-themes&amp;themes=' . urlencode( implode( ',', $themes ) ) );
		$url = WP_Functions_Functions::wp_nonce_url( $url, 'bulk-update-themes' );

		return WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/network/themes-update-progress.php',
			array( 'title' => $title, 'url' => $url )
		);
	}

	public function delete_selection( array &$request ): array {
		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_themes' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to delete themes for this site.' ) );
		}

		($this->check_referer)( 'bulk-themes' );
		$themes = (array) ( $request['checked'] ?? array() );
		if ( empty( $themes ) ) {
			return array( 'error' => 'none' );
		}

		$themes = array_diff( $themes, array( \get_option( 'stylesheet' ), \get_option( 'template' ) ) );
		if ( empty( $themes ) ) {
			return array( 'error' => 'main' );
		}

		$theme_info = array();
		foreach ( $themes as $theme ) {
			$theme_info[ $theme ] = \wp_get_theme( $theme );
		}

		return array( 'themes' => $themes, 'theme_info' => $theme_info );
	}

	public function delete_confirmation( array $themes, array $theme_info, string $request_uri ): WP_Page_Response {
		return WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/network/themes-confirm-delete.php',
			array(
				'themes_to_delete' => count( $themes ),
				'theme_info'       => $theme_info,
				'themes'           => $themes,
				'request_uri'      => $request_uri,
			)
		);
	}

	public function delete_selected( array $themes, array &$request, $search, Closure $delete_theme ): string {
		foreach ( $themes as $theme ) {
			$delete_theme(
				$theme,
				WP_Formatting_Functions::esc_url(
					\add_query_arg(
						array(
							'verify-delete' => 1,
							'action'        => 'delete-selected',
							'checked'       => $request['checked'],
							'_wpnonce'      => $request['_wpnonce'],
						),
						WP_Link_Template_Functions::network_admin_url( 'themes.php' )
					)
				)
			);
		}

		$paged = ( $request['paged'] ?? false ) ?: 1;
		return \add_query_arg(
			array(
				'deleted' => count( $themes ),
				'paged'   => $paged,
				's'       => $search,
			),
			WP_Link_Template_Functions::network_admin_url( 'themes.php' )
		);
	}

	public function auto_update( string $action, $referer, array &$query, array &$post ): string {
		if ( ! ( WP_Capabilities_Functions::current_user_can( 'update_themes' ) && WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( 'theme' ) ) ) {
			\wp_die( __( 'Sorry, you are not allowed to change themes automatic update settings.' ) );
		}

		if ( 'enable-auto-update' === $action || 'disable-auto-update' === $action ) {
			($this->check_referer)( 'updates' );
		} else {
			if ( empty( $post['checked'] ) ) {
				// Nothing to do.
				return \add_query_arg( 'error', 'none', $referer );
			}

			($this->check_referer)( 'bulk-themes' );
		}

		$auto_updates = (array) WP_Option_Functions::get_site_option( 'auto_update_themes', array() );

		if ( 'enable-auto-update' === $action ) {
			$auto_updates[] = $query['theme'];
			$auto_updates   = array_unique( $auto_updates );
			$referer        = \add_query_arg( 'enabled-auto-update', 1, $referer );
		} elseif ( 'disable-auto-update' === $action ) {
			$auto_updates = array_diff( $auto_updates, array( $query['theme'] ) );
			$referer      = \add_query_arg( 'disabled-auto-update', 1, $referer );
		} else {
			// Bulk enable/disable.
			$themes = (array) WP_Formatting_Functions::wp_unslash( $post['checked'] );

			if ( 'enable-auto-update-selected' === $action ) {
				$auto_updates = array_merge( $auto_updates, $themes );
				$auto_updates = array_unique( $auto_updates );
				$referer      = \add_query_arg( 'enabled-auto-update', count( $themes ), $referer );
			} else {
				$auto_updates = array_diff( $auto_updates, $themes );
				$referer      = \add_query_arg( 'disabled-auto-update', count( $themes ), $referer );
			}
		}

		$all_items = \wp_get_themes();

		// Remove themes that don't exist or have been deleted since the option was last updated.
		$auto_updates = array_intersect( $auto_updates, array_keys( $all_items ) );

		WP_Option_Functions::update_site_option( 'auto_update_themes', $auto_updates );

		return $referer;
	}

	public function custom_bulk_action( $action, $referer, array &$post ) {
		$themes = isset( $post['checked'] ) ? (array) $post['checked'] : array();
		if ( empty( $themes ) ) {
			return \add_query_arg( 'error', 'none', $referer );
		}
		($this->check_referer)( 'bulk-themes' );

		/** This action is documented in wp-admin/network/site-themes.php */
		$referer = apply_filters( 'handle_network_bulk_actions-' . \get_current_screen()->id, $referer, $action, $themes, 0 ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

		return $referer;
	}
}
