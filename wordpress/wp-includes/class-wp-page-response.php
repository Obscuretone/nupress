<?php
/**
 * Sends HTTP metadata or renders a view in its own scope.
 *
 * @package WordPress
 */

require_once __DIR__ . '/render-page-view.php';

class WP_Page_Response {
	private ?Closure $after_send = null;
	private bool $exit_on_direct_entry = false;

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

	/** Adds output that must follow the response body. */
	public function after_send( Closure $callback ): self {
		$this->after_send = $callback;
		return $this;
	}

	/** Restores the exit used by the original page when it is included directly. */
	public function terminate_after_send(): self {
		$this->exit_on_direct_entry = true;
		return $this;
	}

	/** Returns terminal responses to the dispatcher, or sends them on direct entry. */
	public function finish( string $page_file, bool $exit_after_send = false ): self|int {
		if ( defined( 'WP_PAGE_RESPONSE_TARGET' ) && WP_PAGE_RESPONSE_TARGET === $page_file ) {
			return $this;
		}

		$this->send();
		if ( $exit_after_send || $this->exit_on_direct_entry ) {
			exit;
		}

		return 1;
	}

	public function send(): void {
		foreach ( $this->headers as $header ) {
			header( $header );
		}
		foreach ( $this->cookies as $cookie ) {
			setcookie( ...$cookie );
		}
		if ( null !== $this->view ) {
			_wp_render_page_view( $this->view, $this->variables );
		}

		$this->after_send?->__invoke();
	}
}
