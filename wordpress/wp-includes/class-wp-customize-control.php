<?php
/**
 * WordPress Customize Control classes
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

class_exists( 'WP_Customize_Control' );

/**
 * WP_Customize_Color_Control class.
 */
class_exists( 'WP_Customize_Color_Control' );

/**
 * WP_Customize_Media_Control class.
 */
class_exists( 'WP_Customize_Media_Control' );

/**
 * WP_Customize_Upload_Control class.
 */
class_exists( 'WP_Customize_Upload_Control' );

/**
 * WP_Customize_Image_Control class.
 */
class_exists( 'WP_Customize_Image_Control' );

/**
 * WP_Customize_Background_Image_Control class.
 */
class_exists( 'WP_Customize_Background_Image_Control' );

/**
 * WP_Customize_Background_Position_Control class.
 */
class_exists( 'WP_Customize_Background_Position_Control' );

/**
 * WP_Customize_Cropped_Image_Control class.
 */
class_exists( 'WP_Customize_Cropped_Image_Control' );

/**
 * WP_Customize_Site_Icon_Control class.
 */
class_exists( 'WP_Customize_Site_Icon_Control' );

/**
 * WP_Customize_Header_Image_Control class.
 */
class_exists( 'WP_Customize_Header_Image_Control' );

/**
 * WP_Customize_Theme_Control class.
 */
class_exists( 'WP_Customize_Theme_Control' );

/**
 * WP_Widget_Area_Customize_Control class.
 */
class_exists( 'WP_Widget_Area_Customize_Control' );

/**
 * WP_Widget_Form_Customize_Control class.
 */
class_exists( 'WP_Widget_Form_Customize_Control' );

/**
 * WP_Customize_Nav_Menu_Control class.
 */
class_exists( 'WP_Customize_Nav_Menu_Control' );

/**
 * WP_Customize_Nav_Menu_Item_Control class.
 */
class_exists( 'WP_Customize_Nav_Menu_Item_Control' );

/**
 * WP_Customize_Nav_Menu_Location_Control class.
 */
class_exists( 'WP_Customize_Nav_Menu_Location_Control' );

/**
 * WP_Customize_Nav_Menu_Name_Control class.
 *
 * As this file is deprecated, it will trigger a deprecation notice if instantiated. In a subsequent
 * release, the require_once here will be removed and _deprecated_file() will be called if file is
 * required at all.
 *
 * @deprecated 4.9.0 This file is no longer used due to new menu creation UX.
 */
class_exists( 'WP_Customize_Nav_Menu_Name_Control' );

/**
 * WP_Customize_Nav_Menu_Locations_Control class.
 */
class_exists( 'WP_Customize_Nav_Menu_Locations_Control' );

/**
 * WP_Customize_Nav_Menu_Auto_Add_Control class.
 */
class_exists( 'WP_Customize_Nav_Menu_Auto_Add_Control' );

/**
 * WP_Customize_Date_Time_Control class.
 */
class_exists( 'WP_Customize_Date_Time_Control' );

/**
 * WP_Sidebar_Block_Editor_Control class.
 */
class_exists( 'WP_Sidebar_Block_Editor_Control' );
