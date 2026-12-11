<?php
/**
 * Implements functions declared in template.php.
 *
 * @package WordPress
 */

class WP_Template_Functions {
	/** @see get_query_template() */
	public static function get_query_template( $type, $templates = array() ) {
		$type = preg_replace( '|[^a-z0-9-]+|', '', $type );

		if ( empty( $templates ) ) {
			$templates = array( "{$type}.php" );
		}

		/**
		 * Filters the list of template filenames that are searched for when retrieving a template to use.
		 *
		 * The dynamic portion of the hook name, `$type`, refers to the filename -- minus the file
		 * extension and any non-alphanumeric characters delimiting words -- of the file to load.
		 * The last element in the array should always be the fallback template for this query type.
		 *
		 * Possible hook names include:
		 *
		 *  - `404_template_hierarchy`
		 *  - `archive_template_hierarchy`
		 *  - `attachment_template_hierarchy`
		 *  - `author_template_hierarchy`
		 *  - `category_template_hierarchy`
		 *  - `date_template_hierarchy`
		 *  - `embed_template_hierarchy`
		 *  - `frontpage_template_hierarchy`
		 *  - `home_template_hierarchy`
		 *  - `index_template_hierarchy`
		 *  - `page_template_hierarchy`
		 *  - `paged_template_hierarchy`
		 *  - `privacypolicy_template_hierarchy`
		 *  - `search_template_hierarchy`
		 *  - `single_template_hierarchy`
		 *  - `singular_template_hierarchy`
		 *  - `tag_template_hierarchy`
		 *  - `taxonomy_template_hierarchy`
		 *
		 * @since 4.7.0
		 *
		 * @param string[] $templates A list of template candidates, in descending order of priority.
		 */
		$templates = apply_filters( "{$type}_template_hierarchy", $templates );

		$template = WP_Template_Functions::locate_template( $templates );

		$template = WP_Block_Template_Functions::locate_block_template( $template, $type, $templates );

		/**
		 * Filters the path of the queried template by type.
		 *
		 * The dynamic portion of the hook name, `$type`, refers to the filename -- minus the file
		 * extension and any non-alphanumeric characters delimiting words -- of the file to load.
		 * This hook also applies to various types of files loaded as part of the Template Hierarchy.
		 *
		 * Possible hook names include:
		 *
		 *  - `404_template`
		 *  - `archive_template`
		 *  - `attachment_template`
		 *  - `author_template`
		 *  - `category_template`
		 *  - `date_template`
		 *  - `embed_template`
		 *  - `frontpage_template`
		 *  - `home_template`
		 *  - `index_template`
		 *  - `page_template`
		 *  - `paged_template`
		 *  - `privacypolicy_template`
		 *  - `search_template`
		 *  - `single_template`
		 *  - `singular_template`
		 *  - `tag_template`
		 *  - `taxonomy_template`
		 *
		 * @since 1.5.0
		 * @since 4.8.0 The `$type` and `$templates` parameters were added.
		 *
		 * @param string   $template  Path to the template. See locate_template().
		 * @param string   $type      Sanitized filename without extension.
		 * @param string[] $templates A list of template candidates, in descending order of priority.
		 */
		return apply_filters( "{$type}_template", $template, $type, $templates );
	}

	/** @see get_index_template() */
	public static function get_index_template() {
		return WP_Template_Functions::get_query_template( 'index' );
	}

	/** @see get_404_template() */
	public static function get_404_template() {
		return WP_Template_Functions::get_query_template( '404' );
	}

	/** @see get_archive_template() */
	public static function get_archive_template() {
		$post_types = array_filter( (array) WP_Query_Functions::get_query_var( 'post_type' ) );

		$templates = array();

		if ( count( $post_types ) === 1 ) {
			$post_type   = reset( $post_types );
			$templates[] = "archive-{$post_type}.php";
		}
		$templates[] = 'archive.php';

		return WP_Template_Functions::get_query_template( 'archive', $templates );
	}

	/** @see get_post_type_archive_template() */
	public static function get_post_type_archive_template() {
		$post_type = WP_Query_Functions::get_query_var( 'post_type' );
		if ( is_array( $post_type ) ) {
			$post_type = reset( $post_type );
		}

		$obj = WP_Post_Functions::get_post_type_object( $post_type );
		if ( ! ( $obj instanceof WP_Post_Type ) || ! $obj->has_archive ) {
			return '';
		}

		return WP_Template_Functions::get_archive_template();
	}

	/** @see get_author_template() */
	public static function get_author_template() {
		$author = WP_Query_Functions::get_queried_object();

		$templates = array();

		if ( $author instanceof WP_User ) {
			$templates[] = "author-{$author->user_nicename}.php";
			$templates[] = "author-{$author->ID}.php";
		}
		$templates[] = 'author.php';

		return WP_Template_Functions::get_query_template( 'author', $templates );
	}

