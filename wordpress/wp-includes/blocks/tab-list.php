<?php
/**
 * Tab List Block
 *
 * @package WordPress
 */

/**
 * Render callback for core/tab-list.
 *
 * Injects IAPI directives into the saved button HTML. The buttons already
 * carry background/color/border/padding styles from save.jsx; this callback
 * adds tab-specific attributes (id, aria-controls, context) and interactivity
 * directives using data from the tabs-list context.
 *
 * @since 7.1.0
 *
 * @param array     $attributes Block attributes.
 * @param string    $content    Block content (rendered buttons from save.jsx).
 * @param \WP_Block $block      WP_Block instance.
 *
 * @return string Updated HTML.
 */
function block_core_tab_list_render_callback( array $attributes, string $content, \WP_Block $block ): string {
	return WP_Blocks_Tab_List_Functions::block_core_tab_list_render_callback( $attributes, $content, $block );
}

/**
 * Registers the `core/tab-list` block on the server.
 *
 * @since 7.1.0
 */
function register_block_core_tab_list() {
	return WP_Blocks_Tab_List_Functions::register_block_core_tab_list();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_tab_list' );
