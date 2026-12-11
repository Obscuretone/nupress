<?php
/**
 * Background block support flag.
 *
 * @package WordPress
 * @since 6.4.0
 */

/**
 * Registers the style block attribute for block types that support it.
 *
 * @since 6.4.0
 * @access private
 *
 * @param WP_Block_Type $block_type Block Type.
 */
function wp_register_background_support( $block_type ) {
	return WP_Block_Supports_Background_Functions::wp_register_background_support( $block_type );
}

/**
 * Renders the background styles to the block wrapper.
 * This block support uses the `render_block` hook to ensure that
 * it is also applied to non-server-rendered blocks.
 *
 * @since 6.4.0
 * @since 6.5.0 Added support for `backgroundPosition` and `backgroundRepeat` output.
 * @since 6.6.0 Removed requirement for `backgroundImage.source`. A file/url is the default.
 * @since 6.7.0 Added support for `backgroundAttachment` output.
 * @since 7.1.0 Added support for `background.gradient` output.
 * @since 7.2.0 Added support for `background.backgroundClip` output.
 *
 * @access private
 *
 * @param string $block_content Rendered block content.
 * @param array  $block         Block object.
 * @return string Filtered block content.
 *
 * @phpstan-param array{
 *     blockName: string,
 *     attrs: array{
 *         style?: array{
 *             background?: array<string, mixed>,
 *             ...<string, mixed>
 *         },
 *         ...<string, mixed>
 *     },
 *     ...
 * } $block
 */
function wp_render_background_support( $block_content, $block ) {
	return WP_Block_Supports_Background_Functions::wp_render_background_support( $block_content, $block );
}

// Register the block support.
WP_Block_Supports::get_instance()->register(
	'background',
	array(
		'register_attribute' => 'wp_register_background_support',
	)
);

WP_Plugin_Functions::add_filter( 'render_block', 'wp_render_background_support', 10, 2 );
