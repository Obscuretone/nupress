<?php
/**
 * Queues edits immediately before, after, or across the current HTML token.
 *
 * @package WordPress
 */

/** @internal */
final class WP_HTML_Token_Editor extends WP_HTML_Tag_Processor {
	/**
	 * Gets the span for the current token.
	 *
	 * @return WP_HTML_Span Current token span.
	 */
	private function get_span(): WP_HTML_Span {
		// Note: This call will never fail according to the usage of this class, given it is always called after ::next_tag() is true.
		$this->set_bookmark( 'here' );
		return $this->bookmarks['here'];
	}

	/**
	 * Inserts text before the current token.
	 *
	 * @param string $text Text to insert.
	 */
	public function insert_before( string $text ): void {
		$this->lexical_updates[] = ( $this->wp_create_text_replacement )( $this->get_span()->start, 0, $text );
	}

	/**
	 * Inserts text after the current token.
	 *
	 * @param string $text Text to insert.
	 */
	public function insert_after( string $text ): void {
		$span = $this->get_span();

		$this->lexical_updates[] = ( $this->wp_create_text_replacement )( $span->start + $span->length, 0, $text );
	}

	/**
	 * Removes the current token.
	 */
	public function remove(): void {
		$span = $this->get_span();

		$this->lexical_updates[] = ( $this->wp_create_text_replacement )( $span->start, $span->length, '' );
	}

	/**
	 * Replaces the current token.
	 *
	 * @param string $text Text to replace with.
	 */
	public function replace( string $text ): void {
		$span = $this->get_span();

		$this->lexical_updates[] = ( $this->wp_create_text_replacement )( $span->start, $span->length, $text );
	}
}
