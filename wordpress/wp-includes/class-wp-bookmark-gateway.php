<?php
/**
 * Database access for bookmarks.
 *
 * @package WordPress
 */

class WP_Bookmark_Gateway {
	public static function find_owner_link_ids( $wpdb, $user_id ) {
		return $wpdb->get_col( $wpdb->prepare( "SELECT link_id FROM $wpdb->links WHERE link_owner = %d", $user_id ) );
	}

	public static function reassign_owner_links( $wpdb, $user_id, $new_owner_id ) {
		return $wpdb->update( $wpdb->links, array( 'link_owner' => $new_owner_id ), array( 'link_owner' => $user_id ) );
	}

	public static function update( $wpdb, $link_id, $fields ) {
		return $wpdb->update( $wpdb->links, $fields, array( 'link_id' => $link_id ) );
	}

	public static function has_owner_links( $wpdb, $user_id ) {
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT link_id FROM {$wpdb->links}
				WHERE link_owner = %d
				LIMIT 1",
				$user_id
			)
		);
	}

	public static function insert( $wpdb, $fields ) {
		return $wpdb->insert( $wpdb->links, $fields );
	}

	public static function delete( $wpdb, $link_id ) {
		return $wpdb->delete( $wpdb->links, array( 'link_id' => $link_id ) );
	}

	public static function find_by_id( $wpdb, $bookmark ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->links WHERE link_id = %d LIMIT 1", $bookmark ) );
	}

	public static function find_bookmarks( $wpdb, $parsed_args ) {
		$inclusions = '';
		if ( ! empty( $parsed_args['include'] ) ) {
			$inclinks = WP_Functions_Functions::wp_parse_id_list( $parsed_args['include'] );
			if ( count( $inclinks ) ) {
				foreach ( $inclinks as $inclink ) {
					if ( empty( $inclusions ) ) {
						$inclusions = ' AND ( link_id = ' . $inclink . ' ';
					} else {
						$inclusions .= ' OR link_id = ' . $inclink . ' ';
					}
				}
			}
		}
		if ( ! empty( $inclusions ) ) {
			$inclusions .= ')';
		}

		$exclusions = '';
		if ( ! empty( $parsed_args['exclude'] ) ) {
			$exlinks = WP_Functions_Functions::wp_parse_id_list( $parsed_args['exclude'] );
			if ( count( $exlinks ) ) {
				foreach ( $exlinks as $exlink ) {
					if ( empty( $exclusions ) ) {
						$exclusions = ' AND ( link_id <> ' . $exlink . ' ';
					} else {
						$exclusions .= ' AND link_id <> ' . $exlink . ' ';
					}
				}
			}
		}
		if ( ! empty( $exclusions ) ) {
			$exclusions .= ')';
		}

		$search = '';
		if ( ! empty( $parsed_args['search'] ) ) {
			$like   = '%' . $wpdb->esc_like( $parsed_args['search'] ) . '%';
			$search = $wpdb->prepare( ' AND ( (link_url LIKE %s) OR (link_name LIKE %s) OR (link_description LIKE %s) ) ', $like, $like, $like );
		}

		$category_query = '';
		$join           = '';
		if ( ! empty( $parsed_args['category'] ) ) {
			$incategories = WP_Functions_Functions::wp_parse_id_list( $parsed_args['category'] );
			if ( count( $incategories ) ) {
				foreach ( $incategories as $incat ) {
					if ( empty( $category_query ) ) {
						$category_query = ' AND ( tt.term_id = ' . $incat . ' ';
					} else {
						$category_query .= ' OR tt.term_id = ' . $incat . ' ';
					}
				}
			}
		}
		if ( ! empty( $category_query ) ) {
			$category_query .= ") AND taxonomy = 'link_category'";
			$join            = " INNER JOIN $wpdb->term_relationships AS tr ON ($wpdb->links.link_id = tr.object_id) INNER JOIN $wpdb->term_taxonomy as tt ON tt.term_taxonomy_id = tr.term_taxonomy_id";
		}

		if ( $parsed_args['show_updated'] ) {
			$recently_updated_test = ', IF (DATE_ADD(link_updated, INTERVAL 120 MINUTE) >= NOW(), 1,0) as recently_updated ';
		} else {
			$recently_updated_test = '';
		}

		$get_updated = ( $parsed_args['show_updated'] ) ? ', UNIX_TIMESTAMP(link_updated) AS link_updated_f ' : '';

		$orderby = strtolower( $parsed_args['orderby'] );
		$length  = '';
		switch ( $orderby ) {
			case 'length':
				$length = ', CHAR_LENGTH(link_name) AS length';
				break;
			case 'rand':
				$orderby = 'rand()';
				break;
			case 'link_id':
				$orderby = "$wpdb->links.link_id";
				break;
			default:
				$orderparams = array();
				$keys        = array( 'link_id', 'link_name', 'link_url', 'link_visible', 'link_rating', 'link_owner', 'link_updated', 'link_notes', 'link_description' );
				foreach ( explode( ',', $orderby ) as $ordparam ) {
					$ordparam = trim( $ordparam );

					if ( in_array( 'link_' . $ordparam, $keys, true ) ) {
						$orderparams[] = 'link_' . $ordparam;
					} elseif ( in_array( $ordparam, $keys, true ) ) {
						$orderparams[] = $ordparam;
					}
				}
				$orderby = implode( ',', $orderparams );
		}

		if ( empty( $orderby ) ) {
			$orderby = 'link_name';
		}

		$order = strtoupper( $parsed_args['order'] );
		if ( '' !== $order && ! in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
			$order = 'ASC';
		}

		$visible = '';
		if ( $parsed_args['hide_invisible'] ) {
			$visible = "AND link_visible = 'Y'";
		}

		$query  = "SELECT * $length $recently_updated_test $get_updated FROM $wpdb->links $join WHERE 1=1 $visible $category_query";
		$query .= " $exclusions $inclusions $search";
		$query .= " ORDER BY $orderby $order";
		if ( -1 !== $parsed_args['limit'] ) {
			$query .= ' LIMIT ' . WP_Load_Functions::absint( $parsed_args['limit'] );
		}

		$results = $wpdb->get_results( $query );

		return array( $results, $orderby );
	}
}
