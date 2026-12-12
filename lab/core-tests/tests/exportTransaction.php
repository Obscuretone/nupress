<?php

/**
 * @group nupress
 * @group export
 */
class Tests_Nupress_Export_Transaction extends WP_UnitTestCase {
	public function test_category_export_includes_the_selected_category() {
		global $wpdb;

		$category = self::factory()->category->create();
		$post_id  = self::factory()->post->create( array( 'post_category' => array( $category ) ) );

		list( , $post_ids, $categories ) = WP_Export_Transaction::select_content(
			$wpdb,
			array(
				'content'    => 'post',
				'category'   => $category,
				'status'     => false,
				'author'     => false,
				'start_date' => false,
				'end_date'   => false,
			)
		);

		$this->assertContains( $post_id, $post_ids );
		$this->assertArrayHasKey( $category, $categories );
	}
}
