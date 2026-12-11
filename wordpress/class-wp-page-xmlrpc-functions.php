<?php
/**
 * Implements functions declared in xmlrpc.php.
 *
 * @package WordPress
 */

class WP_Page_Xmlrpc_Functions {
	/** @see logIO() */
	public static function logIO( $io, $msg ) {
		WP_Functions_Functions::_deprecated_function( 'logIO', '3.4.0', 'error_log()' );
		if ( ! empty( $GLOBALS['xmlrpc_logging'] ) ) {
			error_log( $io . ' - ' . $msg );
		}
	}
}
