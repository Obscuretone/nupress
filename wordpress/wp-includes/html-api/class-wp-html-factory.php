<?php
/**
 * Constructs HTML processors for callers that transform markup.
 *
 * @package WordPress
 */

/** @internal */
final class WP_HTML_Factory {
	public static function create_tag_processor( $html ): WP_HTML_Tag_Processor {
		return new WP_HTML_Tag_Processor( $html );
	}
}
