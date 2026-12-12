<?php
/**
 * Constructs the feed parser and sanitizer.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Feed_Factory {
	public static function create_feed(): SimplePie\SimplePie {
		return new SimplePie\SimplePie();
	}

	public static function create_sanitizer(): WP_SimplePie_Sanitize_KSES {
		return new WP_SimplePie_Sanitize_KSES();
	}
}
