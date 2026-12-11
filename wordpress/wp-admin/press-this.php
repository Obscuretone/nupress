<?php
/**
 * Press This Display and Handler.
 *
 * @package WordPress
 * @subpackage Press_This
 */

define( 'IFRAME_REQUEST', true );

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

function wp_load_press_this() {
	return WP_Admin_Page_Press_This_Functions::wp_load_press_this();
}

WP_Admin_Page_Press_This_Functions::wp_load_press_this();
