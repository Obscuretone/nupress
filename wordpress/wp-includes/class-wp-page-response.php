<?php
/**
 * Sends a page response by rendering a view in its own scope.
 *
 * @package WordPress
 */

class WP_Page_Response {
	private function __construct( private string $view, private array $variables ) {}

	public static function for_view( string $view, array $variables ): self {
		return new self( $view, $variables );
	}

	public function send(): void {
		extract( $this->variables, EXTR_SKIP | EXTR_REFS );
		require $this->view;
	}
}
