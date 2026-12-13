<?php

final class WP_Lab_Service_Container {
	private array $instances = array();

	/** @param array<string, Closure> $factories */
	public function __construct( private array $factories ) {}

	public function get( string $id ): object {
		if ( ! isset( $this->factories[ $id ] ) ) {
			throw new InvalidArgumentException( "Unknown service: $id" );
		}
		return $this->instances[ $id ] ??= ( $this->factories[ $id ] )();
	}
}

final class WP_Lab_Retired_Asset_Controller {
	public function __construct(
		private Closure $create_response,
		private string $view,
		private string $message
	) {}

	public function __invoke(): WP_Page_Response {
		return ( $this->create_response )( $this->view, array( 'message' => $this->message ) );
	}
}

final class WP_Lab_Opml_Controller {
	public function __construct( private WP_Links_Opml_Page_Controller $opml, private Closure $create_headers ) {}

	public function __invoke(): WP_Page_Response {
		( $this->create_headers )()->send();
		return ( $this->opml )();
	}
}

require_once '/lab/public-page-router.php';
require_once '/var/www/html/wp-includes/class-wp-page-response.php';

return new WP_Lab_Service_Container(
	array(
		'router' => static fn () => new WP_Lab_Page_Router(),
		'post-by-email' => static fn () => static function (): void {
			global $mailserver_url, $controller;

			WP_Mail_Page_Controller::dispatch(
				static fn ( $interval ) => new WP_Mail_Page_Controller( $interval, WP_Mail_Factory::create_pop3( ... ) ),
				$mailserver_url,
				$controller
			);
		},
		'links-opml' => static fn () => new WP_Lab_Opml_Controller(
			new WP_Links_Opml_Page_Controller( $_GET, WP_Category_Functions::get_categories( ... ), get_bookmarks( ... ) ),
			static fn () => WP_Page_Response::for_headers( array( 'Content-Type: text/xml; charset=' . get_option( 'blog_charset' ) ) )
		),
		'retired-scripts' => static fn () => new WP_Lab_Retired_Asset_Controller(
			WP_Page_Response::for_view( ... ),
			'/var/www/html/views/wp-admin/asset-concatenation-gone.php',
			'Scripts are no longer concatenated.'
		),
		'retired-styles' => static fn () => new WP_Lab_Retired_Asset_Controller(
			WP_Page_Response::for_view( ... ),
			'/var/www/html/views/wp-admin/asset-concatenation-gone.php',
			'Styles are no longer concatenated.'
		),
	)
);
