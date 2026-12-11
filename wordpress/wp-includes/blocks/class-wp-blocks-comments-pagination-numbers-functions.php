<?php
/**
 * Implements functions declared in comments-pagination-numbers.php.
 *
 * @package WordPress
 */

class WP_Blocks_Comments_Pagination_Numbers_Functions {
	/** @see render_block_core_comments_pagination_numbers() */
	public static function render_block_core_comments_pagination_numbers( $attributes, $content, $block, ?callable $create_query = null ) {
		$create_query ??= array( WP_Query_Factory::class, 'create_comment_query' );

		// Bail out early if the post ID is not set for some reason.
		if ( empty( $block->context['postId'] ) ) {
			return '';
		}

		$comment_vars = WP_Blocks_Functions::build_comment_query_vars_from_block( $block );

		$total   = ( $create_query( $comment_vars ) )->max_num_pages;
		$current = ! empty( $comment_vars['paged'] ) ? $comment_vars['paged'] : null;

		// Render links.
		$content = \paginate_comments_links(
			array(
				'total'     => $total,
				'current'   => $current,
				'prev_next' => false,
				'echo'      => false,
			)
		);

		if ( empty( $content ) ) {
			return '';
		}

		$wrapper_attributes = get_block_wrapper_attributes();

		return sprintf(
			'<div %1$s>%2$s</div>',
			$wrapper_attributes,
			$content
		);
	}

	/** @see register_block_core_comments_pagination_numbers() */
	public static function register_block_core_comments_pagination_numbers() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/comments-pagination-numbers',
			array(
				'render_callback' => 'render_block_core_comments_pagination_numbers',
			)
		);
	}
}
