<?php
/**
 * Implements functions declared in nav-menu.php.
 *
 * @package WordPress
 */

class WP_Admin_Nav_Menu_Functions {
	/** @see _wp_ajax_menu_quick_search() */
	public static function _wp_ajax_menu_quick_search( $request = array() ) {
		$args            = array();
		$type            = $request['type'] ?? '';
		$object_type     = $request['object_type'] ?? '';
		$query           = $request['q'] ?? '';
		$response_format = $request['response-format'] ?? '';

		if ( ! $response_format || ! in_array( $response_format, array( 'json', 'markup' ), true ) ) {
			$response_format = 'json';
		}

		if ( 'markup' === $response_format ) {
			$args['walker'] = new Walker_Nav_Menu_Checklist();
		}

		if ( 'get-post-item' === $type ) {
			if ( post_type_exists( $object_type ) ) {
				if ( isset( $request['ID'] ) ) {
					$object_id = (int) $request['ID'];

					if ( 'markup' === $response_format ) {
						echo walk_nav_menu_tree(
							array_map( 'wp_setup_nav_menu_item', array( get_post( $object_id ) ) ),
							0,
							(object) $args
						);
					} elseif ( 'json' === $response_format ) {
						echo wp_json_encode(
							array(
								'ID'         => $object_id,
								'post_title' => get_the_title( $object_id ),
								'post_type'  => get_post_type( $object_id ),
							)
						);
						echo "\n";
					}
				}
			} elseif ( taxonomy_exists( $object_type ) ) {
				if ( isset( $request['ID'] ) ) {
					$object_id = (int) $request['ID'];

					if ( 'markup' === $response_format ) {
						echo walk_nav_menu_tree(
							array_map( 'wp_setup_nav_menu_item', array( get_term( $object_id, $object_type ) ) ),
							0,
							(object) $args
						);
					} elseif ( 'json' === $response_format ) {
						$post_obj = get_term( $object_id, $object_type );
						echo wp_json_encode(
							array(
								'ID'         => $object_id,
								'post_title' => $post_obj->name,
								'post_type'  => $object_type,
							)
						);
						echo "\n";
					}
				}
			}
		} elseif ( preg_match( '/quick-search-(posttype|taxonomy)-([a-zA-Z0-9_-]*\b)/', $type, $matches ) ) {
			if ( 'posttype' === $matches[1] && get_post_type_object( $matches[2] ) ) {
				$post_type_obj = _wp_nav_menu_meta_box_object( get_post_type_object( $matches[2] ) );
				$query_args    = array(
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'posts_per_page'         => 10,
					'post_type'              => $matches[2],
					's'                      => $query,
					'search_columns'         => array( 'post_title' ),
				);
				/**
				 * Filter the menu quick search arguments.
				 *
				 * @since 6.9.0
				 *
				 * @param array $args {
				 *     Menu quick search arguments.
				 *
				 *     @type boolean      $no_found_rows          Whether to return found rows data. Default true.
				 *     @type boolean      $update_post_meta_cache Whether to update post meta cache. Default false.
				 *     @type boolean      $update_post_term_cache Whether to update post term cache. Default false.
				 *     @type int          $posts_per_page         Number of posts to return. Default 10.
				 *     @type string       $post_type              Type of post to return.
				 *     @type string       $s                      Search query.
				 *     @type array        $search_columns         Which post table columns to query.
				 * }
				*/
				$query_args = apply_filters( 'wp_ajax_menu_quick_search_args', $query_args );
				$args       = array_merge( $args, $query_args );

				if ( isset( $post_type_obj->_default_query ) ) {
					$args = array_merge( $args, (array) $post_type_obj->_default_query );
				}

				$search_results_query = new WP_Query( $args );
				if ( ! $search_results_query->have_posts() ) {
					return;
				}

				while ( $search_results_query->have_posts() ) {
					$post = $search_results_query->next_post();

					if ( 'markup' === $response_format ) {
						$var_by_ref = $post->ID;
						echo walk_nav_menu_tree(
							array_map( 'wp_setup_nav_menu_item', array( get_post( $var_by_ref ) ) ),
							0,
							(object) $args
						);
					} elseif ( 'json' === $response_format ) {
						echo wp_json_encode(
							array(
								'ID'         => $post->ID,
								'post_title' => get_the_title( $post->ID ),
								'post_type'  => $matches[2],
							)
						);
						echo "\n";
					}
				}
			} elseif ( 'taxonomy' === $matches[1] ) {
				$terms = get_terms(
					array(
						'taxonomy'   => $matches[2],
						'name__like' => $query,
						'number'     => 10,
						'hide_empty' => false,
					)
				);

				if ( empty( $terms ) || is_wp_error( $terms ) ) {
					return;
				}

				foreach ( (array) $terms as $term ) {
					if ( 'markup' === $response_format ) {
						echo walk_nav_menu_tree(
							array_map( 'wp_setup_nav_menu_item', array( $term ) ),
							0,
							(object) $args
						);
					} elseif ( 'json' === $response_format ) {
						echo wp_json_encode(
							array(
								'ID'         => $term->term_id,
								'post_title' => $term->name,
								'post_type'  => $matches[2],
							)
						);
						echo "\n";
					}
				}
			}
		}
	}

