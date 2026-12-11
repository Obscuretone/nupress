<?php
/**
 * Elements styles block support.
 *
 * @package WordPress
 * @since 5.8.0
 */

/**
 * Gets the elements class names.
 *
 * @since 6.0.0
 * @access private
 *
 * @return string The unique class name.
 *
 * @phpstan-return lowercase-string&non-falsy-string
 */
function wp_get_elements_class_name(): string {
	return WP_Block_Supports_Elements_Functions::wp_get_elements_class_name();
}

/**
 * Determines whether an elements class name should be added to the block.
 *
 * @since 6.6.0
 * @access private
 *
 * @param array $block   Block object.
 * @param array $options Per element type options e.g. whether to skip serialization.
 * @return bool Whether the block needs an elements class name.
 */
function wp_should_add_elements_class_name( $block, $options ) {
	return WP_Block_Supports_Elements_Functions::wp_should_add_elements_class_name( $block, $options );
}

/**
 * Render the elements stylesheet and adds elements class name to block as required.
 *
 * In the case of nested blocks we want the parent element styles to be rendered before their descendants.
 * This solves the issue of an element (e.g.: link color) being styled in both the parent and a descendant:
 * we want the descendant style to take priority, and this is done by loading it after, in DOM order.
 *
 * @since 6.0.0
 * @since 6.1.0 Implemented the style engine to generate CSS and classnames.
 * @since 6.6.0 Element block support class and styles are generated via the `render_block_data` filter instead of `pre_render_block`.
 * @access private
 *
 * @param array $parsed_block The parsed block.
 * @return array The same parsed block with elements classname added if appropriate.
 *
 * @phpstan-param array{
 *     blockName: string,
 *     attrs: array{
 *         className?: string,
 *         style?: array{
 *             elements?: array<string, array{
 *                 ":hover"?: array<string, string>,
 *                 ...
 *             }>,
 *         },
 *         ...
 *     },
 *     ...
 * } $parsed_block
 * @phpstan-return array{
 *     blockName: string,
 *     attrs: array{
 *         className?: string,
 *         ...
 *     },
 *     ...
 * }
 */
function wp_render_elements_support_styles( $parsed_block ) {
	return WP_Block_Supports_Elements_Functions::wp_render_elements_support_styles( $parsed_block );
}

/**
 * Ensure the elements block support class name generated, and added to
 * block attributes, in the `render_block_data` filter gets applied to the
 * block's markup.
 *
 * @see wp_render_elements_support_styles
 * @since 6.6.0
 *
 * @param string $block_content Rendered block content.
 * @param array  $block         Block object.
 * @return string Filtered block content.
 *
 * @phpstan-param array{
 *     attrs: array{
 *         className?: string,
 *         ...
 *     },
 *     ...
 * } $block
 */
function wp_render_elements_class_name( $block_content, $block ) {
	return WP_Block_Supports_Elements_Functions::wp_render_elements_class_name( $block_content, $block );
}

WP_Plugin_Functions::add_filter( 'render_block', 'wp_render_elements_class_name', 10, 2 );
WP_Plugin_Functions::add_filter( 'render_block_data', 'wp_render_elements_support_styles', 10, 1 );
