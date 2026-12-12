<?php
/**
 * Constructs speculative-loading rules and URL prefixers.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Speculation_Factory {
	public static function create_prefixer(): WP_URL_Pattern_Prefixer {
		return new WP_URL_Pattern_Prefixer();
	}

	public static function create_rules(): WP_Speculation_Rules {
		return new WP_Speculation_Rules();
	}
}
