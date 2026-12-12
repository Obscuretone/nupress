<?php
/**
 * Constructs XML-RPC faults and date values.
 *
 * @package WordPress
 */

/** @internal */
final class WP_XMLRPC_Factory {
	public static function create_error( $code, $message ): IXR_Error {
		return new IXR_Error( $code, $message );
	}

	public static function create_date( $date ): IXR_Date {
		return new IXR_Date( $date );
	}
}
