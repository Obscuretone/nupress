<?php
/**
 * Implements functions declared in link-parse-opml.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Link_Parse_Opml_Functions {
	/** @see startElement() */
	public static function startElement( $parser, $tag_name, $attrs ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid
		global $names, $urls, $targets, $descriptions, $feeds;

		if ( 'OUTLINE' === $tag_name ) {
			$name = '';
			if ( isset( $attrs['TEXT'] ) ) {
				$name = $attrs['TEXT'];
			}
			if ( isset( $attrs['TITLE'] ) ) {
				$name = $attrs['TITLE'];
			}
			$url = '';
			if ( isset( $attrs['URL'] ) ) {
				$url = $attrs['URL'];
			}
			if ( isset( $attrs['HTMLURL'] ) ) {
				$url = $attrs['HTMLURL'];
			}

			// Save the data away.
			$names[]        = $name;
			$urls[]         = $url;
			$targets[]      = $attrs['TARGET'] ?? '';
			$feeds[]        = $attrs['XMLURL'] ?? '';
			$descriptions[] = $attrs['DESCRIPTION'] ?? '';
		} // End if outline.
	}

	/** @see endElement() */
	public static function endElement( $parser, $tag_name ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid
		// Nothing to do.
	}
}
