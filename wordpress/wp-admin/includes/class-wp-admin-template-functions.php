<?php
/**
 * Implements functions declared in template.php.
 *
 * @package WordPress
 */

class WP_Admin_Template_Functions {
	/** @see wp_category_checklist() */
	public static function wp_category_checklist( $post_id = 0, $descendants_and_self = 0, $selected_cats = false, $popular_cats = false, $walker = null, $checked_ontop = true ) {
		wp_terms_checklist(
			$post_id,
			array(
				'taxonomy'             => 'category',
				'descendants_and_self' => $descendants_and_self,
				'selected_cats'        => $selected_cats,
				'popular_cats'         => $popular_cats,
				'walker'               => $walker,
				'checked_ontop'        => $checked_ontop,
			)
		);
	}

	/** @see wp_terms_checklist() */
	public static function wp_terms_checklist( $post_id = 0, $args = array() ) {
		$defaults = array(
			'descendants_and_self' => 0,
			'selected_cats'        => false,
			'popular_cats'         => false,
			'walker'               => null,
			'taxonomy'             => 'category',
			'checked_ontop'        => true,
			'echo'                 => true,
		);

		/**
		 * Filters the taxonomy terms checklist arguments.
		 *
		 * @since 3.4.0
		 *
		 * @see wp_terms_checklist()
		 *
		 * @param array|string $args    An array or string of arguments.
		 * @param int          $post_id The post ID.
		 */
		$params = apply_filters( 'wp_terms_checklist_args', $args, $post_id );

		$parsed_args = wp_parse_args( $params, $defaults );

		if ( empty( $parsed_args['walker'] ) || ! ( $parsed_args['walker'] instanceof Walker ) ) {
			$walker = new Walker_Category_Checklist();
		} else {
			$walker = $parsed_args['walker'];
		}

		$taxonomy             = $parsed_args['taxonomy'];
		$descendants_and_self = (int) $parsed_args['descendants_and_self'];

		$args = array( 'taxonomy' => $taxonomy );

		$tax              = get_taxonomy( $taxonomy );
		$args['disabled'] = ! current_user_can( $tax->cap->assign_terms );

		$args['list_only'] = ! empty( $parsed_args['list_only'] );

		if ( is_array( $parsed_args['selected_cats'] ) ) {
			$args['selected_cats'] = array_map( 'intval', $parsed_args['selected_cats'] );
		} elseif ( $post_id ) {
			$args['selected_cats'] = wp_get_object_terms( $post_id, $taxonomy, array_merge( $args, array( 'fields' => 'ids' ) ) );
		} else {
			$args['selected_cats'] = array();
		}

		if ( is_array( $parsed_args['popular_cats'] ) ) {
			$args['popular_cats'] = array_map( 'intval', $parsed_args['popular_cats'] );
		} else {
			$args['popular_cats'] = get_terms(
				array(
					'taxonomy'     => $taxonomy,
					'fields'       => 'ids',
					'orderby'      => 'count',
					'order'        => 'DESC',
					'number'       => 10,
					'hierarchical' => false,
				)
			);
		}

		if ( $descendants_and_self ) {
			$categories = (array) get_terms(
				array(
					'taxonomy'     => $taxonomy,
					'child_of'     => $descendants_and_self,
					'hierarchical' => 0,
					'hide_empty'   => 0,
				)
			);
			$self       = get_term( $descendants_and_self, $taxonomy );
			array_unshift( $categories, $self );
		} else {
			$categories = (array) get_terms(
				array(
					'taxonomy' => $taxonomy,
					'get'      => 'all',
				)
			);
		}

		$output = '';

		if ( $parsed_args['checked_ontop'] ) {
			/*
			 * Post-process $categories rather than adding an exclude to the get_terms() query
			 * to keep the query the same across all posts (for any query cache).
			 */
			$checked_categories = array();
			$keys               = array_keys( $categories );

			foreach ( $keys as $k ) {
				if ( in_array( $categories[ $k ]->term_id, $args['selected_cats'], true ) ) {
					$checked_categories[] = $categories[ $k ];
					unset( $categories[ $k ] );
				}
			}

			// Put checked categories on top.
			$output .= $walker->walk( $checked_categories, 0, $args );
		}
		// Then the rest of them.
		$output .= $walker->walk( $categories, 0, $args );

		if ( $parsed_args['echo'] ) {
			echo $output;
		}

		return $output;
	}

	/** @see wp_link_category_checklist() */
	public static function wp_link_category_checklist( $link_id = 0 ) {
		$default = 1;

		$checked_categories = array();

		if ( $link_id ) {
			$checked_categories = wp_get_link_cats( $link_id );
			// No selected categories, strange.
			if ( ! count( $checked_categories ) ) {
				$checked_categories[] = $default;
			}
		} else {
			$checked_categories[] = $default;
		}

		$categories = get_terms(
			array(
				'taxonomy'   => 'link_category',
				'orderby'    => 'name',
				'hide_empty' => 0,
			)
		);

		if ( empty( $categories ) ) {
			return;
		}

		foreach ( $categories as $category ) {
			$cat_id = $category->term_id;

			/** This filter is documented in wp-includes/category-template.php */
			$name    = esc_html( apply_filters( 'the_category', $category->name, '', '' ) );
			$checked = in_array( $cat_id, $checked_categories, true ) ? ' checked="checked"' : '';
			echo '<li id="link-category-', $cat_id, '"><label for="in-link-category-', $cat_id, '" class="selectit"><input value="', $cat_id, '" type="checkbox" name="link_category[]" id="in-link-category-', $cat_id, '"', $checked, '/> ', $name, '</label></li>';
		}
	}

	/** @see get_inline_data() */
	public static function get_inline_data( $post ) {
		$post_type_object = get_post_type_object( $post->post_type );
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}

		$title = esc_textarea( trim( $post->post_title ) );

		/** This filter is documented in wp-admin/edit-tag-form.php */
		$editable_slug = apply_filters( 'editable_slug', $post->post_name, $post );

