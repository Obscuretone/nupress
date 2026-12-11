<?php
/**
 * Implements functions declared in comments-pagination-next.php.
 *
 * @package WordPress
 */

class WP_Blocks_Comments_Pagination_Next_Functions {
	/** @see render_block_core_comments_pagination_next() */
	public static function render_block_core_comments_pagination_next( $attributes, $content, $block, ?callable $create_query = null ) {
		$create_query ??= array( WP_Query_Factory::class, 'create_comment_query' );

		// Bail out early if the post ID is not set for some reason.
		if ( empty( $block->context['postId'] ) ) {
			return '';
		}

		$comment_vars     = WP_Blocks_Functions::build_comment_query_vars_from_block( $block );
		$max_page         = ( $create_query( $comment_vars ) )->max_num_pages;
		$default_label    = __( 'Newer Comments' );
		$label            = ! empty( $attributes['label'] ) ? $attributes['label'] : $default_label;
		$pagination_arrow = WP_Blocks_Functions::get_comments_pagination_arrow( $block, 'next' );

		$filter_link_attributes = static function () {
			return get_block_wrapper_attributes();
		};
		\add_filter( 'next_comments_link_attributes', $filter_link_attributes );

		// Escaping early as the pagination arrow usually returns HTML and shouldn't be escaped.
		$label = WP_Formatting_Functions::esc_html( $label );
		if ( $pagination_arrow ) {
			$label .= $pagination_arrow;
		}

		$next_comments_link = \get_next_comments_link( $label, $max_page, $comment_vars['paged'] ?? null );

		\remove_filter( 'next_posts_link_attributes', $filter_link_attributes );

		if ( ! isset( $next_comments_link ) ) {
			return '';
		}
		return $next_comments_link;
	}

	/** @see register_block_core_comments_pagination_next() */
	public static function register_block_core_comments_pagination_next() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/comments-pagination-next',
			array(
				'render_callback' => 'render_block_core_comments_pagination_next',
			)
		);
	}
}
