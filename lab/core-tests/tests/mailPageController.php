<?php

class Tests_Nupress_Mail_Page_Controller extends WP_UnitTestCase {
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
