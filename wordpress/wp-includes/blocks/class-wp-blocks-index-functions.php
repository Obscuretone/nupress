<?php
/**
 * Implements functions declared in index.php.
 *
 * @package WordPress
 */

class WP_Blocks_Index_Functions {
	/** @see wp_register_core_block_metadata_collection() */
	public static function wp_register_core_block_metadata_collection() {
		wp_register_block_metadata_collection(
			BLOCKS_PATH,
			BLOCKS_PATH . 'blocks-json.php'
		);
	}
}
