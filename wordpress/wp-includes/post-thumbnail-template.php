<?php
/**
 * WordPress Post Thumbnail Template Functions.
 *
 * Support for post thumbnails.
 * Theme's functions.php must call add_theme_support( 'post-thumbnails' ) to use these.
 *
 * @package WordPress
 * @subpackage Template
 */

require_once __DIR__ . '/autoload.php';

WP_Post_Thumbnail_Template_Functions::register_legacy_functions();
