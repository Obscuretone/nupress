<?php
/**
 * Plugin update progress frame.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo '<div class="wrap">';
echo '<h1>' . WP_Formatting_Functions::esc_html( $title ) . '</h1>';
echo "<iframe src='$url' style='width: 100%; height:100%; min-height:850px;'></iframe>";
echo '</div>';
