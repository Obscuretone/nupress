<?php
/**
 * WordPress Network Administration API.
 *
 * @package WordPress
 * @subpackage Administration
 * @since 4.4.0
 */

require_once dirname( __DIR__, 2 ) . '/wp-includes/autoload.php';

WP_Admin_Network_Functions::register_legacy_functions();
