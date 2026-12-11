<?php
/**
 * Implements functions declared in align.php.
 *
 * @package WordPress
 */

class WP_Block_Supports_Align_Functions {
	/** @see wp_register_alignment_support() */
	public static function wp_register_alignment_support( $block_type ) {
		$has_align_support = WP_Blocks_Functions::block_has_support( $block_type, 'align', false );
		if ( $has_align_support ) {
			if ( ! $block_type->attributes ) {
				$block_type->attributes = array();
			}

			if ( ! array_key_exists( 'align', $block_type->attributes ) ) {
				$block_type->attributes['align'] = array(
					'type' => 'string',
					'enum' => array( 'left', 'center', 'right', 'wide', 'full', '' ),
				);
			}
		}
	}

	/** @see wp_apply_alignment_support() */
	public static function wp_apply_alignment_support( $block_type, $block_attributes ) {
		$attributes        = array();
		$has_align_support = WP_Blocks_Functions::block_has_support( $block_type, 'align', false );
		if ( $has_align_support ) {
			$has_block_alignment = array_key_exists( 'align', $block_attributes );

			if ( $has_block_alignment ) {
				$attributes['class'] = sprintf( 'align%s', $block_attributes['align'] );
			}
		}

		return $attributes;
	}
}
