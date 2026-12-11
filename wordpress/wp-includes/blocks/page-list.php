<?php
/**
 * Server-side rendering of the `core/pages` block.
 *
 * @package WordPress
 */

/**
 * Returns the submenu visibility value with backward compatibility
 * for the deprecated openSubmenusOnClick attribute.
 *
 * @since 7.0.0
 *
 * @param array $context Block context from parent Navigation block.
 * @return string The visibility mode: 'hover', 'click', or 'always'.
 */
function block_core_page_list_get_submenu_visibility( $context ) {
	return WP_Blocks_Page_List_Functions::block_core_page_list_get_submenu_visibility( $context );
}

/**
 * Build an array with CSS classes and inline styles defining the colors
 * which will be applied to the pages markup in the front-end when it is a descendant of navigation.
 *
 * @since 5.8.0
 *
 * @param array $attributes Block attributes.
 * @param array $context    Navigation block context.
 * @return array Colors CSS classes and inline styles.
 */
function block_core_page_list_build_css_colors( $attributes, $context ) {
	return WP_Blocks_Page_List_Functions::block_core_page_list_build_css_colors( $attributes, $context );
}
/**
 * Outputs Page list markup from an array of pages with nested children.
 *
 * @since 5.8.0
 *
 * @param string  $submenu_visibility       The submenu visibility mode: 'hover', 'click', or 'always'.
 * @param boolean $show_submenu_icons       Whether to show submenu indicator icons.
 * @param boolean $is_navigation_child      If block is a child of Navigation block.
 * @param array   $nested_pages             The array of nested pages.
 * @param boolean $is_nested                Whether the submenu is nested or not.
 * @param array   $active_page_ancestor_ids An array of ancestor ids for active page.
 * @param array   $colors                   Color information for overlay styles.
 * @param integer $depth                    The nesting depth.
 *
 * @return string List markup.
 */
function block_core_page_list_render_nested_page_list( $submenu_visibility, $show_submenu_icons, $is_navigation_child, $nested_pages, $is_nested, $active_page_ancestor_ids = array(), $colors = array(), $depth = 0 ) {
	return WP_Blocks_Page_List_Functions::block_core_page_list_render_nested_page_list( $submenu_visibility, $show_submenu_icons, $is_navigation_child, $nested_pages, $is_nested, $active_page_ancestor_ids, $colors, $depth );
}

/**
 * Outputs nested array of pages
 *
 * @since 5.8.0
 *
 * @param array $current_level The level being iterated through.
 * @param array $children      The children grouped by parent post ID.
 *
 * @return array The nested array of pages.
 */
function block_core_page_list_nest_pages( $current_level, $children ) {
	return WP_Blocks_Page_List_Functions::block_core_page_list_nest_pages( $current_level, $children );
}

/**
 * Renders the `core/page-list` block on server.
 *
 * @since 5.8.0
 *
 * @param array    $attributes The block attributes.
 * @param string   $content    The saved content.
 * @param WP_Block $block      The parsed block.
 *
 * @return string Returns the page list markup.
 */
function render_block_core_page_list( $attributes, $content, $block ) {
	return WP_Blocks_Page_List_Functions::render_block_core_page_list( $attributes, $content, $block );
}

/**
 * Registers the `core/pages` block on server.
 *
 * @since 5.8.0
 */
function register_block_core_page_list() {
	return WP_Blocks_Page_List_Functions::register_block_core_page_list();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_page_list' );
