<?php
/**
 * Constructs XML-RPC requests, messages, faults, and date values.
 *
 * @package WordPress
 */

/** @internal */
final class WP_XMLRPC_Factory {
	/** Loads the bundled IXR protocol classes for legacy callers. */
	public static function load_legacy_classes(): void {
		class_exists( IXR_Server::class );
		class_exists( IXR_Base64::class );
		class_exists( IXR_Client::class );
		class_exists( IXR_ClientMulticall::class );
		class_exists( IXR_Date::class );
		class_exists( IXR_Error::class );
		class_exists( IXR_IntrospectionServer::class );
		class_exists( IXR_Message::class );
		class_exists( IXR_Request::class );
		class_exists( IXR_Value::class );
	}

	public static function create_error( $code, $message ): IXR_Error {
		return new IXR_Error( $code, $message );
	}

	public static function create_date( $date ): IXR_Date {
		return new IXR_Date( $date );
	}

	public static function create_request( $method, $args ): IXR_Request {
		return new IXR_Request( $method, $args );
	}

	public static function create_message( $message ): IXR_Message {
		return new IXR_Message( $message );
	}

	public static function create_server( $class ): object {
		return new $class();
	}

	public static function create_http_client( $server, $path = false ): WP_HTTP_IXR_Client {
		return new WP_HTTP_IXR_Client( $server, $path );
	}
}
