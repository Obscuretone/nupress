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

	public static function find_term_metadata( $wpdb, $term_id ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value, meta_id, term_id FROM $wpdb->termmeta WHERE term_id = %d ORDER BY meta_key,meta_id", $term_id ), ARRAY_A );
	}

	public static function find_taxonomy_children( $wpdb, $parent_id ) {
		return $wpdb->get_results( "SELECT term_id, term_taxonomy_id FROM $wpdb->term_taxonomy WHERE `parent` = " . (int) $parent_id );
	}

	public static function find_term_meta_ids( $wpdb, $term_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM $wpdb->termmeta WHERE term_id = %d ", $term_id ) );
	}

	public static function find_duplicate_term( $wpdb, $slug, $parent, $taxonomy, $term_id, $tt_id ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT t.term_id, t.slug, tt.term_taxonomy_id, tt.taxonomy FROM $wpdb->terms AS t INNER JOIN $wpdb->term_taxonomy AS tt ON ( tt.term_id = t.term_id ) WHERE t.slug = %s AND tt.parent = %d AND tt.taxonomy = %s AND t.term_id < %d AND tt.term_taxonomy_id != %d", $slug, $parent, $taxonomy, $term_id, $tt_id ) );
	}

	public static function find_term_rows( $wpdb, $term_ids ) {
		return $wpdb->get_results( sprintf( "SELECT t.*, tt.* FROM $wpdb->terms AS t INNER JOIN $wpdb->term_taxonomy AS tt ON t.term_id = tt.term_id WHERE t.term_id IN (%s)", implode( ',', array_map( 'intval', $term_ids ) ) ) );
	}

	public static function count_term_taxonomies( $wpdb, $term_id ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->term_taxonomy WHERE term_id = %d", $term_id ) );
	}

	public static function find_term_taxonomy_id( $wpdb, $taxonomy, $term_id ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT tt.term_taxonomy_id FROM $wpdb->term_taxonomy AS tt INNER JOIN $wpdb->terms AS t ON tt.term_id = t.term_id WHERE tt.taxonomy = %s AND t.term_id = %d", $taxonomy, $term_id ) );
	}

	public static function get_max_term_group( $wpdb ) {
		return $wpdb->get_var( "SELECT MAX(term_group) FROM $wpdb->terms" );
	}

	public static function delete_term_taxonomy( $wpdb, $tt_id ) {
		return $wpdb->delete( $wpdb->term_taxonomy, array( 'term_taxonomy_id' => $tt_id ) );
	}

	public static function delete_term( $wpdb, $term_id ) {
		return $wpdb->delete( $wpdb->terms, array( 'term_id' => $term_id ) );
	}

	public static function insert_term( $wpdb, $data ) {
		return $wpdb->insert( $wpdb->terms, $data );
	}

	public static function insert_term_taxonomy( $wpdb, $fields ) {
		return $wpdb->insert( $wpdb->term_taxonomy, $fields );
	}

	public static function update_term( $wpdb, $term_id, $data ) {
		return $wpdb->update( $wpdb->terms, $data, compact( 'term_id' ) );
	}

	public static function update_term_taxonomy( $wpdb, $tt_id, $fields ) {
		return $wpdb->update( $wpdb->term_taxonomy, $fields, array( 'term_taxonomy_id' => $tt_id ) );
	}

	public static function reparent_taxonomy_children( $wpdb, $parent_id, $parent, $taxonomy ) {
		return $wpdb->update( $wpdb->term_taxonomy, compact( 'parent' ), array( 'parent' => $parent_id ) + compact( 'taxonomy' ) );
	}

	public static function find_slug( $wpdb, $slug, $exclude_id = null ) {
		if ( null !== $exclude_id ) {
			return $wpdb->get_var( $wpdb->prepare( "SELECT slug FROM $wpdb->terms WHERE slug = %s AND term_id != %d", $slug, $exclude_id ) );
		}

		return $wpdb->get_var( $wpdb->prepare( "SELECT slug FROM $wpdb->terms WHERE slug = %s", $slug ) );
	}

	public static function find_term_rows_by_id( $wpdb, $term_id ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT t.*, tt.* FROM $wpdb->terms AS t INNER JOIN $wpdb->term_taxonomy AS tt ON t.term_id = tt.term_id WHERE t.term_id = %d", $term_id ) );
	}

	public static function count_other_taxonomies( $wpdb, $term_id, $term_taxonomy_id ) {
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->term_taxonomy tt WHERE tt.term_id = %d AND tt.term_taxonomy_id != %d", $term_id, $term_taxonomy_id ) );
	}

	public static function find_term_id_for_taxonomy( $wpdb, $term_taxonomy_id ) {
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT term_id FROM $wpdb->term_taxonomy WHERE term_taxonomy_id = %d", $term_taxonomy_id ) );
	}

	public static function find_shared_term_row( $wpdb, $term_id ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT t.* FROM $wpdb->terms t WHERE t.term_id = %d", $term_id ) );
	}

	public static function find_taxonomy_row( $wpdb, $term_taxonomy_id ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->term_taxonomy WHERE term_taxonomy_id = %d", $term_taxonomy_id ) );
	}

	public static function find_child_taxonomy_ids( $wpdb, $term_id, $taxonomy ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT term_taxonomy_id FROM $wpdb->term_taxonomy WHERE parent = %d AND taxonomy = %s", $term_id, $taxonomy ) );
	}

	public static function find_term_taxonomy_names( $wpdb, $term_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT taxonomy FROM $wpdb->term_taxonomy WHERE term_id = %d", $term_id ) );
	}

	public static function find_menu_items_for_term( $wpdb, $taxonomy, $term_id ) {
		return $wpdb->get_col(
			$wpdb->prepare(
				"SELECT m1.post_id
		FROM {$wpdb->postmeta} AS m1
			INNER JOIN {$wpdb->postmeta} AS m2 ON ( m2.post_id = m1.post_id )
			INNER JOIN {$wpdb->postmeta} AS m3 ON ( m3.post_id = m1.post_id )
		WHERE ( m1.meta_key = '_menu_item_type' AND m1.meta_value = 'taxonomy' )
			AND ( m2.meta_key = '_menu_item_object' AND m2.meta_value = %s )
			AND ( m3.meta_key = '_menu_item_object_id' AND m3.meta_value = %d )",
				$taxonomy,
				$term_id
			)
		);
	}

	public static function find_shared_terms( $wpdb, $limit ) {
		$limit = (int) $limit;

		return $wpdb->get_results(
			"SELECT tt.term_id, t.*, count(*) as term_tt_count FROM {$wpdb->term_taxonomy} tt
		 LEFT JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
		 GROUP BY t.term_id
		 HAVING term_tt_count > 1
		 LIMIT $limit"
		);
	}

	public static function find_taxonomy_rows_for_terms( $wpdb, $term_ids ) {
		$shared_term_ids = implode( ',', array_map( 'intval', $term_ids ) );

		return $wpdb->get_results( "SELECT * FROM {$wpdb->term_taxonomy} WHERE `term_id` IN ({$shared_term_ids})" );
	}

	public static function find_terms_for_taxonomy_ids( $wpdb, $ids ) {
		$tt_ids = implode( ', ', array_map( 'intval', $ids ) );

		return $wpdb->get_results( "SELECT term_id, taxonomy FROM $wpdb->term_taxonomy WHERE term_taxonomy_id IN ($tt_ids)" );
	}

	public static function find_published_relationships( $wpdb, $tt_ids, $object_types ) {
		return $wpdb->get_results( "SELECT object_id, term_taxonomy_id FROM $wpdb->term_relationships INNER JOIN $wpdb->posts ON object_id = ID WHERE term_taxonomy_id IN (" . implode( ',', array_map( 'intval', $tt_ids ) ) . ") AND post_type IN ('" . implode( "', '", $object_types ) . "') AND post_status = 'publish'" );
	}

	public static function build_relationship_join( $wpdb, $table, $id_column, $alias, $use_alias ) {
		$join  = " LEFT JOIN $wpdb->term_relationships";
		$join .= $use_alias ? " AS $alias" : '';
		$join .= " ON ($table.$id_column = $alias.object_id)";

		return $join;
	}

	public static function build_terms_in_clause( $alias, $terms ) {
		return "$alias.term_taxonomy_id IN ($terms)";
	}

	public static function build_terms_not_in_clause( $wpdb, $table, $id_column, $terms ) {
		return "$table.$id_column NOT IN (
			SELECT object_id
			FROM $wpdb->term_relationships
			WHERE term_taxonomy_id IN ($terms)
		)";
	}

	public static function build_all_terms_clause( $wpdb, $table, $id_column, $terms, $num_terms ) {
		return "(
			SELECT COUNT(1)
			FROM $wpdb->term_relationships
			WHERE term_taxonomy_id IN ($terms)
			AND object_id = $table.$id_column
		) = $num_terms";
	}

	public static function build_terms_exists_clause( $wpdb, $table, $id_column, $operator, $taxonomy ) {
		return $wpdb->prepare(
			"$operator (
				SELECT 1
				FROM $wpdb->term_relationships
				INNER JOIN $wpdb->term_taxonomy
				ON $wpdb->term_taxonomy.term_taxonomy_id = $wpdb->term_relationships.term_taxonomy_id
				WHERE $wpdb->term_taxonomy.taxonomy = %s
				AND $wpdb->term_relationships.object_id = $table.$id_column
			)",
			$taxonomy
		);
	}
}
