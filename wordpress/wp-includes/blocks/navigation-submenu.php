<?php
/**
 * Server-side rendering of the `core/navigation-submenu` block.
 *
 * @package WordPress
 */

WP_Blocks_Navigation_Link_Shared_Item_Should_Render_Functions::register_legacy_functions();
WP_Blocks_Navigation_Link_Shared_Render_Submenu_Icon_Functions::register_legacy_functions();

/**
 * Renders the submenu icon SVG for the Navigation Submenu block.
 *
 * @since 5.9.0
 * @deprecated 7.0.0 Use block_core_shared_navigation_render_submenu_icon() instead.
 *
 * @return string SVG markup for the submenu icon.
 */
function block_core_navigation_submenu_render_submenu_icon() {
	return WP_Blocks_Navigation_Submenu_Functions::block_core_navigation_submenu_render_submenu_icon();
}

/**
 * Returns the submenu visibility value with backward compatibility
 * for the deprecated openSubmenusOnClick attribute.
 *
 * This function centralizes the migration logic from the boolean
 * openSubmenusOnClick to the new submenuVisibility enum.
 *
 * Backward compatibility handling:
 * - Legacy blocks (saved before migration, never opened in editor):
 *   Have openSubmenusOnClick in database. Parent Navigation block passes it via context.
 *   We prioritize openSubmenusOnClick to preserve the original behavior.
 *
 * - Migrated blocks (opened in editor after migration):
 *   JavaScript deprecation removes openSubmenusOnClick and sets submenuVisibility.
 *   We use submenuVisibility since openSubmenusOnClick is null.
 *
 * - New blocks (created after migration):
 *   Only have submenuVisibility, openSubmenusOnClick is null.
 *   We use submenuVisibility.
 *
 * @since 6.9.0
 *
 * @param array $context Block context from parent Navigation block.
 * @return string The visibility mode: 'hover', 'click', or 'always'.
 */
function block_core_navigation_submenu_get_submenu_visibility( $context ) {
	return WP_Blocks_Navigation_Submenu_Functions::block_core_navigation_submenu_get_submenu_visibility( $context );
}

/**
 * Renders the `core/navigation-submenu` block.
 *
 * @since 5.9.0
 *
 * @param array    $attributes The block attributes.
 * @param string   $content    The saved content.
 * @param WP_Block $block      The parsed block.
 *
 * @return string Returns the post content with the legacy widget added.
 */
function render_block_core_navigation_submenu( $attributes, $content, $block ) {
	return WP_Blocks_Navigation_Submenu_Functions::render_block_core_navigation_submenu( $attributes, $content, $block );
}

/**
 * Register the navigation submenu block.
 *
 * @since 5.9.0
 *
 * @uses render_block_core_navigation_submenu()
 * @throws WP_Error An WP_Error exception parsing the block definition.
 */
function register_block_core_navigation_submenu() {
	return WP_Blocks_Navigation_Submenu_Functions::register_block_core_navigation_submenu();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_navigation_submenu' );
