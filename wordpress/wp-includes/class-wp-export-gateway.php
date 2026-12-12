<?php
/**
 * Database access for WordPress XML exports.
 *
 * @package WordPress
 */

class WP_Export_Gateway {
	public static function find_term_meta( $wpdb, $term_id ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $wpdb->termmeta WHERE term_id = %d", $term_id ) );
	}

	public static function find_authors( $wpdb, $post_ids ) {
		$and = ! empty( $post_ids ) ? 'AND ID IN (' . implode( ', ', array_map( 'absint', $post_ids ) ) . ')' : '';

		return $wpdb->get_results( "SELECT DISTINCT post_author FROM $wpdb->posts WHERE post_status != 'auto-draft' $and" );
	}

	public static function find_post_ids( $wpdb, $args, $post_types, $category_term ) {
		if ( null === $post_types ) {
			$where = $wpdb->prepare( "{$wpdb->posts}.post_type = %s", $args['content'] );
		} else {
			$esses = array_fill( 0, count( $post_types ), '%s' );
			$where = $wpdb->prepare( "{$wpdb->posts}.post_type IN (" . implode( ',', $esses ) . ')', $post_types );
		}

		if ( $args['status'] && ( 'post' === $args['content'] || 'page' === $args['content'] ) ) {
			$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_status = %s", $args['status'] );
		} else {
			$where .= " AND {$wpdb->posts}.post_status != 'auto-draft'";
		}

		$join = '';
		if ( $category_term ) {
			$join   = "INNER JOIN {$wpdb->term_relationships} ON ({$wpdb->posts}.ID = {$wpdb->term_relationships}.object_id)";
			$where .= $wpdb->prepare( " AND {$wpdb->term_relationships}.term_taxonomy_id = %d", $category_term['term_taxonomy_id'] );
		}

		if ( in_array( $args['content'], array( 'post', 'page', 'attachment' ), true ) ) {
			if ( $args['author'] ) {
				$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_author = %d", $args['author'] );
			}

			if ( $args['start_date'] ) {
				$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_date >= %s", gmdate( 'Y-m-d', strtotime( $args['start_date'] ) ) );
			}

			if ( $args['end_date'] ) {
				$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_date < %s", gmdate( 'Y-m-d', strtotime( '+1 month', strtotime( $args['end_date'] ) ) ) );
			}
		}

		// Grab a snapshot of post IDs, just in case it changes during the export.
		return $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} $join WHERE $where" );
	}

	public static function find_attachment_and_thumbnail_ids( $wpdb, $post_ids ) {
		$posts_in     = array_map( 'absint', $post_ids );
		$placeholders = array_fill( 0, count( $posts_in ), '%d' );

		// Create a string for the placeholders.
		$in_placeholder = implode( ',', $placeholders );

		// Prepare the SQL statement for attachment ids.
		$attachment_ids = $wpdb->get_col(
			$wpdb->prepare(
				"
		SELECT ID
		FROM $wpdb->posts
		WHERE post_parent IN ($in_placeholder) AND post_type = 'attachment'
			",
				$posts_in
			)
		);

		$thumbnails_ids = $wpdb->get_col(
			$wpdb->prepare(
				"
		SELECT meta_value
		FROM $wpdb->postmeta
		WHERE $wpdb->postmeta.post_id IN ($in_placeholder)
		AND $wpdb->postmeta.meta_key = '_thumbnail_id'
			",
				$posts_in
			)
		);

		// Cast thumbnail IDs to integers to prevent second-order SQL injection via user-controlled meta values.
		$thumbnails_ids = array_filter( array_map( 'absint', $thumbnails_ids ) );

		return array_merge( $attachment_ids, $thumbnails_ids );
	}

	public static function find_posts( $wpdb, $post_ids ) {
		// Re-sanitize immediately before use, as defense-in-depth against the IDs being interpolated directly into SQL below.
		$post_ids = array_map( 'absint', $post_ids );
		$where    = 'WHERE ID IN (' . implode( ',', $post_ids ) . ')';
		return $wpdb->get_results( "SELECT * FROM {$wpdb->posts} $where" );
	}

	public static function find_post_meta( $wpdb, $post_id ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $wpdb->postmeta WHERE post_id = %d", $post_id ) );
	}

	public static function find_comments( $wpdb, $post_id ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $wpdb->comments WHERE comment_post_ID = %d AND comment_approved <> 'spam'", $post_id ) );
	}

	public static function find_comment_meta( $wpdb, $comment_id ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $wpdb->commentmeta WHERE comment_id = %d", $comment_id ) );
	}
}
