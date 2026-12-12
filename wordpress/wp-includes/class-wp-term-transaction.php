<?php
/**
 * Term creation, editing, assignment, and deletion workflows.
 *
 * @package WordPress
 */

class WP_Term_Transaction {
	public static function delete( &$wpdb, &$_wp_suspend_cache_invalidation, &$wp_taxonomies, $term, $taxonomy, $args = array() ) {
		$term = (int) $term;

		$ids = WP_Taxonomy_Functions::term_exists( $_wp_suspend_cache_invalidation, $term, $taxonomy );
		if ( ! $ids ) {
			return false;
		}
		if ( WP_Load_Functions::is_wp_error( $ids ) ) {
			return $ids;
		}

		$tt_id = $ids['term_taxonomy_id'];

		$defaults = array();

		if ( 'category' === $taxonomy ) {
			$defaults['default'] = (int) \get_option( 'default_category' );
			if ( $defaults['default'] === $term ) {
				return 0; // Don't delete the default category.
			}
		}

		// Don't delete the default custom taxonomy term.
		$taxonomy_object = WP_Taxonomy_Functions::get_taxonomy( $wp_taxonomies, $taxonomy );
		if ( ! empty( $taxonomy_object->default_term ) ) {
			$defaults['default'] = (int) \get_option( 'default_term_' . $taxonomy );
			if ( $defaults['default'] === $term ) {
				return 0;
			}
		}

		$args = WP_Functions_Functions::wp_parse_args( $args, $defaults );

		if ( isset( $args['default'] ) ) {
			$default = (int) $args['default'];
			if ( ! WP_Taxonomy_Functions::term_exists( $_wp_suspend_cache_invalidation, $default, $taxonomy ) ) {
				unset( $default );
			}
		}

		if ( isset( $args['force_default'] ) ) {
			$force_default = $args['force_default'];
		}

		/**
		 * Fires when deleting a term, before any modifications are made to posts or terms.
		 *
		 * @since 4.1.0
		 *
		 * @param int    $term     Term ID.
		 * @param string $taxonomy Taxonomy name.
		 */
		do_action( 'pre_delete_term', $term, $taxonomy );

		// Update children to point to new parent.
		if ( WP_Taxonomy_Functions::is_taxonomy_hierarchical( $taxonomy ) ) {
			$term_obj = WP_Taxonomy_Functions::get_term( $term, $taxonomy );
			if ( WP_Load_Functions::is_wp_error( $term_obj ) ) {
				return $term_obj;
			}
			$parent = $term_obj->parent;

			$edit_ids    = WP_Taxonomy_Gateway::find_taxonomy_children( $wpdb, $term_obj->term_id );
			$edit_tt_ids = WP_Functions_Functions::wp_list_pluck( $edit_ids, 'term_taxonomy_id' );

			/**
			 * Fires immediately before a term to delete's children are reassigned a parent.
			 *
			 * @since 2.9.0
			 *
			 * @param array $edit_tt_ids An array of term taxonomy IDs for the given term.
			 */
			do_action( 'edit_term_taxonomies', $edit_tt_ids );

			WP_Taxonomy_Gateway::reparent_taxonomy_children( $wpdb, $term_obj->term_id, $parent, $taxonomy );

			// Clean the cache for all child terms.
			$edit_term_ids = WP_Functions_Functions::wp_list_pluck( $edit_ids, 'term_id' );
			WP_Taxonomy_Functions::clean_term_cache( $wpdb, $_wp_suspend_cache_invalidation, $edit_term_ids, $taxonomy );

			/**
			 * Fires immediately after a term to delete's children are reassigned a parent.
			 *
			 * @since 2.9.0
			 *
			 * @param array $edit_tt_ids An array of term taxonomy IDs for the given term.
			 */
			do_action( 'edited_term_taxonomies', $edit_tt_ids );
		}

		// Get the term before deleting it or its term relationships so we can pass to actions below.
		$deleted_term = WP_Taxonomy_Functions::get_term( $term, $taxonomy );

		$object_ids = (array) WP_Taxonomy_Gateway::find_relationship_object_ids( $wpdb, $tt_id );

		foreach ( $object_ids as $object_id ) {
			if ( ! isset( $default ) ) {
				WP_Taxonomy_Functions::wp_remove_object_terms( $wpdb, $wp_taxonomies, $_wp_suspend_cache_invalidation, $object_id, $term, $taxonomy );
				continue;
			}

			$terms = WP_Taxonomy_Functions::wp_get_object_terms(
				$object_id,
				$taxonomy,
				array(
					'fields'  => 'ids',
					'orderby' => 'none',
				)
			);

			if ( 1 === count( $terms ) ) {
				$terms = array( $default );
			} else {
				$terms = array_diff( $terms, array( $term ) );
				if ( isset( $force_default ) && $force_default ) {
					$terms = array_merge( $terms, array( $default ) );
				}
			}

			$terms = array_map( 'intval', $terms );
			WP_Taxonomy_Functions::wp_set_object_terms( $wpdb, $wp_taxonomies, $_wp_suspend_cache_invalidation, $object_id, $terms, $taxonomy );
		}

		// Clean the relationship caches for all object types using this term.
		$tax_object = WP_Taxonomy_Functions::get_taxonomy( $wp_taxonomies, $taxonomy );
		foreach ( $tax_object->object_type as $object_type ) {
			WP_Taxonomy_Functions::clean_object_term_cache( $_wp_suspend_cache_invalidation, $wp_taxonomies, $object_ids, $object_type );
		}

		$term_meta_ids = WP_Taxonomy_Gateway::find_term_meta_ids( $wpdb, $term );
		foreach ( $term_meta_ids as $mid ) {
			\delete_metadata_by_mid( 'term', $mid );
		}

		/**
		 * Fires immediately before a term taxonomy ID is deleted.
		 *
		 * @since 2.9.0
		 *
		 * @param int $tt_id Term taxonomy ID.
		 */
		do_action( 'delete_term_taxonomy', $tt_id );

		WP_Taxonomy_Gateway::delete_term_taxonomy( $wpdb, $tt_id );

		/**
		 * Fires immediately after a term taxonomy ID is deleted.
		 *
		 * @since 2.9.0
		 *
		 * @param int $tt_id Term taxonomy ID.
		 */
		do_action( 'deleted_term_taxonomy', $tt_id );

		// Delete the term if no taxonomies use it.
		if ( ! WP_Taxonomy_Gateway::count_term_taxonomies( $wpdb, $term ) ) {
			WP_Taxonomy_Gateway::delete_term( $wpdb, $term );
		}

		WP_Taxonomy_Functions::clean_term_cache( $wpdb, $_wp_suspend_cache_invalidation, $term, $taxonomy );

		/**
		 * Fires after a term is deleted from the database and the cache is cleaned.
		 *
		 * The {@see 'delete_$taxonomy'} hook is also available for targeting a specific
		 * taxonomy.
		 *
		 * @since 2.5.0
		 * @since 4.5.0 Introduced the `$object_ids` argument.
		 *
		 * @param int     $term         Term ID.
		 * @param int     $tt_id        Term taxonomy ID.
		 * @param string  $taxonomy     Taxonomy slug.
		 * @param WP_Term $deleted_term Copy of the already-deleted term.
		 * @param array   $object_ids   List of term object IDs.
		 */
		do_action( 'delete_term', $term, $tt_id, $taxonomy, $deleted_term, $object_ids );

		/**
		 * Fires after a term in a specific taxonomy is deleted.
		 *
		 * The dynamic portion of the hook name, `$taxonomy`, refers to the specific
		 * taxonomy the term belonged to.
		 *
		 * Possible hook names include:
		 *
		 *  - `delete_category`
		 *  - `delete_post_tag`
		 *
		 * @since 2.3.0
		 * @since 4.5.0 Introduced the `$object_ids` argument.
		 *
		 * @param int     $term         Term ID.
		 * @param int     $tt_id        Term taxonomy ID.
		 * @param WP_Term $deleted_term Copy of the already-deleted term.
		 * @param array   $object_ids   List of term object IDs.
		 */
		do_action( "delete_{$taxonomy}", $term, $tt_id, $deleted_term, $object_ids );

		return true;
	}

