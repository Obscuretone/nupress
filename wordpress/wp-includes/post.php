<?php
/**
 * Core Post API
 *
 * @package WordPress
 * @subpackage Post
 */

//
// Post Type registration.
//

require_once __DIR__ . '/autoload.php';

WP_Post_Functions::register_legacy_functions();
