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
	$args = $_SERVER['argv'];
	if ( ! is_array( $args ) ) {
		$args = array();
	}

	$out = array();

	$last_arg = null;
	$return   = null;

	$il = count( $args );

	for ( $i = 1, $il; $i < $il; $i++ ) {
		if ( (bool) preg_match( '/^--(.+)/', $args[ $i ], $match ) ) {
			$parts = explode( '=', $match[1] );
			$key   = preg_replace( '/[^a-z0-9]+/', '', $parts[0] );

			$out[ $key ] = $parts[1] ?? true;

			$last_arg = $key;
		} elseif ( (bool) preg_match( '/^-([a-zA-Z0-9]+)/', $args[ $i ], $match ) ) {
			for ( $j = 0, $jl = strlen( $match[1] ); $j < $jl; $j++ ) {
				$key         = $match[1][ $j ];
				$out[ $key ] = true;
			}

			$last_arg = $key;
		} elseif ( null !== $last_arg ) {
			$out[ $last_arg ] = $args[ $i ];
		}
	}

	// Check array for specified param.
	if ( isset( $out[ $param ] ) ) {
		// Set return value.
		$return = $out[ $param ];
	}

	// Check for missing required param.
	if ( ! isset( $out[ $param ] ) && $required ) {
		// Display message and exit.
		echo "\"$param\" parameter is required but was not specified\n";
		exit;
	}

	return $return;
}
