<?php
/**
 * Constructs the interactivity runtime, processors, and HTML values.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Interactivity_Factory {
	public static function create(): WP_Interactivity_API {
		return new WP_Interactivity_API();
	}

	public static function create_dangerous_html( $html ): WP_Interactivity_Dangerous_HTML {
		return new WP_Interactivity_Dangerous_HTML( $html );
	}

	public static function create_directives_processor( $html ): WP_Interactivity_API_Directives_Processor {
		return new WP_Interactivity_API_Directives_Processor( $html );
	}

	public static function create_html_iterator( $html ): ArrayIterator {
		return new ArrayIterator( $html );
	}
}
