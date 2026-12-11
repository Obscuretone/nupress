<?php
/**
 * Interactivity API: Functions and hooks
 *
 * @package WordPress
 * @subpackage Interactivity API
 * @since 6.5.0
 */

require_once dirname( __DIR__, 2 ) . '/wp-includes/autoload.php';

WP_Interactivity_Api_Interactivity_Api_Functions::register_legacy_functions();