	/** @see get_category_template() */
	public static function get_category_template() {
		$category = WP_Query_Functions::get_queried_object();

		$templates = array();

		if ( ! empty( $category->slug ) ) {

			$slug_decoded = urldecode( $category->slug );
			if ( $slug_decoded !== $category->slug ) {
				$templates[] = "category-{$slug_decoded}.php";
			}

			$templates[] = "category-{$category->slug}.php";
			$templates[] = "category-{$category->term_id}.php";
		}
		$templates[] = 'category.php';

		return WP_Template_Functions::get_query_template( 'category', $templates );
	}

	/** @see get_tag_template() */
	public static function get_tag_template() {
		$tag = WP_Query_Functions::get_queried_object();

		$templates = array();

		if ( ! empty( $tag->slug ) ) {

			$slug_decoded = urldecode( $tag->slug );
			if ( $slug_decoded !== $tag->slug ) {
				$templates[] = "tag-{$slug_decoded}.php";
			}

			$templates[] = "tag-{$tag->slug}.php";
			$templates[] = "tag-{$tag->term_id}.php";
		}
		$templates[] = 'tag.php';

		return WP_Template_Functions::get_query_template( 'tag', $templates );
	}

	/** @see get_taxonomy_template() */
	public static function get_taxonomy_template() {
		$term = WP_Query_Functions::get_queried_object();

		$templates = array();

		if ( ! empty( $term->slug ) ) {
			$taxonomy = $term->taxonomy;

			$slug_decoded = urldecode( $term->slug );
			if ( $slug_decoded !== $term->slug ) {
				$templates[] = "taxonomy-$taxonomy-{$slug_decoded}.php";
			}

			$templates[] = "taxonomy-$taxonomy-{$term->slug}.php";
			$templates[] = "taxonomy-$taxonomy-{$term->term_id}.php";
			$templates[] = "taxonomy-$taxonomy.php";
		}
		$templates[] = 'taxonomy.php';

		return WP_Template_Functions::get_query_template( 'taxonomy', $templates );
	}

	/** @see get_date_template() */
	public static function get_date_template() {
		return WP_Template_Functions::get_query_template( 'date' );
	}

	/** @see get_home_template() */
	public static function get_home_template() {
		$templates = array( 'home.php', 'index.php' );

		return WP_Template_Functions::get_query_template( 'home', $templates );
	}

	/** @see get_front_page_template() */
	public static function get_front_page_template() {
		$templates = array( 'front-page.php' );

		return WP_Template_Functions::get_query_template( 'frontpage', $templates );
	}

	/** @see get_privacy_policy_template() */
	public static function get_privacy_policy_template() {
		$templates = array( 'privacy-policy.php' );

		return WP_Template_Functions::get_query_template( 'privacypolicy', $templates );
	}

	/** @see get_page_template() */
	public static function get_page_template() {
		$id       = WP_Query_Functions::get_queried_object_id();
		$template = WP_Post_Template_Functions::get_page_template_slug();
		$pagename = WP_Query_Functions::get_query_var( 'pagename' );

		if ( ! $pagename && $id ) {
			/*
			 * If a static page is set as the front page, $pagename will not be set.
			 * Retrieve it from the queried object.
			 */
			$post = WP_Query_Functions::get_queried_object();
			if ( $post ) {
				$pagename = $post->post_name;
			}
		}

		$templates = array();
		if ( $template && 0 === validate_file( $template ) ) {
			$templates[] = $template;
		}
		if ( $pagename ) {
			$pagename_decoded = urldecode( $pagename );
			if ( $pagename_decoded !== $pagename && 0 === validate_file( $pagename_decoded ) ) {
				$templates[] = "page-{$pagename_decoded}.php";
			}
			$templates[] = "page-{$pagename}.php";
		}
		if ( $id ) {
			$templates[] = "page-{$id}.php";
		}
		$templates[] = 'page.php';

		return WP_Template_Functions::get_query_template( 'page', $templates );
	}

	/** @see get_search_template() */
	public static function get_search_template() {
		return WP_Template_Functions::get_query_template( 'search' );
	}

	/** @see get_single_template() */
	public static function get_single_template() {
		$object = WP_Query_Functions::get_queried_object();

		$templates = array();

		if ( ! empty( $object->post_type ) ) {
			$template = WP_Post_Template_Functions::get_page_template_slug( $object );
			if ( $template && 0 === validate_file( $template ) ) {
				$templates[] = $template;
			}

			$name_decoded = urldecode( $object->post_name );
			if ( $name_decoded !== $object->post_name ) {
				$templates[] = "single-{$object->post_type}-{$name_decoded}.php";
			}

			$templates[] = "single-{$object->post_type}-{$object->post_name}.php";
			$templates[] = "single-{$object->post_type}.php";
		}

		$templates[] = 'single.php';

		return WP_Template_Functions::get_query_template( 'single', $templates );
	}

