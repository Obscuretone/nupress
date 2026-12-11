<?php
/**
 * WordPress Administration Media API.
 *
 * @package WordPress
 * @subpackage Administration
 */

require_once dirname( __DIR__, 2 ) . '/wp-includes/autoload.php';

WP_Admin_Media_Functions::register_legacy_functions();
