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

	public static function create_transient_cache( $location, $filename, $extension ): WP_Feed_Cache_Transient {
		return new WP_Feed_Cache_Transient( $location, $filename, $extension );
	}
}
