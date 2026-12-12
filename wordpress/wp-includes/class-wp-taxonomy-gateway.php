<?php
/**
 * Database access for terms and taxonomy relationships.
 *
 * @package WordPress
 */

class WP_Taxonomy_Gateway {
	public static function build_objects_in_term_request( $wpdb, $term_ids, $taxonomies, $order ) {
		$order = 'DESC' === $order ? 'DESC' : 'ASC';

		$term_ids = array_map( 'intval', $term_ids );

		$taxonomies = "'" . implode( "', '", array_map( 'esc_sql', $taxonomies ) ) . "'";
		$term_ids   = "'" . implode( "', '", $term_ids ) . "'";

		return "SELECT tr.object_id FROM $wpdb->term_relationships AS tr INNER JOIN $wpdb->term_taxonomy AS tt ON tr.term_taxonomy_id = tt.term_taxonomy_id WHERE tt.taxonomy IN ($taxonomies) AND tt.term_id IN ($term_ids) ORDER BY tr.object_id $order";
	}

	public static function fetch_object_ids( $wpdb, $request ) {
		return $wpdb->get_col( $request );
	}

	public static function find_relationship_object_ids( $wpdb, $tt_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT object_id FROM $wpdb->term_relationships WHERE term_taxonomy_id = %d", $tt_id ) );
	}

	public static function find_relationship( $wpdb, $object_id, $tt_id ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT term_taxonomy_id FROM $wpdb->term_relationships WHERE object_id = %d AND term_taxonomy_id = %d", $object_id, $tt_id ) );
	}

	public static function insert_relationship( $wpdb, $object_id, $tt_id ) {
		return $wpdb->insert(
			$wpdb->term_relationships,
			array(
				'object_id'        => $object_id,
				'term_taxonomy_id' => $tt_id,
			)
		);
	}

	public static function find_term_ids_by_relationship_taxonomy( $wpdb, $taxonomy, $tt_ids ) {
		$in_delete_tt_ids = "'" . implode( "', '", array_map( 'intval', $tt_ids ) ) . "'";

		return $wpdb->get_col( $wpdb->prepare( "SELECT tt.term_id FROM $wpdb->term_taxonomy AS tt WHERE tt.taxonomy = %s AND tt.term_taxonomy_id IN ($in_delete_tt_ids)", $taxonomy ) );
	}

	public static function write_relationship_order( $wpdb, $object_id, $tt_ids ) {
		$values     = array();
		$term_order = 0;
		foreach ( $tt_ids as $tt_id ) {
			$values[] = $wpdb->prepare( '(%d, %d, %d)', $object_id, $tt_id, ++$term_order );
		}

		return $wpdb->query( "INSERT INTO $wpdb->term_relationships (object_id, term_taxonomy_id, term_order) VALUES " . implode( ',', $values ) . ' ON DUPLICATE KEY UPDATE term_order = VALUES(term_order)' );
	}

	public static function delete_relationships( $wpdb, $object_id, $tt_ids ) {
		$in_tt_ids = "'" . implode( "', '", array_map( 'intval', $tt_ids ) ) . "'";

		return $wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->term_relationships WHERE object_id = %d AND term_taxonomy_id IN ($in_tt_ids)", $object_id ) );
	}

	public static function count_attachment_relationships( $wpdb, $tt_id, $post_statuses ) {
		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.QuotedDynamicPlaceholderGeneration
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->term_relationships, $wpdb->posts p1 WHERE p1.ID = $wpdb->term_relationships.object_id AND ( post_status IN ('" . implode( "', '", $post_statuses ) . "') OR ( post_status = 'inherit' AND post_parent > 0 AND ( SELECT post_status FROM $wpdb->posts WHERE ID = p1.post_parent ) IN ('" . implode( "', '", $post_statuses ) . "') ) ) AND post_type = 'attachment' AND term_taxonomy_id = %d", $tt_id ) );
	}

	public static function count_post_relationships( $wpdb, $tt_id, $post_statuses, $object_types ) {
		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.QuotedDynamicPlaceholderGeneration
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->term_relationships, $wpdb->posts WHERE $wpdb->posts.ID = $wpdb->term_relationships.object_id AND post_status IN ('" . implode( "', '", $post_statuses ) . "') AND post_type IN ('" . implode( "', '", $object_types ) . "') AND term_taxonomy_id = %d", $tt_id ) );
	}

	public static function count_relationships( $wpdb, $tt_id ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->term_relationships WHERE term_taxonomy_id = %d", $tt_id ) );
	}

	public static function update_term_count( $wpdb, $tt_id, $count ) {
		return $wpdb->update( $wpdb->term_taxonomy, compact( 'count' ), array( 'term_taxonomy_id' => $tt_id ) );
	}
}
