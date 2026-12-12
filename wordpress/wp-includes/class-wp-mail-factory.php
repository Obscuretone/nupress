<?php
/**
 * Constructs WordPress mail transport and mailbox clients.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Mail_Factory {
	public static function create_phpmailer(): WP_PHPMailer {
		return new WP_PHPMailer( true );
	}

	public static function create_pop3(): POP3 {
		return new POP3();
	}
}
