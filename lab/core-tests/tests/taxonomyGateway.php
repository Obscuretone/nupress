<?php
/**
 * @group nupress
 * @group taxonomy
 */
class Tests_Nupress_TaxonomyGateway extends WP_UnitTestCase {
	public function test_sorted_relationships_keep_order_and_update_term_counts() {
		$taxonomy = 'nupress_ordered';
		register_taxonomy( $taxonomy, 'post', array( 'sort' => true ) );

		try {
			$post_id = self::factory()->post->create();
			$first   = self::factory()->term->create( array( 'taxonomy' => $taxonomy, 'name' => 'First term' ) );
			$second  = self::factory()->term->create( array( 'taxonomy' => $taxonomy, 'name' => 'Second term' ) );
			$args    = array( 'fields' => 'ids', 'orderby' => 'term_order' );

			$this->assertIsArray( wp_set_object_terms( $post_id, array( $second, $first ), $taxonomy ) );
			$this->assertSame( array( $second, $first ), wp_get_object_terms( $post_id, $taxonomy, $args ) );
			$this->assertSame( array( $post_id ), array_map( 'intval', get_objects_in_term( $first, $taxonomy ) ) );

			$this->assertIsArray( wp_set_object_terms( $post_id, array( $first ), $taxonomy ) );
			$this->assertSame( array( $first ), wp_get_object_terms( $post_id, $taxonomy, $args ) );
			$this->assertSame( 1, (int) get_term( $first, $taxonomy )->count );
			$this->assertSame( 0, (int) get_term( $second, $taxonomy )->count );
		} finally {
			unregister_taxonomy( $taxonomy );
		}
	}
}
