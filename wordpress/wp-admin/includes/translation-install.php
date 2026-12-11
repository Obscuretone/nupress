<?php
/**
 * WordPress Translation Installation Administration API
 *
 * @package WordPress
 * @subpackage Administration
 */

require_once dirname( __DIR__, 2 ) . '/wp-includes/autoload.php';

WP_Admin_Translation_Install_Functions::register_legacy_functions();
