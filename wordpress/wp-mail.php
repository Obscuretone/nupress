<?php
/**
 * Gets the email message from the user's mailbox to add as
 * a WordPress post. Mailbox connection information must be
 * configured under Settings > Writing
 *
 * @package WordPress
 */

/** Make sure that the WordPress bootstrap has run before continuing. */
require __DIR__ . '/wp-load.php';

WP_Mail_Page_Controller::dispatch(
	static fn ( $interval ) => new WP_Mail_Page_Controller( $interval, WP_Mail_Factory::create_pop3( ... ) ),
	$mailserver_url,
	$controller
);
