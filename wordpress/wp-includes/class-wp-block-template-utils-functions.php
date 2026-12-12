<?php
/**
 * Implements functions declared in block-template-utils.php.
 *
 * @package WordPress
 */

class WP_Block_Template_Utils_Functions {
	/** @see get_block_theme_folders() */
	public static function get_block_theme_folders( $theme_stylesheet = null ) {
		$theme = \wp_get_theme( (string) $theme_stylesheet );
		if ( ! $theme->exists() ) {
			// Return the default folders if the theme doesn't exist.
			return array(
				'wp_template'      => 'templates',
				'wp_template_part' => 'parts',
			);
		}
		return $theme->get_block_template_folders();
	}

	/** @see get_allowed_block_template_part_areas() */
	public static function get_allowed_block_template_part_areas() {
		$default_area_definitions = array(
			array(
				'area'        => WP_TEMPLATE_PART_AREA_UNCATEGORIZED,
				'label'       => _x( 'General', 'template part area' ),
				'description' => __(
					'General templates often perform a specific role like displaying post content, and are not tied to any particular area.'
				),
				'icon'        => 'layout',
				'area_tag'    => 'div',
			),
			array(
				'area'        => WP_TEMPLATE_PART_AREA_HEADER,
				'label'       => _x( 'Header', 'template part area' ),
				'description' => __(
					'The Header template defines a page area that typically contains a title, logo, and main navigation.'
				),
				'icon'        => 'header',
				'area_tag'    => 'header',
			),
			array(
				'area'        => WP_TEMPLATE_PART_AREA_FOOTER,
				'label'       => _x( 'Footer', 'template part area' ),
				'description' => __(
					'The Footer template defines a page area that typically contains site credits, social links, or any other combination of blocks.'
				),
				'icon'        => 'footer',
				'area_tag'    => 'footer',
			),
			array(
				'area'        => WP_TEMPLATE_PART_AREA_NAVIGATION_OVERLAY,
				'label'       => _x( 'Navigation Overlay', 'template part area' ),
				'description' => __(
					'The Navigation Overlay template defines an overlay area that typically contains navigation links and can be toggled open and closed.'
				),
				'icon'        => 'navigation-overlay',
				'area_tag'    => 'div',
			),
		);

		/**
		 * Filters the list of allowed template part area values.
		 *
		 * @since 5.9.0
		 *
		 * @param array[] $default_area_definitions {
		 *     The allowed template part area values.
		 *
		 *     @type array ...$0 {
		 *         Data for the template part area.
		 *
		 *         @type string $area        Template part area name.
		 *         @type string $label       Template part area label.
		 *         @type string $description Template part area description.
		 *         @type string $icon        Template part area icon.
		 *         @type string $area_tag    Template part area tag.
		 *     }
		 * }
		 */
		return apply_filters( 'default_wp_template_part_areas', $default_area_definitions );
	}

	/** @see get_default_block_template_types() */
	public static function get_default_block_template_types() {
		$default_template_types = array(
			'index'          => array(
				'title'       => _x( 'Index', 'Template name' ),
				'description' => __( 'Used as a fallback template for all pages when a more specific template is not defined.' ),
			),
			'home'           => array(
				'title'       => _x( 'Blog Home', 'Template name' ),
				'description' => __( 'Displays the latest posts as either the site homepage or as the "Posts page" as defined under reading settings. If it exists, the Front Page template overrides this template when posts are shown on the homepage.' ),
			),
			'front-page'     => array(
				'title'       => _x( 'Front Page', 'Template name' ),
				'description' => __( 'Displays your site\'s homepage, whether it is set to display latest posts or a static page. The Front Page template takes precedence over all templates.' ),
			),
			'singular'       => array(
				'title'       => _x( 'Single Entries', 'Template name' ),
				'description' => __( 'Displays any single entry, such as a post or a page. This template will serve as a fallback when a more specific template (e.g. Single Post, Page, or Attachment) cannot be found.' ),
			),
			'single'         => array(
				'title'       => _x( 'Single Posts', 'Template name' ),
				'description' => __( 'Displays a single post on your website unless a custom template has been applied to that post or a dedicated template exists.' ),
			),
			'page'           => array(
				'title'       => _x( 'Pages', 'Template name' ),
				'description' => __( 'Displays a static page unless a custom template has been applied to that page or a dedicated template exists.' ),
			),
			'archive'        => array(
				'title'       => _x( 'All Archives', 'Template name' ),
				'description' => __( 'Displays any archive, including posts by a single author, category, tag, taxonomy, custom post type, and date. This template will serve as a fallback when more specific templates (e.g. Category or Tag) cannot be found.' ),
			),
			'author'         => array(
				'title'       => _x( 'Author Archives', 'Template name' ),
				'description' => __( 'Displays a single author\'s post archive. This template will serve as a fallback when a more specific template (e.g. Author: Admin) cannot be found.' ),
			),
			'category'       => array(
				'title'       => _x( 'Category Archives', 'Template name' ),
				'description' => __( 'Displays a post category archive. This template will serve as a fallback when a more specific template (e.g. Category: Recipes) cannot be found.' ),
			),
			'taxonomy'       => array(
				'title'       => _x( 'Taxonomy', 'Template name' ),
				'description' => __( 'Displays a custom taxonomy archive. Like categories and tags, taxonomies have terms which you use to classify things. For example: a taxonomy named "Art" can have multiple terms, such as "Modern" and "18th Century." This template will serve as a fallback when a more specific template (e.g. Taxonomy: Art) cannot be found.' ),
			),
			'date'           => array(
				'title'       => _x( 'Date Archives', 'Template name' ),
				'description' => __( 'Displays a post archive when a specific date is visited (e.g., example.com/2023/).' ),
			),
			'tag'            => array(
				'title'       => _x( 'Tag Archives', 'Template name' ),
				'description' => __( 'Displays a post tag archive. This template will serve as a fallback when a more specific template (e.g. Tag: Pizza) cannot be found.' ),
			),
			'attachment'     => array(
				'title'       => __( 'Attachment Pages' ),
				'description' => __( 'Displays when a visitor views the dedicated page that exists for any media attachment.' ),
			),
			'search'         => array(
				'title'       => _x( 'Search Results', 'Template name' ),
				'description' => __( 'Displays when a visitor performs a search on your website.' ),
			),
			'privacy-policy' => array(
				'title'       => __( 'Privacy Policy' ),
				'description' => __( 'Displays your site\'s Privacy Policy page.' ),
			),
			'404'            => array(
				'title'       => _x( 'Page: 404', 'Template name' ),
				'description' => __( 'Displays when a visitor views a non-existent page, such as a dead link or a mistyped URL.' ),
			),
		);

		// Add a title and description to post format templates.
		$post_formats = WP_Post_Formats_Functions::get_post_format_strings();
		foreach ( $post_formats as $post_format_slug => $post_format_name ) {
			$default_template_types[ 'taxonomy-post_format-post-format-' . $post_format_slug ] = array(
				'title'       => sprintf(
					/* translators: %s: Post format name. */
					_x( 'Post Format: %s', 'Template name' ),
					$post_format_name
				),
				'description' => sprintf(
					/* translators: %s: Post format name. */
					__( 'Displays the %s post format archive.' ),
					$post_format_name
				),
			);
		}

		/**
		 * Filters the list of default template types.
		 *
		 * @since 5.9.0
		 *
		 * @param array[] $default_template_types {
		 *     The default template types.
		 *
		 *     @type array ...$0 {
		 *         Data for the template type.
		 *
		 *         @type string $title       Template type title.
		 *         @type string $description Template type description.
		 *    }
		 * }
		 */
		return apply_filters( 'default_template_types', $default_template_types );
	}

