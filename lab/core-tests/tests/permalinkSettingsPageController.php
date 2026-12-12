<?php

class Tests_Permalink_Settings_Page_Controller extends WP_UnitTestCase {
	public function test_saving_normalizes_the_index_structure_and_preserves_the_blog_prefix_on_bases() {
		$nonce_checked = false;
		$controller = new WP_Admin_Permalink_Settings_Page_Controller(
			static function ( $action ) use ( &$nonce_checked ) {
				self::assertSame( 'update-permalink', $action );
				$nonce_checked = true;
			}
		);
		$rewrite = $this->createMock( WP_Rewrite::class );
		$rewrite->expects( $this->once() )->method( 'set_permalink_structure' )->willReturnCallback(
			static function ( $structure ) use ( &$nonce_checked ) {
				self::assertTrue( $nonce_checked );
				self::assertSame( '/index.php/%postname%/', $structure );
			}
		);
		$rewrite->expects( $this->once() )->method( 'set_category_base' )->with( '/blog/topics' );
		$rewrite->expects( $this->once() )->method( 'set_tag_base' )->with( '/blog/labels' );

		$post = array(
			'permalink_structure' => '/index.php//%postname%/#',
			'selection'           => 'custom',
			'category_base'       => '//topics',
			'tag_base'            => 'labels',
		);
		$index = '/index.php';
		$blog = '/blog';
		$structure = $category = $tag = $random = '';
		$updated = false;

		$controller->save( $post, $rewrite, $index, $blog, $structure, $category, $tag, $random, $updated );

		$this->assertTrue( $updated );
		$this->assertSame( '/index.php/%postname%/', $structure );
		$this->assertSame( '/blog/topics', $category );
		$this->assertSame( '/blog/labels', $tag );
	}
}