	/** @see get_embed_template() */
	public static function get_embed_template() {
		$object = WP_Query_Functions::get_queried_object();

		$templates = array();

		if ( ! empty( $object->post_type ) ) {
			$post_format = WP_Post_Formats_Functions::get_post_format( $object );
			if ( $post_format ) {
				$templates[] = "embed-{$object->post_type}-{$post_format}.php";
			}
			$templates[] = "embed-{$object->post_type}.php";
		}

		$templates[] = 'embed.php';

		return WP_Template_Functions::get_query_template( 'embed', $templates );
	}

	/** @see get_singular_template() */
	public static function get_singular_template() {
		return WP_Template_Functions::get_query_template( 'singular' );
	}

	/** @see get_attachment_template() */
	public static function get_attachment_template() {
		$attachment = WP_Query_Functions::get_queried_object();

		$templates = array();

		if ( $attachment ) {
			if ( str_contains( $attachment->post_mime_type, '/' ) ) {
				list( $type, $subtype ) = explode( '/', $attachment->post_mime_type );
			} else {
				list( $type, $subtype ) = array( $attachment->post_mime_type, '' );
			}

			if ( ! empty( $subtype ) ) {
				$templates[] = "{$type}-{$subtype}.php";
				$templates[] = "{$subtype}.php";
			}
			$templates[] = "{$type}.php";
		}
		$templates[] = 'attachment.php';

		return WP_Template_Functions::get_query_template( 'attachment', $templates );
	}

	/** @see wp_set_template_globals() */
	public static function wp_set_template_globals() {
		global $wp_stylesheet_path, $wp_template_path;

		$wp_stylesheet_path = WP_Theme_Functions::get_stylesheet_directory();
		$wp_template_path   = WP_Theme_Functions::get_template_directory();
	}

	/** @see _wp_is_template_path_allowed() */
	public static function _wp_is_template_path_allowed( $path ) {
		global $wp_stylesheet_path, $wp_template_path;

		// A file path that exists and does not contain `..` is allowed.
		if ( 0 === preg_match( '#(?:^|/)\.\.[. ]*(?:/|$)#', wp_normalize_path( $path ) ) ) {
			return true;
		}

		// Resolve the true location of the requested file for later comparison.
		$real_path = realpath( $path );

		if ( false === $real_path ) {
			return false;
		}

		$real_path = trailingslashit( wp_normalize_path( $real_path ) );

		$directories = array(
			$wp_stylesheet_path,
			$wp_template_path,
			ABSPATH . WPINC . '/theme-compat',
		);

		// If a theme is in a subdirectory, accept templates from its direct parent directory.
		if ( str_contains( WP_Theme_Functions::get_stylesheet(), '/' ) ) {
			$directories[] = dirname( $wp_stylesheet_path );
		}

		// If a parent theme is in a subdirectory, accept templates from its direct parent directory.
		if ( str_contains( WP_Theme_Functions::get_template(), '/' ) ) {
			$directories[] = dirname( $wp_template_path );
		}

		foreach ( $directories as $directory ) {
			$real_directory = realpath( $directory );

			if ( false === $real_directory ) {
				continue;
			}

			// The true location of the requested file must be inside one of the allowed directories.
			if ( str_starts_with( $real_path, trailingslashit( wp_normalize_path( $real_directory ) ) ) ) {
				return true;
			}
		}

		return false;
	}

	/** @see locate_template() */
	public static function locate_template( $template_names, $load = false, $load_once = true, $args = array() ) {
		global $wp_stylesheet_path, $wp_template_path;

		if ( ! isset( $wp_stylesheet_path ) || ! isset( $wp_template_path ) ) {
			WP_Template_Functions::wp_set_template_globals();
		}

		$is_child_theme = WP_Theme_Functions::is_child_theme();

		$located = '';
		foreach ( (array) $template_names as $template_name ) {
			if ( ! $template_name ) {
				continue;
			}
			if ( file_exists( $wp_stylesheet_path . '/' . $template_name ) ) {
				$candidate = $wp_stylesheet_path . '/' . $template_name;
			} elseif ( $is_child_theme && file_exists( $wp_template_path . '/' . $template_name ) ) {
				$candidate = $wp_template_path . '/' . $template_name;
			} elseif ( file_exists( ABSPATH . WPINC . '/theme-compat/' . $template_name ) ) {
				$candidate = ABSPATH . WPINC . '/theme-compat/' . $template_name;
			} else {
				continue;
			}

			if ( WP_Template_Functions::_wp_is_template_path_allowed( $candidate ) ) {
				$located = $candidate;
				break;
			}
		}

		if ( $load && '' !== $located ) {
			load_template( $located, $load_once, $args );
		}

		return $located;
	}
}