	/** @see wp_nav_menu_setup() */
	public static function wp_nav_menu_setup() {
		// Register meta boxes.
		wp_nav_menu_post_type_meta_boxes();
		add_meta_box(
			'add-custom-links',
			__( 'Custom Links' ),
			'wp_nav_menu_item_link_meta_box',
			'nav-menus',
			'side',
			'default'
		);
		wp_nav_menu_taxonomy_meta_boxes();

		// Register advanced menu items (columns).
		add_filter( 'manage_nav-menus_columns', 'wp_nav_menu_manage_columns' );

		// If first time editing, disable advanced items by default.
		if ( false === get_user_option( 'managenav-menuscolumnshidden' ) ) {
			$user = wp_get_current_user();
			update_user_meta(
				$user->ID,
				'managenav-menuscolumnshidden',
				array(
					0 => 'link-target',
					1 => 'css-classes',
					2 => 'xfn',
					3 => 'description',
					4 => 'title-attribute',
				)
			);
		}
	}

	/** @see wp_initial_nav_menu_meta_boxes() */
	public static function wp_initial_nav_menu_meta_boxes() {
		global $wp_meta_boxes;

		if ( get_user_option( 'metaboxhidden_nav-menus' ) !== false || ! is_array( $wp_meta_boxes ) ) {
			return;
		}

		$initial_meta_boxes = array( 'add-post-type-page', 'add-post-type-post', 'add-custom-links', 'add-category' );
		$hidden_meta_boxes  = array();

		foreach ( array_keys( $wp_meta_boxes['nav-menus'] ) as $context ) {
			foreach ( array_keys( $wp_meta_boxes['nav-menus'][ $context ] ) as $priority ) {
				foreach ( $wp_meta_boxes['nav-menus'][ $context ][ $priority ] as $box ) {
					if ( in_array( $box['id'], $initial_meta_boxes, true ) ) {
						unset( $box['id'] );
					} else {
						$hidden_meta_boxes[] = $box['id'];
					}
				}
			}
		}

		$user = wp_get_current_user();
		update_user_meta( $user->ID, 'metaboxhidden_nav-menus', $hidden_meta_boxes );
	}

