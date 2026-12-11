<?php
/**
 * Widget API: Default core widgets
 *
 * @package WordPress
 * @subpackage Widgets
 * @since 2.8.0
 */

// Don't load directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** WP_Widget_Pages class */
class_exists( 'WP_Widget_Pages' );

/** WP_Widget_Links class */
class_exists( 'WP_Widget_Links' );

/** WP_Widget_Search class */
class_exists( 'WP_Widget_Search' );

/** WP_Widget_Archives class */
class_exists( 'WP_Widget_Archives' );

/** WP_Widget_Media class */
class_exists( 'WP_Widget_Media' );

/** WP_Widget_Media_Audio class */
class_exists( 'WP_Widget_Media_Audio' );

/** WP_Widget_Media_Image class */
class_exists( 'WP_Widget_Media_Image' );

/** WP_Widget_Media_Video class */
class_exists( 'WP_Widget_Media_Video' );

/** WP_Widget_Media_Gallery class */
class_exists( 'WP_Widget_Media_Gallery' );

/** WP_Widget_Meta class */
class_exists( 'WP_Widget_Meta' );

/** WP_Widget_Calendar class */
class_exists( 'WP_Widget_Calendar' );

/** WP_Widget_Text class */
class_exists( 'WP_Widget_Text' );

/** WP_Widget_Categories class */
class_exists( 'WP_Widget_Categories' );

/** WP_Widget_Recent_Posts class */
class_exists( 'WP_Widget_Recent_Posts' );

/** WP_Widget_Recent_Comments class */
class_exists( 'WP_Widget_Recent_Comments' );

/** WP_Widget_RSS class */
class_exists( 'WP_Widget_RSS' );

/** WP_Widget_Tag_Cloud class */
class_exists( 'WP_Widget_Tag_Cloud' );

/** WP_Nav_Menu_Widget class */
class_exists( 'WP_Nav_Menu_Widget' );

/** WP_Widget_Custom_HTML class */
class_exists( 'WP_Widget_Custom_HTML' );

/** WP_Widget_Block class */
class_exists( 'WP_Widget_Block' );
