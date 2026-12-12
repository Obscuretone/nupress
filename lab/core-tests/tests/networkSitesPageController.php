<?php

class Tests_Nupress_Network_Sites_Page_Controller extends WP_UnitTestCase {
	public function test_archiving_and_unarchiving_update_the_selected_site() {
		$calls      = array();
		$controller = new WP_Admin_Network_Sites_Page_Controller(
			static function ( $id, $field, $value ) use ( &$calls ) {
				$calls[] = array( $id, $field, $value );
			},
			static fn () => null,
			static fn () => null
		);

		$controller->update_site( 42, 'archiveblog' );
		$controller->update_site( 42, 'unarchiveblog' );

		$this->assertSame( array( array( 42, 'archived', '1' ), array( 42, 'archived', '0' ) ), $calls );
	}

	/** @group ms-required */
	public function test_bulk_delete_checks_nonce_and_preserves_the_main_site() {
		$calls      = array();
		$controller = new WP_Admin_Network_Sites_Page_Controller(
			static fn () => null,
			static function ( $action ) use ( &$calls ) {
				$calls[] = $action;
			},
			static function () {
				throw new LogicException( 'The main site must never be deleted.' );
			}
		);
		$post = array( 'site_ids' => array( get_main_site_id() ) );

		$this->assertSame( '', $controller->delete_sites( $post ) );
		$this->assertSame( array( 'ms-delete-sites' ), $calls );
	}

	/** @group ms-required */
	public function test_bulk_spam_updates_each_site_and_deletion_only_requests_confirmation() {
		$calls      = array();
		$controller = new WP_Admin_Network_Sites_Page_Controller(
			static function ( $id, $field, $value ) use ( &$calls ) {
				$calls[] = array( $id, $field, $value );
			},
			static fn () => null,
			static function () {
				throw new LogicException( 'Selecting sites must not delete them.' );
			}
		);
		$post = array( 'action' => 'spam', 'allblogs' => array( '42', '43' ) );

		$this->assertSame( array( 'updated_action' => 'all_spam' ), $controller->bulk_action( 0, $post ) );
		$this->assertSame( array( array( 42, 'spam', '1' ), array( 43, 'spam', '1' ) ), $calls );

		$post['action'] = 'delete';
		$this->assertSame( array( 'confirm' => true ), $controller->bulk_action( 0, $post ) );
	}

	public function test_confirmation_rejects_unsupported_actions_before_checking_a_nonce() {
		$controller = new WP_Admin_Network_Sites_Page_Controller(
			static fn () => null,
			static function () {
				throw new LogicException( 'An unsupported action has no nonce.' );
			},
			static fn () => null
		);

		$this->expectException( WPDieException::class );
		$this->expectExceptionMessage( 'The requested action is not valid.' );
		$controller->confirmation( 42, 'unsupported', $controller->confirmation_messages() );
	}
}