	public static function insert( &$wpdb, &$wp_taxonomies, &$_wp_suspend_cache_invalidation, $term, $taxonomy, $args = array(), ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( ! WP_Taxonomy_Functions::taxonomy_exists( $wp_taxonomies, $taxonomy ) ) {
			return $create_error( 'invalid_taxonomy', __( 'Invalid taxonomy.' ) );
		}

		/**
		 * Filters a term before it is sanitized and inserted into the database.
		 *
		 * @since 3.0.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param string|WP_Error $term     The term name to add, or a WP_Error object if there's an error.
		 * @param string          $taxonomy Taxonomy slug.
		 * @param array|string    $args     Array or query string of arguments passed to wp_insert_term().
		 */
		$term = apply_filters( 'pre_insert_term', $term, $taxonomy, $args );

		if ( WP_Load_Functions::is_wp_error( $term ) ) {
			return $term;
		}

		if ( is_int( $term ) && 0 === $term ) {
			return $create_error( 'invalid_term_id', __( 'Invalid term ID.' ) );
		}

		if ( '' === trim( $term ) ) {
			return $create_error( 'empty_term_name', __( 'A name is required for this term.' ) );
		}

		$defaults = array(
			'alias_of'    => '',
			'description' => '',
			'parent'      => 0,
			'slug'        => '',
		);
		$args     = WP_Functions_Functions::wp_parse_args( $args, $defaults );

		if ( (int) $args['parent'] > 0 && ! WP_Taxonomy_Functions::term_exists( $_wp_suspend_cache_invalidation, (int) $args['parent'] ) ) {
			return $create_error( 'missing_parent', __( 'Parent term does not exist.' ) );
		}

		$args['name']     = $term;
		$args['taxonomy'] = $taxonomy;

		// Coerce null description to strings, to avoid database errors.
		$args['description'] = (string) $args['description'];

		$args = WP_Taxonomy_Functions::sanitize_term( $args, $taxonomy, 'db' );

		// expected_slashed ($name)
		$name        = WP_Formatting_Functions::wp_unslash( $args['name'] );
		$description = WP_Formatting_Functions::wp_unslash( $args['description'] );
		$parent      = (int) $args['parent'];

		// Sanitization could clean the name to an empty string that must be checked again.
		if ( '' === $name ) {
			return $create_error( 'invalid_term_name', __( 'Invalid term name.' ) );
		}

		$slug_provided = ! empty( $args['slug'] );
		if ( ! $slug_provided ) {
			$slug = WP_Formatting_Functions::sanitize_title( $name );
		} else {
			$slug = $args['slug'];
		}

		$term_group = 0;
		if ( $args['alias_of'] ) {
			$alias = WP_Taxonomy_Functions::get_term_by( 'slug', $args['alias_of'], $taxonomy );
			if ( ! empty( $alias->term_group ) ) {
				// The alias we want is already in a group, so let's use that one.
				$term_group = $alias->term_group;
			} elseif ( ! empty( $alias->term_id ) ) {
				/*
				 * The alias is not in a group, so we create a new one
				 * and add the alias to it.
				 */
				$term_group = WP_Taxonomy_Gateway::get_max_term_group( $wpdb ) + 1;

				WP_Taxonomy_Functions::wp_update_term(
					$wpdb, $wp_taxonomies, $_wp_suspend_cache_invalidation,
					$alias->term_id,
					$taxonomy,
					array(
						'term_group' => $term_group,
					)
				);
			}
		}

		/*
		 * Prevent the creation of terms with duplicate names at the same level of a taxonomy hierarchy,
		 * unless a unique slug has been explicitly provided.
		 */
		$name_matches = WP_Taxonomy_Functions::get_terms(
			array(
				'taxonomy'               => $taxonomy,
				'name'                   => $name,
				'hide_empty'             => false,
				'parent'                 => $args['parent'],
				'update_term_meta_cache' => false,
			)
		);

		/*
		 * The `name` match in `get_terms()` doesn't differentiate accented characters,
		 * so we do a stricter comparison here.
		 */
		$name_match = null;
		if ( $name_matches ) {
			foreach ( $name_matches as $_match ) {
				if ( strtolower( $name ) === strtolower( $_match->name ) ) {
					$name_match = $_match;
					break;
				}
			}
		}

		if ( $name_match ) {
			$slug_match = WP_Taxonomy_Functions::get_term_by( 'slug', $slug, $taxonomy );
			if ( ! $slug_provided || $name_match->slug === $slug || $slug_match ) {
				if ( WP_Taxonomy_Functions::is_taxonomy_hierarchical( $taxonomy ) ) {
					$siblings = WP_Taxonomy_Functions::get_terms(
						array(
							'taxonomy'               => $taxonomy,
							'get'                    => 'all',
							'parent'                 => $parent,
							'update_term_meta_cache' => false,
						)
					);

					$existing_term = null;
					$sibling_names = WP_Functions_Functions::wp_list_pluck( $siblings, 'name' );
					$sibling_slugs = WP_Functions_Functions::wp_list_pluck( $siblings, 'slug' );

					if ( ( ! $slug_provided || $name_match->slug === $slug ) && in_array( $name, $sibling_names, true ) ) {
						$existing_term = $name_match;
					} elseif ( $slug_match && in_array( $slug, $sibling_slugs, true ) ) {
						$existing_term = $slug_match;
					}

					if ( $existing_term ) {
						return $create_error( 'term_exists', __( 'A term with the name provided already exists with this parent.' ), $existing_term->term_id );
					}
				} else {
					return $create_error( 'term_exists', __( 'A term with the name provided already exists in this taxonomy.' ), $name_match->term_id );
				}
			}
		}

		$slug = WP_Taxonomy_Functions::wp_unique_term_slug( $wpdb, $_wp_suspend_cache_invalidation, $slug, (object) $args );

		$data = compact( 'name', 'slug', 'term_group' );

		/**
		 * Filters term data before it is inserted into the database.
		 *
		 * @since 4.7.0
		 *
		 * @param array  $data     Term data to be inserted.
		 * @param string $taxonomy Taxonomy slug.
		 * @param array  $args     Arguments passed to wp_insert_term().
		 */
		$data = apply_filters( 'wp_insert_term_data', $data, $taxonomy, $args );

		if ( false === WP_Taxonomy_Gateway::insert_term( $wpdb, $data ) ) {
			return $create_error( 'db_insert_error', __( 'Could not insert term into the database.' ), $wpdb->last_error );
		}

		$term_id = (int) $wpdb->insert_id;

		// Seems unreachable. However, is used in the case that a term name is provided, which sanitizes to an empty string.
		if ( empty( $slug ) ) {
			$slug = WP_Formatting_Functions::sanitize_title( $slug, $term_id );

			/** This action is documented in wp-includes/taxonomy.php */
			do_action( 'edit_terms', $term_id, $taxonomy, $args );
			WP_Taxonomy_Gateway::update_term( $wpdb, $term_id, compact( 'slug' ) );

			/** This action is documented in wp-includes/taxonomy.php */
			do_action( 'edited_terms', $term_id, $taxonomy, $args );
		}

		/** @var decimal-int-string|null $tt_id */
		$tt_id = WP_Taxonomy_Gateway::find_term_taxonomy_id( $wpdb, $taxonomy, $term_id );

		if ( ! empty( $tt_id ) ) {
			return array(
				'term_id'          => $term_id,
				'term_taxonomy_id' => $tt_id,
			);
		}

		if ( false === WP_Taxonomy_Gateway::insert_term_taxonomy( $wpdb, compact( 'term_id', 'taxonomy', 'description', 'parent' ) + array( 'count' => 0 ) ) ) {
			return $create_error( 'db_insert_error', __( 'Could not insert term taxonomy into the database.' ), $wpdb->last_error );
		}

		$tt_id = (int) $wpdb->insert_id;

		/*
		 * Confidence check: if we just created a term with the same parent + taxonomy + slug but a higher term_id than
		 * an existing term, then we have unwittingly created a duplicate term. Delete the dupe, and use the term_id
		 * and term_taxonomy_id of the older term instead. Then return out of the function so that the "create" hooks
		 * are not fired.
		 */
		$duplicate_term = WP_Taxonomy_Gateway::find_duplicate_term( $wpdb, $slug, $parent, $taxonomy, $term_id, $tt_id );

		/**
		 * Filters the duplicate term check that takes place during term creation.
		 *
		 * Term parent + taxonomy + slug combinations are meant to be unique, and wp_insert_term()
		 * performs a last-minute confirmation of this uniqueness before allowing a new term
		 * to be created. Plugins with different uniqueness requirements may use this filter
		 * to bypass or modify the duplicate-term check.
		 *
		 * @since 5.1.0
		 *
		 * @param object $duplicate_term Duplicate term row from terms table, if found.
		 * @param string $term           Term being inserted.
		 * @param string $taxonomy       Taxonomy name.
		 * @param array  $args           Arguments passed to wp_insert_term().
		 * @param int    $tt_id          term_taxonomy_id for the newly created term.
		 */
		$duplicate_term = apply_filters( 'wp_insert_term_duplicate_term_check', $duplicate_term, $term, $taxonomy, $args, $tt_id );

		if ( $duplicate_term ) {
			WP_Taxonomy_Gateway::delete_term( $wpdb, $term_id );
			WP_Taxonomy_Gateway::delete_term_taxonomy( $wpdb, $tt_id );

			$term_id = (int) $duplicate_term->term_id;
			$tt_id   = (int) $duplicate_term->term_taxonomy_id;

			WP_Taxonomy_Functions::clean_term_cache( $wpdb, $_wp_suspend_cache_invalidation, $term_id, $taxonomy );
			return array(
				'term_id'          => $term_id,
				'term_taxonomy_id' => $tt_id,
			);
		}

		/**
		 * Fires immediately after a new term is created, before the term cache is cleaned.
		 *
		 * The {@see 'create_$taxonomy'} hook is also available for targeting a specific
		 * taxonomy.
		 *
		 * @since 2.3.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int    $term_id  Term ID.
		 * @param int    $tt_id    Term taxonomy ID.
		 * @param string $taxonomy Taxonomy slug.
		 * @param array  $args     Arguments passed to wp_insert_term().
		 */
		do_action( 'create_term', $term_id, $tt_id, $taxonomy, $args );

		/**
		 * Fires after a new term is created for a specific taxonomy.
		 *
		 * The dynamic portion of the hook name, `$taxonomy`, refers
		 * to the slug of the taxonomy the term was created for.
		 *
		 * Possible hook names include:
		 *
		 *  - `create_category`
		 *  - `create_post_tag`
		 *
		 * @since 2.3.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int   $term_id Term ID.
		 * @param int   $tt_id   Term taxonomy ID.
		 * @param array $args    Arguments passed to wp_insert_term().
		 */
		do_action( "create_{$taxonomy}", $term_id, $tt_id, $args );

		/**
		 * Filters the term ID after a new term is created.
		 *
		 * @since 2.3.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int   $term_id Term ID.
		 * @param int   $tt_id   Term taxonomy ID.
		 * @param array $args    Arguments passed to wp_insert_term().
		 */
		$term_id = apply_filters( 'term_id_filter', $term_id, $tt_id, $args );

		WP_Taxonomy_Functions::clean_term_cache( $wpdb, $_wp_suspend_cache_invalidation, $term_id, $taxonomy );

		/**
		 * Fires after a new term is created, and after the term cache has been cleaned.
		 *
		 * The {@see 'created_$taxonomy'} hook is also available for targeting a specific
		 * taxonomy.
		 *
		 * @since 2.3.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int    $term_id  Term ID.
		 * @param int    $tt_id    Term taxonomy ID.
		 * @param string $taxonomy Taxonomy slug.
		 * @param array  $args     Arguments passed to wp_insert_term().
		 */
		do_action( 'created_term', $term_id, $tt_id, $taxonomy, $args );

		/**
		 * Fires after a new term in a specific taxonomy is created, and after the term
		 * cache has been cleaned.
		 *
		 * The dynamic portion of the hook name, `$taxonomy`, refers to the taxonomy slug.
		 *
		 * Possible hook names include:
		 *
		 *  - `created_category`
		 *  - `created_post_tag`
		 *
		 * @since 2.3.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int   $term_id Term ID.
		 * @param int   $tt_id   Term taxonomy ID.
		 * @param array $args    Arguments passed to wp_insert_term().
		 */
		do_action( "created_{$taxonomy}", $term_id, $tt_id, $args );

		/**
		 * Fires after a term has been saved, and the term cache has been cleared.
		 *
		 * The {@see 'saved_$taxonomy'} hook is also available for targeting a specific
		 * taxonomy.
		 *
		 * @since 5.5.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int    $term_id  Term ID.
		 * @param int    $tt_id    Term taxonomy ID.
		 * @param string $taxonomy Taxonomy slug.
		 * @param bool   $update   Whether this is an existing term being updated.
		 * @param array  $args     Arguments passed to wp_insert_term().
		 */
		do_action( 'saved_term', $term_id, $tt_id, $taxonomy, false, $args );

		/**
		 * Fires after a term in a specific taxonomy has been saved, and the term
		 * cache has been cleared.
		 *
		 * The dynamic portion of the hook name, `$taxonomy`, refers to the taxonomy slug.
		 *
		 * Possible hook names include:
		 *
		 *  - `saved_category`
		 *  - `saved_post_tag`
		 *
		 * @since 5.5.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int   $term_id Term ID.
		 * @param int   $tt_id   Term taxonomy ID.
		 * @param bool  $update  Whether this is an existing term being updated.
		 * @param array $args    Arguments passed to wp_insert_term().
		 */
		do_action( "saved_{$taxonomy}", $term_id, $tt_id, false, $args );

		return array(
			'term_id'          => $term_id,
			'term_taxonomy_id' => $tt_id,
		);
	}

