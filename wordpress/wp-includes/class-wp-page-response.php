<?php
/**
 * Sends HTTP metadata or renders a view in its own scope.
 *
 * @package WordPress
 */

/** @internal Renders a WordPress response view with its named variables. */
function _wp_render_page_view( string $_view, array $_variables ): void {
	extract( $_variables, EXTR_SKIP | EXTR_REFS );
	require $_view;
}

class WP_Page_Response {
	private function __construct(
		private ?string $view,
		private array $variables = array(),
		private array $headers = array(),
		private array $cookies = array()
	) {}

	public static function for_view( string $view, array $variables ): self {
		return new self( $view, $variables );
	}

	/**
	 * Creates a response that emits headers and cookies before a page body.
	 *
	 * @param string[] $headers HTTP header lines.
	 * @param array[]  $cookies Argument lists for setcookie().
	 */
	public static function for_headers( array $headers = array(), array $cookies = array() ): self {
		return new self( null, array(), $headers, $cookies );
	}

	public function send(): void {
		foreach ( $this->headers as $header ) {
			header( $header );
		}
		foreach ( $this->cookies as $cookie ) {
			setcookie( ...$cookie );
		}
		if ( null === $this->view ) {
			return;
		}

		_wp_render_page_view( $this->view, $this->variables );
	}
}
