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
}