	/** @see _get_block_templates_paths() */
	public static function _get_block_templates_paths( $base_directory, ?callable $create_template_files = null ) {
		static $template_path_list = array();
		if ( isset( $template_path_list[ $base_directory ] ) ) {
			return $template_path_list[ $base_directory ];
		}
		$path_list = array();
		if ( is_dir( $base_directory ) ) {
			$create_template_files ??= array( WP_Block_Template_Factory::class, 'create_template_files' );
			foreach ( $create_template_files( $base_directory ) as $path => $file ) {
				$path_list[] = $path;
			}
		}
		$template_path_list[ $base_directory ] = $path_list;
		return $path_list;
	}

	/** @see _get_block_template_file() */
	public static function _get_block_template_file( $template_type, $slug ) {
		if ( 'wp_template' !== $template_type && 'wp_template_part' !== $template_type ) {
			return null;
		}

		$themes = array(
			WP_Theme_Functions::get_stylesheet() => WP_Theme_Functions::get_stylesheet_directory(),
			WP_Theme_Functions::get_template()   => WP_Theme_Functions::get_template_directory(),
		);
		foreach ( $themes as $theme_slug => $theme_dir ) {
			$template_base_paths = WP_Block_Template_Utils_Functions::get_block_theme_folders( $theme_slug );
			$template_dir        = $theme_dir . '/' . $template_base_paths[ $template_type ];
			$file_path           = $template_dir . '/' . $slug . '.html';
			$template_file       = realpath( $file_path );
			$template_root       = realpath( $template_dir );

			if (
				false !== $template_file &&
				false !== $template_root &&
				str_starts_with(
					wp_normalize_path( $template_file ),
					WP_Formatting_Functions::trailingslashit( wp_normalize_path( $template_root ) )
				)
			) {
				$new_template_item = array(
					'slug'  => $slug,
					'path'  => $template_file,
					'theme' => $theme_slug,
					'type'  => $template_type,
				);

				if ( 'wp_template_part' === $template_type ) {
					return WP_Block_Template_Utils_Functions::_add_block_template_part_area_info( $new_template_item );
				}

				// If it's not a `wp_template_part`, it must be a `wp_template`.
				return WP_Block_Template_Utils_Functions::_add_block_template_info( $new_template_item );
			}
		}

		return null;
	}

	/** @see _get_block_templates_files() */
	public static function _get_block_templates_files( $template_type, $query = array() ) {
		if ( 'wp_template' !== $template_type && 'wp_template_part' !== $template_type ) {
			return null;
		}

		$default_template_types = array();
		if ( 'wp_template' === $template_type ) {
			$default_template_types = WP_Block_Template_Utils_Functions::get_default_block_template_types();
		}

		// Prepare metadata from $query.
		$slugs_to_include = $query['slug__in'] ?? array();
		$slugs_to_skip    = $query['slug__not_in'] ?? array();
		$area             = $query['area'] ?? null;
		$post_type        = $query['post_type'] ?? '';

		$stylesheet = WP_Theme_Functions::get_stylesheet();
		$template   = WP_Theme_Functions::get_template();
		$themes     = array(
			$stylesheet => WP_Theme_Functions::get_stylesheet_directory(),
		);
		// Add the parent theme if it's not the same as the current theme.
		if ( $stylesheet !== $template ) {
			$themes[ $template ] = WP_Theme_Functions::get_template_directory();
		}
		$template_files = array();
		foreach ( $themes as $theme_slug => $theme_dir ) {
			$template_base_paths  = WP_Block_Template_Utils_Functions::get_block_theme_folders( $theme_slug );
			$theme_template_files = WP_Block_Template_Utils_Functions::_get_block_templates_paths( $theme_dir . '/' . $template_base_paths[ $template_type ] );
			foreach ( $theme_template_files as $template_file ) {
				$template_base_path = $template_base_paths[ $template_type ];
				$template_slug      = substr(
					$template_file,
					// Starting position of the slug - the theme directory and the template base path.
					strlen( $theme_dir . DIRECTORY_SEPARATOR . $template_base_path . DIRECTORY_SEPARATOR ),
					// Subtract ending '.html'.
					-5
				);

				// Skip this item if its slug doesn't match any of the slugs to include.
				if ( ! empty( $slugs_to_include ) && ! in_array( $template_slug, $slugs_to_include, true ) ) {
					continue;
				}

				// Skip this item if its slug matches any of the slugs to skip.
				if ( ! empty( $slugs_to_skip ) && in_array( $template_slug, $slugs_to_skip, true ) ) {
					continue;
				}

				/*
				 * The child theme items (stylesheet) are processed before the parent theme's (template).
				 * If a child theme defines a template, prevent the parent template from being added to the list as well.
				 */
				if ( isset( $template_files[ $template_slug ] ) ) {
					continue;
				}

				$new_template_item = array(
					'slug'  => $template_slug,
					'path'  => $template_file,
					'theme' => $theme_slug,
					'type'  => $template_type,
				);

				if ( 'wp_template_part' === $template_type ) {
					$candidate = WP_Block_Template_Utils_Functions::_add_block_template_part_area_info( $new_template_item );
					if ( ! isset( $area ) || $area === $candidate['area'] ) {
						$template_files[ $template_slug ] = $candidate;
					}
				}

				if ( 'wp_template' === $template_type ) {
					$candidate = WP_Block_Template_Utils_Functions::_add_block_template_info( $new_template_item );
					$is_custom = ! isset( $default_template_types[ $candidate['slug'] ] );

					if (
						! $post_type ||
						( isset( $candidate['postTypes'] ) && in_array( $post_type, $candidate['postTypes'], true ) )
					) {
						$template_files[ $template_slug ] = $candidate;
					}

					// The custom templates with no associated post types are available for all post types.
					if ( $post_type && ! isset( $candidate['postTypes'] ) && $is_custom ) {
						$template_files[ $template_slug ] = $candidate;
					}
				}
			}
		}

		return array_values( $template_files );
	}

	/** @see _add_block_template_info() */
	public static function _add_block_template_info( $template_item ) {
		if ( ! WP_Global_Styles_And_Settings_Functions::wp_theme_has_theme_json() ) {
			return $template_item;
		}

		$theme_data = WP_Global_Styles_And_Settings_Functions::wp_get_theme_data_custom_templates();
		if ( isset( $theme_data[ $template_item['slug'] ] ) ) {
			$template_item['title']     = $theme_data[ $template_item['slug'] ]['title'];
			$template_item['postTypes'] = $theme_data[ $template_item['slug'] ]['postTypes'];
		}

		return $template_item;
	}

