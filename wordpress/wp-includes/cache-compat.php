<?php
/**
 * Object Cache API functions missing from 3rd party object caches.
 *
 * @link https://developer.wordpress.org/reference/classes/wp_object_cache/
 *
 * @package WordPress
 * @subpackage Cache
 */

require_once __DIR__ . '/autoload.php';

WP_Cache_Compat_Functions::register_legacy_functions();
