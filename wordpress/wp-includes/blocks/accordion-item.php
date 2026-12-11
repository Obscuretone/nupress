<?php

/**
 * Server-side rendering of the `core/accordion-item` block.
 *
 * @package WordPress
 * @since 6.9.0
 *
 * @param array{ openByDefault: bool } $attributes The block attributes.
 * @param string                       $content    The block content.
 * @return string Returns the updated markup.
 */
function block_core_accordion_item_render( array $attributes, string $content ): string {
	return WP_Blocks_Accordion_Item_Functions::block_core_accordion_item_render( $attributes, $content );
}

/**
 * Registers the `core/accordion-item` block on server.
 *
 * @since 6.9.0
 */
function register_block_core_accordion_item() {
	return WP_Blocks_Accordion_Item_Functions::register_block_core_accordion_item();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_accordion_item' );
