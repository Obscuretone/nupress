<?php
/**
 * Implements functions declared in wp-activate.php.
 *
 * @package WordPress
 */

class WP_Page_Wp_Activate_Functions {
	/** @see do_activate_header() */
	public static function do_activate_header() {
		/**
		 * Fires within the `<head>` section of the Site Activation page.
		 *
		 * Fires on the {@see 'wp_head'} action.
		 *
		 * @since 3.0.0
		 */
		do_action( 'activate_wp_head' );
	}

	/** @see wpmu_activate_stylesheet() */
	public static function wpmu_activate_stylesheet() {
		?>
	<style>
		.wp-activate-container { width: 90%; margin: 0 auto; text-align: start; padding: 24px; box-sizing: border-box; }
		.wp-activate-container form { margin: 24px 0; }
		.wp-activate-container p { font-size: 18px; }
		#key, #submit { font-size: 24px; box-sizing: border-box; margin: 5px 0; }
		#key { width: 100%; direction: ltr; }
		#submit { width: auto; }
		span.h3 { font-weight: 600; }
	</style>
	<?php
	}
}
