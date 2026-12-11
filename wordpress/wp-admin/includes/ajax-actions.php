<?php
/**
 * Administration API: Core Ajax handlers
 *
 * @package WordPress
 * @subpackage Administration
 * @since 2.1.0
 */

//
// No-privilege Ajax handlers.
//

require_once dirname( __DIR__, 2 ) . '/wp-includes/autoload.php';

WP_Admin_Ajax_Actions_Functions::register_legacy_functions();