	public static function set_object_terms( &$wpdb, &$wp_taxonomies, &$_wp_suspend_cache_invalidation, $object_id, $terms, $taxonomy, $append = false, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$object_id = (int) $object_id;

		if ( ! WP_Taxonomy_Functions::taxonomy_exists( $wp_taxonomies, $taxonomy ) ) {
			return $create_error( 'invalid_taxonomy', __( 'Invalid taxonomy.' ) );
		}

		if ( empty( $terms ) ) {
			$terms = array();
		} elseif ( ! is_array( $terms ) ) {
			$terms = array( $terms );
		}

		if ( ! $append ) {
			$old_tt_ids = WP_Taxonomy_Functions::wp_get_object_terms(
				$object_id,
				$taxonomy,
				array(
					'fields'                 => 'tt_ids',
					'orderby'                => 'none',
					'update_term_meta_cache' => false,
				)
			);
		} else {
			$old_tt_ids = array();
		}

		$tt_ids     = array();
		$new_tt_ids = array();

		foreach ( (array) $terms as $term ) {
			if ( '' === trim( $term ) ) {
				continue;
			}

			$term_info = WP_Taxonomy_Functions::term_exists( $_wp_suspend_cache_invalidation, $term, $taxonomy );

			if ( ! $term_info ) {
				// Skip if a non-existent term ID is passed.
				if ( is_int( $term ) ) {
					continue;
				}

				$term_info = WP_Taxonomy_Functions::wp_insert_term( $wpdb, $wp_taxonomies, $_wp_suspend_cache_invalidation, $term, $taxonomy, create_error: $create_error );
			}

			if ( WP_Load_Functions::is_wp_error( $term_info ) ) {
				return $term_info;
			}

			$tt_id    = $term_info['term_taxonomy_id'];
			$tt_ids[] = $tt_id;

			if ( WP_Taxonomy_Gateway::find_relationship( $wpdb, $object_id, $tt_id ) ) {
				continue;
			}

			/**
			 * Fires immediately before an object-term relationship is added.
			 *
			 * @since 2.9.0
			 * @since 4.7.0 Added the `$taxonomy` parameter.
			 *
			 * @param int    $object_id Object ID.
			 * @param int    $tt_id     Term taxonomy ID.
			 * @param string $taxonomy  Taxonomy slug.
			 */
			do_action( 'add_term_relationship', $object_id, $tt_id, $taxonomy );

			WP_Taxonomy_Gateway::insert_relationship( $wpdb, $object_id, $tt_id );

			/**
			 * Fires immediately after an object-term relationship is added.
			 *
			 * @since 2.9.0
			 * @since 4.7.0 Added the `$taxonomy` parameter.
			 *
			 * @param int    $object_id Object ID.
			 * @param int    $tt_id     Term taxonomy ID.
			 * @param string $taxonomy  Taxonomy slug.
			 */
			do_action( 'added_term_relationship', $object_id, $tt_id, $taxonomy );

			$new_tt_ids[] = $tt_id;
		}

		if ( $new_tt_ids ) {
			WP_Taxonomy_Functions::wp_update_term_count( $new_tt_ids, $taxonomy );
		}

		if ( ! $append ) {
			$delete_tt_ids = array_diff( $old_tt_ids, $tt_ids );

			if ( $delete_tt_ids ) {
				$delete_term_ids = WP_Taxonomy_Gateway::find_term_ids_by_relationship_taxonomy( $wpdb, $taxonomy, $delete_tt_ids );
				$delete_term_ids = array_map( 'intval', $delete_term_ids );

				$remove = WP_Taxonomy_Functions::wp_remove_object_terms( $wpdb, $wp_taxonomies, $_wp_suspend_cache_invalidation, $object_id, $delete_term_ids, $taxonomy, create_error: $create_error );
				if ( WP_Load_Functions::is_wp_error( $remove ) ) {
					return $remove;
				}
			}
		}

		$t = WP_Taxonomy_Functions::get_taxonomy( $wp_taxonomies, $taxonomy );

		if ( ! $append && isset( $t->sort ) && $t->sort ) {
			$ordered_tt_ids = array();

			$final_tt_ids = WP_Taxonomy_Functions::wp_get_object_terms(
				$object_id,
				$taxonomy,
				array(
					'fields'                 => 'tt_ids',
					'update_term_meta_cache' => false,
				)
			);

			foreach ( $tt_ids as $tt_id ) {
				if ( in_array( (int) $tt_id, $final_tt_ids, true ) ) {
					$ordered_tt_ids[] = $tt_id;
				}
			}

			if ( $ordered_tt_ids ) {
				if ( false === WP_Taxonomy_Gateway::write_relationship_order( $wpdb, $object_id, $ordered_tt_ids ) ) {
					return $create_error( 'db_insert_error', __( 'Could not insert term relationship into the database.' ), $wpdb->last_error );
				}
			}
		}

		wp_cache_delete( $object_id, $taxonomy . '_relationships' );
		WP_Taxonomy_Functions::wp_cache_set_terms_last_changed();

		/**
		 * Fires after an object's terms have been set.
		 *
		 * @since 2.8.0
		 *
		 * @param int    $object_id  Object ID.
		 * @param array  $terms      An array of object term IDs or slugs.
		 * @param array  $tt_ids     An array of term taxonomy IDs.
		 * @param string $taxonomy   Taxonomy slug.
		 * @param bool   $append     Whether to append new terms to the old terms.
		 * @param array  $old_tt_ids Old array of term taxonomy IDs.
		 */
		do_action( 'set_object_terms', $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids );

		return $tt_ids;
	}

