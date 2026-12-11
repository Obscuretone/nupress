<?php
/**
 * Position block support flag.
 *
 * @package WordPress
 * @since 6.2.0
 */

/**
 * Registers the style block attribute for block types that support it.
 *
 * @since 6.2.0
 * @access private
 *
 * @param WP_Block_Type $block_type Block Type.
 */
function wp_register_position_support( $block_type ) {
	return WP_Block_Supports_Position_Functions::wp_register_position_support( $block_type );
}

/**
 * Returns the CSS rules for a position style configuration.
 *
 * @since 7.2.0
 *
 * @param string $selector               CSS selector to scope the rules to.
 * @param mixed  $position               Position style configuration.
 * @param array  $allowed_position_types Position types the theme supports.
 * @return array CSS rules, or an empty array when the configuration is not allowed.
 */
function wp_get_position_support_styles( $selector, $position, $allowed_position_types ) {
	return WP_Block_Supports_Position_Functions::wp_get_position_support_styles( $selector, $position, $allowed_position_types );
}

/**
 * Renders position styles to the block wrapper.
 *
 * @since 6.2.0
 * @since 7.2.0 Added support for viewport states.
 * @access private
 *
 * @param string $block_content Rendered block content.
 * @param array  $block         Block object.
 * @return string Filtered block content.
 */
function wp_render_position_support( $block_content, $block ) {
	return WP_Block_Supports_Position_Functions::wp_render_position_support( $block_content, $block );
}

// Register the block support.
WP_Block_Supports::get_instance()->register(
	'position',
	array(
		'register_attribute' => 'wp_register_position_support',
	)
);
WP_Plugin_Functions::add_filter( 'render_block', 'wp_render_position_support', 10, 2 );
