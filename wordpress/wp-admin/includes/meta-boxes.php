<?php
/**
 * WordPress Administration Meta Boxes API.
 *
 * @package WordPress
 * @subpackage Administration
 */

//
// Post-related Meta Boxes.
//

require_once dirname( __DIR__, 2 ) . '/wp-includes/autoload.php';

WP_Admin_Meta_Boxes_Functions::register_legacy_functions();
