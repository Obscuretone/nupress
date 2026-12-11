<?php
/**
 * WordPress Post Template Functions.
 *
 * Gets content for the current post in the loop.
 *
 * @package WordPress
 * @subpackage Template
 */

require_once __DIR__ . '/autoload.php';

WP_Post_Template_Functions::register_legacy_functions();
