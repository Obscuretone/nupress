<?php
/**
 * Main WordPress Formatting API.
 *
 * Handles many functions for formatting output.
 *
 * @package WordPress
 */

require_once __DIR__ . '/autoload.php';

WP_Formatting_Functions::register_legacy_functions();
