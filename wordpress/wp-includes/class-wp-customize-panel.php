<?php
/**
 * WordPress Customize Panel classes
 *
 * @package WordPress
 * @subpackage Customize
 * @since 4.0.0
 */

require_once __DIR__ . '/autoload.php';

// Don't load directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class_exists( 'WP_Customize_Panel' );

/** WP_Customize_Nav_Menus_Panel class */
class_exists( 'WP_Customize_Nav_Menus_Panel' );