	/** @see _add_block_template_part_area_info() */
	public static function _add_block_template_part_area_info( $template_info ) {
		if ( WP_Global_Styles_And_Settings_Functions::wp_theme_has_theme_json() ) {
			$theme_data = WP_Global_Styles_And_Settings_Functions::wp_get_theme_data_template_parts();
		}

		if ( isset( $theme_data[ $template_info['slug'] ]['area'] ) ) {
			$template_info['title'] = $theme_data[ $template_info['slug'] ]['title'];
			$template_info['area']  = WP_Block_Template_Utils_Functions::_filter_block_template_part_area( $theme_data[ $template_info['slug'] ]['area'] );
		} else {
			$template_info['area'] = WP_TEMPLATE_PART_AREA_UNCATEGORIZED;
		}

		return $template_info;
	}

	/** @see _build_block_template_result_from_file() */
	public static function _build_block_template_result_from_file( $template_file, $template_type, ?callable $create_template = null ) {
		$create_template ??= array( WP_Block_Template_Factory::class, 'create_template' );

		$default_template_types = WP_Block_Template_Utils_Functions::get_default_block_template_types();
		$theme                  = WP_Theme_Functions::get_stylesheet();

		$template                 = $create_template();
		$template->id             = $theme . '//' . $template_file['slug'];
		$template->theme          = $theme;
		$template->content        = file_get_contents( $template_file['path'] );
		$template->slug           = $template_file['slug'];
		$template->source         = 'theme';
		$template->type           = $template_type;
		$template->title          = ! empty( $template_file['title'] ) ? $template_file['title'] : $template_file['slug'];
		$template->status         = 'publish';
		$template->has_theme_file = true;
		$template->is_custom      = true;
		$template->modified       = null;
		$template->date           = null;

		if ( 'wp_template' === $template_type ) {
			$registered_template = WP_Block_Templates_Registry::get_instance()->get_by_slug( $template_file['slug'] );
			if ( $registered_template ) {
				$template->plugin      = $registered_template->plugin;
				$template->title       = empty( $template->title ) || $template->title === $template->slug ? $registered_template->title : $template->title;
				$template->description = empty( $template->description ) ? $registered_template->description : $template->description;
			}
		}

		if ( 'wp_template' === $template_type && isset( $default_template_types[ $template_file['slug'] ] ) ) {
			$template->description = $default_template_types[ $template_file['slug'] ]['description'];
			$template->title       = $default_template_types[ $template_file['slug'] ]['title'];
			$template->is_custom   = false;
		}

		if ( 'wp_template' === $template_type && isset( $template_file['postTypes'] ) ) {
			$template->post_types = $template_file['postTypes'];
		}

		if ( 'wp_template_part' === $template_type && isset( $template_file['area'] ) ) {
			$template->area = $template_file['area'];
		}

		if ( 'wp_template_part' === $template->type ) {
			/*
			 * In order for hooked blocks to be inserted at positions first_child and last_child in a template part,
			 * we need to wrap its content a mock template part block and traverse it.
			 */
			$content           = WP_Blocks_Functions::get_comment_delimited_block_content(
				'core/template-part',
				array(),
				$template->content
			);
			$content           = WP_Blocks_Functions::apply_block_hooks_to_content(
				$content,
				$template,
				'insert_hooked_blocks_and_set_ignored_hooked_blocks_metadata'
			);
			$template->content = WP_Blocks_Functions::remove_serialized_parent_block( $content );
		} else {
			$template->content = WP_Blocks_Functions::apply_block_hooks_to_content(
				$template->content,
				$template,
				'insert_hooked_blocks_and_set_ignored_hooked_blocks_metadata'
			);
		}

		return $template;
	}

	/** @see _wp_build_title_and_description_for_single_post_type_block_template() */
	public static function _wp_build_title_and_description_for_single_post_type_block_template( $post_type, $slug, WP_Block_Template $template, ?callable $create_query = null ) {
		$create_query ??= array( WP_Query_Factory::class, 'create_post_query' );

		$post_type_object = \get_post_type_object( $post_type );

		$default_args = array(
			'post_type'              => $post_type,
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
		);

		$args = array(
			'name' => $slug,
		);
		$args = WP_Functions_Functions::wp_parse_args( $args, $default_args );

		$posts_query = $create_query( $args );

		if ( empty( $posts_query->posts ) ) {
			$template->title = sprintf(
				/* translators: Custom template title in the Site Editor referencing a post that was not found. 1: Post type singular name, 2: Post type slug. */
				__( 'Not found: %1$s (%2$s)' ),
				$post_type_object->labels->singular_name,
				$slug
			);

			return false;
		}

		$post_title = $posts_query->posts[0]->post_title;

		$template->title = sprintf(
			/* translators: Custom template title in the Site Editor. 1: Post type singular name, 2: Post title. */
			__( '%1$s: %2$s' ),
			$post_type_object->labels->singular_name,
			$post_title
		);

		$template->description = sprintf(
			/* translators: Custom template description in the Site Editor. %s: Post title. */
			__( 'Template for %s' ),
			$post_title
		);

		$args = array(
			'title'          => $post_title,
			'posts_per_page' => 2,
		);
		$args = WP_Functions_Functions::wp_parse_args( $args, $default_args );

		$posts_with_same_title_query = $create_query( $args );

		if ( count( $posts_with_same_title_query->posts ) > 1 ) {
			$template->title = sprintf(
				/* translators: Custom template title in the Site Editor. 1: Template title, 2: Post type slug. */
				__( '%1$s (%2$s)' ),
				$template->title,
				$slug
			);
		}

		return true;
	}

	/** @see _wp_build_title_and_description_for_taxonomy_block_template() */
	public static function _wp_build_title_and_description_for_taxonomy_block_template( $taxonomy, $slug, WP_Block_Template $template, ?callable $create_query = null ) {
		$create_query ??= array( WP_Query_Factory::class, 'create_term_query' );

		$taxonomy_object = \get_taxonomy( $taxonomy );

		$default_args = array(
			'taxonomy'               => $taxonomy,
			'hide_empty'             => false,
			'update_term_meta_cache' => false,
		);

		$term_query = $create_query();

		$args = array(
			'number' => 1,
			'slug'   => $slug,
		);
		$args = WP_Functions_Functions::wp_parse_args( $args, $default_args );

		$terms_query = $term_query->query( $args );

		if ( empty( $terms_query ) ) {
			$template->title = sprintf(
				/* translators: Custom template title in the Site Editor, referencing a taxonomy term that was not found. 1: Taxonomy singular name, 2: Term slug. */
				__( 'Not found: %1$s (%2$s)' ),
				$taxonomy_object->labels->singular_name,
				$slug
			);
			return false;
		}

		$term_title = $terms_query[0]->name;

		$template->title = sprintf(
			/* translators: Custom template title in the Site Editor. 1: Taxonomy singular name, 2: Term title. */
			__( '%1$s: %2$s' ),
			$taxonomy_object->labels->singular_name,
			$term_title
		);

		$template->description = sprintf(
			/* translators: Custom template description in the Site Editor. %s: Term title. */
			__( 'Template for %s' ),
			$term_title
		);

		$term_query = $create_query();

		$args = array(
			'number' => 2,
			'name'   => $term_title,
		);
		$args = WP_Functions_Functions::wp_parse_args( $args, $default_args );

		$terms_with_same_title_query = $term_query->query( $args );

		if ( count( $terms_with_same_title_query ) > 1 ) {
			$template->title = sprintf(
				/* translators: Custom template title in the Site Editor. 1: Template title, 2: Term slug. */
				__( '%1$s (%2$s)' ),
				$template->title,
				$slug
			);
		}

		return true;
	}

