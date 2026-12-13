<?php
/**
 * @group nupress
 * @group post
 */
class Tests_Nupress_PostGateway extends WP_UnitTestCase {
	public function test_saving_post_emoji_uses_the_storage_charset() {
		global $wpdb;

		$legacy = 'legacy-charset' === getenv( 'WP_TEST_FIXTURE' );
		$emoji  = 'Text ' . "\u{1F680}";
		$stored = $legacy ? 'Text &#x1f680;' : $emoji;
		$id     = self::factory()->post->create();
		$fields = array( 'post_title', 'post_content', 'post_excerpt' );

		foreach ( $fields as $field ) {
			$this->assertSame( $legacy ? 'utf8mb3' : 'utf8mb4', $wpdb->get_col_charset( $wpdb->posts, $field ) );
		}

		$this->assertSame( $id, wp_update_post( array( 'ID' => $id ) + array_fill_keys( $fields, $emoji ), true ) );
		$post = get_post( $id );
		foreach ( $fields as $field ) {
			$this->assertSame( $stored, $post->$field, $field );
		}
	}

	public function test_deleting_a_page_moves_children_and_attachments_to_its_parent() {
		$root_id    = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$parent_id  = self::factory()->post->create( array( 'post_type' => 'page', 'post_parent' => $root_id ) );
		$child_id   = self::factory()->post->create( array( 'post_type' => 'page', 'post_parent' => $parent_id ) );
		$attachment = self::factory()->attachment->create( array( 'post_parent' => $parent_id ) );
		$comment_id = self::factory()->comment->create( array( 'comment_post_ID' => $parent_id ) );
		add_post_meta( $parent_id, 'nupress_fixture', 'value' );

		$this->assertInstanceOf( WP_Post::class, wp_delete_post( $parent_id, true ) );
		$this->assertNull( get_post( $parent_id ) );
		$this->assertSame( $root_id, (int) get_post( $child_id )->post_parent );

		// Attachment reparenting updates the stored row without invalidating its cache.
		wp_cache_delete( $attachment, 'posts' );
		$this->assertSame( $root_id, (int) get_post( $attachment )->post_parent );
		$this->assertNull( get_comment( $comment_id ) );
		$this->assertSame( array(), get_post_meta( $parent_id, 'nupress_fixture' ) );
	}

	public function test_page_slug_conflicts_are_scoped_to_the_parent() {
		$first  = self::factory()->post->create( array( 'post_type' => 'page', 'post_name' => 'nupress-first' ) );
		$second = self::factory()->post->create( array( 'post_type' => 'page', 'post_name' => 'nupress-second' ) );
		$page   = array( 'post_type' => 'page', 'post_name' => 'shared', 'post_parent' => $first );
		$id     = self::factory()->post->create( $page );

		$this->assertSame( 'shared', wp_unique_post_slug( 'shared', $id, 'publish', 'page', $first ) );
		$this->assertSame( 'shared-2', wp_unique_post_slug( 'shared', 0, 'publish', 'page', $first ) );
		$this->assertSame( 'shared', wp_unique_post_slug( 'shared', 0, 'publish', 'page', $second ) );
		$this->assertSame( $id, get_page_by_path( 'nupress-first/shared' )->ID );
	}

	public function test_readable_counts_exclude_other_authors_private_posts() {
		$previous = get_current_user_id();
		$author   = self::factory()->user->create( array( 'role' => 'author' ) );
		$other    = self::factory()->user->create( array( 'role' => 'author' ) );

		self::factory()->post->create( array( 'post_status' => 'private', 'post_author' => $author ) );
		self::factory()->post->create( array( 'post_status' => 'private', 'post_author' => $other ) );

		wp_set_current_user( $author );
		try {
			$this->assertSame( 1, (int) wp_count_posts( 'post', 'readable' )->private );
			$this->assertSame( 2, (int) wp_count_posts( 'post' )->private );
		} finally {
			wp_set_current_user( $previous );
		}
	}

	public function test_split_query_preserves_ids_request_and_pagination() {
		$ids = self::factory()->post->create_many( 2 );
		$args = array(
			'post__in'       => $ids,
			'posts_per_page' => 1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'cache_results'  => false,
		);

		$ids_query  = new WP_Query( $args + array( 'fields' => 'ids' ) );
		$post_query = new WP_Query( $args );

		$this->assertSame( array( $ids[0] ), $ids_query->posts );
		$this->assertSame( $ids[0], $post_query->posts[0]->ID );
		$this->assertSame( $ids_query->request, $post_query->request );
		$this->assertSame( 2, $post_query->found_posts );
		$this->assertSame( 2, $post_query->max_num_pages );
	}

	public function test_search_treats_wildcards_literally_and_keeps_exclusions() {
		$match = self::factory()->post->create( array( 'post_title' => 'fixture%marker included' ) );
		self::factory()->post->create( array( 'post_title' => 'fixture%marker excluded' ) );
		self::factory()->post->create( array( 'post_title' => 'fixtureXmarker included' ) );

		$query = new WP_Query(
			array(
				's'              => 'fixture%marker -excluded',
				'search_columns' => array( 'post_title' ),
				'fields'         => 'ids',
			)
		);

		$this->assertSame( array( $match ), $query->posts );
	}

	public function test_readable_query_only_returns_the_authors_own_private_posts() {
		$previous = get_current_user_id();
		$author   = self::factory()->user->create( array( 'role' => 'author' ) );
		$other    = self::factory()->user->create( array( 'role' => 'author' ) );
		$own_id   = self::factory()->post->create( array( 'post_status' => 'private', 'post_author' => $author ) );
		$other_id = self::factory()->post->create( array( 'post_status' => 'private', 'post_author' => $other ) );

		wp_set_current_user( $author );
		try {
			$query = new WP_Query(
				array(
					'post_status' => 'private',
					'post__in'    => array( $own_id, $other_id ),
					'perm'        => 'readable',
					'fields'      => 'ids',
				)
			);

			$this->assertSame( array( $own_id ), $query->posts );
		} finally {
			wp_set_current_user( $previous );
		}
	}
}
