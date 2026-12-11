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

/** WP_Upgrader_Skin class */
class_exists( 'WP_Upgrader_Skin' );

/** Plugin_Upgrader_Skin class */
class_exists( 'Plugin_Upgrader_Skin' );

/** Theme_Upgrader_Skin class */
class_exists( 'Theme_Upgrader_Skin' );

/** Bulk_Upgrader_Skin class */
class_exists( 'Bulk_Upgrader_Skin' );

/** Bulk_Plugin_Upgrader_Skin class */
class_exists( 'Bulk_Plugin_Upgrader_Skin' );

/** Bulk_Theme_Upgrader_Skin class */
class_exists( 'Bulk_Theme_Upgrader_Skin' );

/** Plugin_Installer_Skin class */
class_exists( 'Plugin_Installer_Skin' );

/** Theme_Installer_Skin class */
class_exists( 'Theme_Installer_Skin' );

/** Language_Pack_Upgrader_Skin class */
class_exists( 'Language_Pack_Upgrader_Skin' );

/** Automatic_Upgrader_Skin class */
class_exists( 'Automatic_Upgrader_Skin' );

/** WP_Ajax_Upgrader_Skin class */
class_exists( 'WP_Ajax_Upgrader_Skin' );

class_exists( 'WP_Upgrader' );

/** Plugin_Upgrader class */
class_exists( 'Plugin_Upgrader' );

/** Theme_Upgrader class */
class_exists( 'Theme_Upgrader' );

/** Language_Pack_Upgrader class */
class_exists( 'Language_Pack_Upgrader' );

/** Core_Upgrader class */
class_exists( 'Core_Upgrader' );

/** File_Upload_Upgrader class */
class_exists( 'File_Upload_Upgrader' );

/** WP_Automatic_Updater class */
class_exists( 'WP_Automatic_Updater' );
