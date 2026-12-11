<?php
/**
 * Block level presets support.
 *
 * @package WordPress
 * @since 6.2.0
 */

/**
 * Get the class name used on block level presets.
 *
 * @internal
 *
 * @since 6.2.0
 * @access private
 *
 * @param array $block Block object.
 * @return string      The unique class name.
 */
function _wp_get_presets_class_name( $block ) {
	return WP_Block_Supports_Settings_Functions::_wp_get_presets_class_name( $block );
}

/**
 * Update the block content with block level presets class name.
 *
 * @internal
 *
 * @since 6.2.0
 * @access private
 *
 * @param string $block_content Rendered block content.
 * @param array  $block         Block object.
 * @return string Filtered block content.
 */
function _wp_add_block_level_presets_class( $block_content, $block ) {
	return WP_Block_Supports_Settings_Functions::_wp_add_block_level_presets_class( $block_content, $block );
}

/**
 * Render the block level presets stylesheet.
 *
 * @internal
 *
 * @since 6.2.0
 * @since 6.3.0 Updated preset styles to use Selectors API.
 * @access private
 *
 * @param string|null $pre_render The pre-rendered content. Default null.
 * @param array       $block      The block being rendered.
 * @return null
 */
function _wp_add_block_level_preset_styles( $pre_render, $block ) {
	return WP_Block_Supports_Settings_Functions::_wp_add_block_level_preset_styles( $pre_render, $block );
}

WP_Plugin_Functions::add_filter( 'render_block', '_wp_add_block_level_presets_class', 10, 2 );
WP_Plugin_Functions::add_filter( 'pre_render_block', '_wp_add_block_level_preset_styles', 10, 2 );
