<?php
/**
 * WordPress Theme Installation Administration API
 *
 * @package WordPress
 * @subpackage Administration
 */

WP_Admin_Theme_Install_Functions::register_legacy_functions();
$themes_allowedtags   = WP_Admin_Theme_Install_Functions::allowed_theme_tags();
$theme_field_defaults = WP_Admin_Theme_Install_Functions::default_theme_fields();