	/** @see wp_nav_menu_post_type_meta_boxes() */
	public static function wp_nav_menu_post_type_meta_boxes() {
		$post_types = get_post_types( array( 'show_in_nav_menus' => true ), 'object' );

		if ( ! $post_types ) {
			return;
		}

		foreach ( $post_types as $post_type ) {
			/**
			 * Filters whether a menu items meta box will be added for the current
			 * object type.
			 *
			 * If a falsey value is returned instead of an object, the menu items
			 * meta box for the current meta box object will not be added.
			 *
			 * @since 3.0.0
			 *
			 * @param WP_Post_Type|false $post_type The current object to add a menu items
			 *                                      meta box for.
			 */
			$post_type = apply_filters( 'nav_menu_meta_box_object', $post_type );

			if ( $post_type ) {
				$id = $post_type->name;
				// Give pages a higher priority.
				$priority = ( 'page' === $post_type->name ? 'core' : 'default' );
				add_meta_box(
					"add-post-type-{$id}",
					$post_type->labels->name,
					'wp_nav_menu_item_post_type_meta_box',
					'nav-menus',
					'side',
					$priority,
					$post_type
				);
			}
		}
	}

	/** @see wp_nav_menu_taxonomy_meta_boxes() */
	public static function wp_nav_menu_taxonomy_meta_boxes() {
		$taxonomies = get_taxonomies( array( 'show_in_nav_menus' => true ), 'object' );

		if ( ! $taxonomies ) {
			return;
		}

		foreach ( $taxonomies as $tax ) {
			/** This filter is documented in wp-admin/includes/nav-menu.php */
			$tax = apply_filters( 'nav_menu_meta_box_object', $tax );

			if ( $tax ) {
				$id = $tax->name;
				add_meta_box(
					"add-{$id}",
					$tax->labels->name,
					'wp_nav_menu_item_taxonomy_meta_box',
					'nav-menus',
					'side',
					'default',
					$tax
				);
			}
		}
	}

	/** @see wp_nav_menu_disabled_check() */
	public static function wp_nav_menu_disabled_check( $nav_menu_selected_id, $display = true ) {
		global $one_theme_location_no_menus;

		if ( $one_theme_location_no_menus ) {
			return false;
		}

		return disabled( $nav_menu_selected_id, 0, $display );
	}

	/** @see wp_save_nav_menu_items() */
	public static function wp_save_nav_menu_items( $menu_id = 0, $menu_data = array() ) {
		$menu_id     = (int) $menu_id;
		$items_saved = array();

		if ( 0 === $menu_id || is_nav_menu( $menu_id ) ) {

			// Loop through all the menu items' POST values.
			foreach ( (array) $menu_data as $_possible_db_id => $_item_object_data ) {
				if (
					// Checkbox is not checked.
					empty( $_item_object_data['menu-item-object-id'] ) &&
					(
						// And item type either isn't set.
						! isset( $_item_object_data['menu-item-type'] ) ||
						// Or URL is the default.
						in_array( $_item_object_data['menu-item-url'], array( 'https://', 'http://', '' ), true ) ||
						// Or it's not a custom menu item (but not the custom home page).
						! ( 'custom' === $_item_object_data['menu-item-type'] && ! isset( $_item_object_data['menu-item-db-id'] ) ) ||
						// Or it *is* a custom menu item that already exists.
						! empty( $_item_object_data['menu-item-db-id'] )
					)
				) {
					// Then this potential menu item is not getting added to this menu.
					continue;
				}

				// If this possible menu item doesn't actually have a menu database ID yet.
				if (
					empty( $_item_object_data['menu-item-db-id'] ) ||
					( 0 > $_possible_db_id ) ||
					$_possible_db_id !== (int) $_item_object_data['menu-item-db-id']
				) {
					$_actual_db_id = 0;
				} else {
					$_actual_db_id = (int) $_item_object_data['menu-item-db-id'];
				}

				$args = array(
					'menu-item-db-id'       => $_item_object_data['menu-item-db-id'] ?? '',
					'menu-item-object-id'   => $_item_object_data['menu-item-object-id'] ?? '',
					'menu-item-object'      => $_item_object_data['menu-item-object'] ?? '',
					'menu-item-parent-id'   => $_item_object_data['menu-item-parent-id'] ?? '',
					'menu-item-position'    => $_item_object_data['menu-item-position'] ?? '',
					'menu-item-type'        => $_item_object_data['menu-item-type'] ?? '',
					'menu-item-title'       => $_item_object_data['menu-item-title'] ?? '',
					'menu-item-url'         => $_item_object_data['menu-item-url'] ?? '',
					'menu-item-description' => $_item_object_data['menu-item-description'] ?? '',
					'menu-item-attr-title'  => $_item_object_data['menu-item-attr-title'] ?? '',
					'menu-item-target'      => $_item_object_data['menu-item-target'] ?? '',
					'menu-item-classes'     => $_item_object_data['menu-item-classes'] ?? '',
					'menu-item-xfn'         => $_item_object_data['menu-item-xfn'] ?? '',
				);

				$items_saved[] = wp_update_nav_menu_item( $menu_id, $_actual_db_id, $args );

			}
		}

		return $items_saved;
	}

