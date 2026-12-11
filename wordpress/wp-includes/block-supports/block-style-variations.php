<?php
/**
 * Block support to enable per-section styling of block types via
 * block style variations.
 *
 * @package WordPress
 * @since 6.6.0
 */

/**
 * Determines the block style variation names within a CSS class string.
 *
 * @since 6.6.0
 *
 * @param string|null $class_string CSS class string to look for a variation in.
 * @return string[]|null The block style variation names (empty if none found), or null if a string was not supplied.
 * @phpstan-return ( $class_string is string ? list<non-empty-string> : null )
 */
function wp_get_block_style_variation_name_from_class( $class_string ): ?array {
	return WP_Block_Supports_Block_Style_Variations_Functions::wp_get_block_style_variation_name_from_class( $class_string );
}

/**
 * Recursively resolves any `ref` values within a block style variation's data.
 *
 * @since 6.6.0
 * @access private
 *
 * @param array $variation_data Reference to the variation data being processed.
 * @param array $theme_json     Theme.json data to retrieve referenced values from.
 */
function wp_resolve_block_style_variation_ref_values( &$variation_data, $theme_json ) {
	return WP_Block_Supports_Block_Style_Variations_Functions::wp_resolve_block_style_variation_ref_values( $variation_data, $theme_json );
}
/**
 * Renders the block style variation's styles.
 *
 * In the case of nested blocks with variations applied, we want the parent
 * variation's styles to be rendered before their descendants. This solves the
 * issue of a block type being styled in both the parent and descendant: we want
 * the descendant style to take priority, and this is done by loading it after,
 * in the DOM order. This is why the variation stylesheet generation is in a
 * different filter.
 *
 * @since 6.6.0
 * @access private
 *
 * @param array $parsed_block The parsed block.
 * @return array The parsed block with block style variation classname added.
 */
function wp_render_block_style_variation_support_styles( $parsed_block ) {
	return WP_Block_Supports_Block_Style_Variations_Functions::wp_render_block_style_variation_support_styles( $parsed_block );
}

/**
 * Ensures the variation block support class name generated and added to
 * block attributes in the `render_block_data` filter gets applied to the
 * block's markup.
 *
 * @since 6.6.0
 * @access private
 *
 * @see wp_render_block_style_variation_support_styles
 *
 * @param string $block_content Rendered block content.
 * @param array  $block         Block object.
 * @return string Filtered block content.
 */
function wp_render_block_style_variation_class_name( $block_content, $block ) {
	return WP_Block_Supports_Block_Style_Variations_Functions::wp_render_block_style_variation_class_name( $block_content, $block );
}

/**
 * Enqueues styles for block style variations.
 *
 * @since 6.6.0
 * @access private
 */
function wp_enqueue_block_style_variation_styles() {
	return WP_Block_Supports_Block_Style_Variations_Functions::wp_enqueue_block_style_variation_styles();
}

// Register the block support.
WP_Block_Supports::get_instance()->register( 'block-style-variation', array() );

WP_Plugin_Functions::add_filter( 'render_block_data', 'wp_render_block_style_variation_support_styles', 10, 2 );
WP_Plugin_Functions::add_filter( 'render_block', 'wp_render_block_style_variation_class_name', 10, 2 );
WP_Plugin_Functions::add_action( 'wp_enqueue_scripts', 'wp_enqueue_block_style_variation_styles', 1 );

/**
 * Registers block style variations read in from theme.json partials.
 *
 * @since 6.6.0
 * @access private
 *
 * @param array $variations Shared block style variations.
 */
function wp_register_block_style_variations_from_theme_json_partials( $variations ) {
	return WP_Block_Supports_Block_Style_Variations_Functions::wp_register_block_style_variations_from_theme_json_partials( $variations );
}
