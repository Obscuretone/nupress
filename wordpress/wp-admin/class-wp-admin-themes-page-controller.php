<?php
/**
 * Handles actions from the site Themes screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Themes_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function handle( array &$query ): ?string {
		if ( ! WP_Capabilities_Functions::current_user_can( 'switch_themes' ) || ! isset( $query['action'] ) ) {
			return null;
		}

		if ( 'activate' === $query['action'] ) {
			($this->check_referer)( 'switch-theme_' . $query['stylesheet'] );
			$theme = \wp_get_theme( $query['stylesheet'] );

			if ( ! $theme->exists() || ! $theme->is_allowed() ) {
				\wp_die(
					'<h1>' . __( 'An error occurred.' ) . '</h1>' .
					'<p>' . __( 'The requested theme does not exist.' ) . '</p>',
					403
				);
			}

			\switch_theme( $theme->get_stylesheet() );
			return WP_Link_Template_Functions::admin_url( 'themes.php?activated=true' );
		} elseif ( 'resume' === $query['action'] ) {
			($this->check_referer)( 'resume-theme_' . $query['stylesheet'] );
			$theme = \wp_get_theme( $query['stylesheet'] );

			if ( ! WP_Capabilities_Functions::current_user_can( 'resume_theme', $query['stylesheet'] ) ) {
				\wp_die(
					'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
					'<p>' . __( 'Sorry, you are not allowed to resume this theme.' ) . '</p>',
					403
				);
			}

			$result = \resume_theme( $theme->get_stylesheet(), WP_Link_Template_Functions::self_admin_url( 'themes.php?error=resuming' ) );

			if ( WP_Load_Functions::is_wp_error( $result ) ) {
				\wp_die( $result );
			}

			return WP_Link_Template_Functions::admin_url( 'themes.php?resumed=true' );
		} elseif ( 'delete' === $query['action'] ) {
			($this->check_referer)( 'delete-theme_' . $query['stylesheet'] );
			$theme = \wp_get_theme( $query['stylesheet'] );

			if ( ! WP_Capabilities_Functions::current_user_can( 'delete_themes' ) ) {
				\wp_die(
					'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
					'<p>' . __( 'Sorry, you are not allowed to delete this item.' ) . '</p>',
					403
				);
			}

			if ( ! $theme->exists() ) {
				\wp_die(
					'<h1>' . __( 'An error occurred while deleting the theme.' ) . '</h1>' .
					'<p>' . __( 'The requested theme does not exist.' ) . '</p>',
					403
				);
			}

			$active = \wp_get_theme();
			if ( $active->get( 'Template' ) === $query['stylesheet'] ) {
				return WP_Link_Template_Functions::admin_url( 'themes.php?delete-active-child=true' );
			} else {
				\delete_theme( $query['stylesheet'] );
				return WP_Link_Template_Functions::admin_url( 'themes.php?deleted=true' );
			}
		} elseif ( 'enable-auto-update' === $query['action'] ) {
			if ( ! ( WP_Capabilities_Functions::current_user_can( 'update_themes' ) && WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( 'theme' ) ) ) {
				\wp_die( __( 'Sorry, you are not allowed to enable themes automatic updates.' ) );
			}

			($this->check_referer)( 'updates' );

			$all_items    = \wp_get_themes();
			$auto_updates = (array) WP_Option_Functions::get_site_option( 'auto_update_themes', array() );

			$auto_updates[] = $query['stylesheet'];
			$auto_updates   = array_unique( $auto_updates );
			// Remove themes that have been deleted since the site option was last updated.
			$auto_updates = array_intersect( $auto_updates, array_keys( $all_items ) );

			WP_Option_Functions::update_site_option( 'auto_update_themes', $auto_updates );

			return WP_Link_Template_Functions::admin_url( 'themes.php?enabled-auto-update=true' );
		} elseif ( 'disable-auto-update' === $query['action'] ) {
			if ( ! ( WP_Capabilities_Functions::current_user_can( 'update_themes' ) && WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( 'theme' ) ) ) {
				\wp_die( __( 'Sorry, you are not allowed to disable themes automatic updates.' ) );
			}

			($this->check_referer)( 'updates' );

			$all_items    = \wp_get_themes();
			$auto_updates = (array) WP_Option_Functions::get_site_option( 'auto_update_themes', array() );

			$auto_updates = array_diff( $auto_updates, array( $query['stylesheet'] ) );
			// Remove themes that have been deleted since the site option was last updated.
			$auto_updates = array_intersect( $auto_updates, array_keys( $all_items ) );

			WP_Option_Functions::update_site_option( 'auto_update_themes', $auto_updates );

			return WP_Link_Template_Functions::admin_url( 'themes.php?disabled-auto-update=true' );
		}

		return null;
	}
}
