<?php

/**
 * Check NuPress presentation alongside upstream compatibility values.
 */
class Tests_NuPress_Branding extends WP_UnitTestCase {
	public function test_html_generator_identifies_the_running_product() {
		$generator = get_echo( 'the_generator', array( 'html' ) );
		$this->assertStringContainsString( 'content="NuPress (WordPress base) ', $generator );
		$this->assertStringContainsString( 'content="WordPress ', get_the_generator( 'html' ) );
	}

	public function test_admin_icons_keep_the_upstream_identifier_available() {
		$this->assertStringContainsString( '<svg', wp_get_icon( 'core-admin/nupress' ) );
		$this->assertStringContainsString( '<svg', wp_get_icon( 'core-admin/wordpress' ) );
	}

	public function test_core_update_notice_identifies_the_upstream_release() {
		$previous_user = get_current_user_id();
		$user_id       = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $user_id );
		}
		wp_set_current_user( $user_id );

		$offer = (object) array(
			'response' => 'upgrade',
			'current'  => '99.0',
			'locale'   => 'en_US',
		);
		$updates = static function () use ( $offer ) {
			return (object) array( 'updates' => array( $offer ) );
		};
		add_filter( 'pre_site_transient_update_core', $updates );
		try {
			$pagenow = 'index.php';
			$notice  = get_echo(
				static function () use ( $pagenow ) {
					WP_Admin_Update_Functions::update_nag( $pagenow );
				}
			);
			$this->assertStringContainsString( 'WordPress 99.0</a> is available upstream.', $notice );
		} finally {
			remove_filter( 'pre_site_transient_update_core', $updates );
			wp_set_current_user( $previous_user );
			if ( is_multisite() ) {
				revoke_super_admin( $user_id );
			}
		}
	}

	public function test_default_mail_sender_name_is_nupress() {
		reset_phpmailer_instance();
		$mailer = tests_retrieve_phpmailer_instance();

		$this->assertTrue( wp_mail( 'recipient@example.test', 'Branding fixture', 'This mail is captured.' ) );
		$this->assertStringContainsString( 'From: NuPress <wordpress@', $mailer->get_sent()->header );
	}
}