		echo '
<div class="hidden" id="inline_' . $post->ID . '">
	<div class="post_title">' . $title . '</div>
	<div class="post_name">' . $editable_slug . '</div>
	<div class="post_author">' . $post->post_author . '</div>
	<div class="comment_status">' . esc_html( $post->comment_status ) . '</div>
	<div class="ping_status">' . esc_html( $post->ping_status ) . '</div>
	<div class="_status">' . esc_html( $post->post_status ) . '</div>
	<div class="jj">' . mysql2date( 'd', $post->post_date, false ) . '</div>
	<div class="mm">' . mysql2date( 'm', $post->post_date, false ) . '</div>
	<div class="aa">' . mysql2date( 'Y', $post->post_date, false ) . '</div>
	<div class="hh">' . mysql2date( 'H', $post->post_date, false ) . '</div>
	<div class="mn">' . mysql2date( 'i', $post->post_date, false ) . '</div>
	<div class="ss">' . mysql2date( 's', $post->post_date, false ) . '</div>
	<div class="post_password">' . esc_html( $post->post_password ) . '</div>';

		if ( $post_type_object->hierarchical ) {
			echo '<div class="post_parent">' . $post->post_parent . '</div>';
		}

		echo '<div class="page_template">' . ( $post->page_template ? esc_html( $post->page_template ) : 'default' ) . '</div>';

		if ( post_type_supports( $post->post_type, 'page-attributes' ) ) {
			echo '<div class="menu_order">' . $post->menu_order . '</div>';
		}

		$taxonomy_names = get_object_taxonomies( $post->post_type );

		foreach ( $taxonomy_names as $taxonomy_name ) {
			$taxonomy = get_taxonomy( $taxonomy_name );

			if ( ! $taxonomy->show_in_quick_edit ) {
				continue;
			}

			if ( $taxonomy->hierarchical ) {

				$terms = get_object_term_cache( $post->ID, $taxonomy_name );
				if ( false === $terms ) {
					$terms = wp_get_object_terms( $post->ID, $taxonomy_name );
					wp_cache_add( $post->ID, wp_list_pluck( $terms, 'term_id' ), $taxonomy_name . '_relationships' );
				}
				$term_ids = empty( $terms ) ? array() : wp_list_pluck( $terms, 'term_id' );

				echo '<div class="post_category" id="' . $taxonomy_name . '_' . $post->ID . '">' . implode( ',', $term_ids ) . '</div>';

			} else {

				$terms_to_edit = get_terms_to_edit( $post->ID, $taxonomy_name );
				if ( ! is_string( $terms_to_edit ) ) {
					$terms_to_edit = '';
				}

				echo '<div class="tags_input" id="' . $taxonomy_name . '_' . $post->ID . '">'
					. esc_html( str_replace( ',', ', ', $terms_to_edit ) ) . '</div>';

			}
		}

		if ( ! $post_type_object->hierarchical ) {
			echo '<div class="sticky">' . ( is_sticky( $post->ID ) ? 'sticky' : '' ) . '</div>';
		}

		if ( post_type_supports( $post->post_type, 'post-formats' ) ) {
			echo '<div class="post_format">' . esc_html( get_post_format( $post->ID ) ) . '</div>';
		}

		/**
		 * Fires after outputting the fields for the inline editor for posts and pages.
		 *
		 * @since 4.9.8
		 *
		 * @param WP_Post      $post             The current post object.
		 * @param WP_Post_Type $post_type_object The current post's post type object.
		 */
		do_action( 'add_inline_data', $post, $post_type_object );

