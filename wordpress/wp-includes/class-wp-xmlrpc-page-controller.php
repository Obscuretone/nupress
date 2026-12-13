<?php
/**
 * Builds the XML-RPC discovery response and selects the protocol server.
 *
 * @package WordPress
 */

class WP_Xmlrpc_Page_Controller {
	public function __construct(
		private Closure $get_option,
		private Closure $create_server
	) {}

	public function discovery(): WP_Page_Response {
		return WP_Page_Response::for_view(
			ABSPATH . 'views/xmlrpc-rsd.php',
			array( 'charset' => ($this->get_option)( 'blog_charset' ) )
		);
	}

	public function create_server( &$server_class ): object {
		/**
		 * Filters the class used for handling XML-RPC requests.
		 *
		 * @since 3.1.0
		 *
		 * @param string $class The name of the XML-RPC server class.
		 */
		$server_class = apply_filters( 'wp_xmlrpc_server_class', 'wp_xmlrpc_server' );

		return ($this->create_server)( $server_class );
	}
}
