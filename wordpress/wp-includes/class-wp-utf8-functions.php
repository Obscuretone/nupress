<?php
/**
 * Implements functions declared in utf8.php.
 *
 * @package WordPress
 */

class WP_Utf8_Functions {
	/** @see wp_has_noncharacters() */
	public static function wp_has_noncharacters( string $text ): bool {
		/*
		 * Match the UTF-8 byte sequences directly so malformed UTF-8 elsewhere
		 * in the subject does not cause PCRE's Unicode mode to reject the string.
		 */
		return 1 === preg_match(
			'~
			# U+FDD0-U+FDEF, U+FFFE-U+FFFF
			\xEF(?:\xB7[\x90-\xAF]|\xBF[\xBE\xBF])
			|
			# U+nFFFE/U+nFFFF
			(?:\xF0[\x9F\xAF\xBF]|[\xF1-\xF3][\x8F\x9F\xAF\xBF]|\xF4\x8F)\xBF[\xBE\xBF]
		~x',
			$text
		);
	}
}