	public static function remove_object_terms( &$wpdb, &$wp_taxonomies, &$_wp_suspend_cache_invalidation, $object_id, $terms, $taxonomy, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$object_id = (int) $object_id;

		if ( ! WP_Taxonomy_Functions::taxonomy_exists( $wp_taxonomies, $taxonomy ) ) {
			return $create_error( 'invalid_taxonomy', __( 'Invalid taxonomy.' ) );
		}

		if ( ! is_array( $terms ) ) {
			$terms = array( $terms );
		}

		$tt_ids = array();

		foreach ( (array) $terms as $term ) {
			if ( '' === trim( $term ) ) {
				continue;
			}

			$term_info = WP_Taxonomy_Functions::term_exists( $_wp_suspend_cache_invalidation, $term, $taxonomy );
			if ( ! $term_info ) {
				// Skip if a non-existent term ID is passed.
				if ( is_int( $term ) ) {
					continue;
				}
			}

			if ( WP_Load_Functions::is_wp_error( $term_info ) ) {
				return $term_info;
			}

			$tt_ids[] = $term_info['term_taxonomy_id'];
		}

		if ( $tt_ids ) {
			/**
			 * Fires immediately before an object-term relationship is deleted.
			 *
			 * @since 2.9.0
			 * @since 4.7.0 Added the `$taxonomy` parameter.
			 *
			 * @param int    $object_id Object ID.
			 * @param array  $tt_ids    An array of term taxonomy IDs.
			 * @param string $taxonomy  Taxonomy slug.
			 */
			do_action( 'delete_term_relationships', $object_id, $tt_ids, $taxonomy );

			$deleted = WP_Taxonomy_Gateway::delete_relationships( $wpdb, $object_id, $tt_ids );

			wp_cache_delete( $object_id, $taxonomy . '_relationships' );
			WP_Taxonomy_Functions::wp_cache_set_terms_last_changed();

			/**
			 * Fires immediately after an object-term relationship is deleted.
			 *
			 * @since 2.9.0
			 * @since 4.7.0 Added the `$taxonomy` parameter.
			 *
			 * @param int    $object_id Object ID.
			 * @param array  $tt_ids    An array of term taxonomy IDs.
			 * @param string $taxonomy  Taxonomy slug.
			 */
			do_action( 'deleted_term_relationships', $object_id, $tt_ids, $taxonomy );

			WP_Taxonomy_Functions::wp_update_term_count( $tt_ids, $taxonomy );

			return (bool) $deleted;
		}

		return false;
	}

