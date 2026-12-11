<?php
/**
 * Implements functions declared in post-template.php.
 *
 * @package WordPress
 */

class WP_Blocks_Post_Template_Functions {
	/** @see block_core_post_template_uses_featured_image() */
	public static function block_core_post_template_uses_featured_image( $inner_blocks ) {
		foreach ( $inner_blocks as $block ) {
			if ( 'core/post-featured-image' === $block->name ) {
				return true;
			}
			if (
				'core/cover' === $block->name &&
				! empty( $block->attributes['useFeaturedImage'] )
			) {
				return true;
			}
			if ( $block->inner_blocks && WP_Blocks_Post_Template_Functions::block_core_post_template_uses_featured_image( $block->inner_blocks ) ) {
				return true;
			}
		}

		return false;
	}

	/** @see render_block_core_post_template() */
	public static function render_block_core_post_template( &$wp_dependency_wp_query, &$request_get, $attributes, $content, $block, ?callable $create_query = null ) {
		$create_query ??= array( WP_Query_Factory::class, 'create_post_query' );

		$page_key            = isset( $block->context['queryId'] ) ? 'query-' . $block->context['queryId'] . '-page' : 'query-page';
		$enhanced_pagination = (bool) ( $block->context['enhancedPagination'] ?? false );
		$page                = empty( $request_get[ $page_key ] ) ? 1 : (int) $request_get[ $page_key ];

		// Use global query if needed.
		$use_global_query = (bool) ( $block->context['query']['inherit'] ?? false );
		if ( $use_global_query ) {
			$wp_query =& $wp_dependency_wp_query;

			/*
			 * If already in the main query loop, duplicate the query instance to not tamper with the main instance.
			 * Since this is a nested query, it should start at the beginning, therefore rewind posts.
			 * Otherwise, the main query loop has not started yet and this block is responsible for doing so.
			 */
			if ( \in_the_loop() ) {
				$query = clone $wp_query;
				$query->rewind_posts();
			} else {
				$query = $wp_query;
			}
		} else {
			$query_args = WP_Blocks_Functions::build_query_vars_from_query_block( $block, $page );
			$query      = $create_query( $query_args );
		}

		if ( ! $query->have_posts() ) {
			return '';
		}

		if ( WP_Blocks_Post_Template_Functions::block_core_post_template_uses_featured_image( $block->inner_blocks ) ) {
			\update_post_thumbnail_cache( $query );
		}

		$classnames = '';
		if ( isset( $block->context['displayLayout'] ) && isset( $block->context['query'] ) ) {
			if ( isset( $block->context['displayLayout']['type'] ) && 'flex' === $block->context['displayLayout']['type'] ) {
				$classnames = "is-flex-container columns-{$block->context['displayLayout']['columns']}";
			}
		}
		if ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) {
			$classnames .= ' has-link-color';
		}

		// Ensure backwards compatibility by flagging the number of columns via classname when using grid layout.
		if ( isset( $attributes['layout']['type'] ) && 'grid' === $attributes['layout']['type'] && ! empty( $attributes['layout']['columnCount'] ) ) {
			$classnames .= ' ' . WP_Formatting_Functions::sanitize_title( 'columns-' . $attributes['layout']['columnCount'] );
		}
		if ( isset( $attributes['layout']['type'] ) && 'grid' === $attributes['layout']['type'] && ! empty( $attributes['layout']['columnCount'] ) && ! empty( $attributes['layout']['minimumColumnWidth'] ) ) {
			$classnames .= ' has-native-responsive-grid';
		}

		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => trim( $classnames ) ) );

		$content = '';
		while ( $query->have_posts() ) {
			$query->the_post();

			// Get an instance of the current Post Template block.
			$block_instance = $block->parsed_block;

			// Set the block name to one that does not correspond to an existing registered block.
			// This ensures that for the inner instances of the Post Template block, we do not render any block supports.
			$block_instance['blockName'] = 'core/null';

			$post_id              = WP_Post_Template_Functions::get_the_ID();
			$post_type            = WP_Post_Functions::get_post_type();
			$filter_block_context = static function ( $context ) use ( $post_id, $post_type ) {
				$context['postType'] = $post_type;
				$context['postId']   = $post_id;
				return $context;
			};

			// Use an early priority to so that other 'render_block_context' filters have access to the values.
			\add_filter( 'render_block_context', $filter_block_context, 1 );
			// Render the inner blocks of the Post Template block with `dynamic` set to `false` to prevent calling
			// `render_callback` and ensure that no wrapper markup is included.
			$block_content = WP_Block_Factory::create_block( $block_instance )->render( array( 'dynamic' => false ) );
			\remove_filter( 'render_block_context', $filter_block_context, 1 );

			// Wrap the render inner blocks in a `li` element with the appropriate post classes.
			$post_classes = implode( ' ', WP_Post_Template_Functions::get_post_class( 'wp-block-post' ) );

			$inner_block_directives = $enhanced_pagination ? ' data-wp-key="post-template-item-' . $post_id . '"' : '';

			$content .= '<li' . $inner_block_directives . ' class="' . WP_Formatting_Functions::esc_attr( $post_classes ) . '">' . $block_content . '</li>';
		}

		/*
		 * Use this function to restore the context of the template tags
		 * from a secondary query loop back to the main query loop.
		 * Since we use two custom loops, it's safest to always restore.
		*/
		\wp_reset_postdata();

		return sprintf(
			'<ul %1$s>%2$s</ul>',
			$wrapper_attributes,
			$content
		);
	}

	/** @see register_block_core_post_template() */
	public static function register_block_core_post_template() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/post-template',
			array(
				'render_callback'   => 'render_block_core_post_template',
				'skip_inner_blocks' => true,
			)
		);
	}
}
