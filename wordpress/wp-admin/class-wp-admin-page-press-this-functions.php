<?php
/**
 * Implements functions declared in press-this.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Press_This_Functions {
	/** @see wp_load_press_this() */
	public static function wp_load_press_this() {
		$plugin_slug = 'press-this';
		$plugin_file = 'press-this/press-this-plugin.php';

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_posts' ) || ! WP_Capabilities_Functions::current_user_can( WP_Post_Functions::get_post_type_object( 'post' )->cap->create_posts ) ) {
			WP_Functions_Functions::wp_die(
				__( 'Sorry, you are not allowed to create posts as this user.' ),
				__( 'You need a higher level of permission.' ),
				403
			);
		} elseif ( WP_Admin_Plugin_Functions::is_plugin_active( $plugin_file ) ) {
			include WP_PLUGIN_DIR . '/press-this/class-wp-press-this-plugin.php';
			$wp_press_this = new WP_Press_This_Plugin(); // @phpstan-ignore class.notFound
			$wp_press_this->html();
		} elseif ( WP_Capabilities_Functions::current_user_can( 'activate_plugins' ) ) {
			if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin_file ) ) {
				$url    = WP_Functions_Functions::wp_nonce_url(
					WP_Functions_Functions::add_query_arg(
						array(
							'action' => 'activate',
							'plugin' => $plugin_file,
							'from'   => 'press-this',
						),
						WP_Link_Template_Functions::admin_url( 'plugins.php' )
					),
					'activate-plugin_' . $plugin_file
				);
				$action = sprintf(
					'<a href="%1$s" aria-label="%2$s">%2$s</a>',
					WP_Formatting_Functions::esc_url( $url ),
					__( 'Activate Press This' )
				);
			} else {
				if ( WP_Functions_Functions::is_main_site() ) {
					$url    = WP_Functions_Functions::wp_nonce_url(
						WP_Functions_Functions::add_query_arg(
							array(
								'action' => 'install-plugin',
								'plugin' => $plugin_slug,
								'from'   => 'press-this',
							),
							WP_Link_Template_Functions::self_admin_url( 'update.php' )
						),
						'install-plugin_' . $plugin_slug
					);
					$action = sprintf(
						'<a href="%1$s" class="install-now" data-slug="%2$s" data-name="%2$s" aria-label="%3$s">%3$s</a>',
						WP_Formatting_Functions::esc_url( $url ),
						WP_Formatting_Functions::esc_attr( $plugin_slug ),
						_x( 'Install Now', 'plugin' )
					);
				} else {
					$action = sprintf(
						/* translators: %s: URL to Press This bookmarklet on the main site. */
						__( 'Press This is not installed. Please install Press This from <a href="%s">the main site</a>.' ),
						WP_Link_Template_Functions::get_admin_url( WP_Load_Functions::get_current_network_id(), 'press-this.php' )
					);
				}
			}
			WP_Functions_Functions::wp_die(
				__( 'The Press This plugin is required.' ) . '<br />' . $action,
				__( 'Installation Required' ),
				200
			);
		} else {
			WP_Functions_Functions::wp_die(
				__( 'Press This is not available. Please contact your site administrator.' ),
				__( 'Installation Required' ),
				200
			);
		}
	}
}
