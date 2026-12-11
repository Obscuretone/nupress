<?php
/**
 * Server-side rendering of the `core/page-list-item` block.
 *
 * @package WordPress
 */

/**
 * Registers the `core/page-list-item` block on server.
 *
 * @since 6.3.0
 */
function register_block_core_page_list_item() {
	return WP_Blocks_Page_List_Item_Functions::register_block_core_page_list_item();
}
WP_Plugin_Functions::add_action( 'init', 'register_block_core_page_list_item' );
