<?php
/**
 * WordPress Administration Screen API.
 *
 * @package WordPress
 * @subpackage Administration
 */

require_once dirname( __DIR__, 2 ) . '/wp-includes/autoload.php';

WP_Admin_Screen_Functions::register_legacy_functions();
