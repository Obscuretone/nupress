<?php
/**
 * Post by Email mailbox deletion result.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $deleted ) {
	echo '<p>' . sprintf(
		/* translators: %s: POP3 error. */
		__( 'Oops: %s' ),
		WP_Formatting_Functions::esc_html( $error )
	) . '</p>';
} else {
	echo '<p>' . sprintf(
		/* translators: %s: The message ID. */
		__( 'Mission complete. Message %s deleted.' ),
		'<strong>' . $message_number . '</strong>'
	) . '</p>';
}
