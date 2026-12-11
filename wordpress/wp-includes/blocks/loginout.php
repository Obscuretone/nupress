<?php
/**
 * Server-side rendering of the `core/loginout` block.
 *
 * @package WordPress
 */

/**
 * Renders the `core/loginout` block on server.
 *
 * @since 5.8.0
 *
 * @param array $attributes The block attributes.
 *
 * @return string Returns the login-out link or form.
 */
function render_block_core_loginout( $attributes ) {
	return WP_Blocks_Loginout_Functions::render_block_core_loginout( $_SERVER, $attributes );
}

/**
 * Registers the `core/loginout` block on server.
 *
 * @since 5.8.0
 */
function register_block_core_loginout() {
	return WP_Blocks_Loginout_Functions::register_block_core_loginout();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_loginout' );
