<?php
/**
 * WordPress Administration Template Footer
 *
 * @package WordPress
 * @subpackage Administration
 */

// Don't load directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @global string $hook_suffix
 */
global $hook_suffix;

WP_Admin_Template_Functions::render_admin_footer( $hook_suffix );
