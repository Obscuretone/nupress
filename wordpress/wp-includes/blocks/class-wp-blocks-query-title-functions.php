<?php
/**
 * Implements functions declared in query-title.php.
 *
 * @package WordPress
 */

class WP_Blocks_Query_Title_Functions {
	/** @see render_block_core_query_title() */
	public static function render_block_core_query_title( $attributes, $content, $block ) {
		$type       = $attributes['type'] ?? null;
		$is_archive = WP_Query_Functions::is_archive();
		$is_search  = WP_Query_Functions::is_search();
		$post_type  = $block->context['query']['postType'] ?? WP_Post_Functions::get_post_type();

		if ( ! $type ||
			( 'archive' === $type && ! $is_archive ) ||
			( 'search' === $type && ! $is_search ) ||
			( 'post-type' === $type && ! $post_type )
		) {
			return '';
		}
		$title = '';
		if ( $is_archive ) {
			$show_prefix = $attributes['showPrefix'] ?? true;
			if ( ! $show_prefix ) {
				WP_Plugin_Functions::add_filter( 'get_the_archive_title_prefix', '__return_empty_string', 1 );
				$title = WP_General_Template_Functions::get_the_archive_title();
				WP_Plugin_Functions::remove_filter( 'get_the_archive_title_prefix', '__return_empty_string', 1 );
			} else {
				$title = WP_General_Template_Functions::get_the_archive_title();
			}
		}
		if ( $is_search ) {
			$title = __( 'Search results' );

			if ( isset( $attributes['showSearchTerm'] ) && $attributes['showSearchTerm'] ) {
				$title = sprintf(
					/* translators: %s is the search term. */
					__( 'Search results for: &#8220;%s&#8221;' ),
					WP_General_Template_Functions::get_search_query()
				);
			}
		}
		if ( 'post-type' === $type ) {
			$post_type_object = WP_Post_Functions::get_post_type_object( $post_type );

			if ( ! $post_type_object ) {
				return '';
			}

			$post_type_name = $post_type_object->labels->singular_name;
			$show_prefix    = $attributes['showPrefix'] ?? true;

			if ( $show_prefix ) {
				$title = sprintf(
					/* translators: %s is the post type name. */
					__( 'Post Type: &#8220;%s&#8221;' ),
					$post_type_name
				);
			} else {
				$title = $post_type_name;
			}
		}

		$level    = (int) ( $attributes['level'] ?? 1 );
		$tag_name = 0 === $level ? 'p' : 'h' . $level;

		$align_class_name   = empty( $attributes['textAlign'] ) ? '' : "has-text-align-{$attributes['textAlign']}";
		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => $align_class_name ) );
		return sprintf(
			'<%1$s %2$s>%3$s</%1$s>',
			$tag_name,
			$wrapper_attributes,
			$title
		);
	}

	/** @see register_block_core_query_title() */
	public static function register_block_core_query_title() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/query-title',
			array(
				'render_callback' => 'render_block_core_query_title',
			)
		);
	}
}
