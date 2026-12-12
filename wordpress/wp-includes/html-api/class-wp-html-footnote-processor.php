<?php
/**
 * Identifies footnote token spans for generated excerpts.
 *
 * @package WordPress
 */

/** @internal */
final class WP_HTML_Footnote_Processor extends WP_HTML_Tag_Processor {
	public function is_whitespace_text_node(): bool {
		if ( self::STATE_TEXT_NODE !== $this->parser_state ) {
			return false;
		}

		$this->subdivide_text_appropriately();
		return self::TEXT_IS_WHITESPACE === $this->text_node_classification;
	}

	public function get_span(): WP_HTML_Span {
		$this->set_bookmark( 'here' );

		return $this->bookmarks['here'];
	}
}
