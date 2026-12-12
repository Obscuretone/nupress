<?php

class Tests_Theme_Template_Rendering extends WP_UnitTestCase {
	public function test_template_receives_legacy_scope_and_runs_between_hooks() {
		global $id, $wp_query;

		$previous_id = $id;
		$previous_query_vars = $wp_query->query_vars;
		$path = wp_tempnam( 'theme-template-rendering' );
		$before = static function () {
			echo 'before:';
		};
		$after = static function () {
			echo ':after';
		};

		try {
			file_put_contents( $path, '<?php echo $args["label"] . " " . $s . " " . $id; ++$id;' );
			$id = 17;
			$wp_query->query_vars['s'] = '<sample>';
			add_action( 'wp_before_load_template', $before );
			add_action( 'wp_after_load_template', $after );

			$this->expectOutputString( 'before:fixture &lt;sample&gt; 17:afterbefore::after' );
			load_template( $path, true, array( 'label' => 'fixture' ) );
			load_template( $path, true, array( 'label' => 'fixture' ) );

			$this->assertSame( 18, $id );
		} finally {
			remove_action( 'wp_before_load_template', $before );
			remove_action( 'wp_after_load_template', $after );
			$wp_query->query_vars = $previous_query_vars;
			$id = $previous_id;
			unlink( $path );
		}
	}
}