	public static function update( &$wpdb, &$wp_taxonomies, &$_wp_suspend_cache_invalidation, $term_id, $taxonomy, $args = array(), ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		if ( ! WP_Taxonomy_Functions::taxonomy_exists( $wp_taxonomies, $taxonomy ) ) {
			return $create_error( 'invalid_taxonomy', __( 'Invalid taxonomy.' ) );
		}

		$term_id = (int) $term_id;

		// First, get all of the original args.
		$term = WP_Taxonomy_Functions::get_term( $term_id, $taxonomy, create_error: $create_error );

		if ( WP_Load_Functions::is_wp_error( $term ) ) {
			return $term;
		}

		if ( ! $term ) {
			return $create_error( 'invalid_term', __( 'Empty Term.' ) );
		}

		$term = (array) $term->data;

		// Escape data pulled from DB.
		$term = WP_Formatting_Functions::wp_slash( $term );

		// Merge old and new args with new args overwriting old ones.
		$args = array_merge( $term, $args );

		$defaults    = array(
			'alias_of'    => '',
			'description' => '',
			'parent'      => 0,
			'slug'        => '',
		);
		$args        = WP_Functions_Functions::wp_parse_args( $args, $defaults );
		$args        = WP_Taxonomy_Functions::sanitize_term( $args, $taxonomy, 'db' );
		$parsed_args = $args;

		// expected_slashed ($name)
		$name        = WP_Formatting_Functions::wp_unslash( $args['name'] );
		$description = WP_Formatting_Functions::wp_unslash( $args['description'] );

		$parsed_args['name']        = $name;
		$parsed_args['description'] = $description;

		if ( '' === trim( $name ) ) {
			return $create_error( 'empty_term_name', __( 'A name is required for this term.' ) );
		}

		if ( (int) $parsed_args['parent'] > 0 && ! WP_Taxonomy_Functions::term_exists( $_wp_suspend_cache_invalidation, (int) $parsed_args['parent'] ) ) {
			return $create_error( 'missing_parent', __( 'Parent term does not exist.' ) );
		}

		$empty_slug = false;
		if ( empty( $args['slug'] ) ) {
			$empty_slug = true;
			$slug       = WP_Formatting_Functions::sanitize_title( $name );
		} else {
			$slug = $args['slug'];
		}

		$parsed_args['slug'] = $slug;

		$term_group = $parsed_args['term_group'] ?? 0;
		if ( $args['alias_of'] ) {
			$alias = WP_Taxonomy_Functions::get_term_by( 'slug', $args['alias_of'], $taxonomy );
			if ( ! empty( $alias->term_group ) ) {
				// The alias we want is already in a group, so let's use that one.
				$term_group = $alias->term_group;
			} elseif ( ! empty( $alias->term_id ) ) {
				/*
				 * The alias is not in a group, so we create a new one
				 * and add the alias to it.
				 */
				$term_group = WP_Taxonomy_Gateway::get_max_term_group( $wpdb ) + 1;

				WP_Taxonomy_Functions::wp_update_term(
					$wpdb, $wp_taxonomies, $_wp_suspend_cache_invalidation,
					$alias->term_id,
					$taxonomy,
					array(
						'term_group' => $term_group,
					)
				);
			}

			$parsed_args['term_group'] = $term_group;
		}

		/**
		 * Filters the term parent.
		 *
		 * Hook to this filter to see if it will cause a hierarchy loop.
		 *
		 * @since 3.1.0
		 *
		 * @param int    $parent_term ID of the parent term.
		 * @param int    $term_id     Term ID.
		 * @param string $taxonomy    Taxonomy slug.
		 * @param array  $parsed_args An array of potentially altered update arguments for the given term.
		 * @param array  $args        Arguments passed to wp_update_term().
		 */
		$parent = (int) apply_filters( 'wp_update_term_parent', $args['parent'], $term_id, $taxonomy, $parsed_args, $args );

		// Check for duplicate slug.
		$duplicate = WP_Taxonomy_Functions::get_term_by( 'slug', $slug, $taxonomy );
		if ( $duplicate && $duplicate->term_id !== $term_id ) {
			/*
			 * If an empty slug was passed or the parent changed, reset the slug to something unique.
			 * Otherwise, bail.
			 */
			if ( $empty_slug || ( $parent !== (int) $term['parent'] ) ) {
				$slug = WP_Taxonomy_Functions::wp_unique_term_slug( $wpdb, $_wp_suspend_cache_invalidation, $slug, (object) $args );
			} else {
				/* translators: %s: Taxonomy term slug. */
				return $create_error( 'duplicate_term_slug', sprintf( __( 'The slug &#8220;%s&#8221; is already in use by another term.' ), $slug ) );
			}
		}

		$tt_id = (int) WP_Taxonomy_Gateway::find_term_taxonomy_id( $wpdb, $taxonomy, $term_id );

		// Check whether this is a shared term that needs splitting.
		$_term_id = WP_Taxonomy_Functions::_split_shared_term( $wpdb, $_wp_suspend_cache_invalidation, $term_id, $tt_id, create_error: $create_error );
		if ( ! WP_Load_Functions::is_wp_error( $_term_id ) ) {
			$term_id = $_term_id;
		}

		/**
		 * Fires immediately before the given terms are edited.
		 *
		 * @since 2.9.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int    $term_id  Term ID.
		 * @param string $taxonomy Taxonomy slug.
		 * @param array  $args     Arguments passed to wp_update_term().
		 */
		do_action( 'edit_terms', $term_id, $taxonomy, $args );

		$data = compact( 'name', 'slug', 'term_group' );

		/**
		 * Filters term data before it is updated in the database.
		 *
		 * @since 4.7.0
		 *
		 * @param array  $data     Term data to be updated.
		 * @param int    $term_id  Term ID.
		 * @param string $taxonomy Taxonomy slug.
		 * @param array  $args     Arguments passed to wp_update_term().
		 */
		$data = apply_filters( 'wp_update_term_data', $data, $term_id, $taxonomy, $args );

		WP_Taxonomy_Gateway::update_term( $wpdb, $term_id, $data );

		if ( empty( $slug ) ) {
			$slug = WP_Formatting_Functions::sanitize_title( $name, $term_id );
			WP_Taxonomy_Gateway::update_term( $wpdb, $term_id, compact( 'slug' ) );
		}

		/**
		 * Fires immediately after a term is updated in the database, but before its
		 * term-taxonomy relationship is updated.
		 *
		 * @since 2.9.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int    $term_id  Term ID.
		 * @param string $taxonomy Taxonomy slug.
		 * @param array  $args     Arguments passed to wp_update_term().
		 */
		do_action( 'edited_terms', $term_id, $taxonomy, $args );

		/**
		 * Fires immediate before a term-taxonomy relationship is updated.
		 *
		 * @since 2.9.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int    $tt_id    Term taxonomy ID.
		 * @param string $taxonomy Taxonomy slug.
		 * @param array  $args     Arguments passed to wp_update_term().
		 */
		do_action( 'edit_term_taxonomy', $tt_id, $taxonomy, $args );

		WP_Taxonomy_Gateway::update_term_taxonomy( $wpdb, $tt_id, compact( 'term_id', 'taxonomy', 'description', 'parent' ) );

		/**
		 * Fires immediately after a term-taxonomy relationship is updated.
		 *
		 * @since 2.9.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int    $tt_id    Term taxonomy ID.
		 * @param string $taxonomy Taxonomy slug.
		 * @param array  $args     Arguments passed to wp_update_term().
		 */
		do_action( 'edited_term_taxonomy', $tt_id, $taxonomy, $args );

		/**
		 * Fires after a term has been updated, but before the term cache has been cleaned.
		 *
		 * The {@see 'edit_$taxonomy'} hook is also available for targeting a specific
		 * taxonomy.
		 *
		 * @since 2.3.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int    $term_id  Term ID.
		 * @param int    $tt_id    Term taxonomy ID.
		 * @param string $taxonomy Taxonomy slug.
		 * @param array  $args     Arguments passed to wp_update_term().
		 */
		do_action( 'edit_term', $term_id, $tt_id, $taxonomy, $args );

		/**
		 * Fires after a term in a specific taxonomy has been updated, but before the term
		 * cache has been cleaned.
		 *
		 * The dynamic portion of the hook name, `$taxonomy`, refers to the taxonomy slug.
		 *
		 * Possible hook names include:
		 *
		 *  - `edit_category`
		 *  - `edit_post_tag`
		 *
		 * @since 2.3.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int   $term_id Term ID.
		 * @param int   $tt_id   Term taxonomy ID.
		 * @param array $args    Arguments passed to wp_update_term().
		 */
		do_action( "edit_{$taxonomy}", $term_id, $tt_id, $args );

		/** This filter is documented in wp-includes/taxonomy.php */
		$term_id = apply_filters( 'term_id_filter', $term_id, $tt_id, $args );

		WP_Taxonomy_Functions::clean_term_cache( $wpdb, $_wp_suspend_cache_invalidation, $term_id, $taxonomy );

		/**
		 * Fires after a term has been updated, and the term cache has been cleaned.
		 *
		 * The {@see 'edited_$taxonomy'} hook is also available for targeting a specific
		 * taxonomy.
		 *
		 * @since 2.3.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int    $term_id  Term ID.
		 * @param int    $tt_id    Term taxonomy ID.
		 * @param string $taxonomy Taxonomy slug.
		 * @param array  $args     Arguments passed to wp_update_term().
		 */
		do_action( 'edited_term', $term_id, $tt_id, $taxonomy, $args );

		/**
		 * Fires after a term for a specific taxonomy has been updated, and the term
		 * cache has been cleaned.
		 *
		 * The dynamic portion of the hook name, `$taxonomy`, refers to the taxonomy slug.
		 *
		 * Possible hook names include:
		 *
		 *  - `edited_category`
		 *  - `edited_post_tag`
		 *
		 * @since 2.3.0
		 * @since 6.1.0 The `$args` parameter was added.
		 *
		 * @param int   $term_id Term ID.
		 * @param int   $tt_id   Term taxonomy ID.
		 * @param array $args    Arguments passed to wp_update_term().
		 */
		do_action( "edited_{$taxonomy}", $term_id, $tt_id, $args );

		/** This action is documented in wp-includes/taxonomy.php */
		do_action( 'saved_term', $term_id, $tt_id, $taxonomy, true, $args );

		/** This action is documented in wp-includes/taxonomy.php */
		do_action( "saved_{$taxonomy}", $term_id, $tt_id, true, $args );

		return array(
			'term_id'          => $term_id,
			'term_taxonomy_id' => $tt_id,
		);
	}
}
