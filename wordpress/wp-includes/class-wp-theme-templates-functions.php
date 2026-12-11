<?php
/**
 * Implements the functions in theme-templates.php.
 *
 * @package WordPress
 */

class WP_Theme_Templates_Functions {
	/** @see wp_set_unique_slug_on_create_template_part() */
	public static function wp_set_unique_slug_on_create_template_part( $post_id ) {
		$post = WP_Post_Functions::get_post( $post_id );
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
	public static function wp_filter_wp_template_unique_post_slug( $override_slug, $slug, $post_id, $post_status, $post_type ) {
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
		if ( $terms && ! is_wp_error( $terms ) ) {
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
		$check_query      = new WP_Query( $check_query_args );
		$posts            = $check_query->posts;

		if ( count( $posts ) > 0 ) {
			$suffix = 2;
			do {
				$query_args                  = $check_query_args;
				$alt_post_name               = wp_truncate_slug( $override_slug, 200 - ( strlen( $suffix ) + 1 ) ) . "-$suffix";
				$query_args['post_name__in'] = array( $alt_post_name );
				$query                       = new WP_Query( $query_args );
				++$suffix;
			} while ( count( $query->posts ) > 0 );
			$override_slug = $alt_post_name;
		}

		return $override_slug;
	}

	/** @see wp_enqueue_block_template_skip_link() */
	public static function wp_enqueue_block_template_skip_link() {
		global $_wp_current_template_content;

		// Back-compat for plugins that disable functionality by unhooking this action.
		if ( ! has_action( 'wp_footer', 'the_block_template_skip_link' ) ) {
			return;
		}
		remove_action( 'wp_footer', 'the_block_template_skip_link' );

		// Early exit if not a block theme.
		if ( ! current_theme_supports( 'block-templates' ) ) {
			return;
		}

		// Early exit if not a block template.
		if ( ! $_wp_current_template_content ) {
			return;
		}

		wp_enqueue_style( 'wp-block-template-skip-link' );
	}

	/** @see wp_enable_block_templates() */
	public static function wp_enable_block_templates() {
		if ( wp_is_block_theme() || WP_Global_Styles_And_Settings_Functions::wp_theme_has_theme_json() ) {
			add_theme_support( 'block-templates' );
		}
	}
}
