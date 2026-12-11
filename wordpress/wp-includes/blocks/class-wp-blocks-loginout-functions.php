<?php
/**
 * Implements functions declared in loginout.php.
 *
 * @package WordPress
 */

class WP_Blocks_Loginout_Functions {
	/** @see render_block_core_loginout() */
	public static function render_block_core_loginout( &$request_server, $attributes, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );


		/*
		 * Build the redirect URL. This current url fetching logic matches with the core.
		 *
		 * @see https://github.com/WordPress/wordpress-develop/blob/6bf62e58d21739938f3bb3f9e16ba702baf9c2cc/src/wp-includes/general-template.php#L528.
		 */
		$current_url = ( \is_ssl() ? 'https://' : 'http://' ) . $request_server['HTTP_HOST'] . $request_server['REQUEST_URI'];

		$user_logged_in = is_user_logged_in();

		$classes  = $user_logged_in ? 'logged-in' : 'logged-out';
		$contents = WP_General_Template_Functions::wp_loginout(
			isset( $attributes['redirectToCurrent'] ) && $attributes['redirectToCurrent'] ? $current_url : '',
			false
		);

		// If logged-out and displayLoginAsForm is true, show the login form.
		if ( ! $user_logged_in && ! empty( $attributes['displayLoginAsForm'] ) ) {
			// Add a class.
			$classes .= ' has-login-form';

			// Get the form.
			$contents = \wp_login_form( array( 'echo' => false ) );

			if ( \wp_is_block_theme() ) {
				$processor = $create_processor( $contents );

				while ( $processor->next_tag( 'input' ) ) {
					if ( 'submit' === $processor->get_attribute( 'type' ) && 'wp-submit' === $processor->get_attribute( 'name' ) ) {
						$processor->add_class( 'wp-block-button__link' );
						$processor->add_class( WP_Theme_Functions::wp_theme_get_element_class_name( 'button' ) );
						$contents = $processor->get_updated_html();
						break;
					}
				}
			}
		}

		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => $classes ) );

		return '<div ' . $wrapper_attributes . '>' . $contents . '</div>';
	}

	/** @see register_block_core_loginout() */
	public static function register_block_core_loginout() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/loginout',
			array(
				'render_callback' => 'render_block_core_loginout',
			)
		);
	}
}
