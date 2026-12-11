<?php
/**
 * Implements functions declared in details.php.
 *
 * @package WordPress
 */

class WP_Blocks_Details_Functions {
	/** @see block_core_details_set_img_fetchpriority_low() */
	public static function block_core_details_set_img_fetchpriority_low( $block_content, array $block ): string {
		if ( ! is_string( $block_content ) ) {
			return '';
		}

		// If the Details block is open by default, short-circuit to let core add fetchpriority=high if appropriate.
		if ( $block['attrs']['showContent'] ?? false ) {
			return $block_content;
		}

		$tags = new WP_HTML_Tag_Processor( $block_content );
		while ( $tags->next_tag( 'IMG' ) ) {
			$tags->set_attribute( 'fetchpriority', 'low' );
		}
		return $tags->get_updated_html();
	}

	/** @see register_block_core_details() */
	public static function register_block_core_details() {
		WP_Blocks_Functions::register_block_type_from_metadata( __DIR__ . '/details' );
	}
}
