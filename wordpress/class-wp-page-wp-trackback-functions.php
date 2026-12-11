<?php
/**
 * Implements functions declared in wp-trackback.php.
 *
 * @package WordPress
 */

class WP_Page_Wp_Trackback_Functions {
	/** @see trackback_response() */
	public static function trackback_response( $error = 0, $error_message = '' ) {
		header( 'Content-Type: text/xml; charset=' . WP_Option_Functions::get_option( 'blog_charset' ) );

		if ( $error ) {
			echo '<?xml version="1.0" encoding="utf-8"?' . ">\n";
			echo "<response>\n";
			echo "<error>1</error>\n";
			echo '<message>' . WP_Formatting_Functions::esc_xml( $error_message ) . "</message>\n";
			echo '</response>';
			die();
		} else {
			echo '<?xml version="1.0" encoding="utf-8"?' . ">\n";
			echo "<response>\n";
			echo "<error>0</error>\n";
			echo '</response>';
		}
	}
}
