<?php
/**
 * Handles theme availability actions for an individual network site.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_Network_Site_Themes_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function update( int $id, &$action, $referer, array &$query, array &$post ): string {
		\switch_to_blog( $id );

		try {
			$allowed_themes = \get_option( 'allowedthemes' );

			switch ( $action ) {
				case 'enable':
					($this->check_referer)( 'enable-theme_' . $query['theme'] );
					$theme  = $query['theme'];
					$action = 'enabled';
					$n      = 1;
					if ( ! $allowed_themes ) {
						$allowed_themes = array( $theme => true );
					} else {
						$allowed_themes[ $theme ] = true;
					}
					break;
				case 'disable':
					($this->check_referer)( 'disable-theme_' . $query['theme'] );
					$theme  = $query['theme'];
					$action = 'disabled';
					$n      = 1;
					if ( ! $allowed_themes ) {
						$allowed_themes = array();
					} else {
						unset( $allowed_themes[ $theme ] );
					}
					break;
				case 'enable-selected':
					($this->check_referer)( 'bulk-themes' );
					if ( isset( $post['checked'] ) ) {
						$themes = (array) $post['checked'];
						$action = 'enabled';
						$n      = count( $themes );
						foreach ( (array) $themes as $theme ) {
							$allowed_themes[ $theme ] = true;
						}
					} else {
						$action = 'error';
						$n      = 'none';
					}
					break;
				case 'disable-selected':
					($this->check_referer)( 'bulk-themes' );
					if ( isset( $post['checked'] ) ) {
						$themes = (array) $post['checked'];
						$action = 'disabled';
						$n      = count( $themes );
						foreach ( (array) $themes as $theme ) {
							unset( $allowed_themes[ $theme ] );
						}
					} else {
						$action = 'error';
						$n      = 'none';
					}
					break;
				default:
					if ( isset( $post['checked'] ) ) {
						($this->check_referer)( 'bulk-themes' );
						$themes = (array) $post['checked'];
						$n      = count( $themes );
						$screen = \get_current_screen()->id;

						/**
						 * Fires when a custom bulk action should be handled.
						 *
						 * The redirect link should be modified with success or failure feedback
						 * from the action to be used to display feedback to the user.
						 *
						 * The dynamic portion of the hook name, `$screen`, refers to the current screen ID.
						 *
						 * @since 4.7.0
						 *
						 * @param string $redirect_url The redirect URL.
						 * @param string $action       The action being taken.
						 * @param array  $items        The items to take the action on.
						 * @param int    $site_id      The site ID.
						 */
						$referer = apply_filters( "handle_network_bulk_actions-{$screen}", $referer, $action, $themes, $id ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
					} else {
						$action = 'error';
						$n      = 'none';
					}
			}

			\update_option( 'allowedthemes', $allowed_themes, false );
		} finally {
			\restore_current_blog();
		}

		return \add_query_arg( array( 'id' => $id, $action => $n ), $referer );
	}
}
