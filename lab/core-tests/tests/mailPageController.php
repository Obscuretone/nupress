<?php

class Tests_Nupress_Mail_Page_Controller extends WP_UnitTestCase {
	public function test_dispatch_exposes_the_mailserver_to_the_hook_before_creating_the_controller() {
		$events = array();
		$mailserver_url = null;
		$controller = null;
		$mailserver = static fn () => 'mailbox.example.test';
		$hook = static function () use ( &$events, &$mailserver_url ) {
			$events[] = $mailserver_url;
		};
		add_filter( 'enable_post_by_email_configuration', '__return_true', 100 );
		add_filter( 'pre_option_mailserver_url', $mailserver );
		add_action( 'wp-mail.php', $hook );

		try {
			WP_Mail_Page_Controller::dispatch(
				static function ( $interval ) use ( &$events ) {
					$events[] = array( $interval, class_exists( 'POP3', false ) );
					return static function () use ( &$events ) {
						$events[] = 'invoked';
					};
				},
				$mailserver_url,
				$controller
			);
		} finally {
			remove_filter( 'enable_post_by_email_configuration', '__return_true', 100 );
			remove_filter( 'pre_option_mailserver_url', $mailserver );
			remove_action( 'wp-mail.php', $hook );
		}

		$this->assertIsCallable( $controller );
		$this->assertSame( array( 'mailbox.example.test', array( WP_MAIL_INTERVAL, true ), 'invoked' ), $events );
	}

	public function test_rate_limit_rejects_the_request_before_creating_a_pop3_client() {
		set_transient( 'mailserver_last_checked', true, MINUTE_IN_SECONDS );
		$controller = new WP_Mail_Page_Controller(
			MINUTE_IN_SECONDS,
			static function () {
				throw new LogicException( 'A rate-limited request must not create a mailbox client.' );
			}
		);

		$this->expectException( WPDieException::class );
		$this->expectExceptionMessage( 'Email checks are rate limited' );
		try {
			$controller();
		} finally {
			delete_transient( 'mailserver_last_checked' );
		}
	}
}
