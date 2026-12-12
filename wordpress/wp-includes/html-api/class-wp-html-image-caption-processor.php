<?php
/**
 * Finds empty image block captions.
 *
 * @package WordPress
 */

/** @internal */
final class WP_HTML_Image_Caption_Processor extends WP_HTML_Tag_Processor {
	/**
	 * Return input span for an empty FIGCAPTION element.
	 *
	 * Returns span of input for an empty FIGCAPTION, if currently matched on a
	 * FIGCAPTION opening tag and if the element is properly closed and empty.
	 *
	 * @since 6.9.0
	 *
	 * @return WP_HTML_Span|false Span of input if the element is empty; otherwise false.
	 */
	public function get_empty_caption_span() {
		$this->set_bookmark( 'here' );
		$opener = $this->bookmarks['here'];

		// Allow comments within the definition of “empty.”
		while ( $this->next_token() && '#comment' === $this->get_token_name() ) {
			continue;
		}

		if ( 'FIGCAPTION' !== $this->get_tag() || ! $this->is_tag_closer() ) {
			return false;
		}

		$this->set_bookmark( 'here' );
		$closer = $this->bookmarks['here'];

		return ( $this->wp_create_span )( $opener->start, $closer->start + $closer->length - $opener->start );
	}
}
