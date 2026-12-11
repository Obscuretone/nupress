<?php
/**
 * Server-side registering and rendering of the `core/navigation-link` block.
 *
 * @package WordPress
 */

WP_Blocks_Navigation_Link_Shared_Item_Should_Render_Functions::register_legacy_functions();
WP_Blocks_Navigation_Link_Shared_Render_Submenu_Icon_Functions::register_legacy_functions();

/**
 * Build an array with CSS classes and inline styles defining the colors
 * which will be applied to the navigation markup in the front-end.
 *
 * @since 5.9.0
 *
 * @param array $context     Navigation block context.
 * @param array $attributes  Block attributes.
 * @param bool  $is_sub_menu Whether the link is part of a sub-menu. Default false.
 * @return array Colors CSS classes and inline styles.
 */
function block_core_navigation_link_build_css_colors( $context, $attributes, $is_sub_menu = false ) {
	return WP_Blocks_Navigation_Link_Functions::block_core_navigation_link_build_css_colors( $context, $attributes, $is_sub_menu );
}

/**
 * Build an array with CSS classes and inline styles defining the font sizes
 * which will be applied to the navigation markup in the front-end.
 *
 * This function is no longer used internally and is kept only for backward
 * compatibility with third-party code that may call it directly.
 *
 * @since 5.9.0
 * @deprecated 7.0.0
 *
 * @param array $context Navigation block context.
 * @return array Font size CSS classes and inline styles.
 */
function block_core_navigation_link_build_css_font_sizes( $context ) {
	return WP_Blocks_Navigation_Link_Functions::block_core_navigation_link_build_css_font_sizes( $context );
}

/**
 * Returns the top-level submenu SVG chevron icon.
 *
 * @since 5.9.0
 * @deprecated 7.0.0 Use block_core_shared_navigation_render_submenu_icon() instead.
 *
 * @return string
 */
function block_core_navigation_link_render_submenu_icon() {
	return WP_Blocks_Navigation_Link_Functions::block_core_navigation_link_render_submenu_icon();
}

/**
 * Decodes a url if it's encoded, returning the same url if not.
 *
 * @since 6.2.0
 *
 * @param string $url The url to decode.
 *
 * @return string $url Returns the decoded url.
 */
function block_core_navigation_link_maybe_urldecode( $url ) {
	return WP_Blocks_Navigation_Link_Functions::block_core_navigation_link_maybe_urldecode( $url );
}


/**
 * Renders the `core/navigation-link` block.
 *
 * @since 5.9.0
 *
 * @param array    $attributes The block attributes.
 * @param string   $content    The saved content.
 * @param WP_Block $block      The parsed block.
 *
 * @return string Returns the post content with the legacy widget added.
 */
function render_block_core_navigation_link( $attributes, $content, $block ) {
	return WP_Blocks_Navigation_Link_Functions::render_block_core_navigation_link( $attributes, $content, $block );
}

/**
 * Returns a navigation link variation
 *
 * @since 5.9.0
 *
 * @param WP_Taxonomy|WP_Post_Type $entity post type or taxonomy entity.
 * @param string                   $kind   string of value 'taxonomy' or 'post-type'.
 *
 * @return array
 */
function build_variation_for_navigation_link( $entity, $kind ) {
	return WP_Blocks_Navigation_Link_Functions::build_variation_for_navigation_link( $entity, $kind );
}

/**
 * Filters the registered variations for a block type.
 * Returns the dynamically built variations for all post-types and taxonomies.
 *
 * @since 6.5.0
 *
 * @param array         $variations Array of registered variations for a block type.
 * @param WP_Block_Type $block_type The full block type object.
 * @return array Numerically indexed array of block variations.
 */
function block_core_navigation_link_filter_variations( $variations, $block_type ) {
	return WP_Blocks_Navigation_Link_Functions::block_core_navigation_link_filter_variations( $variations, $block_type );
}

/**
 * Returns an array of variations for the navigation link block.
 *
 * @since 6.5.0
 *
 * @return array
 */
function block_core_navigation_link_build_variations() {
	return WP_Blocks_Navigation_Link_Functions::block_core_navigation_link_build_variations();
}

/**
 * Registers the navigation link block.
 *
 * @since 5.9.0
 *
 * @uses render_block_core_navigation_link()
 * @throws WP_Error An WP_Error exception parsing the block definition.
 */
function register_block_core_navigation_link() {
	return WP_Blocks_Navigation_Link_Functions::register_block_core_navigation_link();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_navigation_link' );
/**
 * Creates all variations for post types / taxonomies dynamically (= each time when variations are requested).
 * Do not use variation_callback, to also account for unregistering post types/taxonomies later on.
 */
WP_Plugin_Functions::add_filter( 'get_block_type_variations', 'block_core_navigation_link_filter_variations', 10, 2 );
