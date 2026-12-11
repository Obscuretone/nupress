<?php
/**
 * Implements functions declared in view-transitions.php.
 *
 * @package WordPress
 */

class WP_View_Transitions_Functions {
	/** @see wp_enqueue_view_transitions_admin_css() */
	public static function wp_enqueue_view_transitions_admin_css(): void {
		wp_enqueue_style( 'wp-view-transitions-admin' );
	}

	/** @see wp_get_view_transitions_admin_css() */
	public static function wp_get_view_transitions_admin_css(): string {
		$affix = SCRIPT_DEBUG ? '' : '.min';
		$path  = ABSPATH . "wp-admin/css/view-transitions{$affix}.css";
		return (string) file_get_contents( $path );
	}

	/** @see wp_print_view_transitions_render_blocking_link() */
	public static function wp_print_view_transitions_render_blocking_link(): void {
		if ( ! wp_style_is( 'wp-view-transitions-admin', 'done' ) ) {
			return;
		}

		echo '<link rel="expect" href="#wpcontent" blocking="render" media="(prefers-reduced-motion: no-preference)">' . "\n";
	}
}
