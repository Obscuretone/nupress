<?php

class Tests_Customizer_Page_Controller extends WP_UnitTestCase {
	public function test_navigation_sanitizes_the_preview_return_and_autofocus() {
		$manager = new class() {
			public $preview_url;
			public $return_url;
			public $autofocus;

			public function set_preview_url( $url ) {
				$this->preview_url = $url;
			}

			public function set_return_url( $url ) {
				$this->return_url = $url;
			}

			public function set_autofocus( $autofocus ) {
				$this->autofocus = $autofocus;
			}
		};
		$request = array(
			'url'       => '/fixture-preview?view=1',
			'return'    => 'javascript:invalid',
			'autofocus' => array( 'section' => '<b>fixture-section</b>' ),
		);

		( new WP_Admin_Customizer_Page_Controller() )->configure_navigation( $manager, $request );

		$this->assertSame( '/fixture-preview?view=1', $manager->preview_url );
		$this->assertNull( $manager->return_url );
		$this->assertSame( array( 'section' => 'fixture-section' ), $manager->autofocus );
	}
}
