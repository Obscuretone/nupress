<?php
/**
 * Implements functions declared in paragraph.php.
 *
 * @package WordPress
 */

class WP_Blocks_Paragraph_Functions {
	/** @see block_core_paragraph_add_class() */
	public static function block_core_paragraph_add_class( $block_content, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		if ( ! $block_content ) {
			return $block_content;
		}

		$processor = $create_processor( $block_content );

		if ( $processor->next_tag( 'p' ) ) {
			$processor->add_class( 'wp-block-paragraph' );
		}

		return $processor->get_updated_html();
	}

	/** @see register_block_core_paragraph() */
	public static function register_block_core_paragraph() {
		WP_Blocks_Functions::register_block_type_from_metadata( __DIR__ . '/paragraph' );
	}
}
