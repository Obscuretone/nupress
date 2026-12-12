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

	public function test_deleting_a_term_reparents_children_and_removes_its_metadata() {
		$taxonomy = 'nupress_hierarchy';
		register_taxonomy( $taxonomy, 'post', array( 'hierarchical' => true ) );

		try {
			$root   = self::factory()->term->create( array( 'taxonomy' => $taxonomy ) );
			$parent = self::factory()->term->create( array( 'taxonomy' => $taxonomy, 'parent' => $root ) );
			$child  = self::factory()->term->create( array( 'taxonomy' => $taxonomy, 'parent' => $parent ) );
			add_term_meta( $parent, 'nupress_fixture', 'stored' );

			$this->assertIsArray( wp_update_term( $child, $taxonomy, array( 'name' => 'Renamed child' ) ) );
			$this->assertTrue( wp_delete_term( $parent, $taxonomy ) );
			$this->assertNull( get_term( $parent, $taxonomy ) );
			$this->assertSame( $root, (int) get_term( $child, $taxonomy )->parent );
			$this->assertSame( 'Renamed child', get_term( $child, $taxonomy )->name );
			$this->assertSame( array(), get_term_meta( $parent, 'nupress_fixture' ) );
		} finally {
			unregister_taxonomy( $taxonomy );
		}
	}

	public function test_term_query_preserves_filtered_clauses_in_its_request() {
		$keep = self::factory()->term->create( array( 'taxonomy' => 'category' ) );
		$hide = self::factory()->term->create( array( 'taxonomy' => 'category' ) );

		$filter = static function ( $clauses ) use ( $hide ) {
			$clauses['where'] .= ' AND t.term_id <> ' . (int) $hide;
			return $clauses;
		};

		add_filter( 'terms_clauses', $filter );
		try {
			$query = new WP_Term_Query(
				array(
					'taxonomy'   => 'category',
					'include'    => array( $keep, $hide ),
					'hide_empty' => false,
					'fields'     => 'ids',
				)
			);
			$this->assertSame( array( $keep ), $query->terms );
			$this->assertStringContainsString( 'AND t.term_id <> ' . $hide, $query->request );
		} finally {
			remove_filter( 'terms_clauses', $filter );
		}
	}
}
