<?php
/**
 * Post by Email result details.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo "\n<p><strong>" . __( 'Author:' ) . '</strong> ' . WP_Formatting_Functions::esc_html( $post_author ) . '</p>';
echo "\n<p><strong>" . __( 'Posted title:' ) . '</strong> ' . WP_Formatting_Functions::esc_html( $post_title ) . '</p>';