		echo '</div>';
	}

	/** @see _list_meta_row() */
	public static function _list_meta_row( $entry, &$count ) {
		static $update_nonce = '';

		if ( is_protected_meta( $entry['meta_key'], 'post' ) ) {
			return '';
		}

		if ( ! $update_nonce ) {
			$update_nonce = wp_create_nonce( 'add-meta' );
		}

		$r = '';
		++$count;

		if ( is_serialized( $entry['meta_value'] ) ) {
			if ( is_serialized_string( $entry['meta_value'] ) ) {
				// This is a serialized string, so we should display it.
				$entry['meta_value'] = maybe_unserialize( $entry['meta_value'] );
			} else {
				// This is a serialized array/object so we should NOT display it.
				--$count;
				return '';
			}
		}

		$entry['meta_key']   = esc_attr( $entry['meta_key'] );
		$entry['meta_value'] = esc_textarea( $entry['meta_value'] ); // Using a <textarea />.
		$entry['meta_id']    = (int) $entry['meta_id'];

		$delete_nonce = wp_create_nonce( 'delete-meta_' . $entry['meta_id'] );

		$r .= "\n\t<tr id='meta-{$entry['meta_id']}'>";
		$r .= "\n\t\t<td class='left'><label class='screen-reader-text' for='meta-{$entry['meta_id']}-key'>" .
			/* translators: Hidden accessibility text. */
			__( 'Key' ) .
		"</label><input name='meta[{$entry['meta_id']}][key]' id='meta-{$entry['meta_id']}-key' type='text' size='20' value='{$entry['meta_key']}' />";

		$r .= "\n\t\t<div class='submit'>";
		$r .= get_submit_button( __( 'Delete' ), 'deletemeta small', "deletemeta[{$entry['meta_id']}]", false, array( 'data-wp-lists' => "delete:the-list:meta-{$entry['meta_id']}::_ajax_nonce=$delete_nonce" ) );
		$r .= "\n\t\t";
		$r .= get_submit_button( __( 'Update' ), 'updatemeta small', "meta-{$entry['meta_id']}-submit", false, array( 'data-wp-lists' => "add:the-list:meta-{$entry['meta_id']}::_ajax_nonce-add-meta=$update_nonce" ) );
		$r .= '</div>';
		$r .= wp_nonce_field( 'change-meta', '_ajax_nonce', false, false );
		$r .= '</td>';

		$r .= "\n\t\t<td><label class='screen-reader-text' for='meta-{$entry['meta_id']}-value'>" .
			/* translators: Hidden accessibility text. */
			__( 'Value' ) .
		"</label><textarea name='meta[{$entry['meta_id']}][value]' id='meta-{$entry['meta_id']}-value' rows='2' cols='30'>{$entry['meta_value']}</textarea></td>\n\t</tr>";
		return $r;
	}

	/** @see page_template_dropdown() */
	public static function page_template_dropdown( $default_template = '', $post_type = 'page' ) {
		$templates = get_page_templates( null, $post_type );

		ksort( $templates );

		foreach ( array_keys( $templates ) as $template ) {
			$selected = selected( $default_template, $templates[ $template ], false );
			echo "\n\t<option value='" . esc_attr( $templates[ $template ] ) . "' $selected>" . esc_html( $template ) . '</option>';
		}
	}

	/** @see parent_dropdown() */
	public static function parent_dropdown( $default_page = 0, $parent_page = 0, $level = 0, $post = null ) {
		global $wpdb;

		$post  = get_post( $post );
		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_parent, post_title
			FROM $wpdb->posts
			WHERE post_parent = %d AND post_type = 'page'
			ORDER BY menu_order",
				$parent_page
			)
		);

		if ( $items ) {
			foreach ( $items as $item ) {
				// A page cannot be its own parent.
				if ( $post && $post->ID && (int) $item->ID === $post->ID ) {
					continue;
				}

				$pad      = str_repeat( '&nbsp;', $level * 3 );
				$selected = selected( $default_page, $item->ID, false );

				echo "\n\t<option class='level-$level' value='$item->ID' $selected>$pad " . esc_html( $item->post_title ) . '</option>';
				parent_dropdown( $default_page, $item->ID, $level + 1 );
			}
		} else {
			return false;
		}
	}

	/** @see wp_dropdown_roles() */
	public static function wp_dropdown_roles( $selected = '', $editable_roles = null ) {
		$r = '';

		if ( null === $editable_roles ) {
			$editable_roles = array_reverse( get_editable_roles() );
		}

		foreach ( $editable_roles as $role => $details ) {
			$name = translate_user_role( $details['name'] );
			// Preselect specified role.
			if ( $selected === $role ) {
				$r .= "\n\t<option selected='selected' value='" . esc_attr( $role ) . "'>$name</option>";
			} else {
				$r .= "\n\t<option value='" . esc_attr( $role ) . "'>$name</option>";
			}
		}

		echo $r;
	}

	/** @see add_meta_box() */
	public static function add_meta_box( $id, $title, $callback, $screen = null, $context = 'advanced', $priority = 'default', $callback_args = null ) {
		global $wp_meta_boxes;

		if ( empty( $screen ) ) {
			$screen = get_current_screen();
		} elseif ( is_string( $screen ) ) {
			$screen = convert_to_screen( $screen );
		} elseif ( is_array( $screen ) ) {
			foreach ( $screen as $single_screen ) {
				add_meta_box( $id, $title, $callback, $single_screen, $context, $priority, $callback_args );
			}
		}

		if ( ! isset( $screen->id ) ) {
			return;
		}

		$page = $screen->id;

		$wp_meta_boxes[ $page ][ $context ] ??= array();

		foreach ( array_keys( $wp_meta_boxes[ $page ] ) as $a_context ) {
			foreach ( array( 'high', 'core', 'default', 'low' ) as $a_priority ) {
				if ( ! isset( $wp_meta_boxes[ $page ][ $a_context ][ $a_priority ][ $id ] ) ) {
					continue;
				}

				// If a core box was previously removed, don't add.
				if ( ( 'core' === $priority || 'sorted' === $priority )
					&& false === $wp_meta_boxes[ $page ][ $a_context ][ $a_priority ][ $id ]
				) {
					return;
				}

				// If a core box was previously added by a plugin, don't add.
				if ( 'core' === $priority ) {
					/*
					 * If the box was added with default priority, give it core priority
					 * to maintain sort order.
					 */
					if ( 'default' === $a_priority ) {
						$wp_meta_boxes[ $page ][ $a_context ]['core'][ $id ] = $wp_meta_boxes[ $page ][ $a_context ]['default'][ $id ];
						unset( $wp_meta_boxes[ $page ][ $a_context ]['default'][ $id ] );
					}
					return;
				}

				// If no priority given and ID already present, use existing priority.
				if ( empty( $priority ) ) {
					$priority = $a_priority;
					/*
					 * Else, if we're adding to the sorted priority, we don't know the title
					 * or callback. Grab them from the previously added context/priority.
					 */
				} elseif ( 'sorted' === $priority ) {
					$title         = $wp_meta_boxes[ $page ][ $a_context ][ $a_priority ][ $id ]['title'];
					$callback      = $wp_meta_boxes[ $page ][ $a_context ][ $a_priority ][ $id ]['callback'];
					$callback_args = $wp_meta_boxes[ $page ][ $a_context ][ $a_priority ][ $id ]['args'];
				}

				// An ID can be in only one priority and one context.
				if ( $priority !== $a_priority || $context !== $a_context ) {
					unset( $wp_meta_boxes[ $page ][ $a_context ][ $a_priority ][ $id ] );
				}
			}
		}

		if ( empty( $priority ) ) {
			$priority = 'low';
		}

		$wp_meta_boxes[ $page ][ $context ][ $priority ][ $id ] = array(
			'id'       => $id,
			'title'    => $title,
			'callback' => $callback,
			'args'     => $callback_args,
		);
	}

	/** @see do_block_editor_incompatible_meta_box() */
	public static function do_block_editor_incompatible_meta_box( $data_object, $box ) {
		$plugin  = _get_plugin_from_callback( $box['old_callback'] );
		$plugins = get_plugins();
		echo '<p>';
		if ( $plugin ) {
			/* translators: %s: The name of the plugin that generated this meta box. */
			printf( __( 'This meta box, from the %s plugin, is not compatible with the block editor.' ), "<strong>{$plugin['Name']}</strong>" );
		} else {
			_e( 'This meta box is not compatible with the block editor.' );
		}
		echo '</p>';

		if ( empty( $plugins['classic-editor/classic-editor.php'] ) ) {
			if ( current_user_can( 'install_plugins' ) ) {
				$install_url = wp_nonce_url(
					self_admin_url( 'plugin-install.php?tab=favorites&user=wordpressdotorg&save=0' ),
					'save_wporg_username_' . get_current_user_id()
				);

				echo '<p>';
				/* translators: %s: A link to install the Classic Editor plugin. */
				printf( __( 'Please install the <a href="%s">Classic Editor plugin</a> to use this meta box.' ), esc_url( $install_url ) );
				echo '</p>';
			}
		} elseif ( is_plugin_inactive( 'classic-editor/classic-editor.php' ) ) {
			if ( current_user_can( 'activate_plugins' ) ) {
				$activate_url = wp_nonce_url(
					self_admin_url( 'plugins.php?action=activate&plugin=classic-editor/classic-editor.php' ),
					'activate-plugin_classic-editor/classic-editor.php'
				);

				echo '<p>';
				/* translators: %s: A link to activate the Classic Editor plugin. */
				printf( __( 'Please activate the <a href="%s">Classic Editor plugin</a> to use this meta box.' ), esc_url( $activate_url ) );
				echo '</p>';
			}
		} elseif ( $data_object instanceof WP_Post ) {
			$edit_url = add_query_arg(
				array(
					'classic-editor'         => '',
					'classic-editor__forget' => '',
				),
				get_edit_post_link( $data_object )
			);
			echo '<p>';
			/* translators: %s: A link to use the Classic Editor plugin. */
			printf( __( 'Please open the <a href="%s">classic editor</a> to use this meta box.' ), esc_url( $edit_url ) );
			echo '</p>';
		}
	}

	/** @see _get_plugin_from_callback() */
	public static function _get_plugin_from_callback( $callback ) {
		try {
			if ( is_array( $callback ) ) {
				$reflection = new ReflectionMethod( $callback[0], $callback[1] );
			} elseif ( is_string( $callback ) && str_contains( $callback, '::' ) ) {
				$reflection = new ReflectionMethod( $callback );
			} else {
				$reflection = new ReflectionFunction( $callback );
			}
		} catch ( ReflectionException $exception ) {
			// We could not properly reflect on the callable, so we abort here.
			return null;
		}

		// Don't show an error if it's an internal PHP function.
		if ( ! $reflection->isInternal() ) {

			// Only show errors if the meta box was registered by a plugin.
			$filename   = wp_normalize_path( $reflection->getFileName() );
			$plugin_dir = wp_normalize_path( WP_PLUGIN_DIR );

			if ( str_starts_with( $filename, $plugin_dir ) ) {
				$filename = str_replace( $plugin_dir, '', $filename );
				$filename = preg_replace( '|^/([^/]*/).*$|', '\\1', $filename );

				$plugins = get_plugins();

				foreach ( $plugins as $name => $plugin ) {
					if ( str_starts_with( $name, $filename ) ) {
						return $plugin;
					}
				}
			}
		}

		return null;
	}

	/** @see do_meta_boxes() */
	public static function do_meta_boxes( $screen, $context, $data_object ) {
		global $wp_meta_boxes;
		static $already_sorted = false;

		if ( empty( $screen ) ) {
			$screen = get_current_screen();
		} elseif ( is_string( $screen ) ) {
			$screen = convert_to_screen( $screen );
		}

		$page = $screen->id;

		$hidden = get_hidden_meta_boxes( $screen );

		printf( '<div id="%s-sortables" class="meta-box-sortables">', esc_attr( $context ) );

		/*
		 * Grab the ones the user has manually sorted.
		 * Pull them out of their previous context/priority and into the one the user chose.
		 */
		$sorted = get_user_option( "meta-box-order_$page" );

		if ( ! $already_sorted && $sorted ) {
			foreach ( $sorted as $box_context => $ids ) {
				foreach ( explode( ',', $ids ) as $id ) {
					if ( $id && 'dashboard_browser_nag' !== $id ) {
						add_meta_box( $id, null, null, $screen, $box_context, 'sorted' );
					}
				}
			}
		}

		$already_sorted = true;

		$i = 0;

		if ( isset( $wp_meta_boxes[ $page ][ $context ] ) ) {
			foreach ( array( 'high', 'sorted', 'core', 'default', 'low' ) as $priority ) {
				if ( isset( $wp_meta_boxes[ $page ][ $context ][ $priority ] ) ) {
					foreach ( (array) $wp_meta_boxes[ $page ][ $context ][ $priority ] as $box ) {
						if ( false === $box || ! $box['title'] ) {
							continue;
						}

						$block_compatible = true;
						if ( is_array( $box['args'] ) ) {
							// If a meta box is just here for back compat, don't show it in the block editor.
							if ( $screen->is_block_editor() && isset( $box['args']['__back_compat_meta_box'] ) && $box['args']['__back_compat_meta_box'] ) {
								continue;
							}

							if ( isset( $box['args']['__block_editor_compatible_meta_box'] ) ) {
								$block_compatible = (bool) $box['args']['__block_editor_compatible_meta_box'];
								unset( $box['args']['__block_editor_compatible_meta_box'] );
							}

							// If the meta box is declared as incompatible with the block editor, override the callback function.
							if ( ! $block_compatible && $screen->is_block_editor() ) {
								$box['old_callback'] = $box['callback'];
								$box['callback']     = 'do_block_editor_incompatible_meta_box';
							}

							if ( isset( $box['args']['__back_compat_meta_box'] ) ) {
								$block_compatible = $block_compatible || (bool) $box['args']['__back_compat_meta_box'];
								unset( $box['args']['__back_compat_meta_box'] );
							}
						}

						++$i;
						// get_hidden_meta_boxes() doesn't apply in the block editor.
						$hidden_class = ( ! $screen->is_block_editor() && in_array( $box['id'], $hidden, true ) ) ? ' hide-if-js' : '';
						echo '<div id="' . $box['id'] . '" class="postbox ' . postbox_classes( $box['id'], $page ) . $hidden_class . '" ' . ' role="region" aria-label="' . esc_attr( wp_strip_all_tags( $box['title'] ) ) . '">' . "\n";

						echo '<div class="postbox-header">';
						echo '<h2 class="hndle" id="' . $box['id'] . '-title">';
						if ( 'dashboard_php_nag' === $box['id'] ) {
							echo '<span aria-hidden="true" class="dashicons dashicons-warning"></span>';
							echo '<span class="screen-reader-text">' .
								/* translators: Hidden accessibility text. */
								__( 'Warning:' ) .
							' </span>';
						}
						echo $box['title'];
						echo "</h2>\n";

						if ( 'dashboard_browser_nag' !== $box['id'] ) {
							$widget_title = $box['title'];

							if ( is_array( $box['args'] ) && isset( $box['args']['__widget_basename'] ) ) {
								$widget_title = $box['args']['__widget_basename'];
								// Do not pass this parameter to the user callback function.
								unset( $box['args']['__widget_basename'] );
							}

							echo '<div class="handle-actions hide-if-no-js">';

							$move_up_button = '<button type="button" class="handle-order-higher" aria-describedby="' . $box['id'] . '-title">
							<span class="screen-reader-text">' . __( 'Move up' ) . '</span>
							<span class="order-higher-indicator" aria-hidden="true"></span>
						</button>';
							$move_up_args   = array(
								'id'     => $box['id'] . '-handle-order-higher-description',
								'button' => $move_up_button,
							);
							echo wp_get_tooltip( __( 'Move up' ), $move_up_args );

							$move_down_button = '<button type="button" class="handle-order-lower" aria-describedby="' . $box['id'] . '-title">
							<span class="screen-reader-text">' . __( 'Move down' ) . '</span>
							<span class="order-lower-indicator" aria-hidden="true"></span>
						</button>';
							$move_down_args   = array(
								'id'     => $box['id'] . '-handle-order-lower-description',
								'button' => $move_down_button,
							);
							echo wp_get_tooltip( __( 'Move down' ), $move_down_args );

							$show_hide_button = '<button type="button" class="handlediv" aria-expanded="true" aria-describedby="' . $box['id'] . '-title">
							<span class="screen-reader-text">' . __( 'Show or hide panel' ) . '</span>
							<span class="toggle-indicator" aria-hidden="true"></span>
						</button>';
							$show_hide_args   = array(
								'id'     => $box['id'] . '-handlediv',
								'button' => $show_hide_button,
							);
							echo wp_get_tooltip( __( 'Show or hide panel' ), $show_hide_args );

							echo '</div>';
						}
						echo '</div>';

						echo '<div class="inside">' . "\n";

						if ( WP_DEBUG && ! $block_compatible && 'edit' === $screen->parent_base && ! $screen->is_block_editor() && ! isset( $_GET['meta-box-loader'] ) ) {
							$plugin = _get_plugin_from_callback( $box['callback'] );
							if ( $plugin ) {
								$meta_box_not_compatible_message = sprintf(
									/* translators: %s: The name of the plugin that generated this meta box. */
									__( 'This meta box, from the %s plugin, is not compatible with the block editor.' ),
									"<strong>{$plugin['Name']}</strong>"
								);
								wp_admin_notice(
									$meta_box_not_compatible_message,
									array(
										'additional_classes' => array( 'error', 'inline' ),
									)
								);
							}
						}

						call_user_func( $box['callback'], $data_object, $box );
						echo "</div>\n";
						echo "</div>\n";
					}
				}
			}
		}

		echo '</div>';

		return $i;
	}

	/** @see remove_meta_box() */
	public static function remove_meta_box( $id, $screen, $context ) {
		global $wp_meta_boxes;

		if ( empty( $screen ) ) {
			$screen = get_current_screen();
		} elseif ( is_string( $screen ) ) {
			$screen = convert_to_screen( $screen );
		} elseif ( is_array( $screen ) ) {
			foreach ( $screen as $single_screen ) {
				remove_meta_box( $id, $single_screen, $context );
			}
		}

		if ( ! isset( $screen->id ) ) {
			return;
		}

		$page = $screen->id;

		$wp_meta_boxes[ $page ][ $context ] ??= array();

		foreach ( array( 'high', 'core', 'default', 'low' ) as $priority ) {
			$wp_meta_boxes[ $page ][ $context ][ $priority ][ $id ] = false;
		}
	}

	/** @see add_settings_section() */
	public static function add_settings_section( $id, $title, $callback, $page, $args = array() ) {
		global $wp_settings_sections;

		$defaults = array(
			'id'             => $id,
			'title'          => $title,
			'callback'       => $callback,
			'before_section' => '',
			'after_section'  => '',
			'section_class'  => '',
		);

		$section = wp_parse_args( $args, $defaults );

		if ( 'misc' === $page ) {
			_deprecated_argument(
				'add_settings_section',
				'3.0.0',
				sprintf(
					/* translators: %s: misc */
					__( 'The "%s" options group has been removed. Use another settings group.' ),
					'misc'
				)
			);
			$page = 'general';
		}

		if ( 'privacy' === $page ) {
			_deprecated_argument(
				'add_settings_section',
				'3.5.0',
				sprintf(
					/* translators: %s: privacy */
					__( 'The "%s" options group has been removed. Use another settings group.' ),
					'privacy'
				)
			);
			$page = 'reading';
		}

		$wp_settings_sections[ $page ][ $id ] = $section;
	}

	/** @see add_settings_field() */
	public static function add_settings_field( $id, $title, $callback, $page, $section = 'default', $args = array() ) {
		global $wp_settings_fields;

		if ( 'misc' === $page ) {
			_deprecated_argument(
				'add_settings_field',
				'3.0.0',
				sprintf(
					/* translators: %s: misc */
					__( 'The "%s" options group has been removed. Use another settings group.' ),
					'misc'
				)
			);
			$page = 'general';
		}

		if ( 'privacy' === $page ) {
			_deprecated_argument(
				'add_settings_field',
				'3.5.0',
				sprintf(
					/* translators: %s: privacy */
					__( 'The "%s" options group has been removed. Use another settings group.' ),
					'privacy'
				)
			);
			$page = 'reading';
		}

		$wp_settings_fields[ $page ][ $section ][ $id ] = array(
			'id'       => $id,
			'title'    => $title,
			'callback' => $callback,
			'args'     => $args,
		);
	}

	/** @see do_settings_sections() */
	public static function do_settings_sections( $page ) {
		global $wp_settings_sections, $wp_settings_fields;

		if ( ! isset( $wp_settings_sections[ $page ] ) ) {
			return;
		}

		foreach ( (array) $wp_settings_sections[ $page ] as $section ) {
			if ( '' !== $section['before_section'] ) {
				if ( '' !== $section['section_class'] ) {
					echo wp_kses_post( sprintf( $section['before_section'], esc_attr( $section['section_class'] ) ) );
				} else {
					echo wp_kses_post( $section['before_section'] );
				}
			}

			if ( $section['title'] ) {
				$unique_id = wp_unique_id( 'wp-settings-section-' . $section['id'] . '-' );
				echo '<h2 id="' . esc_attr( $unique_id ) . '">' . $section['title'] . "</h2>\n";
			}

			if ( $section['callback'] ) {
				call_user_func( $section['callback'], $section );
			}

			if ( isset( $wp_settings_fields[ $page ][ $section['id'] ] ) ) {
				echo '<table class="form-table" role="presentation">';
				do_settings_fields( $page, $section['id'] );
				echo '</table>';
			}

			if ( '' !== $section['after_section'] ) {
				echo wp_kses_post( $section['after_section'] );
			}
		}
	}

	/** @see do_settings_fields() */
	public static function do_settings_fields( $page, $section ) {
		global $wp_settings_fields;

		if ( ! isset( $wp_settings_fields[ $page ][ $section ] ) ) {
			return;
		}

		foreach ( (array) $wp_settings_fields[ $page ][ $section ] as $field ) {
			$class = '';

			if ( ! empty( $field['args']['class'] ) ) {
				$class = ' class="' . esc_attr( $field['args']['class'] ) . '"';
			}

			echo "<tr{$class}>";

			if ( ! empty( $field['args']['label_for'] ) ) {
				echo '<th scope="row"><label for="' . esc_attr( $field['args']['label_for'] ) . '">' . $field['title'] . '</label></th>';
			} else {
				echo '<th scope="row">' . $field['title'] . '</th>';
			}

			echo '<td>';
			call_user_func( $field['callback'], $field['args'] );
			echo '</td>';
			echo '</tr>';
		}
	}

	/** @see add_settings_error() */
	public static function add_settings_error( $setting, $code, $message, $type = 'error' ) {
		global $wp_settings_errors;

		$wp_settings_errors[] = array(
			'setting' => $setting,
			'code'    => $code,
			'message' => $message,
			'type'    => $type,
		);
	}

	/** @see get_settings_errors() */
	public static function get_settings_errors( $setting = '', $sanitize = false ) {
		global $wp_settings_errors;

		/*
		 * If $sanitize is true, manually re-run the sanitization for this option
		 * This allows the $sanitize_callback from register_setting() to run, adding
		 * any settings errors you want to show by default.
		 */
		if ( $sanitize ) {
			sanitize_option( $setting, get_option( $setting ) );
		}

		// If settings were passed back from options.php then use them.
		if ( isset( $_GET['settings-updated'] ) && $_GET['settings-updated'] && get_transient( 'settings_errors' ) ) {
			$wp_settings_errors = array_merge( (array) $wp_settings_errors, get_transient( 'settings_errors' ) );
			delete_transient( 'settings_errors' );
		}

		// Check global in case errors have been added on this pageload.
		if ( empty( $wp_settings_errors ) ) {
			return array();
		}

		// Filter the results to those of a specific setting if one was set.
		if ( $setting ) {
			$setting_errors = array();

			foreach ( (array) $wp_settings_errors as $key => $details ) {
				if ( $setting === $details['setting'] ) {
					$setting_errors[] = $wp_settings_errors[ $key ];
				}
			}

			return $setting_errors;
		}

		return $wp_settings_errors;
	}

	/** @see settings_errors() */
	public static function settings_errors( $setting = '', $sanitize = false, $hide_on_update = false ) {

		if ( $hide_on_update && ! empty( $_GET['settings-updated'] ) ) {
			return;
		}

		$settings_errors = get_settings_errors( $setting, $sanitize );

		if ( empty( $settings_errors ) ) {
			return;
		}

		foreach ( $settings_errors as $key => $details ) {
			$type = trim( $details['type'] );

			if ( 'updated' === $type ) {
				$type = 'success';
			}

			$additional_classes = array( 'settings-error' );

			/*
			 * Backward compatibility: `wp_admin_notice()` generates the admin notice
			 * CSS classes based on the passed message type. For example, 'error',
			 * 'success', 'warning', 'info'. Custom types will be treated as
			 * additional classes and appended to the end of the CSS classes.
			 */
			if ( ! in_array( $type, array( 'error', 'success', 'warning', 'info' ), true ) ) {
				$additional_classes = array_merge( $additional_classes, explode( ' ', $type ) );
				$type               = '';
			}

			/*
			 * Note that the setting error code contains underscores, for example:
			 * `settings_updated`. This will build a CSS ID selector that contains
			 * underscores, which are currently not allowed by the WordPress CSS
			 * Coding Standards. Kept for backwards compatibility.
			 */
			$css_id = sprintf(
				'setting-error-%s',
				$details['code'],
			);

			wp_admin_notice(
				"<strong>{$details['message']}</strong>",
				array(
					'type'               => $type,
					'code'               => $details['code'],
					'id'                 => $css_id,
					'paragraph_wrap'     => true,
					'dismissible'        => true,
					'additional_classes' => $additional_classes,
				)
			);
		}
	}

	/** @see the_post_password() */
	public static function the_post_password() {
		$post = get_post();
		if ( isset( $post->post_password ) ) {
			echo esc_attr( $post->post_password );
		}
	}

	/** @see _draft_or_post_title() */
	public static function _draft_or_post_title( $post = 0 ) {
		$title = get_the_title( $post );
		if ( empty( $title ) ) {
			$title = __( '(no title)' );
		}
		return esc_html( $title );
	}

	/** @see _admin_search_query() */
	public static function _admin_search_query() {
		echo isset( $_REQUEST['s'] ) ? esc_attr( wp_unslash( $_REQUEST['s'] ) ) : '';
	}

	/** @see _post_states() */
	public static function _post_states( $post, $display = true ) {
		$post_states      = get_post_states( $post );
		$post_states_html = '';

		if ( ! empty( $post_states ) ) {
			$state_count = count( $post_states );
			$separator   = wp_get_list_item_separator();

			$i = 0;

			$post_states_html .= ' &mdash; ';

			foreach ( $post_states as $state ) {
				++$i;

				$suffix = ( $i < $state_count ) ? $separator : '';

				$post_states_html .= "<span class='post-state'>{$state}{$suffix}</span>";
			}
		}

		/**
		 * Filters the HTML string of post states.
		 *
		 * @since 6.9.0
		 *
		 * @param string                 $post_states_html All relevant post states combined into an HTML string for display.
		 *                                                 E.g. `&mdash; <span class='post-state'>Draft, </span><span class='post-state'>Sticky</span>`.
		 * @param array<string, string>  $post_states      A mapping of post state slugs to translated post state labels.
		 *                                                 E.g. `array( 'draft' => __( 'Draft' ), 'sticky' => __( 'Sticky' ), ... )`.
		 * @param WP_Post                $post             The current post object.
		 */
		$post_states_html = apply_filters( 'post_states_html', $post_states_html, $post_states, $post );

		if ( $display ) {
			echo $post_states_html;
		}

		return $post_states_html;
	}

	/** @see get_post_states() */
	public static function get_post_states( $post ) {
		$post_states = array();
		if ( ! $post instanceof WP_Post ) {
			return $post_states;
		}

		$post_status = $_REQUEST['post_status'] ?? '';

		if ( ! empty( $post->post_password ) ) {
			$post_states['protected'] = _x( 'Password protected', 'post status' );
		}

		if ( 'private' === $post->post_status && 'private' !== $post_status ) {
			$post_states['private'] = _x( 'Private', 'post status' );
		}

		if ( 'draft' === $post->post_status ) {
			if ( get_post_meta( $post->ID, '_customize_changeset_uuid', true ) ) {
				$post_states[] = __( 'Customization Draft' );
			} elseif ( 'draft' !== $post_status ) {
				$post_states['draft'] = _x( 'Draft', 'post status' );
			}
		} elseif ( 'trash' === $post->post_status && get_post_meta( $post->ID, '_customize_changeset_uuid', true ) ) {
			$post_states[] = _x( 'Customization Draft', 'post status' );
		}

		if ( 'pending' === $post->post_status && 'pending' !== $post_status ) {
			$post_states['pending'] = _x( 'Pending', 'post status' );
		}

		if ( is_sticky( $post->ID ) ) {
			$post_states['sticky'] = _x( 'Sticky', 'post status' );
		}

		if ( 'future' === $post->post_status ) {
			$post_states['scheduled'] = _x( 'Scheduled', 'post status' );
		}

		if ( 'page' === get_option( 'show_on_front' ) ) {
			if ( (int) get_option( 'page_on_front' ) === $post->ID ) {
				$post_states['page_on_front'] = _x( 'Front Page', 'page label' );
			}

			if ( (int) get_option( 'page_for_posts' ) === $post->ID ) {
				$post_states['page_for_posts'] = _x( 'Posts Page', 'page label' );
			}
		}

		if ( (int) get_option( 'wp_page_for_privacy_policy' ) === $post->ID ) {
			$post_states['page_for_privacy_policy'] = _x( 'Privacy Policy Page', 'page label' );
		}

		/**
		 * Filters the default post display states used in the posts list table.
		 *
		 * @since 2.8.0
		 * @since 3.6.0 Added the `$post` parameter.
		 * @since 5.5.0 Also applied in the Customizer context. If any admin functions
		 *              are used within the filter, their existence should be checked
		 *              with `function_exists()` before being used.
		 *
		 * @param array<string, string>  $post_states A mapping of post state slugs to translated post state labels.
		 *                                            E.g. `array( 'draft' => __( 'Draft' ), 'sticky' => __( 'Sticky' ), ... )`.
		 * @param WP_Post                $post        The current post object.
		 */
		return apply_filters( 'display_post_states', $post_states, $post );
	}

	/** @see _media_states() */
	public static function _media_states( $post, $display = true ) {
		$media_states        = get_media_states( $post );
		$media_states_string = '';

		if ( ! empty( $media_states ) ) {
			$state_count = count( $media_states );
			$separator   = wp_get_list_item_separator();

			$i = 0;

			$media_states_string .= ' &mdash; ';

			foreach ( $media_states as $state ) {
				++$i;

				$suffix = ( $i < $state_count ) ? $separator : '';

				$media_states_string .= "<span class='post-state'>{$state}{$suffix}</span>";
			}
		}

		if ( $display ) {
			echo $media_states_string;
		}

		return $media_states_string;
	}

	/** @see get_media_states() */
	public static function get_media_states( $post ) {
		static $header_images;

		$media_states = array();
		$stylesheet   = get_option( 'stylesheet' );

		if ( current_theme_supports( 'custom-header' ) ) {
			$meta_header = get_post_meta( $post->ID, '_wp_attachment_is_custom_header', true );

			if ( is_random_header_image() ) {
				if ( ! isset( $header_images ) ) {
					$header_images = wp_list_pluck( get_uploaded_header_images(), 'attachment_id' );
				}

				if ( $meta_header === $stylesheet && in_array( $post->ID, $header_images, true ) ) {
					$media_states[] = __( 'Header Image' );
				}
			} else {
				$header_image = get_header_image();

				// Display "Header Image" if the image was ever used as a header image.
				if ( ! empty( $meta_header ) && $meta_header === $stylesheet && wp_get_attachment_url( $post->ID ) !== $header_image ) {
					$media_states[] = __( 'Header Image' );
				}

				// Display "Current Header Image" if the image is currently the header image.
				if ( $header_image && wp_get_attachment_url( $post->ID ) === $header_image ) {
					$media_states[] = __( 'Current Header Image' );
				}
			}

			if ( get_theme_support( 'custom-header', 'video' ) && has_header_video() ) {
				$mods = get_theme_mods();
				if ( isset( $mods['header_video'] ) && $post->ID === $mods['header_video'] ) {
					$media_states[] = __( 'Current Header Video' );
				}
			}
		}

		if ( current_theme_supports( 'custom-background' ) ) {
			$meta_background = get_post_meta( $post->ID, '_wp_attachment_is_custom_background', true );

			if ( ! empty( $meta_background ) && $meta_background === $stylesheet ) {
				$media_states[] = __( 'Background Image' );

				$background_image = get_background_image();
				if ( $background_image && wp_get_attachment_url( $post->ID ) === $background_image ) {
					$media_states[] = __( 'Current Background Image' );
				}
			}
		}

		if ( (int) get_option( 'site_icon' ) === $post->ID ) {
			$media_states[] = __( 'Site Icon' );
		}

		if ( (int) get_theme_mod( 'custom_logo' ) === $post->ID ) {
			$media_states[] = __( 'Logo' );
		}

		/**
		 * Filters the default media display states for items in the Media list table.
		 *
		 * @since 3.2.0
		 * @since 4.8.0 Added the `$post` parameter.
		 *
		 * @param string[] $media_states An array of media states. Default 'Header Image',
		 *                               'Background Image', 'Site Icon', 'Logo'.
		 * @param WP_Post  $post         The current attachment object.
		 */
		return apply_filters( 'display_media_states', $media_states, $post );
	}

	/** @see submit_button() */
	public static function submit_button( $text = '', $type = 'primary', $name = 'submit', $wrap = true, $other_attributes = '' ) {
		echo get_submit_button( $text, $type, $name, $wrap, $other_attributes );
	}

	/** @see get_submit_button() */
	public static function get_submit_button( $text = '', $type = 'primary large', $name = 'submit', $wrap = true, $other_attributes = '' ) {
		if ( ! is_array( $type ) ) {
			$type = explode( ' ', $type );
		}

		$button_shorthand = array( 'primary', 'small', 'large', 'compact' );
		$classes          = array( 'button' );

		foreach ( $type as $t ) {
			if ( 'secondary' === $t || 'button-secondary' === $t ) {
				continue;
			}

			$classes[] = in_array( $t, $button_shorthand, true ) ? 'button-' . $t : $t;
		}

		// Remove empty items, remove duplicate items, and finally build a string.
		$class = implode( ' ', array_unique( array_filter( $classes ) ) );

		$text = $text ? $text : __( 'Save Changes' );

		// Default the id attribute to $name unless an id was specifically provided in $other_attributes.
		$id = $name;
		if ( is_array( $other_attributes ) && isset( $other_attributes['id'] ) ) {
			$id = $other_attributes['id'];
			unset( $other_attributes['id'] );
		}

		$attributes = '';
		if ( is_array( $other_attributes ) ) {
			foreach ( $other_attributes as $attribute => $value ) {
				$attributes .= $attribute . '="' . esc_attr( $value ) . '" '; // Trailing space is important.
			}
		} elseif ( ! empty( $other_attributes ) ) { // Attributes provided as a string.
			$attributes = $other_attributes;
		}

		// Don't output empty name and id attributes.
		$name_attr = $name ? ' name="' . esc_attr( $name ) . '"' : '';
		$id_attr   = $id ? ' id="' . esc_attr( $id ) . '"' : '';

		$button  = '<input type="submit"' . $name_attr . $id_attr . ' class="' . esc_attr( $class );
		$button .= '" value="' . esc_attr( $text ) . '" ' . $attributes . ' />';

		if ( $wrap ) {
			$button = '<p class="submit">' . $button . '</p>';
		}

		return $button;
	}

	/** @see convert_to_screen() */
	public static function convert_to_screen( $hook_name ) {
		if ( ! class_exists( 'WP_Screen' ) ) {
			_doing_it_wrong(
				'convert_to_screen(), add_meta_box()',
				sprintf(
					/* translators: 1: wp-admin/includes/template.php, 2: add_meta_box(), 3: add_meta_boxes */
					__( 'Likely direct inclusion of %1$s in order to use %2$s. This is very wrong. Hook the %2$s call into the %3$s action instead.' ),
					'<code>wp-admin/includes/template.php</code>',
					'<code>add_meta_box()</code>',
					'<code>add_meta_boxes</code>'
				),
				'3.3.0'
			);
			return (object) array(
				'id'   => '_invalid',
				'base' => '_are_belong_to_us',
			);
		}

		return WP_Screen::get( $hook_name );
	}

	/** @see _local_storage_notice() */
	public static function _local_storage_notice() {
		$local_storage_message  = '<p class="local-restore">';
		$local_storage_message .= __( 'The backup of this post in your browser is different from the version below.' );
		$local_storage_message .= '<button type="button" class="button restore-backup">' . __( 'Restore the backup' ) . '</button></p>';
		$local_storage_message .= '<p class="help">';
		$local_storage_message .= __( 'This will replace the current editor content with the last backup version. You can use undo and redo in the editor to get the old content back or to return to the restored version.' );
		$local_storage_message .= '</p>';

		wp_admin_notice(
			$local_storage_message,
			array(
				'id'                 => 'local-storage-notice',
				'additional_classes' => array( 'hidden' ),
				'dismissible'        => true,
				'paragraph_wrap'     => false,
			)
		);
	}

	/** @see wp_star_rating() */
	public static function wp_star_rating( $args = array() ) {
		$defaults    = array(
			'rating' => 0,
			'type'   => 'rating',
			'number' => 0,
			'echo'   => true,
		);
		$parsed_args = wp_parse_args( $args, $defaults );

		// Non-English decimal places when the $rating is coming from a string.
		$rating = (float) str_replace( ',', '.', $parsed_args['rating'] );

		// Convert percentage to star rating, 0..5 in .5 increments.
		if ( 'percent' === $parsed_args['type'] ) {
			$rating = round( $rating / 10, 0 ) / 2;
		}

		// Calculate the number of each type of star needed.
		$full_stars  = floor( $rating );
		$half_stars  = ceil( $rating - $full_stars );
		$empty_stars = 5 - $full_stars - $half_stars;

		if ( $parsed_args['number'] ) {
			/* translators: Hidden accessibility text. 1: The rating, 2: The number of ratings. */
			$format = _n( '%1$s rating based on %2$s rating', '%1$s rating based on %2$s ratings', $parsed_args['number'] );
			$title  = sprintf( $format, number_format_i18n( $rating, 1 ), number_format_i18n( $parsed_args['number'] ) );
		} else {
			/* translators: Hidden accessibility text. %s: The rating. */
			$title = sprintf( __( '%s rating' ), number_format_i18n( $rating, 1 ) );
		}

		$output  = '<div class="star-rating">';
		$output .= '<span class="screen-reader-text">' . $title . '</span>';
		$output .= str_repeat( '<div class="star star-full" aria-hidden="true"></div>', $full_stars );
		$output .= str_repeat( '<div class="star star-half" aria-hidden="true"></div>', $half_stars );
		$output .= str_repeat( '<div class="star star-empty" aria-hidden="true"></div>', $empty_stars );
		$output .= '</div>';

		if ( $parsed_args['echo'] ) {
			echo $output;
		}

		return $output;
	}

	/** @see _wp_posts_page_notice() */
	public static function _wp_posts_page_notice() {
		wp_admin_notice(
			__( 'You are currently editing the page that shows your latest posts.' ),
			array(
				'type'               => 'warning',
				'additional_classes' => array( 'inline' ),
			)
		);
	}

	/** @see _wp_block_editor_posts_page_notice() */
	public static function _wp_block_editor_posts_page_notice() {
		wp_add_inline_script(
			'wp-notices',
			sprintf(
				'wp.data.dispatch( "core/notices" ).createWarningNotice( "%s", { isDismissible: false } )',
				__( 'You are currently editing the page that shows your latest posts.' )
			),
			'after'
		);
	}
}