	/** @see _wp_nav_menu_meta_box_object() */
	public static function _wp_nav_menu_meta_box_object( $data_object = null ) {
		if ( isset( $data_object->name ) ) {

			if ( 'page' === $data_object->name ) {
				$data_object->_default_query = array(
					'orderby'     => 'menu_order title',
					'post_status' => 'publish',
				);

				// Posts should show only published items.
			} elseif ( 'post' === $data_object->name ) {
				$data_object->_default_query = array(
					'post_status' => 'publish',
				);

				// Categories should be in reverse chronological order.
			} elseif ( 'category' === $data_object->name ) {
				$data_object->_default_query = array(
					'orderby' => 'id',
					'order'   => 'DESC',
				);

				// Custom post types should show only published items.
			} else {
				$data_object->_default_query = array(
					'post_status' => 'publish',
				);
			}
		}

		return $data_object;
	}

	/** @see wp_get_nav_menu_to_edit() */
	public static function wp_get_nav_menu_to_edit( $menu_id = 0 ) {
		$menu = wp_get_nav_menu_object( $menu_id );

		// If the menu exists, get its items.
		if ( is_nav_menu( $menu ) ) {
			$menu_items = wp_get_nav_menu_items( $menu->term_id, array( 'post_status' => 'any' ) );
			$result     = '<div id="menu-instructions" class="post-body-plain';
			$result    .= ( ! empty( $menu_items ) ) ? ' menu-instructions-inactive">' : '">';
			$result    .= '<p>' . __( 'Add menu items from the column on the left.' ) . '</p>';
			$result    .= '</div>';

			if ( empty( $menu_items ) ) {
				return $result . ' <ul class="menu" id="menu-to-edit"> </ul>';
			}

			/**
			 * Filters the Walker class used when adding nav menu items.
			 *
			 * @since 3.0.0
			 *
			 * @param string $class   The walker class to use. Default 'Walker_Nav_Menu_Edit'.
			 * @param int    $menu_id ID of the menu being rendered.
			 */
			$walker_class_name = apply_filters( 'wp_edit_nav_menu_walker', 'Walker_Nav_Menu_Edit', $menu_id );

			if ( class_exists( $walker_class_name ) ) {
				$walker = new $walker_class_name();
			} else {
				return new WP_Error(
					'menu_walker_not_exist',
					sprintf(
						/* translators: %s: Walker class name. */
						__( 'The Walker class named %s does not exist.' ),
						'<strong>' . $walker_class_name . '</strong>'
					)
				);
			}

			$some_pending_menu_items = false;
			$some_invalid_menu_items = false;

			foreach ( (array) $menu_items as $menu_item ) {
				if ( isset( $menu_item->post_status ) && 'draft' === $menu_item->post_status ) {
					$some_pending_menu_items = true;
				}
				if ( ! empty( $menu_item->_invalid ) ) {
					$some_invalid_menu_items = true;
				}
			}

			if ( $some_pending_menu_items ) {
				$message     = __( 'Click Save Menu to make pending menu items public.' );
				$notice_args = array(
					'type'               => 'info',
					'additional_classes' => array( 'notice-alt', 'inline' ),
				);
				$result     .= wp_get_admin_notice( $message, $notice_args );
			}

			if ( $some_invalid_menu_items ) {
				$message     = __( 'There are some invalid menu items. Please check or delete them.' );
				$notice_args = array(
					'type'               => 'error',
					'additional_classes' => array( 'notice-alt', 'inline' ),
				);
				$result     .= wp_get_admin_notice( $message, $notice_args );
			}

			$result .= '<ul class="menu" id="menu-to-edit"> ';
			$result .= walk_nav_menu_tree(
				array_map( 'wp_setup_nav_menu_item', $menu_items ),
				0,
				(object) array( 'walker' => $walker )
			);
			$result .= ' </ul> ';

			return $result;
		} elseif ( is_wp_error( $menu ) ) {
			return $menu;
		}

		return null;
	}

