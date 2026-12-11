<?php
/**
 * These functions are needed to load Multisite.
 *
 * @since 3.0.0
 *
 * @package WordPress
 * @subpackage Multisite
 */

require_once __DIR__ . '/autoload.php';

WP_MS_Load_Functions::register_legacy_functions();