	/** @see _build_block_template_object_from_post_object() */
	public static function _build_block_template_object_from_post_object( $post, $terms = array(), $meta = array(), ?callable $create_template = null, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$create_template ??= array( WP_Block_Template_Factory::class, 'create_template' );

		if ( empty( $terms['wp_theme'] ) ) {
			return $create_error( 'template_missing_theme', __( 'No theme is defined for this template.' ) );
		}
		$theme = $terms['wp_theme'];

		$default_template_types = WP_Block_Template_Utils_Functions::get_default_block_template_types();

		$template_file  = WP_Block_Template_Utils_Functions::_get_block_template_file( $post->post_type, $post->post_name );
		$has_theme_file = WP_Theme_Functions::get_stylesheet() === $theme && null !== $template_file;

		$template                 = $create_template();
		$template->wp_id          = $post->ID;
		$template->id             = $theme . '//' . $post->post_name;
		$template->theme          = $theme;
		$template->content        = $post->post_content;
		$template->slug           = $post->post_name;
		$template->source         = 'custom';
		$template->origin         = ! empty( $meta['origin'] ) ? $meta['origin'] : null;
		$template->type           = $post->post_type;
		$template->description    = $post->post_excerpt;
		$template->title          = $post->post_title;
		$template->status         = $post->post_status;
		$template->has_theme_file = $has_theme_file;
		$template->is_custom      = empty( $meta['is_wp_suggestion'] );
		$template->author         = $post->post_author;
		$template->modified       = $post->post_modified;
		$template->date           = $post->post_date;

		if ( 'wp_template' === $post->post_type && $has_theme_file && isset( $template_file['postTypes'] ) ) {
			$template->post_types = $template_file['postTypes'];
		}

		if ( 'wp_template' === $post->post_type && isset( $default_template_types[ $template->slug ] ) ) {
			$template->is_custom = false;
		}

		if ( 'wp_template_part' === $post->post_type && isset( $terms['wp_template_part_area'] ) ) {
			$template->area = $terms['wp_template_part_area'];
		}

		return $template;
	}

	/** @see _build_block_template_result_from_post() */
	public static function _build_block_template_result_from_post( $post, ?callable $create_error = null ) {
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$post_id = WP_Revision_Functions::wp_is_post_revision( $post );
		if ( ! $post_id ) {
			$post_id = $post;
		}
		$parent_post     = \get_post( $post_id );
		$post->post_name = $parent_post->post_name;
		$post->post_type = $parent_post->post_type;

		$terms = WP_Category_Template_Functions::get_the_terms( $parent_post, 'wp_theme' );

		if ( WP_Load_Functions::is_wp_error( $terms ) ) {
			return $terms;
		}

		if ( ! $terms ) {
			return $create_error( 'template_missing_theme', __( 'No theme is defined for this template.' ) );
		}

		$terms = array(
			'wp_theme' => $terms[0]->name,
		);

		if ( 'wp_template_part' === $parent_post->post_type ) {
			$type_terms = WP_Category_Template_Functions::get_the_terms( $parent_post, 'wp_template_part_area' );
			if ( ! WP_Load_Functions::is_wp_error( $type_terms ) && false !== $type_terms ) {
				$terms['wp_template_part_area'] = $type_terms[0]->name;
			}
		}

		$meta = array(
			'origin'           => WP_Post_Functions::get_post_meta( $parent_post->ID, 'origin', true ),
			'is_wp_suggestion' => WP_Post_Functions::get_post_meta( $parent_post->ID, 'is_wp_suggestion', true ),
		);

		$template = WP_Block_Template_Utils_Functions::_build_block_template_object_from_post_object( $post, $terms, $meta, create_error: $create_error );

		if ( WP_Load_Functions::is_wp_error( $template ) ) {
			return $template;
		}

		// Check for a block template without a description and title or with a title equal to the slug.
		if ( 'wp_template' === $parent_post->post_type && empty( $template->description ) && ( empty( $template->title ) || $template->title === $template->slug ) ) {
			$matches = array();

			// Check for a block template for a single author, page, post, tag, category, custom post type, or custom taxonomy.
			if ( preg_match( '/(author|page|single|tag|category|taxonomy)-(.+)/', $template->slug, $matches ) ) {
				$type           = $matches[1];
				$slug_remaining = $matches[2];

				switch ( $type ) {
					case 'author':
						$nice_name = $slug_remaining;
						$users     = WP_User_Functions::get_users(
							array(
								'capability'     => 'edit_posts',
								'search'         => $nice_name,
								'search_columns' => array( 'user_nicename' ),
								'fields'         => 'display_name',
							)
						);

						if ( empty( $users ) ) {
							$template->title = sprintf(
								/* translators: Custom template title in the Site Editor, referencing a deleted author. %s: Author nicename. */
								__( 'Deleted author: %s' ),
								$nice_name
							);
						} else {
							$author_name = $users[0];

							$template->title = sprintf(
								/* translators: Custom template title in the Site Editor. %s: Author name. */
								__( 'Author: %s' ),
								$author_name
							);

							$template->description = sprintf(
								/* translators: Custom template description in the Site Editor. %s: Author name. */
								__( 'Template for %s' ),
								$author_name
							);

							$users_with_same_name = WP_User_Functions::get_users(
								array(
									'capability'     => 'edit_posts',
									'search'         => $author_name,
									'search_columns' => array( 'display_name' ),
									'fields'         => 'display_name',
								)
							);

							if ( count( $users_with_same_name ) > 1 ) {
								$template->title = sprintf(
									/* translators: Custom template title in the Site Editor. 1: Template title of an author template, 2: Author nicename. */
									__( '%1$s (%2$s)' ),
									$template->title,
									$nice_name
								);
							}
						}
						break;
					case 'page':
						WP_Block_Template_Utils_Functions::_wp_build_title_and_description_for_single_post_type_block_template( 'page', $slug_remaining, $template );
						break;
					case 'single':
						$post_types = \get_post_types();

						foreach ( $post_types as $post_type ) {
							$post_type_length = strlen( $post_type ) + 1;

							// If $slug_remaining starts with $post_type followed by a hyphen.
							if ( 0 === strncmp( $slug_remaining, $post_type . '-', $post_type_length ) ) {
								$slug  = substr( $slug_remaining, $post_type_length, strlen( $slug_remaining ) );
								$found = WP_Block_Template_Utils_Functions::_wp_build_title_and_description_for_single_post_type_block_template( $post_type, $slug, $template );

								if ( $found ) {
									break;
								}
							}
						}
						break;
					case 'tag':
						WP_Block_Template_Utils_Functions::_wp_build_title_and_description_for_taxonomy_block_template( 'post_tag', $slug_remaining, $template );
						break;
					case 'category':
						WP_Block_Template_Utils_Functions::_wp_build_title_and_description_for_taxonomy_block_template( 'category', $slug_remaining, $template );
						break;
					case 'taxonomy':
						$taxonomies = \get_taxonomies();

						foreach ( $taxonomies as $taxonomy ) {
							$taxonomy_length = strlen( $taxonomy ) + 1;

							// If $slug_remaining starts with $taxonomy followed by a hyphen.
							if ( 0 === strncmp( $slug_remaining, $taxonomy . '-', $taxonomy_length ) ) {
								$slug  = substr( $slug_remaining, $taxonomy_length, strlen( $slug_remaining ) );
								$found = WP_Block_Template_Utils_Functions::_wp_build_title_and_description_for_taxonomy_block_template( $taxonomy, $slug, $template );

								if ( $found ) {
									break;
								}
							}
						}
						break;
				}
			}
		}

		if ( 'wp_template' === $post->post_type ) {
			$registered_template = WP_Block_Templates_Registry::get_instance()->get_by_slug( $template->slug );
			if ( $registered_template ) {
				$template->plugin      = $registered_template->plugin;
				$template->origin      =
					'theme' !== $template->origin && 'theme' !== $template->source ?
					'plugin' :
					$template->origin;
				$template->title       = empty( $template->title ) || $template->title === $template->slug ? $registered_template->title : $template->title;
				$template->description = empty( $template->description ) ? $registered_template->description : $template->description;
			}
		}

		if ( 'wp_template_part' === $template->type ) {
			$existing_ignored_hooked_blocks = WP_Post_Functions::get_post_meta( $post->ID, '_wp_ignored_hooked_blocks', true );
			$attributes                     = ! empty( $existing_ignored_hooked_blocks ) ? array( 'metadata' => array( 'ignoredHookedBlocks' => json_decode( $existing_ignored_hooked_blocks, true ) ) ) : array();

			/*
			 * In order for hooked blocks to be inserted at positions first_child and last_child in a template part,
			 * we need to wrap its content a mock template part block and traverse it.
			 */
			$content           = WP_Blocks_Functions::get_comment_delimited_block_content(
				'core/template-part',
				$attributes,
				$template->content
			);
			$content           = WP_Blocks_Functions::apply_block_hooks_to_content(
				$content,
				$template,
				'insert_hooked_blocks_and_set_ignored_hooked_blocks_metadata'
			);
			$template->content = WP_Blocks_Functions::remove_serialized_parent_block( $content );
		} else {
			$template->content = WP_Blocks_Functions::apply_block_hooks_to_content(
				$template->content,
				$template,
				'insert_hooked_blocks_and_set_ignored_hooked_blocks_metadata'
			);
		}

		return $template;
	}