	/** @see wp_nav_menu_manage_columns() */
	public static function wp_nav_menu_manage_columns() {
		return array(
			'_title'          => __( 'Show advanced menu properties' ),
			'cb'              => '<input type="checkbox" />',
			'link-target'     => __( 'Link Target' ),
			'title-attribute' => __( 'Title Attribute' ),
			'css-classes'     => __( 'CSS Classes' ),
			'xfn'             => __( 'Link Relationship (XFN)' ),
			'description'     => __( 'Description' ),
		);
	}

	/** @see _wp_delete_orphaned_draft_menu_items() */
	public static function _wp_delete_orphaned_draft_menu_items() {
		global $wpdb;

		$delete_timestamp = time() - ( DAY_IN_SECONDS * EMPTY_TRASH_DAYS );

		// Delete orphaned draft menu items.
		$menu_items_to_delete = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM $wpdb->posts AS p
			LEFT JOIN $wpdb->postmeta AS m ON p.ID = m.post_id
			WHERE post_type = 'nav_menu_item' AND post_status = 'draft'
			AND meta_key = '_menu_item_orphaned' AND meta_value < %d",
				$delete_timestamp
			)
		);

		foreach ( (array) $menu_items_to_delete as $menu_item_id ) {
			wp_delete_post( $menu_item_id, true );
		}
	}

	/** @see wp_nav_menu_update_menu_items() */
	public static function wp_nav_menu_update_menu_items( $nav_menu_selected_id, $nav_menu_selected_title ) {
		$unsorted_menu_items = wp_get_nav_menu_items(
			$nav_menu_selected_id,
			array(
				'orderby'     => 'ID',
				'output'      => ARRAY_A,
				'output_key'  => 'ID',
				'post_status' => 'draft,publish',
			)
		);

		$messages   = array();
		$menu_items = array();

		// Index menu items by DB ID.
		foreach ( $unsorted_menu_items as $_item ) {
			$menu_items[ $_item->db_id ] = $_item;
		}

		$post_fields = array(
			'menu-item-db-id',
			'menu-item-object-id',
			'menu-item-object',
			'menu-item-parent-id',
			'menu-item-position',
			'menu-item-type',
			'menu-item-title',
			'menu-item-url',
			'menu-item-description',
			'menu-item-attr-title',
			'menu-item-target',
			'menu-item-classes',
			'menu-item-xfn',
		);

		wp_defer_term_counting( true );

		// Loop through all the menu items' POST variables.
		if ( ! empty( $_POST['menu-item-db-id'] ) ) {
			foreach ( (array) $_POST['menu-item-db-id'] as $_key => $k ) {

				// Menu item title can't be blank.
				if ( ! isset( $_POST['menu-item-title'][ $_key ] ) || '' === $_POST['menu-item-title'][ $_key ] ) {
					continue;
				}

				$args = array();
				foreach ( $post_fields as $field ) {
					$args[ $field ] = $_POST[ $field ][ $_key ] ?? '';
				}

				$menu_item_db_id = wp_update_nav_menu_item(
					$nav_menu_selected_id,
					( (int) $_POST['menu-item-db-id'][ $_key ] !== $_key ? 0 : $_key ),
					$args
				);

				if ( is_wp_error( $menu_item_db_id ) ) {
					$messages[] = wp_get_admin_notice(
						$menu_item_db_id->get_error_message(),
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'error' ),
						)
					);
				} else {
					unset( $menu_items[ $menu_item_db_id ] );
				}
			}
		}

		// Remove menu items from the menu that weren't in $_POST.
		if ( ! empty( $menu_items ) ) {
			foreach ( array_keys( $menu_items ) as $menu_item_id ) {
				if ( is_nav_menu_item( $menu_item_id ) ) {
					wp_delete_post( $menu_item_id );
				}
			}
		}

		// Store 'auto-add' pages.
		$auto_add        = ! empty( $_POST['auto-add-pages'] );
		$nav_menu_option = (array) get_option( 'nav_menu_options' );

		$nav_menu_option['auto_add'] ??= array();

		if ( $auto_add ) {
			if ( ! in_array( $nav_menu_selected_id, $nav_menu_option['auto_add'], true ) ) {
				$nav_menu_option['auto_add'][] = $nav_menu_selected_id;
			}
		} else {
			$key = array_search( $nav_menu_selected_id, $nav_menu_option['auto_add'], true );
			if ( false !== $key ) {
				unset( $nav_menu_option['auto_add'][ $key ] );
			}
		}

		// Remove non-existent/deleted menus.
		$nav_menu_option['auto_add'] = array_intersect(
			$nav_menu_option['auto_add'],
			wp_get_nav_menus( array( 'fields' => 'ids' ) )
		);

		update_option( 'nav_menu_options', $nav_menu_option, false );

		wp_defer_term_counting( false );

		/** This action is documented in wp-includes/nav-menu.php */
		do_action( 'wp_update_nav_menu', $nav_menu_selected_id, array() );

		/* translators: %s: Nav menu title. */
		$message     = sprintf( __( '%s has been updated.' ), '<strong>' . $nav_menu_selected_title . '</strong>' );
		$notice_args = array(
			'id'                 => 'message',
			'dismissible'        => true,
			'additional_classes' => array( 'updated' ),
		);

		$messages[] = wp_get_admin_notice( $message, $notice_args );

		unset( $menu_items, $unsorted_menu_items );

		return $messages;
	}

	/** @see _wp_expand_nav_menu_post_data() */
	public static function _wp_expand_nav_menu_post_data() {
		if ( ! isset( $_POST['nav-menu-data'] ) ) {
			return;
		}

		$data = json_decode( stripslashes( $_POST['nav-menu-data'] ) );

		if ( ! is_null( $data ) && $data ) {
			foreach ( $data as $post_input_data ) {
				/*
				 * For input names that are arrays (e.g. `menu-item-db-id[3][4][5]`),
				 * derive the array path keys via regex and set the value in $_POST.
				 */
				preg_match( '#([^\[]*)(\[(.+)\])?#', $post_input_data->name, $matches );

				$array_bits = array( $matches[1] );

				if ( isset( $matches[3] ) ) {
					$array_bits = array_merge( $array_bits, explode( '][', $matches[3] ) );
				}

				$new_post_data = array();

				// Build the new array value from leaf to trunk.
				for ( $i = count( $array_bits ) - 1; $i >= 0; $i-- ) {
					if ( count( $array_bits ) - 1 === $i ) {
						$new_post_data[ $array_bits[ $i ] ] = wp_slash( $post_input_data->value );
					} else {
						$new_post_data = array( $array_bits[ $i ] => $new_post_data );
					}
				}

				$_POST = array_replace_recursive( $_POST, $new_post_data );
			}
		}
	}
}
