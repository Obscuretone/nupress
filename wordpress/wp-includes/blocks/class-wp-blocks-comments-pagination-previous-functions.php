<?php
/**
 * Implements functions declared in comments-pagination-previous.php.
 *
 * @package WordPress
 */

class WP_Blocks_Comments_Pagination_Previous_Functions {
	/** @see render_block_core_comments_pagination_previous() */
	public static function render_block_core_comments_pagination_previous( $attributes, $content, $block ) {
		$default_label    = __( 'Older Comments' );
		$label            = ! empty( $attributes['label'] ) ? $attributes['label'] : $default_label;
		$pagination_arrow = WP_Blocks_Functions::get_comments_pagination_arrow( $block, 'previous' );

		// Escaping early as pagination arrow can return HTML that should not be escaped.
		$label = WP_Formatting_Functions::esc_html( $label );
		if ( $pagination_arrow ) {
			$label = $pagination_arrow . $label;
		}

		$filter_link_attributes = static function () {
			return get_block_wrapper_attributes();
		};
		WP_Plugin_Functions::add_filter( 'previous_comments_link_attributes', $filter_link_attributes );

		$comment_vars           = WP_Blocks_Functions::build_comment_query_vars_from_block( $block );
		$previous_comments_link = WP_Link_Template_Functions::get_previous_comments_link( $label, $comment_vars['paged'] ?? null );

		WP_Plugin_Functions::remove_filter( 'previous_comments_link_attributes', $filter_link_attributes );

		if ( ! isset( $previous_comments_link ) ) {
			return '';
		}

		return $previous_comments_link;
	}

	/** @see register_block_core_comments_pagination_previous() */
	public static function register_block_core_comments_pagination_previous() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/comments-pagination-previous',
			array(
				'render_callback' => 'render_block_core_comments_pagination_previous',
			)
		);
	}
}
