<?php
/**
 * Constructs HTML processors for callers that transform markup.
 *
 * @package WordPress
 */

/** @internal */
final class WP_HTML_Factory {
	public static function create_tag_processor( $html, ?callable $create_span = null, ?callable $create_text_replacement = null ): WP_HTML_Tag_Processor {
		return new WP_HTML_Tag_Processor( $html, $create_span, $create_text_replacement );
	}

	public static function create_span( int $start, int $length ): WP_HTML_Span {
		return new WP_HTML_Span( $start, $length );
	}

	public static function create_text_replacement( int $start, int $length, string $text ): WP_HTML_Text_Replacement {
		return new WP_HTML_Text_Replacement( $start, $length, $text );
	}
}
