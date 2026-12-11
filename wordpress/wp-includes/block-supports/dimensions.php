<?php
/**
 * Dimensions block support flag.
 *
 * This does not include the `spacing` block support even though that visually
 * appears under the "Dimensions" panel in the editor. It remains in its
 * original `spacing.php` file for compatibility with core.
 *
 * @package WordPress
 * @since 5.9.0
 */

/**
 * Registers the style block attribute for block types that support it.
 *
 * @since 5.9.0
 * @access private
 *
 * @param WP_Block_Type $block_type Block Type.
 */
function wp_register_dimensions_support( $block_type ) {
	return WP_Block_Supports_Dimensions_Functions::wp_register_dimensions_support( $block_type );
}

/**
 * Adds CSS classes for block dimensions to the incoming attributes array.
 * This will be applied to the block markup in the front-end.
 *
 * @since 5.9.0
 * @since 6.2.0 Added `minHeight` support.
 * @access private
 *
 * @param WP_Block_Type $block_type       Block Type.
 * @param array         $block_attributes Block attributes.
 * @return array Block dimensions CSS classes and inline styles.
 */
function wp_apply_dimensions_support( $block_type, $block_attributes ) {
	return WP_Block_Supports_Dimensions_Functions::wp_apply_dimensions_support( $block_type, $block_attributes );
}

/**
 * Checks whether an aspectRatio block-support value is explicitly set.
 *
 * @since 7.1.0
 * @access private
 *
 * @param mixed $aspect_ratio Aspect-ratio value.
 * @return bool Whether the value is an explicit aspect ratio.
 */
function wp_is_explicit_aspect_ratio_value( $aspect_ratio ) {
	return WP_Block_Supports_Dimensions_Functions::wp_is_explicit_aspect_ratio_value( $aspect_ratio );
}

/**
 * Renders server-side dimensions styles to the block wrapper.
 * This block support uses the `render_block` hook to ensure that
 * it is also applied to non-server-rendered blocks.
 *
 * @since 6.5.0
 * @access private
 *
 * @param string $block_content Rendered block content.
 * @param array  $block         Block object.
 * @return string Filtered block content.
 */
function wp_render_dimensions_support( $block_content, $block ) {
	return WP_Block_Supports_Dimensions_Functions::wp_render_dimensions_support( $block_content, $block );
}

WP_Plugin_Functions::add_filter( 'render_block', 'wp_render_dimensions_support', 10, 2 );

// Register the block support.
WP_Block_Supports::get_instance()->register(
	'dimensions',
	array(
		'register_attribute' => 'wp_register_dimensions_support',
		'apply'              => 'wp_apply_dimensions_support',
	)
);
