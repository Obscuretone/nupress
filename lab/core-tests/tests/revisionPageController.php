<?php

class Tests_Nupress_Revision_Page_Controller extends WP_UnitTestCase {
	public function test_missing_revision_redirects_to_the_post_list() {
		$controller = new WP_Admin_Revision_Page_Controller(
			32,
			'view',
			static fn () => null,
			static function () {
				throw new LogicException( 'A missing revision has no parent to look up.' );
			},
			static fn () => true
		);

		$post     = null;
		$revision = null;
		$this->assertSame( 'edit.php', $controller( $post, $revision ) );
	}

	public function test_restore_requires_permission_before_looking_up_the_parent() {
		$selected   = (object) array( 'ID' => 32, 'post_parent' => 7 );
		$checks     = array();
		$controller = new WP_Admin_Revision_Page_Controller(
			32,
			'restore',
			static fn () => $selected,
			static function () {
				throw new LogicException( 'A denied restore must not look up the parent.' );
			},
			static function ( $capability, $id ) use ( &$checks ) {
				$checks[] = array( $capability, $id );
				return false;
			}
		);

		$post     = null;
		$revision = null;
		$this->assertSame( 'edit.php', $controller( $post, $revision ) );
		$this->assertSame( array( array( 'edit_post', 7 ) ), $checks );
		$this->assertSame( $selected, $revision );
	}
}
