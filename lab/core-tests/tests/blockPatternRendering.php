<?php

class Tests_Block_Pattern_Rendering extends WP_UnitTestCase {
	public function test_pattern_file_keeps_the_registry_scope_and_is_captured_once() {
		$registry = WP_Block_Patterns_Registry::get_instance();
		$name = 'fixture/render-scope';
		$temp = wp_tempnam( 'block-pattern-scope' );
		$path = $temp . '.php';
		rename( $temp, $path );

		try {
			file_put_contents( $path, '<?php echo $pattern_name . ":" . get_class( $this );' );
			$registry->register( $name, array( 'title' => 'Fixture', 'filePath' => $path ) );

			$content = $name . ':WP_Block_Patterns_Registry';
			$this->assertSame( $content, $registry->get_registered( $name )['content'] );
			file_put_contents( $path, '<?php echo "this file should not be rendered again";' );
			$this->assertSame( $content, $registry->get_registered( $name )['content'] );
		} finally {
			$registry->unregister( $name );
			unlink( $path );
		}
	}
}
