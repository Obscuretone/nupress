<?php
/**
 * Implements functions declared in template.php.
 *
 * @package WordPress
 */

class WP_Admin_Template_Functions {
	/** @see wp_category_checklist() */
	public static function wp_category_checklist( $post_id = 0, $descendants_and_self = 0, $selected_cats = false, $popular_cats = false, $walker = null, $checked_ontop = true ) {
		WP_Admin_Template_Functions::wp_terms_checklist(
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

		$parsed_args = WP_Functions_Functions::wp_parse_args( $params, $defaults );

		if ( empty( $parsed_args['walker'] ) || ! ( $parsed_args['walker'] instanceof Walker ) ) {
			$walker = new Walker_Category_Checklist();
		} else {
			$walker = $parsed_args['walker'];
		}

		$taxonomy             = $parsed_args['taxonomy'];
		$descendants_and_self = (int) $parsed_args['descendants_and_self'];

		$args = array( 'taxonomy' => $taxonomy );

		$tax              = WP_Taxonomy_Functions::get_taxonomy( $taxonomy );
		$args['disabled'] = ! WP_Capabilities_Functions::current_user_can( $tax->cap->assign_terms );

		$args['list_only'] = ! empty( $parsed_args['list_only'] );

		if ( is_array( $parsed_args['selected_cats'] ) ) {
			$args['selected_cats'] = array_map( 'intval', $parsed_args['selected_cats'] );
		} elseif ( $post_id ) {
			$args['selected_cats'] = WP_Taxonomy_Functions::wp_get_object_terms( $post_id, $taxonomy, array_merge( $args, array( 'fields' => 'ids' ) ) );
		} else {
			$args['selected_cats'] = array();
		}

		if ( is_array( $parsed_args['popular_cats'] ) ) {
			$args['popular_cats'] = array_map( 'intval', $parsed_args['popular_cats'] );
		} else {
			$args['popular_cats'] = WP_Taxonomy_Functions::get_terms(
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
			$categories = (array) WP_Taxonomy_Functions::get_terms(
				array(
					'taxonomy'     => $taxonomy,
					'child_of'     => $descendants_and_self,
					'hierarchical' => 0,
					'hide_empty'   => 0,
				)
			);
			$self       = WP_Taxonomy_Functions::get_term( $descendants_and_self, $taxonomy );
			array_unshift( $categories, $self );
		} else {
			$categories = (array) WP_Taxonomy_Functions::get_terms(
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
			$checked_categories = WP_Admin_Bookmark_Functions::wp_get_link_cats( $link_id );
			// No selected categories, strange.
			if ( ! count( $checked_categories ) ) {
				$checked_categories[] = $default;
			}
		} else {
			$checked_categories[] = $default;
		}

		$categories = WP_Taxonomy_Functions::get_terms(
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
			$name    = WP_Formatting_Functions::esc_html( apply_filters( 'the_category', $category->name, '', '' ) );
			$checked = in_array( $cat_id, $checked_categories, true ) ? ' checked="checked"' : '';
			echo '<li id="link-category-', $cat_id, '"><label for="in-link-category-', $cat_id, '" class="selectit"><input value="', $cat_id, '" type="checkbox" name="link_category[]" id="in-link-category-', $cat_id, '"', $checked, '/> ', $name, '</label></li>';
		}
	}

	/** @see get_inline_data() */
	public static function get_inline_data( $post ) {
		$post_type_object = WP_Post_Functions::get_post_type_object( $post->post_type );
		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}

		$title = WP_Formatting_Functions::esc_textarea( trim( $post->post_title ) );

		/** This filter is documented in wp-admin/edit-tag-form.php */
		$editable_slug = apply_filters( 'editable_slug', $post->post_name, $post );

		echo '
<div class="hidden" id="inline_' . $post->ID . '">
	<div class="post_title">' . $title . '</div>
	<div class="post_name">' . $editable_slug . '</div>
	<div class="post_author">' . $post->post_author . '</div>
	<div class="comment_status">' . WP_Formatting_Functions::esc_html( $post->comment_status ) . '</div>
	<div class="ping_status">' . WP_Formatting_Functions::esc_html( $post->ping_status ) . '</div>
	<div class="_status">' . WP_Formatting_Functions::esc_html( $post->post_status ) . '</div>
	<div class="jj">' . WP_Functions_Functions::mysql2date( 'd', $post->post_date, false ) . '</div>
	<div class="mm">' . WP_Functions_Functions::mysql2date( 'm', $post->post_date, false ) . '</div>
	<div class="aa">' . WP_Functions_Functions::mysql2date( 'Y', $post->post_date, false ) . '</div>
	<div class="hh">' . WP_Functions_Functions::mysql2date( 'H', $post->post_date, false ) . '</div>
	<div class="mn">' . WP_Functions_Functions::mysql2date( 'i', $post->post_date, false ) . '</div>
	<div class="ss">' . WP_Functions_Functions::mysql2date( 's', $post->post_date, false ) . '</div>
	<div class="post_password">' . WP_Formatting_Functions::esc_html( $post->post_password ) . '</div>';

		if ( $post_type_object->hierarchical ) {
			echo '<div class="post_parent">' . $post->post_parent . '</div>';
		}

		echo '<div class="page_template">' . ( $post->page_template ? WP_Formatting_Functions::esc_html( $post->page_template ) : 'default' ) . '</div>';

		if ( WP_Post_Functions::post_type_supports( $post->post_type, 'page-attributes' ) ) {
			echo '<div class="menu_order">' . $post->menu_order . '</div>';
		}

		$taxonomy_names = WP_Taxonomy_Functions::get_object_taxonomies( $post->post_type );

		foreach ( $taxonomy_names as $taxonomy_name ) {
			$taxonomy = WP_Taxonomy_Functions::get_taxonomy( $taxonomy_name );

			if ( ! $taxonomy->show_in_quick_edit ) {
				continue;
			}

			if ( $taxonomy->hierarchical ) {

				$terms = WP_Taxonomy_Functions::get_object_term_cache( $post->ID, $taxonomy_name );
				if ( false === $terms ) {
					$terms = WP_Taxonomy_Functions::wp_get_object_terms( $post->ID, $taxonomy_name );
					wp_cache_add( $post->ID, WP_Functions_Functions::wp_list_pluck( $terms, 'term_id' ), $taxonomy_name . '_relationships' );
				}
				$term_ids = empty( $terms ) ? array() : WP_Functions_Functions::wp_list_pluck( $terms, 'term_id' );

				echo '<div class="post_category" id="' . $taxonomy_name . '_' . $post->ID . '">' . implode( ',', $term_ids ) . '</div>';

			} else {

				$terms_to_edit = WP_Admin_Taxonomy_Functions::get_terms_to_edit( $post->ID, $taxonomy_name );
				if ( ! is_string( $terms_to_edit ) ) {
					$terms_to_edit = '';
				}

				echo '<div class="tags_input" id="' . $taxonomy_name . '_' . $post->ID . '">'
					. WP_Formatting_Functions::esc_html( str_replace( ',', ', ', $terms_to_edit ) ) . '</div>';

			}
		}

		if ( ! $post_type_object->hierarchical ) {
			echo '<div class="sticky">' . ( WP_Post_Functions::is_sticky( $post->ID ) ? 'sticky' : '' ) . '</div>';
		}

		if ( WP_Post_Functions::post_type_supports( $post->post_type, 'post-formats' ) ) {
			echo '<div class="post_format">' . WP_Formatting_Functions::esc_html( WP_Post_Formats_Functions::get_post_format( $post->ID ) ) . '</div>';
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

		if ( WP_Meta_Functions::is_protected_meta( $entry['meta_key'], 'post' ) ) {
			return '';
		}

		if ( ! $update_nonce ) {
			$update_nonce = wp_create_nonce( 'add-meta' );
		}

		$r = '';
		++$count;

		if ( WP_Functions_Functions::is_serialized( $entry['meta_value'] ) ) {
			if ( WP_Functions_Functions::is_serialized_string( $entry['meta_value'] ) ) {
				// This is a serialized string, so we should display it.
				$entry['meta_value'] = WP_Functions_Functions::maybe_unserialize( $entry['meta_value'] );
			} else {
				// This is a serialized array/object so we should NOT display it.
				--$count;
				return '';
			}
		}

		$entry['meta_key']   = WP_Formatting_Functions::esc_attr( $entry['meta_key'] );
		$entry['meta_value'] = WP_Formatting_Functions::esc_textarea( $entry['meta_value'] ); // Using a <textarea />.
		$entry['meta_id']    = (int) $entry['meta_id'];

		$delete_nonce = wp_create_nonce( 'delete-meta_' . $entry['meta_id'] );

		$r .= "\n\t<tr id='meta-{$entry['meta_id']}'>";
		$r .= "\n\t\t<td class='left'><label class='screen-reader-text' for='meta-{$entry['meta_id']}-key'>" .
			/* translators: Hidden accessibility text. */
			__( 'Key' ) .
		"</label><input name='meta[{$entry['meta_id']}][key]' id='meta-{$entry['meta_id']}-key' type='text' size='20' value='{$entry['meta_key']}' />";

		$r .= "\n\t\t<div class='submit'>";
		$r .= WP_Admin_Template_Functions::get_submit_button( __( 'Delete' ), 'deletemeta small', "deletemeta[{$entry['meta_id']}]", false, array( 'data-wp-lists' => "delete:the-list:meta-{$entry['meta_id']}::_ajax_nonce=$delete_nonce" ) );
		$r .= "\n\t\t";
		$r .= WP_Admin_Template_Functions::get_submit_button( __( 'Update' ), 'updatemeta small', "meta-{$entry['meta_id']}-submit", false, array( 'data-wp-lists' => "add:the-list:meta-{$entry['meta_id']}::_ajax_nonce-add-meta=$update_nonce" ) );
		$r .= '</div>';
		$r .= WP_Functions_Functions::wp_nonce_field( 'change-meta', '_ajax_nonce', false, false );
		$r .= '</td>';

		$r .= "\n\t\t<td><label class='screen-reader-text' for='meta-{$entry['meta_id']}-value'>" .
			/* translators: Hidden accessibility text. */
			__( 'Value' ) .
		"</label><textarea name='meta[{$entry['meta_id']}][value]' id='meta-{$entry['meta_id']}-value' rows='2' cols='30'>{$entry['meta_value']}</textarea></td>\n\t</tr>";
		return $r;
	}

	/** @see page_template_dropdown() */
	public static function page_template_dropdown( $default_template = '', $post_type = 'page' ) {
		$templates = WP_Admin_Theme_Functions::get_page_templates( null, $post_type );

		ksort( $templates );

		foreach ( array_keys( $templates ) as $template ) {
			$selected = WP_General_Template_Functions::selected( $default_template, $templates[ $template ], false );
			echo "\n\t<option value='" . WP_Formatting_Functions::esc_attr( $templates[ $template ] ) . "' $selected>" . WP_Formatting_Functions::esc_html( $template ) . '</option>';
		}
	}

	/** @see parent_dropdown() */
	public static function parent_dropdown( $default_page = 0, $parent_page = 0, $level = 0, $post = null ) {
		global $wpdb;

		$post  = WP_Post_Functions::get_post( $post );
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
				$selected = WP_General_Template_Functions::selected( $default_page, $item->ID, false );

				echo "\n\t<option class='level-$level' value='$item->ID' $selected>$pad " . WP_Formatting_Functions::esc_html( $item->post_title ) . '</option>';
				WP_Admin_Template_Functions::parent_dropdown( $default_page, $item->ID, $level + 1 );
			}
		} else {
			return false;
		}
	}

	/** @see wp_dropdown_roles() */
	public static function wp_dropdown_roles( $selected = '', $editable_roles = null ) {
		$r = '';

		if ( null === $editable_roles ) {
			$editable_roles = array_reverse( WP_Admin_User_Functions::get_editable_roles() );
		}

		foreach ( $editable_roles as $role => $details ) {
			$name = WP_L10n_Functions::translate_user_role( $details['name'] );
			// Preselect specified role.
			if ( $selected === $role ) {
				$r .= "\n\t<option selected='selected' value='" . WP_Formatting_Functions::esc_attr( $role ) . "'>$name</option>";
			} else {
				$r .= "\n\t<option value='" . WP_Formatting_Functions::esc_attr( $role ) . "'>$name</option>";
			}
		}

		echo $r;
	}

	/** @see add_meta_box() */
	public static function add_meta_box( $id, $title, $callback, $screen = null, $context = 'advanced', $priority = 'default', $callback_args = null ) {
		global $wp_meta_boxes;

		if ( empty( $screen ) ) {
			$screen = WP_Admin_Screen_Functions::get_current_screen();
		} elseif ( is_string( $screen ) ) {
			$screen = WP_Admin_Template_Functions::convert_to_screen( $screen );
		} elseif ( is_array( $screen ) ) {
			foreach ( $screen as $single_screen ) {
				WP_Admin_Template_Functions::add_meta_box( $id, $title, $callback, $single_screen, $context, $priority, $callback_args );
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
		$plugin  = WP_Admin_Template_Functions::_get_plugin_from_callback( $box['old_callback'] );
		$plugins = WP_Admin_Plugin_Functions::get_plugins();
		echo '<p>';
		if ( $plugin ) {
			/* translators: %s: The name of the plugin that generated this meta box. */
			printf( __( 'This meta box, from the %s plugin, is not compatible with the block editor.' ), "<strong>{$plugin['Name']}</strong>" );
		} else {
			_e( 'This meta box is not compatible with the block editor.' );
		}
		echo '</p>';

		if ( empty( $plugins['classic-editor/classic-editor.php'] ) ) {
			if ( WP_Capabilities_Functions::current_user_can( 'install_plugins' ) ) {
				$install_url = WP_Functions_Functions::wp_nonce_url(
					WP_Link_Template_Functions::self_admin_url( 'plugin-install.php?tab=favorites&user=wordpressdotorg&save=0' ),
					'save_wporg_username_' . WP_User_Functions::get_current_user_id()
				);

				echo '<p>';
				/* translators: %s: A link to install the Classic Editor plugin. */
				printf( __( 'Please install the <a href="%s">Classic Editor plugin</a> to use this meta box.' ), WP_Formatting_Functions::esc_url( $install_url ) );
				echo '</p>';
			}
		} elseif ( WP_Admin_Plugin_Functions::is_plugin_inactive( 'classic-editor/classic-editor.php' ) ) {
			if ( WP_Capabilities_Functions::current_user_can( 'activate_plugins' ) ) {
				$activate_url = WP_Functions_Functions::wp_nonce_url(
					WP_Link_Template_Functions::self_admin_url( 'plugins.php?action=activate&plugin=classic-editor/classic-editor.php' ),
					'activate-plugin_classic-editor/classic-editor.php'
				);

				echo '<p>';
				/* translators: %s: A link to activate the Classic Editor plugin. */
				printf( __( 'Please activate the <a href="%s">Classic Editor plugin</a> to use this meta box.' ), WP_Formatting_Functions::esc_url( $activate_url ) );
				echo '</p>';
			}
		} elseif ( $data_object instanceof WP_Post ) {
			$edit_url = WP_Functions_Functions::add_query_arg(
				array(
					'classic-editor'         => '',
					'classic-editor__forget' => '',
				),
				WP_Link_Template_Functions::get_edit_post_link( $data_object )
			);
			echo '<p>';
			/* translators: %s: A link to use the Classic Editor plugin. */
			printf( __( 'Please open the <a href="%s">classic editor</a> to use this meta box.' ), WP_Formatting_Functions::esc_url( $edit_url ) );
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

				$plugins = WP_Admin_Plugin_Functions::get_plugins();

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
			$screen = WP_Admin_Screen_Functions::get_current_screen();
		} elseif ( is_string( $screen ) ) {
			$screen = WP_Admin_Template_Functions::convert_to_screen( $screen );
		}

		$page = $screen->id;

		$hidden = WP_Admin_Screen_Functions::get_hidden_meta_boxes( $screen );

		printf( '<div id="%s-sortables" class="meta-box-sortables">', WP_Formatting_Functions::esc_attr( $context ) );

		/*
		 * Grab the ones the user has manually sorted.
		 * Pull them out of their previous context/priority and into the one the user chose.
		 */
		$sorted = WP_User_Functions::get_user_option( "meta-box-order_$page" );

		if ( ! $already_sorted && $sorted ) {
			foreach ( $sorted as $box_context => $ids ) {
				foreach ( explode( ',', $ids ) as $id ) {
					if ( $id && 'dashboard_browser_nag' !== $id ) {
						WP_Admin_Template_Functions::add_meta_box( $id, null, null, $screen, $box_context, 'sorted' );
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
						echo '<div id="' . $box['id'] . '" class="postbox ' . WP_Admin_Post_Functions::postbox_classes( $box['id'], $page ) . $hidden_class . '" ' . ' role="region" aria-label="' . WP_Formatting_Functions::esc_attr( WP_Formatting_Functions::wp_strip_all_tags( $box['title'] ) ) . '">' . "\n";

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
							echo WP_General_Template_Functions::wp_get_tooltip( __( 'Move up' ), $move_up_args );

							$move_down_button = '<button type="button" class="handle-order-lower" aria-describedby="' . $box['id'] . '-title">
							<span class="screen-reader-text">' . __( 'Move down' ) . '</span>
							<span class="order-lower-indicator" aria-hidden="true"></span>
						</button>';
							$move_down_args   = array(
								'id'     => $box['id'] . '-handle-order-lower-description',
								'button' => $move_down_button,
							);
							echo WP_General_Template_Functions::wp_get_tooltip( __( 'Move down' ), $move_down_args );

							$show_hide_button = '<button type="button" class="handlediv" aria-expanded="true" aria-describedby="' . $box['id'] . '-title">
							<span class="screen-reader-text">' . __( 'Show or hide panel' ) . '</span>
							<span class="toggle-indicator" aria-hidden="true"></span>
						</button>';
							$show_hide_args   = array(
								'id'     => $box['id'] . '-handlediv',
								'button' => $show_hide_button,
							);
							echo WP_General_Template_Functions::wp_get_tooltip( __( 'Show or hide panel' ), $show_hide_args );

							echo '</div>';
						}
						echo '</div>';

						echo '<div class="inside">' . "\n";

						if ( WP_DEBUG && ! $block_compatible && 'edit' === $screen->parent_base && ! $screen->is_block_editor() && ! isset( $_GET['meta-box-loader'] ) ) {
							$plugin = WP_Admin_Template_Functions::_get_plugin_from_callback( $box['callback'] );
							if ( $plugin ) {
								$meta_box_not_compatible_message = sprintf(
									/* translators: %s: The name of the plugin that generated this meta box. */
									__( 'This meta box, from the %s plugin, is not compatible with the block editor.' ),
									"<strong>{$plugin['Name']}</strong>"
								);
								WP_Functions_Functions::wp_admin_notice(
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
			$screen = WP_Admin_Screen_Functions::get_current_screen();
		} elseif ( is_string( $screen ) ) {
			$screen = WP_Admin_Template_Functions::convert_to_screen( $screen );
		} elseif ( is_array( $screen ) ) {
			foreach ( $screen as $single_screen ) {
				WP_Admin_Template_Functions::remove_meta_box( $id, $single_screen, $context );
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

		$section = WP_Functions_Functions::wp_parse_args( $args, $defaults );

		if ( 'misc' === $page ) {
			WP_Functions_Functions::_deprecated_argument(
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
			WP_Functions_Functions::_deprecated_argument(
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
			WP_Functions_Functions::_deprecated_argument(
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
			WP_Functions_Functions::_deprecated_argument(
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
					echo WP_Kses_Functions::wp_kses_post( sprintf( $section['before_section'], WP_Formatting_Functions::esc_attr( $section['section_class'] ) ) );
				} else {
					echo WP_Kses_Functions::wp_kses_post( $section['before_section'] );
				}
			}

			if ( $section['title'] ) {
				$unique_id = WP_Functions_Functions::wp_unique_id( 'wp-settings-section-' . $section['id'] . '-' );
				echo '<h2 id="' . WP_Formatting_Functions::esc_attr( $unique_id ) . '">' . $section['title'] . "</h2>\n";
			}

			if ( $section['callback'] ) {
				call_user_func( $section['callback'], $section );
			}

			if ( isset( $wp_settings_fields[ $page ][ $section['id'] ] ) ) {
				echo '<table class="form-table" role="presentation">';
				WP_Admin_Template_Functions::do_settings_fields( $page, $section['id'] );
				echo '</table>';
			}

			if ( '' !== $section['after_section'] ) {
				echo WP_Kses_Functions::wp_kses_post( $section['after_section'] );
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
				$class = ' class="' . WP_Formatting_Functions::esc_attr( $field['args']['class'] ) . '"';
			}

			echo "<tr{$class}>";

			if ( ! empty( $field['args']['label_for'] ) ) {
				echo '<th scope="row"><label for="' . WP_Formatting_Functions::esc_attr( $field['args']['label_for'] ) . '">' . $field['title'] . '</label></th>';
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
			WP_Formatting_Functions::sanitize_option( $setting, WP_Option_Functions::get_option( $setting ) );
		}

		// If settings were passed back from options.php then use them.
		if ( isset( $_GET['settings-updated'] ) && $_GET['settings-updated'] && WP_Option_Functions::get_transient( 'settings_errors' ) ) {
			$wp_settings_errors = array_merge( (array) $wp_settings_errors, WP_Option_Functions::get_transient( 'settings_errors' ) );
			WP_Option_Functions::delete_transient( 'settings_errors' );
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

		$settings_errors = WP_Admin_Template_Functions::get_settings_errors( $setting, $sanitize );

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

			WP_Functions_Functions::wp_admin_notice(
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
		$post = WP_Post_Functions::get_post();
		if ( isset( $post->post_password ) ) {
			echo WP_Formatting_Functions::esc_attr( $post->post_password );
		}
	}

	/** @see _draft_or_post_title() */
	public static function _draft_or_post_title( $post = 0 ) {
		$title = WP_Post_Template_Functions::get_the_title( $post );
		if ( empty( $title ) ) {
			$title = __( '(no title)' );
		}
		return WP_Formatting_Functions::esc_html( $title );
	}

	/** @see _admin_search_query() */
	public static function _admin_search_query() {
		echo isset( $_REQUEST['s'] ) ? WP_Formatting_Functions::esc_attr( WP_Formatting_Functions::wp_unslash( $_REQUEST['s'] ) ) : '';
	}

	/** @see _post_states() */
	public static function _post_states( $post, $display = true ) {
		$post_states      = WP_Admin_Template_Functions::get_post_states( $post );
		$post_states_html = '';

		if ( ! empty( $post_states ) ) {
			$state_count = count( $post_states );
			$separator   = WP_L10n_Functions::wp_get_list_item_separator();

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
			if ( WP_Post_Functions::get_post_meta( $post->ID, '_customize_changeset_uuid', true ) ) {
				$post_states[] = __( 'Customization Draft' );
			} elseif ( 'draft' !== $post_status ) {
				$post_states['draft'] = _x( 'Draft', 'post status' );
			}
		} elseif ( 'trash' === $post->post_status && WP_Post_Functions::get_post_meta( $post->ID, '_customize_changeset_uuid', true ) ) {
			$post_states[] = _x( 'Customization Draft', 'post status' );
		}

		if ( 'pending' === $post->post_status && 'pending' !== $post_status ) {
			$post_states['pending'] = _x( 'Pending', 'post status' );
		}

		if ( WP_Post_Functions::is_sticky( $post->ID ) ) {
			$post_states['sticky'] = _x( 'Sticky', 'post status' );
		}

		if ( 'future' === $post->post_status ) {
			$post_states['scheduled'] = _x( 'Scheduled', 'post status' );
		}

		if ( 'page' === WP_Option_Functions::get_option( 'show_on_front' ) ) {
			if ( (int) WP_Option_Functions::get_option( 'page_on_front' ) === $post->ID ) {
				$post_states['page_on_front'] = _x( 'Front Page', 'page label' );
			}

			if ( (int) WP_Option_Functions::get_option( 'page_for_posts' ) === $post->ID ) {
				$post_states['page_for_posts'] = _x( 'Posts Page', 'page label' );
			}
		}

		if ( (int) WP_Option_Functions::get_option( 'wp_page_for_privacy_policy' ) === $post->ID ) {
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
		$media_states        = WP_Admin_Template_Functions::get_media_states( $post );
		$media_states_string = '';

		if ( ! empty( $media_states ) ) {
			$state_count = count( $media_states );
			$separator   = WP_L10n_Functions::wp_get_list_item_separator();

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
		$stylesheet   = WP_Option_Functions::get_option( 'stylesheet' );

		if ( WP_Theme_Functions::current_theme_supports( 'custom-header' ) ) {
			$meta_header = WP_Post_Functions::get_post_meta( $post->ID, '_wp_attachment_is_custom_header', true );

			if ( WP_Theme_Functions::is_random_header_image() ) {
				if ( ! isset( $header_images ) ) {
					$header_images = WP_Functions_Functions::wp_list_pluck( WP_Theme_Functions::get_uploaded_header_images(), 'attachment_id' );
				}

				if ( $meta_header === $stylesheet && in_array( $post->ID, $header_images, true ) ) {
					$media_states[] = __( 'Header Image' );
				}
			} else {
				$header_image = WP_Theme_Functions::get_header_image();

				// Display "Header Image" if the image was ever used as a header image.
				if ( ! empty( $meta_header ) && $meta_header === $stylesheet && WP_Post_Functions::wp_get_attachment_url( $post->ID ) !== $header_image ) {
					$media_states[] = __( 'Header Image' );
				}

				// Display "Current Header Image" if the image is currently the header image.
				if ( $header_image && WP_Post_Functions::wp_get_attachment_url( $post->ID ) === $header_image ) {
					$media_states[] = __( 'Current Header Image' );
				}
			}

			if ( WP_Theme_Functions::get_theme_support( 'custom-header', 'video' ) && WP_Theme_Functions::has_header_video() ) {
				$mods = WP_Theme_Functions::get_theme_mods();
				if ( isset( $mods['header_video'] ) && $post->ID === $mods['header_video'] ) {
					$media_states[] = __( 'Current Header Video' );
				}
			}
		}

		if ( WP_Theme_Functions::current_theme_supports( 'custom-background' ) ) {
			$meta_background = WP_Post_Functions::get_post_meta( $post->ID, '_wp_attachment_is_custom_background', true );

			if ( ! empty( $meta_background ) && $meta_background === $stylesheet ) {
				$media_states[] = __( 'Background Image' );

				$background_image = WP_Theme_Functions::get_background_image();
				if ( $background_image && WP_Post_Functions::wp_get_attachment_url( $post->ID ) === $background_image ) {
					$media_states[] = __( 'Current Background Image' );
				}
			}
		}

		if ( (int) WP_Option_Functions::get_option( 'site_icon' ) === $post->ID ) {
			$media_states[] = __( 'Site Icon' );
		}

		if ( (int) WP_Theme_Functions::get_theme_mod( 'custom_logo' ) === $post->ID ) {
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
		echo WP_Admin_Template_Functions::get_submit_button( $text, $type, $name, $wrap, $other_attributes );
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
				$attributes .= $attribute . '="' . WP_Formatting_Functions::esc_attr( $value ) . '" '; // Trailing space is important.
			}
		} elseif ( ! empty( $other_attributes ) ) { // Attributes provided as a string.
			$attributes = $other_attributes;
		}

		// Don't output empty name and id attributes.
		$name_attr = $name ? ' name="' . WP_Formatting_Functions::esc_attr( $name ) . '"' : '';
		$id_attr   = $id ? ' id="' . WP_Formatting_Functions::esc_attr( $id ) . '"' : '';

		$button  = '<input type="submit"' . $name_attr . $id_attr . ' class="' . WP_Formatting_Functions::esc_attr( $class );
		$button .= '" value="' . WP_Formatting_Functions::esc_attr( $text ) . '" ' . $attributes . ' />';

		if ( $wrap ) {
			$button = '<p class="submit">' . $button . '</p>';
		}

		return $button;
	}

	/** @see convert_to_screen() */
	public static function convert_to_screen( $hook_name ) {
		if ( ! class_exists( 'WP_Screen' ) ) {
			WP_Functions_Functions::_doing_it_wrong(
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

		WP_Functions_Functions::wp_admin_notice(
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
		$parsed_args = WP_Functions_Functions::wp_parse_args( $args, $defaults );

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
			$title  = sprintf( $format, WP_Functions_Functions::number_format_i18n( $rating, 1 ), WP_Functions_Functions::number_format_i18n( $parsed_args['number'] ) );
		} else {
			/* translators: Hidden accessibility text. %s: The rating. */
			$title = sprintf( __( '%s rating' ), WP_Functions_Functions::number_format_i18n( $rating, 1 ) );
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
		WP_Functions_Functions::wp_admin_notice(
			__( 'You are currently editing the page that shows your latest posts.' ),
			array(
				'type'               => 'warning',
				'additional_classes' => array( 'inline' ),
			)
		);
	}

	/** @see _wp_block_editor_posts_page_notice() */
	public static function _wp_block_editor_posts_page_notice() {
		WP_Functions_Wp_Scripts_Functions::wp_add_inline_script(
			'wp-notices',
			sprintf(
				'wp.data.dispatch( "core/notices" ).createWarningNotice( "%s", { isDismissible: false } )',
				__( 'You are currently editing the page that shows your latest posts.' )
			),
			'after'
		);
	}

	/** @see wp_popular_terms_checklist() */
	public static function wp_popular_terms_checklist( $taxonomy, $default_term = 0, $number = 10, $display = true ) {
		$post = WP_Post_Functions::get_post();

		if ( $post && $post->ID ) {
			$checked_terms = WP_Taxonomy_Functions::wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
		} else {
			$checked_terms = array();
		}

		$terms = WP_Taxonomy_Functions::get_terms(
			array(
				'taxonomy'     => $taxonomy,
				'orderby'      => 'count',
				'order'        => 'DESC',
				'number'       => $number,
				'hierarchical' => false,
			)
		);

		$tax = WP_Taxonomy_Functions::get_taxonomy( $taxonomy );

		$popular_ids = array();

		foreach ( (array) $terms as $term ) {
			$popular_ids[] = $term->term_id;

			if ( ! $display ) { // Hack for Ajax use.
				continue;
			}

			$id      = "popular-$taxonomy-$term->term_id";
			$checked = in_array( $term->term_id, $checked_terms, true ) ? 'checked="checked"' : '';
			?>

		<li id="<?php echo $id; ?>" class="popular-category">
			<label class="selectit">
				<input id="in-<?php echo $id; ?>" type="checkbox" <?php echo $checked; ?> value="<?php echo (int) $term->term_id; ?>" <?php WP_General_Template_Functions::disabled( ! WP_Capabilities_Functions::current_user_can( $tax->cap->assign_terms ) ); ?> />
				<?php
					/** This filter is documented in wp-includes/category-template.php */
					echo WP_Formatting_Functions::esc_html( apply_filters( 'the_category', $term->name, '', '' ) );
					?>
			</label>
		</li>

		<?php
		}
		return $popular_ids;
	}

	/** @see wp_comment_reply() */
	public static function wp_comment_reply( $position = 1, $checkbox = false, $mode = 'single', $table_row = true ) {
		global $wp_list_table;
		/**
		 * Filters the in-line comment reply-to form output in the Comments
		 * list table.
		 *
		 * Returning a non-empty value here will short-circuit display
		 * of the in-line comment-reply form in the Comments list table,
		 * echoing the returned value instead.
		 *
		 * @since 2.7.0
		 *
		 * @see wp_comment_reply()
		 *
		 * @param string $content The reply-to form content.
		 * @param array  $args    An array of default args.
		 */
		$content = apply_filters(
			'wp_comment_reply',
			'',
			array(
				'position' => $position,
				'checkbox' => $checkbox,
				'mode'     => $mode,
			)
		);

		if ( ! empty( $content ) ) {
			echo $content;
			return;
		}

		if ( ! $wp_list_table ) {
			if ( 'single' === $mode ) {
				$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( 'WP_Post_Comments_List_Table' );
			} else {
				$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( 'WP_Comments_List_Table' );
			}
		}

		?>
<form method="get">
	<?php if ( $table_row ) : ?>
<table style="display:none;"><tbody id="com-reply"><tr id="replyrow" class="inline-edit-row" style="display:none;"><td colspan="<?php echo $wp_list_table->get_column_count(); ?>" class="colspanchange">
<?php else : ?>
<div id="com-reply" style="display:none;"><div id="replyrow" style="display:none;">
<?php endif; ?>
	<fieldset class="comment-reply">
	<legend>
		<span class="hidden" id="editlegend"><?php _e( 'Edit Comment' ); ?></span>
		<span class="hidden" id="replyhead"><?php _e( 'Reply to Comment' ); ?></span>
		<span class="hidden" id="addhead"><?php _e( 'Add Comment' ); ?></span>
	</legend>

	<div id="replycontainer">
	<label for="replycontent" class="screen-reader-text">
		<?php
			/* translators: Hidden accessibility text. */
			_e( 'Comment' );
			?>
	</label>
	<?php
		$quicktags_settings = array( 'buttons' => 'strong,em,link,block,del,ins,img,ul,ol,li,code,close' );
		WP_General_Template_Functions::wp_editor(
			'',
			'replycontent',
			array(
				'media_buttons' => false,
				'tinymce'       => false,
				'quicktags'     => $quicktags_settings,
			)
		);
		?>
	</div>

	<div id="edithead" style="display:none;">
		<div class="inside">
		<label for="author-name"><?php _e( 'Name' ); ?></label>
		<input type="text" name="newcomment_author" size="50" value="" id="author-name" />
		</div>

		<div class="inside">
		<label for="author-email"><?php _e( 'Email' ); ?></label>
		<input type="text" name="newcomment_author_email" size="50" class="code" value="" id="author-email" />
		</div>

		<div class="inside">
		<label for="author-url"><?php _e( 'URL' ); ?></label>
		<input type="text" id="author-url" name="newcomment_author_url" class="code" size="103" value="" />
		</div>
	</div>

	<div id="replysubmit" class="submit">
		<p class="reply-submit-buttons">
			<button type="button" class="save button button-primary">
				<span id="addbtn" style="display: none;"><?php _e( 'Add Comment' ); ?></span>
				<span id="savebtn" style="display: none;"><?php _e( 'Update Comment' ); ?></span>
				<span id="replybtn" style="display: none;"><?php _e( 'Submit Reply' ); ?></span>
			</button>
			<button type="button" class="cancel button"><?php _e( 'Cancel' ); ?></button>
			<span class="waiting spinner"></span>
		</p>
		<?php
			WP_Functions_Functions::wp_admin_notice(
				'<p class="error"></p>',
				array(
					'type'               => 'error',
					'additional_classes' => array( 'notice-alt', 'inline', 'hidden' ),
					'paragraph_wrap'     => false,
				)
			);
			?>
	</div>

	<input type="hidden" name="action" id="action" value="" />
	<input type="hidden" name="comment_ID" id="comment_ID" value="" />
	<input type="hidden" name="comment_post_ID" id="comment_post_ID" value="" />
	<input type="hidden" name="status" id="status" value="" />
	<input type="hidden" name="position" id="position" value="<?php echo $position; ?>" />
	<input type="hidden" name="checkbox" id="checkbox" value="<?php echo $checkbox ? 1 : 0; ?>" />
	<input type="hidden" name="mode" id="mode" value="<?php echo WP_Formatting_Functions::esc_attr( $mode ); ?>" />
	<?php
			WP_Functions_Functions::wp_nonce_field( 'replyto-comment', '_ajax_nonce-replyto-comment', false );
		if ( WP_Capabilities_Functions::current_user_can( 'unfiltered_html' ) ) {
			WP_Functions_Functions::wp_nonce_field( 'unfiltered-html-comment', '_wp_unfiltered_html_comment', false );
		}
		?>
	</fieldset>
	<?php if ( $table_row ) : ?>
</td></tr></tbody></table>
	<?php else : ?>
</div></div>
	<?php endif; ?>
</form>
	<?php
	}

	/** @see wp_comment_trashnotice() */
	public static function wp_comment_trashnotice() {
		?>
<div class="hidden" id="trash-undo-holder">
	<div class="trash-undo-inside">
		<?php
			/* translators: %s: Comment author, filled by Ajax. */
			printf( __( 'Comment by %s moved to the Trash.' ), '<strong></strong>' );
			?>
		<span class="undo untrash"><a href="#"><?php _e( 'Undo' ); ?></a></span>
	</div>
</div>
<div class="hidden" id="spam-undo-holder">
	<div class="spam-undo-inside">
		<?php
			/* translators: %s: Comment author, filled by Ajax. */
			printf( __( 'Comment by %s marked as spam.' ), '<strong></strong>' );
			?>
		<span class="undo unspam"><a href="#"><?php _e( 'Undo' ); ?></a></span>
	</div>
</div>
	<?php
	}

	/** @see list_meta() */
	public static function list_meta( $meta ) {
		// Exit if no meta.
		if ( ! $meta ) {
			echo '
<table id="list-table" style="display: none;">
	<thead>
	<tr>
		<th class="left">' . _x( 'Name', 'meta name' ) . '</th>
		<th>' . __( 'Value' ) . '</th>
	</tr>
	</thead>
	<tbody id="the-list" data-wp-lists="list:meta">
	<tr><td></td></tr>
	</tbody>
</table>'; // TBODY needed for list-manipulation JS.
			return;
		}
		$count = 0;
		?>
<table id="list-table">
	<thead>
	<tr>
		<th class="left"><?php _ex( 'Name', 'meta name' ); ?></th>
		<th><?php _e( 'Value' ); ?></th>
	</tr>
	</thead>
	<tbody id='the-list' data-wp-lists='list:meta'>
	<?php
		foreach ( $meta as $entry ) {
			echo WP_Admin_Template_Functions::_list_meta_row( $entry, $count );
		}
		?>
	</tbody>
</table>
	<?php
	}

	/** @see meta_form() */
	public static function meta_form( $post = null ) {
		global $wpdb;
		$post = WP_Post_Functions::get_post( $post );

		/**
		 * Filters values for the meta key dropdown in the Custom Fields meta box.
		 *
		 * Returning a non-null value will effectively short-circuit and avoid a
		 * potentially expensive query against postmeta.
		 *
		 * @since 4.4.0
		 *
		 * @param array|null $keys Pre-defined meta keys to be used in place of a postmeta query. Default null.
		 * @param WP_Post    $post The current post object.
		 */
		$keys = apply_filters( 'postmeta_form_keys', null, $post );

		if ( null === $keys ) {
			/**
			 * Filters the number of custom fields to retrieve for the drop-down
			 * in the Custom Fields meta box.
			 *
			 * @since 2.1.0
			 *
			 * @param int $limit Number of custom fields to retrieve. Default 30.
			 */
			$limit = apply_filters( 'postmeta_form_limit', 30 );

			$keys = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT meta_key
				FROM $wpdb->postmeta
				WHERE meta_key NOT BETWEEN '_' AND '_z'
				HAVING meta_key NOT LIKE %s
				ORDER BY meta_key
				LIMIT %d",
					$wpdb->esc_like( '_' ) . '%',
					$limit
				)
			);
		}

		if ( $keys ) {
			natcasesort( $keys );
		}
		?>
<p><strong><?php _e( 'Add Custom Field:' ); ?></strong></p>
<table id="newmeta">
<thead>
<tr>
<th class="left"><label for="metakeyselect"><?php _ex( 'Name', 'meta name' ); ?></label></th>
<th><label for="metavalue"><?php _e( 'Value' ); ?></label></th>
</tr>
</thead>

<tbody>
<tr>
<td id="newmetaleft" class="left">
	<?php if ( $keys ) { ?>
<select id="metakeyselect" name="metakeyselect">
<option value="#NONE#"><?php _e( '&mdash; Select &mdash;' ); ?></option>
		<?php
			foreach ( $keys as $key ) {
				if ( WP_Meta_Functions::is_protected_meta( $key, 'post' ) || ! WP_Capabilities_Functions::current_user_can( 'add_post_meta', $post->ID, $key ) ) {
					continue;
				}
				echo "\n<option value='" . WP_Formatting_Functions::esc_attr( $key ) . "'>" . WP_Formatting_Functions::esc_html( $key ) . '</option>';
			}
			?>
</select>
<input class="hidden" type="text" id="metakeyinput" name="metakeyinput" value="" aria-label="<?php _e( 'New custom field name' ); ?>" />
<button type="button" id="newmeta-button" class="button button-small hide-if-no-js" onclick="jQuery('#metakeyinput, #metakeyselect, #enternew, #cancelnew').toggleClass('hidden');jQuery('#metakeyinput, #metakeyselect').filter(':visible').trigger('focus');">
<span id="enternew"><?php _e( 'Enter new' ); ?></span>
<span id="cancelnew" class="hidden"><?php _e( 'Cancel' ); ?></span></button>
<?php } else { ?>
<input type="text" id="metakeyinput" name="metakeyinput" value="" />
<?php } ?>
</td>
<td><textarea id="metavalue" name="metavalue" rows="2" cols="25"></textarea>
	<?php WP_Functions_Functions::wp_nonce_field( 'add-meta', '_ajax_nonce-add-meta', false ); ?>
</td>
</tr>
</tbody>
</table>
<div class="submit add-custom-field">
	<?php
		WP_Admin_Template_Functions::submit_button(
			__( 'Add Custom Field' ),
			'',
			'addmeta',
			false,
			array(
				'id'            => 'newmeta-submit',
				'data-wp-lists' => 'add:the-list:newmeta',
			)
		);
		?>
</div>
	<?php
	}

	/** @see touch_time() */
	public static function touch_time( $edit = 1, $for_post = 1, $tab_index = 0, $multi = 0 ) {
		global $wp_locale;
		$post = WP_Post_Functions::get_post();

		if ( $for_post ) {
			$edit = ! ( in_array( $post->post_status, array( 'draft', 'pending' ), true ) && ( ! $post->post_date_gmt || '0000-00-00 00:00:00' === $post->post_date_gmt ) );
		}

		$tab_index_attribute = '';
		if ( (int) $tab_index > 0 ) {
			$tab_index_attribute = " tabindex=\"$tab_index\"";
		}

		$post_date = ( $for_post ) ? $post->post_date : WP_Comment_Functions::get_comment()->comment_date;
		$jj        = ( $edit ) ? WP_Functions_Functions::mysql2date( 'd', $post_date, false ) : WP_Functions_Functions::current_time( 'd' );
		$mm        = ( $edit ) ? WP_Functions_Functions::mysql2date( 'm', $post_date, false ) : WP_Functions_Functions::current_time( 'm' );
		$aa        = ( $edit ) ? WP_Functions_Functions::mysql2date( 'Y', $post_date, false ) : WP_Functions_Functions::current_time( 'Y' );
		$hh        = ( $edit ) ? WP_Functions_Functions::mysql2date( 'H', $post_date, false ) : WP_Functions_Functions::current_time( 'H' );
		$mn        = ( $edit ) ? WP_Functions_Functions::mysql2date( 'i', $post_date, false ) : WP_Functions_Functions::current_time( 'i' );
		$ss        = ( $edit ) ? WP_Functions_Functions::mysql2date( 's', $post_date, false ) : WP_Functions_Functions::current_time( 's' );

		$cur_jj = WP_Functions_Functions::current_time( 'd' );
		$cur_mm = WP_Functions_Functions::current_time( 'm' );
		$cur_aa = WP_Functions_Functions::current_time( 'Y' );
		$cur_hh = WP_Functions_Functions::current_time( 'H' );
		$cur_mn = WP_Functions_Functions::current_time( 'i' );

		$month = '<label><span class="screen-reader-text">' .
			/* translators: Hidden accessibility text. */
			__( 'Month' ) .
		'</span><select class="form-required" ' . ( $multi ? '' : 'id="mm" ' ) . 'name="mm"' . $tab_index_attribute . ">\n";
		for ( $i = 1; $i < 13; $i = $i + 1 ) {
			$monthnum  = WP_Formatting_Functions::zeroise( $i, 2 );
			$monthtext = $wp_locale->get_month_abbrev( $wp_locale->get_month( $i ) );
			$month    .= "\t\t\t" . '<option value="' . $monthnum . '" data-text="' . $monthtext . '" ' . WP_General_Template_Functions::selected( $monthnum, $mm, false ) . '>';
			/* translators: 1: Month number (01, 02, etc.), 2: Month abbreviation. */
			$month .= sprintf( __( '%1$s-%2$s' ), $monthnum, $monthtext ) . "</option>\n";
		}
		$month .= '</select></label>';

		$day = '<label><span class="screen-reader-text">' .
			/* translators: Hidden accessibility text. */
			__( 'Day' ) .
		'</span><input type="text" ' . ( $multi ? '' : 'id="jj" ' ) . 'name="jj" value="' . $jj . '" size="2" maxlength="2"' . $tab_index_attribute . ' autocomplete="off" class="form-required" inputmode="numeric" /></label>';
		$year = '<label><span class="screen-reader-text">' .
			/* translators: Hidden accessibility text. */
			__( 'Year' ) .
		'</span><input type="text" ' . ( $multi ? '' : 'id="aa" ' ) . 'name="aa" value="' . $aa . '" size="4" maxlength="4"' . $tab_index_attribute . ' autocomplete="off" class="form-required" inputmode="numeric" /></label>';
		$hour = '<label><span class="screen-reader-text">' .
			/* translators: Hidden accessibility text. */
			__( 'Hour' ) .
		'</span><input type="text" ' . ( $multi ? '' : 'id="hh" ' ) . 'name="hh" value="' . $hh . '" size="2" maxlength="2"' . $tab_index_attribute . ' autocomplete="off" class="form-required" inputmode="numeric" /></label>';
		$minute = '<label><span class="screen-reader-text">' .
			/* translators: Hidden accessibility text. */
			__( 'Minute' ) .
		'</span><input type="text" ' . ( $multi ? '' : 'id="mn" ' ) . 'name="mn" value="' . $mn . '" size="2" maxlength="2"' . $tab_index_attribute . ' autocomplete="off" class="form-required" inputmode="numeric" /></label>';

		echo '<div class="timestamp-wrap">';
		/* translators: 1: Month, 2: Day, 3: Year, 4: Hour, 5: Minute. */
		printf( __( '%1$s %2$s, %3$s at %4$s:%5$s' ), $month, $day, $year, $hour, $minute );

		echo '</div><input type="hidden" id="ss" name="ss" value="' . $ss . '" />';

		if ( $multi ) {
			return;
		}

		echo "\n\n";

		$map = array(
			'mm' => array( $mm, $cur_mm ),
			'jj' => array( $jj, $cur_jj ),
			'aa' => array( $aa, $cur_aa ),
			'hh' => array( $hh, $cur_hh ),
			'mn' => array( $mn, $cur_mn ),
		);

		foreach ( $map as $timeunit => $value ) {
			list( $unit, $curr ) = $value;

			echo '<input type="hidden" id="hidden_' . $timeunit . '" name="hidden_' . $timeunit . '" value="' . $unit . '" />' . "\n";
			$cur_timeunit = 'cur_' . $timeunit;
			echo '<input type="hidden" id="' . $cur_timeunit . '" name="' . $cur_timeunit . '" value="' . $curr . '" />' . "\n";
		}
		?>

<p>
<a href="#edit_timestamp" class="save-timestamp hide-if-no-js button"><?php _e( 'OK' ); ?></a>
<a href="#edit_timestamp" class="cancel-timestamp hide-if-no-js button-cancel"><?php _e( 'Cancel' ); ?></a>
</p>
	<?php
	}

	/** @see wp_import_upload_form() */
	public static function wp_import_upload_form( $action ) {

		/**
		 * Filters the maximum allowed upload size for import files.
		 *
		 * @since 2.3.0
		 *
		 * @see wp_max_upload_size()
		 *
		 * @param int $max_upload_size Allowed upload size. Default 1 MB.
		 */
		$bytes      = apply_filters( 'import_upload_size_limit', WP_Media_Functions::wp_max_upload_size() );
		$size       = WP_Functions_Functions::size_format( $bytes );
		$upload_dir = WP_Functions_Functions::wp_upload_dir();
		if ( ! empty( $upload_dir['error'] ) ) :
			$upload_directory_error  = '<p>' . __( 'Before you can upload your import file, you will need to fix the following error:' ) . '</p>';
			$upload_directory_error .= '<p><strong>' . $upload_dir['error'] . '</strong></p>';
			WP_Functions_Functions::wp_admin_notice(
				$upload_directory_error,
				array(
					'additional_classes' => array( 'error' ),
					'paragraph_wrap'     => false,
				)
			);
		else :
			?>
<form enctype="multipart/form-data" id="import-upload-form" method="post" class="wp-upload-form" action="<?php echo WP_Formatting_Functions::esc_url( WP_Functions_Functions::wp_nonce_url( $action, 'import-upload' ) ); ?>">
<p>
		<?php
			printf(
				'<label for="upload">%s</label> (%s)',
				__( 'Choose a file from your computer:' ),
				/* translators: %s: Maximum allowed file size. */
				sprintf( __( 'Maximum size: %s' ), $size )
			);
			?>
<input type="file" id="upload" name="import" size="25" />
<input type="hidden" name="action" value="save" />
<input type="hidden" name="max_file_size" value="<?php echo $bytes; ?>" />
</p>
		<?php WP_Admin_Template_Functions::submit_button( __( 'Upload file and import' ), 'primary' ); ?>
</form>
		<?php
		endif;
	}

	/** @see do_accordion_sections() */
	public static function do_accordion_sections( $screen, $context, $data_object ) {
		global $wp_meta_boxes;

		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'accordion' );

		if ( empty( $screen ) ) {
			$screen = WP_Admin_Screen_Functions::get_current_screen();
		} elseif ( is_string( $screen ) ) {
			$screen = WP_Admin_Template_Functions::convert_to_screen( $screen );
		}

		$page = $screen->id;

		$hidden = WP_Admin_Screen_Functions::get_hidden_meta_boxes( $screen );
		?>
	<div id="side-sortables" class="accordion-container">
		<ul class="outer-border">
	<?php
		$i          = 0;
		$first_open = false;

		if ( isset( $wp_meta_boxes[ $page ][ $context ] ) ) {
			foreach ( array( 'high', 'core', 'default', 'low' ) as $priority ) {
				if ( isset( $wp_meta_boxes[ $page ][ $context ][ $priority ] ) ) {
					foreach ( $wp_meta_boxes[ $page ][ $context ][ $priority ] as $box ) {
						if ( false === $box || ! $box['title'] ) {
							continue;
						}

						++$i;
						$hidden_class = in_array( $box['id'], $hidden, true ) ? 'hide-if-js' : '';

						$open_class    = '';
						$aria_expanded = 'false';
						if ( ! $first_open && empty( $hidden_class ) ) {
							$first_open    = true;
							$open_class    = 'open';
							$aria_expanded = 'true';
						}
						?>
					<li class="control-section accordion-section <?php echo $hidden_class; ?> <?php echo $open_class; ?> <?php echo WP_Formatting_Functions::esc_attr( $box['id'] ); ?>" id="<?php echo WP_Formatting_Functions::esc_attr( $box['id'] ); ?>">
						<h3 class="accordion-section-title hndle">
							<button type="button" class="accordion-trigger" aria-expanded="<?php echo $aria_expanded; ?>" aria-controls="<?php echo WP_Formatting_Functions::esc_attr( $box['id'] ); ?>-content">
								<span class="accordion-title">
									<?php echo WP_Formatting_Functions::esc_html( $box['title'] ); ?>
									<span class="dashicons dashicons-arrow-down" aria-hidden="true"></span>
								</span>
							</button>
						</h3>
						<div class="accordion-section-content <?php WP_Admin_Post_Functions::postbox_classes( $box['id'], $page ); ?>" id="<?php echo WP_Formatting_Functions::esc_attr( $box['id'] ); ?>-content">
							<div class="inside">
								<?php call_user_func( $box['callback'], $data_object, $box ); ?>
							</div><!-- .inside -->
						</div><!-- .accordion-section-content -->
					</li><!-- .accordion-section -->
					<?php
					}
				}
			}
		}
		?>
		</ul><!-- .outer-border -->
	</div><!-- .accordion-container -->
	<?php
		return $i;
	}

	/** @see find_posts_div() */
	public static function find_posts_div( $found_action = '' ) {
		?>
	<div id="find-posts" class="find-box" style="display: none;">
		<div id="find-posts-head" class="find-box-head">
			<?php _e( 'Attach to existing content' ); ?>
			<button type="button" id="find-posts-close"><span class="screen-reader-text">
				<?php
					/* translators: Hidden accessibility text. */
					_e( 'Close media attachment panel' );
					?>
			</span></button>
		</div>
		<div class="find-box-inside">
			<div class="find-box-search">
				<?php if ( $found_action ) { ?>
					<input type="hidden" name="found_action" value="<?php echo WP_Formatting_Functions::esc_attr( $found_action ); ?>" />
				<?php } ?>
				<input type="hidden" name="affected" id="affected" value="" />
				<?php WP_Functions_Functions::wp_nonce_field( 'find-posts', '_ajax_nonce', false ); ?>
				<label class="screen-reader-text" for="find-posts-input">
					<?php
						/* translators: Hidden accessibility text. */
						_e( 'Search' );
						?>
				</label>
				<input type="text" id="find-posts-input" name="ps" value="" />
				<span class="spinner"></span>
				<input type="button" id="find-posts-search" value="<?php esc_attr_e( 'Search' ); ?>" class="button" />
				<div class="clear"></div>
			</div>
			<div id="find-posts-response"></div>
		</div>
		<div class="find-box-buttons">
			<?php WP_Admin_Template_Functions::submit_button( __( 'Select' ), 'primary alignright', 'find-posts-submit', false ); ?>
			<div class="clear"></div>
		</div>
	</div>
	<?php
	}

	/** @see iframe_header() */
	public static function iframe_header( $title = '', $deprecated = false ) {
		global $hook_suffix, $admin_body_class, $body_id, $wp_locale;

		WP_Admin_Bar_Functions::show_admin_bar( false );

		$admin_body_class = preg_replace( '/[^a-z0-9_-]+/i', '-', $hook_suffix );

		$current_screen = WP_Admin_Screen_Functions::get_current_screen();

		header( 'Content-Type: ' . WP_Option_Functions::get_option( 'html_type' ) . '; charset=' . WP_Option_Functions::get_option( 'blog_charset' ) );
		WP_Admin_Template_Functions::_wp_admin_html_begin();
		?>
<title><?php WP_General_Template_Functions::bloginfo( 'name' ); ?> &rsaquo; <?php echo $title; ?> &#8212; <?php _e( 'WordPress' ); ?></title>
	<?php
		WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'colors' );

		// Print the global admin inline scripts through the script tag API so the
		// `wp_inline_script_attributes` filter (e.g. a CSP nonce) applies.
		WP_Script_Loader_Functions::wp_print_inline_script_tag(
			<<<'JS'
			function addLoadEvent( func ) {
			if ( typeof jQuery !== 'undefined' ) {
				jQuery( function () {
					func();
				} );
			} else if ( typeof wpOnload !== 'function' ) {
				window.wpOnload = func;
			} else {
				const oldOnload = window.wpOnload;
				window.wpOnload = function () {
					oldOnload();
					func();
				};
			}
		}

		function tb_close() {
			( window.dialogArguments || opener || parent || top ).tb_remove();
		}
		JS
		);
		WP_Script_Loader_Functions::wp_print_inline_script_tag(
			sprintf(
				'Object.assign( window, %s );',
				WP_Functions_Functions::wp_json_encode(
					array(
						'ajaxurl'            => WP_Link_Template_Functions::admin_url( 'admin-ajax.php', 'relative' ),
						'pagenow'            => $current_screen->id ?? '',
						'typenow'            => $current_screen->post_type ?? '',
						'adminpage'          => $admin_body_class,
						'thousandsSeparator' => $wp_locale->number_format['thousands_sep'],
						'decimalPoint'       => $wp_locale->number_format['decimal_point'],
						'isRtl'              => (int) WP_L10n_Functions::is_rtl(),
					),
					JSON_HEX_TAG | JSON_UNESCAPED_SLASHES
				)
			)
		);

		/** This action is documented in wp-admin/admin-header.php */
		do_action( 'admin_enqueue_scripts', $hook_suffix );

		/** This action is documented in wp-admin/admin-header.php */
		do_action( "admin_print_styles-{$hook_suffix}" );  // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

		/** This action is documented in wp-admin/admin-header.php */
		do_action( 'admin_print_styles' );

		/** This action is documented in wp-admin/admin-header.php */
		do_action( "admin_print_scripts-{$hook_suffix}" ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

		/** This action is documented in wp-admin/admin-header.php */
		do_action( 'admin_print_scripts' );

		/** This action is documented in wp-admin/admin-header.php */
		do_action( "admin_head-{$hook_suffix}" ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

		/** This action is documented in wp-admin/admin-header.php */
		do_action( 'admin_head' );

		$admin_body_class .= ' locale-' . WP_Formatting_Functions::sanitize_html_class( strtolower( str_replace( '_', '-', WP_L10n_Functions::get_user_locale() ) ) );
		$admin_body_class .= ' admin-color-' . WP_Formatting_Functions::sanitize_html_class( WP_User_Functions::get_user_option( 'admin_color' ), 'modern' );

		if ( WP_L10n_Functions::is_rtl() ) {
			$admin_body_class .= ' rtl';
		}

		?>
</head>
	<?php
		$admin_body_id = isset( $body_id ) ? 'id="' . $body_id . '" ' : '';

		/** This filter is documented in wp-admin/admin-header.php */
		$admin_body_classes = apply_filters( 'admin_body_class', '' );
		$admin_body_classes = ltrim( $admin_body_classes . ' ' . $admin_body_class );
		?>
<body <?php echo $admin_body_id; ?>class="wp-admin wp-core-ui no-js iframe <?php echo WP_Formatting_Functions::esc_attr( $admin_body_classes ); ?>">
	<?php
		WP_Script_Loader_Functions::wp_print_inline_script_tag(
			<<<'JS'
			document.body.className = document.body.className.replace( 'no-js', 'js' );
		JS
		);
	}

	/** @see iframe_footer() */
	public static function iframe_footer() {
		/*
		 * We're going to hide any footer output on iFrame pages,
		 * but run the hooks anyway since they output JavaScript
		 * or other needed content.
		 */

		/**
		 * @global string $hook_suffix
		 */
		global $hook_suffix;
		?>
	<div class="hidden">
	<?php
		/** This action is documented in wp-admin/admin-footer.php */
		do_action( 'admin_footer', $hook_suffix );

		/** This action is documented in wp-admin/admin-footer.php */
		do_action( "admin_print_footer_scripts-{$hook_suffix}" ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

		/** This action is documented in wp-admin/admin-footer.php */
		do_action( 'admin_print_footer_scripts' );
		?>
	</div>
	<?php
		WP_Script_Loader_Functions::wp_print_inline_script_tag(
			<<<'JS'
			if ( typeof wpOnload === 'function' ) {
			wpOnload();
		}
		JS
		);
		?>
</body>
</html>
	<?php
	}

	/** @see _wp_admin_html_begin() */
	public static function _wp_admin_html_begin() {
		global $is_IE;

		$admin_html_class = ( WP_Admin_Bar_Functions::is_admin_bar_showing() ) ? 'wp-toolbar' : '';

		if ( $is_IE ) {
			header( 'X-UA-Compatible: IE=edge' );
		}

		?>
<!DOCTYPE html>
<html class="<?php echo $admin_html_class; ?>"
	<?php
		/**
		 * Fires inside the HTML tag in the admin header.
		 *
		 * @since 2.2.0
		 */
		do_action( 'admin_xml_ns' );

		WP_General_Template_Functions::language_attributes();
		?>
>
<head>
<meta http-equiv="Content-Type" content="<?php WP_General_Template_Functions::bloginfo( 'html_type' ); ?>; charset=<?php echo WP_Option_Functions::get_option( 'blog_charset' ); ?>" />
	<?php
	}
}
