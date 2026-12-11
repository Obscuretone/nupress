<?php
/**
 * Server-side rendering of the `core/social-link` blocks.
 *
 * @package WordPress
 */

/**
 * Renders the `core/social-link` block on server.
 *
 * @since 5.4.0
 *
 * @param array    $attributes The block attributes.
 * @param string   $content    InnerBlocks content of the Block.
 * @param WP_Block $block      Block object.
 * @return string Rendered HTML of the referenced block.
 */
function render_block_core_social_link( $attributes, $content, $block ) {
	return WP_Blocks_Social_Link_Functions::render_block_core_social_link( $attributes, $content, $block );
}

/**
 * Registers the `core/social-link` blocks.
 *
 * @since 5.4.0
 */
function register_block_core_social_link() {
	return WP_Blocks_Social_Link_Functions::register_block_core_social_link();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_social_link' );

/**
 * Returns the SVG for social link.
 *
 * @since 5.4.0
 *
 * @param string $service The service icon.
 * @return string SVG Element for service icon.
 */
function block_core_social_link_get_icon( $service ) {
	return WP_Blocks_Social_Link_Functions::block_core_social_link_get_icon( $service );
}

/**
 * Returns the brand name for social link.
 *
 * @since 5.4.0
 *
 * @param string $service The service icon.
 * @return string Brand label.
 */
function block_core_social_link_get_name( $service ) {
	return WP_Blocks_Social_Link_Functions::block_core_social_link_get_name( $service );
}

/**
 * Returns the SVG for social link.
 *
 * @since 5.4.0
 *
 * @param string $service The service slug to extract data from.
 * @param string $field   The field ('name', 'icon', etc) to extract for a service.
 * @return array|string
 */
function block_core_social_link_services( $service = '', $field = '' ) {
	return WP_Blocks_Social_Link_Functions::block_core_social_link_services( $service, $field );
}

/**
 * Returns CSS styles for icon and icon background colors.
 *
 * @since 5.7.0
 *
 * @param array $context Block context passed to Social Link.
 * @return string Inline CSS styles for link's icon and background colors.
 */
function block_core_social_link_get_color_styles( $context ) {
	return WP_Blocks_Social_Link_Functions::block_core_social_link_get_color_styles( $context );
}

/**
 * Returns CSS classes for icon and icon background colors.
 *
 * @since 6.3.0
 *
 * @param array $context Block context passed to Social Sharing Link.
 * @return string CSS classes for link's icon and background colors.
 */
function block_core_social_link_get_color_classes( $context ) {
	return WP_Blocks_Social_Link_Functions::block_core_social_link_get_color_classes( $context );
}
