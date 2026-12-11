<?php
/**
 * Tab Panel Block
 *
 * @package WordPress
 */

/**
 * Render callback for core/tab-panel.
 *
 * @since 7.1.0
 *
 * @param array     $attributes Block attributes.
 * @param string    $content    Block content.
 * @param \WP_Block $block      Block instance.
 *
 * @return string Updated HTML.
 */
function block_core_tab_panel_render( array $attributes, string $content, \WP_Block $block ): string {
	return WP_Blocks_Tab_Panel_Functions::block_core_tab_panel_render( $attributes, $content, $block );
}

/**
 * Registers the `core/tab-panel` block on the server.
 *
 * @hook init
 *
 * @since 7.1.0
 */
function register_block_core_tab_panel() {
	return WP_Blocks_Tab_Panel_Functions::register_block_core_tab_panel();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_tab_panel' );
