<?php
/**
 * Trackback XML response.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo '<?xml version="1.0" encoding="utf-8"?' . ">\n";
echo "<response>\n";
echo '<error>' . (int) $error . "</error>\n";
if ( $error ) {
	echo '<message>' . WP_Formatting_Functions::esc_xml( $error_message ) . "</message>\n";
}
echo '</response>';
