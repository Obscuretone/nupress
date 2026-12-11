<?php
/**
 * Server-side rendering of the `core/widget-group` block.
 *
 * @package WordPress
 */

/**
 * Renders the 'core/widget-group' block.
 *
 * @since 5.9.0
 *
 * @global array      $wp_registered_sidebars
 * @global int|string $_sidebar_being_rendered
 *
 * @param array    $attributes The block attributes.
 * @param string   $content    The block content.
 * @param WP_Block $block      The block.
 *
 * @return string Rendered block.
 */
function render_block_core_widget_group( $attributes, $content, $block ) {
	global $wp_registered_sidebars, $_sidebar_being_rendered;

	return WP_Blocks_Widget_Group_Functions::render_block_core_widget_group( $wp_registered_sidebars, $_sidebar_being_rendered, $attributes, $content, $block );
}

/**
 * Registers the 'core/widget-group' block.
 *
 * @since 5.9.0
 */
function register_block_core_widget_group() {
	return WP_Blocks_Widget_Group_Functions::register_block_core_widget_group();
}

WP_Plugin_Functions::add_action( 'init', 'register_block_core_widget_group' );

/**
 * Make a note of the sidebar being rendered before WordPress starts rendering
 * it. This lets us get to the current sidebar in
 * render_block_core_widget_group().
 *
 * @since 5.9.0
 *
 * @global int|string $_sidebar_being_rendered
 *
 * @param int|string $index Index, name, or ID of the dynamic sidebar.
 */
function note_sidebar_being_rendered( $index ) {
	global $_sidebar_being_rendered;

	return WP_Blocks_Widget_Group_Functions::note_sidebar_being_rendered( $_sidebar_being_rendered, $index );
}
WP_Plugin_Functions::add_action( 'dynamic_sidebar_before', 'note_sidebar_being_rendered' );

/**
 * Clear whatever we set in note_sidebar_being_rendered() after WordPress
 * finishes rendering a sidebar.
 *
 * @since 5.9.0
 *
 * @global int|string $_sidebar_being_rendered
 */
function discard_sidebar_being_rendered() {
	global $_sidebar_being_rendered;

	return WP_Blocks_Widget_Group_Functions::discard_sidebar_being_rendered( $_sidebar_being_rendered );
}
WP_Plugin_Functions::add_action( 'dynamic_sidebar_after', 'discard_sidebar_being_rendered' );
