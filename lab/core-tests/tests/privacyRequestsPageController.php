<?php

class Tests_Privacy_Requests_Page_Controller extends WP_UnitTestCase {
	public function test_export_request_checks_nonce_and_records_confirmed_status() {
		global $wp_settings_errors;

		$original_errors = $wp_settings_errors;
		$checked = null;
		$controller = new WP_Admin_Privacy_Requests_Page_Controller( static function ( $action ) use ( &$checked ) {
			$checked = $action;
		} );
		$post = array(
			'action'                                => 'add_export_personal_data_request',
			'type_of_action'                        => 'export_personal_data',
			'username_or_email_for_privacy_request' => 'privacy-controller@example.test',
		);

		try {
			$controller->handle( $post );

			$this->assertSame( 'personal-data-request', $checked );
			$requests = get_posts( array(
				'post_type'   => 'user_request',
				'post_status' => 'request-confirmed',
				'name'        => 'export_personal_data',
			) );
			$this->assertCount( 1, $requests );
			$this->assertSame( 'privacy-controller@example.test', $requests[0]->post_title );
		} finally {
			$wp_settings_errors = $original_errors;
		}
	}
}
