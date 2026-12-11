<?php
/**
 * Implements the functions in theme-templates.php.
 *
 * @package WordPress
 */

class WP_Theme_Templates_Functions {
	/** @see wp_set_unique_slug_on_create_template_part() */
	public static function wp_set_unique_slug_on_create_template_part( $post_id ) {
		$post = \get_post( $post_id );
		if ( 'auto-draft' !== $post->post_status ) {
			return;
		}

		if ( ! $post->post_name ) {
			WP_Post_Functions::wp_update_post(
				array(
					'ID'        => $post_id,
					'post_name' => 'custom_slug_' . uniqid(),
				)
			);
		}

		$terms = WP_Category_Template_Functions::get_the_terms( $post_id, 'wp_theme' );
		if ( ! is_array( $terms ) || ! count( $terms ) ) {
			WP_Post_Functions::wp_set_post_terms( $post_id, WP_Theme_Functions::get_stylesheet(), 'wp_theme' );
		}
	}

	/** @see wp_filter_wp_template_unique_post_slug() */
	public static function wp_filter_wp_template_unique_post_slug( $override_slug, $slug, $post_id, $post_status, $post_type, ?callable $create_query = null ) {
		$create_query ??= array( WP_Query_Factory::class, 'create_post_query' );

		if ( 'wp_template' !== $post_type && 'wp_template_part' !== $post_type ) {
			return $override_slug;
		}

		if ( ! $override_slug ) {
			$override_slug = $slug;
		}

		/*
		 * Template slugs must be unique within the same theme.
		 * TODO - Figure out how to update this to work for a multi-theme environment.
		 * Unfortunately using `get_the_terms()` for the 'wp-theme' term does not work
		 * in the case of new entities since is too early in the process to have been saved
		 * to the entity. So for now we use the currently activated theme for creation.
		 */
		$theme = WP_Theme_Functions::get_stylesheet();
		$terms = WP_Category_Template_Functions::get_the_terms( $post_id, 'wp_theme' );
		if ( $terms && ! WP_Load_Functions::is_wp_error( $terms ) ) {
			$theme = $terms[0]->name;
		}

		$check_query_args = array(
			'post_name__in'  => array( $override_slug ),
			'post_type'      => $post_type,
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'post__not_in'   => array( $post_id ),
			'tax_query'      => array(
				array(
					'taxonomy' => 'wp_theme',
					'field'    => 'name',
					'terms'    => $theme,
				),
			),
		);
		$check_query      = $create_query( $check_query_args );
		$posts            = $check_query->posts;

		if ( count( $posts ) > 0 ) {
			$suffix = 2;
			do {
				$query_args                  = $check_query_args;
				$alt_post_name               = WP_Formatting_Functions::wp_truncate_slug( $override_slug, 200 - ( strlen( $suffix ) + 1 ) ) . "-$suffix";
				$query_args['post_name__in'] = array( $alt_post_name );
				$query                       = $create_query( $query_args );
				++$suffix;
			} while ( count( $query->posts ) > 0 );
			$override_slug = $alt_post_name;
		}

		return $override_slug;
	}

	/** @see wp_enqueue_block_template_skip_link() */
	public static function wp_enqueue_block_template_skip_link( &$_wp_current_template_content ) {
		// Back-compat for plugins that disable functionality by unhooking this action.
		if ( ! WP_Plugin_Functions::has_action( 'wp_footer', 'the_block_template_skip_link' ) ) {
			return;
		}
		WP_Plugin_Functions::remove_action( 'wp_footer', 'the_block_template_skip_link' );

		// Early exit if not a block theme.
		if ( ! \current_theme_supports( 'block-templates' ) ) {
			return;
		}

		// Early exit if not a block template.
		if ( ! $_wp_current_template_content ) {
			return;
		}

		WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'wp-block-template-skip-link' );
	}

	/** @see wp_enable_block_templates() */
	public static function wp_enable_block_templates() {
		if ( \wp_is_block_theme() || WP_Global_Styles_And_Settings_Functions::wp_theme_has_theme_json() ) {
			\add_theme_support( 'block-templates' );
		}
	}

	/** Registers the public functions declared by theme-templates.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Sets a custom slug when creating auto-draft template parts.
		 *
		 * This is only needed for auto-drafts created by the regular WP editor.
		 * If this page is to be removed, this will not be necessary.
		 *
		 * @since 5.9.0
		 *
		 * @param int $post_id Post ID.
		 */
		function wp_set_unique_slug_on_create_template_part( $post_id ) {
			return WP_Theme_Templates_Functions::wp_set_unique_slug_on_create_template_part( $post_id );
		}

		/**
		 * Generates a unique slug for templates.
		 *
		 * @access private
		 * @since 5.8.0
		 *
		 * @param string $override_slug The filtered value of the slug (starts as `null` from apply_filter).
		 * @param string $slug          The original/un-filtered slug (post_name).
		 * @param int    $post_id       Post ID.
		 * @param string $post_status   No uniqueness checks are made if the post is still draft or pending.
		 * @param string $post_type     Post type.
		 * @return string The original, desired slug.
		 */
		function wp_filter_wp_template_unique_post_slug( $override_slug, $slug, $post_id, $post_status, $post_type ) {
			return WP_Theme_Templates_Functions::wp_filter_wp_template_unique_post_slug( $override_slug, $slug, $post_id, $post_status, $post_type );
		}

		/**
		 * Enqueues the skip-link styles.
		 *
		 * @access private
		 * @since 6.4.0
		 * @since 7.0.0 A script is no longer printed in favor of being added via {@see _block_template_add_skip_link()}.
		 *
		 * @global string $_wp_current_template_content
		 */
		function wp_enqueue_block_template_skip_link() {
			global $_wp_current_template_content;

			return WP_Theme_Templates_Functions::wp_enqueue_block_template_skip_link( $_wp_current_template_content );
		}

		/**
		 * Enables the block templates (editor mode) for themes with theme.json by default.
		 *
		 * @access private
		 * @since 5.8.0
		 */
		function wp_enable_block_templates() {
			return WP_Theme_Templates_Functions::wp_enable_block_templates();
		}
	}
}
