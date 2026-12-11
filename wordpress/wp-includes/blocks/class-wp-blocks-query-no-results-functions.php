<?php
/**
 * Implements functions declared in query-no-results.php.
 *
 * @package WordPress
 */

class WP_Blocks_Query_No_Results_Functions {
	/** @see render_block_core_query_no_results() */
	public static function render_block_core_query_no_results( &$wp_dependency_wp_query, &$request_get, $attributes, $content, $block, ?callable $create_query = null ) {
		$create_query ??= array( WP_Query_Factory::class, 'create_post_query' );

		if ( empty( trim( $content ) ) ) {
			return '';
		}

		$page_key = isset( $block->context['queryId'] ) ? 'query-' . $block->context['queryId'] . '-page' : 'query-page';
		$page     = empty( $request_get[ $page_key ] ) ? 1 : (int) $request_get[ $page_key ];

		// Override the custom query with the global query if needed.
		$use_global_query = ( isset( $block->context['query']['inherit'] ) && $block->context['query']['inherit'] );
		if ( $use_global_query ) {
			$wp_query =& $wp_dependency_wp_query;
			$query = $wp_query;
		} else {
			$query_args = WP_Blocks_Functions::build_query_vars_from_query_block( $block, $page );
			$query      = $create_query( $query_args );
		}

		if ( $query->post_count > 0 ) {
			return '';
		}

		$classes            = ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) ? 'has-link-color' : '';
		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => $classes ) );
		return sprintf(
			'<div %1$s>%2$s</div>',
			$wrapper_attributes,
			$content
		);
	}

	/** @see register_block_core_query_no_results() */
	public static function register_block_core_query_no_results() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/query-no-results',
			array(
				'render_callback' => 'render_block_core_query_no_results',
			)
		);
	}
}
