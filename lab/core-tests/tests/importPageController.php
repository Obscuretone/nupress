<?php

class Tests_Import_Page_Controller extends WP_UnitTestCase {
	public function test_legacy_slug_redirects_and_installed_importers_take_precedence() {
		$installed = array( 'Zebra', 'An installed importer', '__return_true' );
		$controller = new WP_Admin_Import_Page_Controller( static fn () => array( 'mt' => $installed ) );
		$popular = array(
			'movabletype' => array(
				'importer-id' => 'mt',
				'name'        => 'Movable Type',
				'description' => 'Suggested Movable Type importer',
				'plugin-slug' => 'movabletype-importer',
			),
			'blogger'     => array(
				'importer-id' => 'blogger',
				'name'        => 'Blogger',
				'description' => 'Suggested Blogger importer',
				'plugin-slug' => 'blogger-importer',
			),
		);

		$this->assertSame( 'mt', $controller->redirect_importer( 'movabletype', $popular ) );
		$this->assertNull( $controller->redirect_importer( 'blogger', $popular ) );
		$this->assertNull( $controller->redirect_importer( 'unknown', $popular ) );
		$this->assertSame(
			array(
				'blogger' => array( 'Blogger', 'Suggested Blogger importer', 'install' => 'blogger-importer' ),
				'mt'      => $installed,
			),
			$controller->list_importers( $popular )
		);
	}
}
