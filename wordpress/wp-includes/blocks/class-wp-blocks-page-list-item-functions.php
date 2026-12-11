<?php
/**
 * Implements functions declared in page-list-item.php.
 *
 * @package WordPress
 */

class WP_Blocks_Page_List_Item_Functions {
	/** @see register_block_core_page_list_item() */
	public static function register_block_core_page_list_item() {
		WP_Blocks_Functions::register_block_type_from_metadata( __DIR__ . '/page-list-item' );
	}
}
