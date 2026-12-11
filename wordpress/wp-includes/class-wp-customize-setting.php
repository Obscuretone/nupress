<?php
/**
 * WordPress Customize Setting classes
 *
 * @package WordPress
 * @subpackage Customize
 * @since 3.4.0
 */

require_once __DIR__ . '/autoload.php';

// Don't load directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class_exists( 'WP_Customize_Setting' );

/**
 * WP_Customize_Filter_Setting class.
 */
class_exists( 'WP_Customize_Filter_Setting' );

/**
 * WP_Customize_Header_Image_Setting class.
 */
class_exists( 'WP_Customize_Header_Image_Setting' );

/**
 * WP_Customize_Background_Image_Setting class.
 */
class_exists( 'WP_Customize_Background_Image_Setting' );

/**
 * WP_Customize_Nav_Menu_Item_Setting class.
 */
class_exists( 'WP_Customize_Nav_Menu_Item_Setting' );

/**
 * WP_Customize_Nav_Menu_Setting class.
 */
class_exists( 'WP_Customize_Nav_Menu_Setting' );
