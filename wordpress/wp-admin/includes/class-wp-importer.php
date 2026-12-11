<?php
/**
 * WP_Importer base class
 *
 * @package WordPress
 * @subpackage Importer
 * @since 3.0.0
 */

require_once dirname( __DIR__, 2 ) . '/wp-includes/autoload.php';

class_exists( 'WP_Importer' );

/**
 * Returns value of command line params.
 * Exits when a required param is not set.
 *
 * @param string $param    The parameter name to retrieve.
 * @param bool   $required Optional. Whether the parameter is required. Default false.
 * @return string|true|null The parameter value, or true if the parameter was supplied
 *                          without a value, or null if it was not supplied at all.
 *                          Never returns when `$required` is true and the parameter
 *                          is missing, as the function exits instead.
 * @phpstan-return ( $required is true ? string|true : string|true|null )
 */
function get_cli_args( $param, $required = false ) {
	return WP_Importer::get_cli_args( $param, $required );
}