	/** @see get_block_template() */
	public static function get_block_template( $id, $template_type = 'wp_template', ?callable $create_query = null ) {
		$create_query ??= array( WP_Query_Factory::class, 'create_post_query' );

		/**
		 * Filters the block template object before the query takes place.
		 *
		 * Return a non-null value to bypass the WordPress queries.
		 *
		 * @since 5.9.0
		 *
		 * @param WP_Block_Template|null $block_template Return block template object to short-circuit the default query,
		 *                                               or null to allow WP to run its normal queries.
		 * @param string                 $id             Template unique identifier (example: 'theme_slug//template_slug').
		 * @param string                 $template_type  Template type. Either 'wp_template' or 'wp_template_part'.
		 */
		$block_template = apply_filters( 'pre_get_block_template', null, $id, $template_type );
		if ( ! is_null( $block_template ) ) {
			return $block_template;
		}

		$parts = explode( '//', $id, 2 );
		if ( count( $parts ) < 2 ) {
			return null;
		}
		list( $theme, $slug ) = $parts;
		$wp_query_args        = array(
			'post_name__in'  => array( $slug ),
			'post_type'      => $template_type,
			'post_status'    => array( 'auto-draft', 'draft', 'publish', 'trash' ),
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'tax_query'      => array(
				array(
					'taxonomy' => 'wp_theme',
					'field'    => 'name',
					'terms'    => $theme,
				),
			),
		);
		$template_query       = $create_query( $wp_query_args );
		$posts                = $template_query->posts;

		if ( count( $posts ) > 0 ) {
			$template = WP_Block_Template_Utils_Functions::_build_block_template_result_from_post( $posts[0] );

			if ( ! WP_Load_Functions::is_wp_error( $template ) ) {
				return $template;
			}
		}

		$block_template = WP_Block_Template_Utils_Functions::get_block_file_template( $id, $template_type );

		/**
		 * Filters the queried block template object after it's been fetched.
		 *
		 * @since 5.9.0
		 *
		 * @param WP_Block_Template|null $block_template The found block template, or null if there isn't one.
		 * @param string                 $id             Template unique identifier (example: 'theme_slug//template_slug').
		 * @param string                 $template_type  Template type. Either 'wp_template' or 'wp_template_part'.
		 */
		return apply_filters( 'get_block_template', $block_template, $id, $template_type );
	}

	/** @see get_block_file_template() */
	public static function get_block_file_template( $id, $template_type = 'wp_template' ) {
		/**
		 * Filters the block template object before the theme file discovery takes place.
		 *
		 * Return a non-null value to bypass the WordPress theme file discovery.
		 *
		 * @since 5.9.0
		 *
		 * @param WP_Block_Template|null $block_template Return block template object to short-circuit the default query,
		 *                                               or null to allow WP to run its normal queries.
		 * @param string                 $id             Template unique identifier (example: 'theme_slug//template_slug').
		 * @param string                 $template_type  Template type. Either 'wp_template' or 'wp_template_part'.
		 */
		$block_template = apply_filters( 'pre_get_block_file_template', null, $id, $template_type );
		if ( ! is_null( $block_template ) ) {
			return $block_template;
		}

		$parts = explode( '//', $id, 2 );
		if ( count( $parts ) < 2 ) {
			/** This filter is documented in wp-includes/block-template-utils.php */
			return apply_filters( 'get_block_file_template', null, $id, $template_type );
		}
		list( $theme, $slug ) = $parts;

		if ( WP_Theme_Functions::get_stylesheet() === $theme ) {
			$template_file = WP_Block_Template_Utils_Functions::_get_block_template_file( $template_type, $slug );
			if ( null !== $template_file ) {
				$block_template = WP_Block_Template_Utils_Functions::_build_block_template_result_from_file( $template_file, $template_type );

				/** This filter is documented in wp-includes/block-template-utils.php */
				return apply_filters( 'get_block_file_template', $block_template, $id, $template_type );
			}
		}

		$block_template = WP_Block_Templates_Registry::get_instance()->get_by_slug( $slug );

		if ( $block_template ) {
			$block_template->content = WP_Blocks_Functions::apply_block_hooks_to_content(
				$block_template->content,
				$block_template,
				'insert_hooked_blocks_and_set_ignored_hooked_blocks_metadata'
			);
		}

		/**
		 * Filters the block template object after it has been (potentially) fetched from the theme file.
		 *
		 * @since 5.9.0
		 *
		 * @param WP_Block_Template|null $block_template The found block template, or null if there is none.
		 * @param string                 $id             Template unique identifier (example: 'theme_slug//template_slug').
		 * @param string                 $template_type  Template type. Either 'wp_template' or 'wp_template_part'.
		 */
		return apply_filters( 'get_block_file_template', $block_template, $id, $template_type );
	}

	/** @see block_template_part() */
	public static function block_template_part( $part ) {
		$template_part = WP_Block_Template_Utils_Functions::get_block_template( WP_Theme_Functions::get_stylesheet() . '//' . $part, 'wp_template_part' );
		if ( ! $template_part || empty( $template_part->content ) ) {
			return;
		}
		echo WP_Blocks_Functions::do_blocks( $template_part->content );
	}

