<?php
/**
 * Upgrade API: WP_Upgrader class
 *
 * Requires skin classes and WP_Upgrader subclasses for backward compatibility.
 *
 * @package WordPress
 * @subpackage Upgrader
 * @since 2.8.0
 */

require_once dirname( __DIR__, 2 ) . '/wp-includes/autoload.php';

WP_Upgrader_Factory::load_legacy_classes();
