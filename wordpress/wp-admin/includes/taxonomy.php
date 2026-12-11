<?php
/**
 * WordPress Taxonomy Administration API.
 *
 * @package WordPress
 * @subpackage Administration
 */

//
// Category.
//

require_once dirname( __DIR__, 2 ) . '/wp-includes/autoload.php';

WP_Admin_Taxonomy_Functions::register_legacy_functions();
