<?php
/**
 * Block Bindings API
 *
 * Contains functions for managing block bindings in WordPress.
 *
 * @package WordPress
 * @subpackage Block Bindings
 * @since 6.5.0
 */

require_once __DIR__ . '/autoload.php';

WP_Block_Bindings_Functions::register_legacy_functions();
