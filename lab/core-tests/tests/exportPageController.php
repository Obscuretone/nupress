<?php

class Tests_Export_Page_Controller extends WP_UnitTestCase {
	public function test_download_passes_filtered_post_selection_to_exporter() {
		$exported = null;
		$controller = new WP_Admin_Export_Page_Controller(
			static function ( $args ) use ( &$exported ) {
				$exported = $args;
			}
		);

		$this->assertFalse( $controller->download( array() ) );
		$this->assertNull( $exported );

		add_filter( 'export_args', static function ( $args ) {
			$args['status'] = 'draft';
			return $args;
		} );

		$this->assertTrue( $controller->download( array(
			'download' => 'true',
			'content' => 'posts',
			'cat' => '3',
			'post_author' => '7',
			'post_start_date' => '2026-10',
			'post_end_date' => '',
			'post_status' => 'publish',
		) ) );
		$this->assertSame( array(
			'content' => 'post',
			'category' => 3,
			'author' => 7,
			'start_date' => '2026-10',
			'end_date' => '',
			'status' => 'draft',
		), $exported );
	}
}
