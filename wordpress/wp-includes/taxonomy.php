<?php
/**
 * Core Taxonomy API
 *
 * @package WordPress
 * @subpackage Taxonomy
 */

//
// Taxonomy registration.
//

require_once __DIR__ . '/autoload.php';

WP_Taxonomy_Functions::register_legacy_functions();