	/** @see block_header_area() */
	public static function block_header_area() {
		WP_Block_Template_Utils_Functions::block_template_part( 'header' );
	}

	/** @see block_footer_area() */
	public static function block_footer_area() {
		WP_Block_Template_Utils_Functions::block_template_part( 'footer' );
	}

	/** @see wp_generate_block_templates_export_file() */
	public static function wp_generate_block_templates_export_file( ?callable $create_zip = null, ?callable $create_theme_files = null, ?callable $create_error = null ) {
		$create_zip         ??= array( WP_Zip_Factory::class, 'create_zip' );
		$create_theme_files ??= array( WP_Block_Template_Factory::class, 'create_theme_files' );
		$create_error       ??= array( WP_Error_Factory::class, 'create' );

		$wp_version = WP_Functions_Functions::wp_get_wp_version();

		if ( ! class_exists( 'ZipArchive' ) ) {
			return $create_error( 'missing_zip_package', __( 'Zip Export not supported.' ) );
		}

		$obscura    = wp_generate_password( 12, false, false );
		$theme_name = basename( WP_Theme_Functions::get_stylesheet() );
		$filename   = WP_Functions_Functions::get_temp_dir() . $theme_name . $obscura . '.zip';

		$zip = $create_zip();
		if ( true !== $zip->open( $filename, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			return $create_error( 'unable_to_create_zip', __( 'Unable to open export file (archive) for writing.' ) );
		}

		$zip->addEmptyDir( 'templates' );
		$zip->addEmptyDir( 'parts' );

		// Get path of the theme.
		$theme_path = wp_normalize_path( WP_Theme_Functions::get_stylesheet_directory() );

		// Create recursive directory iterator.
		$theme_files = $create_theme_files( $theme_path );

		// Make a copy of the current theme.
		foreach ( $theme_files as $file ) {
			// Skip directories as they are added automatically.
			if ( ! $file->isDir() ) {
				// Get real and relative path for current file.
				$file_path     = wp_normalize_path( $file );
				$relative_path = substr( $file_path, strlen( $theme_path ) + 1 );

				if ( ! WP_Block_Template_Utils_Functions::wp_is_theme_directory_ignored( $relative_path ) ) {
					$zip->addFile( $file_path, $relative_path );
				}
			}
		}

		// Load templates into the zip file.
		$templates = WP_Block_Template_Utils_Functions::get_block_templates();
		foreach ( $templates as $template ) {
			$template->content = WP_Blocks_Functions::traverse_and_serialize_blocks(
				WP_Blocks_Functions::parse_blocks( $template->content ),
				'_remove_theme_attribute_from_template_part_block'
			);

			$zip->addFromString(
				'templates/' . $template->slug . '.html',
				$template->content
			);
		}

		// Load template parts into the zip file.
		$template_parts = WP_Block_Template_Utils_Functions::get_block_templates( array(), 'wp_template_part' );
		foreach ( $template_parts as $template_part ) {
			$zip->addFromString(
				'parts/' . $template_part->slug . '.html',
				$template_part->content
			);
		}

		// Load theme.json into the zip file.
		$tree = WP_Theme_JSON_Resolver::get_theme_data( array(), array( 'with_supports' => false ) );
		// Merge with user data.
		$tree->merge( WP_Theme_JSON_Resolver::get_user_data() );

		$theme_json_raw = $tree->get_data();
		// If a version is defined, add a schema.
		if ( $theme_json_raw['version'] ) {
			$theme_json_version = 'wp/' . substr( $wp_version, 0, 3 );
			$schema             = array( '$schema' => 'https://schemas.wp.org/' . $theme_json_version . '/theme.json' );
			$theme_json_raw     = array_merge( $schema, $theme_json_raw );
		}

		// Convert to a string.
		$theme_json_encoded = WP_Functions_Functions::wp_json_encode( $theme_json_raw, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		// Replace 4 spaces with a tab.
		$theme_json_tabbed = preg_replace( '~(?:^|\G)\h{4}~m', "\t", $theme_json_encoded );

		// Add the theme.json file to the zip.
		$zip->addFromString(
			'theme.json',
			$theme_json_tabbed
		);

		// Save changes to the zip file.
		$zip->close();

		return $filename;
	}

	/** @see get_template_hierarchy() */
	public static function get_template_hierarchy( $slug, $is_custom = false, $template_prefix = '' ) {
		if ( 'index' === $slug ) {
			/** This filter is documented in wp-includes/template.php */
			return apply_filters( 'index_template_hierarchy', array( 'index' ) );
		}
		if ( $is_custom ) {
			/** This filter is documented in wp-includes/template.php */
			return apply_filters( 'page_template_hierarchy', array( 'page', 'singular', 'index' ) );
		}
		if ( 'front-page' === $slug ) {
			/** This filter is documented in wp-includes/template.php */
			return apply_filters( 'frontpage_template_hierarchy', array( 'front-page', 'home', 'index' ) );
		}

		$matches = array();

		$template_hierarchy = array( $slug );
		// Most default templates don't have `$template_prefix` assigned.
		if ( ! empty( $template_prefix ) ) {
			list( $type ) = explode( '-', $template_prefix );
			// We need these checks because we always add the `$slug` above.
			if ( ! in_array( $template_prefix, array( $slug, $type ), true ) ) {
				$template_hierarchy[] = $template_prefix;
			}
			if ( $slug !== $type ) {
				$template_hierarchy[] = $type;
			}
		} elseif ( preg_match( '/^(author|category|archive|tag|page)-.+$/', $slug, $matches ) ) {
			$template_hierarchy[] = $matches[1];
		} elseif ( preg_match( '/^(taxonomy|single)-(.+)$/', $slug, $matches ) ) {
			$type           = $matches[1];
			$slug_remaining = $matches[2];

			$items = 'single' === $type ? \get_post_types() : \get_taxonomies();
			foreach ( $items as $item ) {
				if ( ! str_starts_with( $slug_remaining, $item ) ) {
						continue;
				}

				// If $slug_remaining is equal to $post_type or $taxonomy we have
				// the single-$post_type template or the taxonomy-$taxonomy template.
				if ( $slug_remaining === $item ) {
					$template_hierarchy[] = $type;
					break;
				}

				// If $slug_remaining is single-$post_type-$slug template.
				if ( strlen( $slug_remaining ) > strlen( $item ) + 1 ) {
					$template_hierarchy[] = "$type-$item";
					$template_hierarchy[] = $type;
					break;
				}
			}
		}
		// Handle `archive` template.
		if (
			str_starts_with( $slug, 'author' ) ||
			str_starts_with( $slug, 'taxonomy' ) ||
			str_starts_with( $slug, 'category' ) ||
			str_starts_with( $slug, 'tag' ) ||
			'date' === $slug
		) {
			$template_hierarchy[] = 'archive';
		}
		// Handle `single` template.
		if ( 'attachment' === $slug ) {
			$template_hierarchy[] = 'single';
		}
		// Handle `singular` template.
		if (
			str_starts_with( $slug, 'single' ) ||
			str_starts_with( $slug, 'page' ) ||
			'attachment' === $slug
		) {
			$template_hierarchy[] = 'singular';
		}
		$template_hierarchy[] = 'index';

		$template_type = '';
		if ( ! empty( $template_prefix ) ) {
			list( $template_type ) = explode( '-', $template_prefix );
		} else {
			list( $template_type ) = explode( '-', $slug );
		}
		$valid_template_types = array( '404', 'archive', 'attachment', 'author', 'category', 'date', 'embed', 'frontpage', 'home', 'index', 'page', 'paged', 'privacypolicy', 'search', 'single', 'singular', 'tag', 'taxonomy' );
		if ( in_array( $template_type, $valid_template_types, true ) ) {
			/** This filter is documented in wp-includes/template.php */
			return apply_filters( "{$template_type}_template_hierarchy", $template_hierarchy );
		}
		return $template_hierarchy;
	}

	/** @see _flatten_blocks() */
	public static function _flatten_blocks( &$blocks ) {
		$all_blocks = array();
		$queue      = array();
		foreach ( $blocks as &$block ) {
			$queue[] = &$block;
		}

		while ( count( $queue ) > 0 ) {
			$block = &$queue[0];
			array_shift( $queue );
			$all_blocks[] = &$block;

			if ( ! empty( $block['innerBlocks'] ) ) {
				foreach ( $block['innerBlocks'] as &$inner_block ) {
					$queue[] = &$inner_block;
				}
			}
		}

		return $all_blocks;
	}

	/** @see _inject_theme_attribute_in_template_part_block() */
	public static function _inject_theme_attribute_in_template_part_block( &$block ) {
		if (
			'core/template-part' === $block['blockName'] &&
			! isset( $block['attrs']['theme'] )
		) {
			$block['attrs']['theme'] = WP_Theme_Functions::get_stylesheet();
		}
	}

	/** @see _remove_theme_attribute_from_template_part_block() */
	public static function _remove_theme_attribute_from_template_part_block( &$block ) {
		if (
			'core/template-part' === $block['blockName'] &&
			isset( $block['attrs']['theme'] )
		) {
			unset( $block['attrs']['theme'] );
		}
	}

	/** @see get_block_templates() */
	public static function get_block_templates( $query = array(), $template_type = 'wp_template', ?callable $create_query = null ) {
		$create_query ??= array( WP_Query_Factory::class, 'create_post_query' );

		/**
		 * Filters the block templates array before the query takes place.
		 *
		 * Return a non-null value to bypass the WordPress queries.
		 *
		 * @since 5.9.0
		 *
		 * @param WP_Block_Template[]|null $block_templates Return an array of block templates to short-circuit the default query,
		 *                                                  or null to allow WP to run its normal queries.
		 * @param array                    $query {
		 *     Arguments to retrieve templates. All arguments are optional.
		 *
		 *     @type string[] $slug__in  List of slugs to include.
		 *     @type int      $wp_id     Post ID of customized template.
		 *     @type string   $area      A 'wp_template_part_area' taxonomy value to filter by (for 'wp_template_part' template type only).
		 *     @type string   $post_type Post type to get the templates for.
		 * }
		 * @param string                   $template_type   Template type. Either 'wp_template' or 'wp_template_part'.
		 */
		$templates = apply_filters( 'pre_get_block_templates', null, $query, $template_type );
		if ( ! is_null( $templates ) ) {
			return $templates;
		}

		$post_type     = $query['post_type'] ?? '';
		$wp_query_args = array(
			'post_status'         => array( 'auto-draft', 'draft', 'publish' ),
			'post_type'           => $template_type,
			'posts_per_page'      => -1,
			'no_found_rows'       => true,
			'lazy_load_term_meta' => false,
			'tax_query'           => array(
				array(
					'taxonomy' => 'wp_theme',
					'field'    => 'name',
					'terms'    => WP_Theme_Functions::get_stylesheet(),
				),
			),
		);

		if ( 'wp_template_part' === $template_type && isset( $query['area'] ) ) {
			$wp_query_args['tax_query'][]           = array(
				'taxonomy' => 'wp_template_part_area',
				'field'    => 'name',
				'terms'    => $query['area'],
			);
			$wp_query_args['tax_query']['relation'] = 'AND';
		}

		if ( ! empty( $query['slug__in'] ) ) {
			$wp_query_args['post_name__in']  = $query['slug__in'];
			$wp_query_args['posts_per_page'] = count( array_unique( $query['slug__in'] ) );
		}

		// This is only needed for the regular templates/template parts post type listing and editor.
		if ( isset( $query['wp_id'] ) ) {
			$wp_query_args['p'] = $query['wp_id'];
		} else {
			$wp_query_args['post_status'] = 'publish';
		}

		$template_query = $create_query( $wp_query_args );
		$query_result   = array();
		foreach ( $template_query->posts as $post ) {
			$template = WP_Block_Template_Utils_Functions::_build_block_template_result_from_post( $post );

			if ( WP_Load_Functions::is_wp_error( $template ) ) {
				continue;
			}

			if ( $post_type && ! $template->is_custom ) {
				continue;
			}

			if (
				$post_type &&
				isset( $template->post_types ) &&
				! in_array( $post_type, $template->post_types, true )
			) {
				continue;
			}

			$query_result[] = $template;
		}

		if ( ! isset( $query['wp_id'] ) ) {
			/*
			 * If the query has found some user templates, those have priority
			 * over the theme-provided ones, so we skip querying and building them.
			 */
			$query['slug__not_in'] = WP_Functions_Functions::wp_list_pluck( $query_result, 'slug' );
			/*
			 * We need to unset the post_type query param because some templates
			 * would be excluded otherwise, like `page.html` when looking for
			 * `page` templates. We need all templates so we can exclude duplicates
			 * from plugin-registered templates.
			 * See: https://github.com/WordPress/gutenberg/issues/65584
			 */
			$template_files_query = $query;
			unset( $template_files_query['post_type'] );
			$template_files = WP_Block_Template_Utils_Functions::_get_block_templates_files( $template_type, $template_files_query );
			foreach ( $template_files as $template_file ) {
				// If the query doesn't specify a post type, or it does and the template matches the post type, add it.
				if (
					! isset( $query['post_type'] ) ||
					(
						isset( $template_file['postTypes'] ) &&
						in_array( $query['post_type'], $template_file['postTypes'], true )
					)
				) {
					$query_result[] = WP_Block_Template_Utils_Functions::_build_block_template_result_from_file( $template_file, $template_type );
				} elseif ( ! isset( $template_file['postTypes'] ) ) {
					// The custom templates with no associated post types are available for all post types as long
					// as they are not default templates.
					$candidate              = WP_Block_Template_Utils_Functions::_build_block_template_result_from_file( $template_file, $template_type );
					$default_template_types = WP_Block_Template_Utils_Functions::get_default_block_template_types();
					if ( ! isset( $default_template_types[ $candidate->slug ] ) ) {
						$query_result[] = $candidate;
					}
				}
			}

			if ( 'wp_template' === $template_type ) {
				// Add templates registered in the template registry. Filtering out the ones which have a theme file.
				$registered_templates          = WP_Block_Templates_Registry::get_instance()->get_by_query( $query );
				$matching_registered_templates = array_filter(
					$registered_templates,
					function ( $registered_template ) use ( $template_files ) {
						foreach ( $template_files as $template_file ) {
							if ( $template_file['slug'] === $registered_template->slug ) {
								return false;
							}
						}
						return true;
					}
				);

				$matching_registered_templates = array_map(
					function ( $template ) {
						$template->content = WP_Blocks_Functions::apply_block_hooks_to_content(
							$template->content,
							$template,
							'insert_hooked_blocks_and_set_ignored_hooked_blocks_metadata'
						);
						return $template;
					},
					$matching_registered_templates
				);

				$query_result = array_merge( $query_result, $matching_registered_templates );
			}
		}

		/**
		 * Filters the array of queried block templates array after they've been fetched.
		 *
		 * @since 5.9.0
		 *
		 * @param WP_Block_Template[] $query_result  Array of found block templates.
		 * @param array               $query {
		 *     Arguments to retrieve templates. All arguments are optional.
		 *
		 *     @type string[] $slug__in  List of slugs to include.
		 *     @type int      $wp_id     Post ID of customized template.
		 *     @type string   $area      A 'wp_template_part_area' taxonomy value to filter by (for 'wp_template_part' template type only).
		 *     @type string   $post_type Post type to get the templates for.
		 * }
		 * @param string              $template_type wp_template or wp_template_part.
		 */
		return apply_filters( 'get_block_templates', $query_result, $query, $template_type );
	}

	/** @see wp_is_theme_directory_ignored() */
	public static function wp_is_theme_directory_ignored( $path ) {
		$directories_to_ignore = array( '.DS_Store', '.svn', '.git', '.hg', '.bzr', 'node_modules', 'vendor' );

		return array_any( $directories_to_ignore, fn( $directory ) => str_starts_with( $path, $directory ) );
	}

	/** @see inject_ignored_hooked_blocks_metadata_attributes() */
	public static function inject_ignored_hooked_blocks_metadata_attributes( $changes, $deprecated = null, ?callable $create_post = null ) {
		$create_post ??= array( WP_Post_Factory::class, 'create' );

		if ( null !== $deprecated ) {
			WP_Functions_Functions::_deprecated_argument( 'inject_ignored_hooked_blocks_metadata_attributes', '6.5.3' );
		}

		if ( ! isset( $changes->post_content ) ) {
			return $changes;
		}

		$hooked_blocks = WP_Blocks_Functions::get_hooked_blocks();
		if ( empty( $hooked_blocks ) && ! \has_filter( 'hooked_block_types' ) ) {
			return $changes;
		}

		$meta  = $changes->meta_input ?? array();
		$terms = $changes->tax_input ?? array();

		if ( empty( $changes->ID ) ) {
			// There's no post object for this template in the database for this template yet.
			$post = $changes;
		} else {
			// Find the existing post object.
			$post = \get_post( $changes->ID );

			// If the post is a revision, use the parent post's post_name and post_type.
			$post_id = WP_Revision_Functions::wp_is_post_revision( $post );
			if ( $post_id ) {
				$parent_post     = \get_post( $post_id );
				$post->post_name = $parent_post->post_name;
				$post->post_type = $parent_post->post_type;
			}

			// Apply the changes to the existing post object.
			$post = (object) array_merge( (array) $post, (array) $changes );

			$type_terms        = WP_Category_Template_Functions::get_the_terms( $changes->ID, 'wp_theme' );
			$terms['wp_theme'] = ! WP_Load_Functions::is_wp_error( $type_terms ) && ! empty( $type_terms ) ? $type_terms[0]->name : null;
		}

		// Required for the WP_Block_Template. Update the post object with the current time.
		$post->post_modified = WP_Functions_Functions::current_time( 'mysql' );

		/*
		 * If the post_author is empty, set it to the current user. If it arrived as
		 * an int (e.g. from a REST controller), normalize it to a string, since the
		 * resulting object is passed to new WP_Post().
		 */
		if ( empty( $post->post_author ) ) {
			$post->post_author = (string) WP_User_Functions::get_current_user_id();
		} elseif ( is_int( $post->post_author ) ) {
			$post->post_author = (string) $post->post_author;
		}

		if ( 'wp_template_part' === $post->post_type && ! isset( $terms['wp_template_part_area'] ) ) {
			$area_terms                     = WP_Category_Template_Functions::get_the_terms( $changes->ID, 'wp_template_part_area' );
			$terms['wp_template_part_area'] = ! WP_Load_Functions::is_wp_error( $area_terms ) && ! empty( $area_terms ) ? $area_terms[0]->name : null;
		}

		$template = WP_Block_Template_Utils_Functions::_build_block_template_object_from_post_object( $create_post( $post ), $terms, $meta );

		if ( WP_Load_Functions::is_wp_error( $template ) ) {
			return $template;
		}

		if ( 'wp_template_part' === $post->post_type ) {
			$attributes                     = array();
			$existing_ignored_hooked_blocks = isset( $post->ID ) ? WP_Post_Functions::get_post_meta( $post->ID, '_wp_ignored_hooked_blocks', true ) : '';

			if ( ! empty( $existing_ignored_hooked_blocks ) ) {
				$attributes['metadata'] = array(
					'ignoredHookedBlocks' => json_decode( $existing_ignored_hooked_blocks, true ),
				);
			}

			$content               = WP_Blocks_Functions::get_comment_delimited_block_content(
				'core/template-part',
				$attributes,
				$changes->post_content
			);
			$content               = WP_Blocks_Functions::apply_block_hooks_to_content( $content, $template, 'set_ignored_hooked_blocks_metadata' );
			$changes->post_content = WP_Blocks_Functions::remove_serialized_parent_block( $content );

			$wrapper_block_markup  = WP_Blocks_Functions::extract_serialized_parent_block( $content );
			$wrapper_block         = WP_Blocks_Functions::parse_blocks( $wrapper_block_markup )[0];
			$ignored_hooked_blocks = $wrapper_block['attrs']['metadata']['ignoredHookedBlocks'] ?? array();
			if ( ! empty( $ignored_hooked_blocks ) ) {
				$changes->meta_input['_wp_ignored_hooked_blocks'] = WP_Functions_Functions::wp_json_encode( $ignored_hooked_blocks );
			}
		} else {
			$changes->post_content = WP_Blocks_Functions::apply_block_hooks_to_content( $changes->post_content, $template, 'set_ignored_hooked_blocks_metadata' );
		}

		return $changes;
	}

	/** @see _filter_block_template_part_area() */
	public static function _filter_block_template_part_area( $type ) {
		$allowed_areas = array_map(
			static function ( $item ) {
				return $item['area'];
			},
			WP_Block_Template_Utils_Functions::get_allowed_block_template_part_areas()
		);
		if ( in_array( $type, $allowed_areas, true ) ) {
			return $type;
		}

		$warning_message = sprintf(
			/* translators: %1$s: Template area type, %2$s: the uncategorized template area value. */
			__( '"%1$s" is not a supported wp_template_part area value and has been added as "%2$s".' ),
			$type,
			WP_TEMPLATE_PART_AREA_UNCATEGORIZED
		);
		WP_Functions_Functions::wp_trigger_error( '_filter_block_template_part_area', $warning_message );
		return WP_TEMPLATE_PART_AREA_UNCATEGORIZED;
	}
}
