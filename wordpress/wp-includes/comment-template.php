<?php
/**
 * Comment template functions
 *
 * These functions are meant to live inside of the WordPress loop.
 *
 * @package WordPress
 * @subpackage Template
 */

require_once __DIR__ . '/autoload.php';

WP_Comment_Template_Functions::register_legacy_functions();
