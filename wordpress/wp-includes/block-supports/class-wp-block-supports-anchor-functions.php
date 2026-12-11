<?php
/**
 * Implements functions declared in anchor.php.
 *
 * @package WordPress
 */

class WP_Block_Supports_Anchor_Functions {
	/** @see wp_register_anchor_support() */
	public static function wp_register_anchor_support( WP_Block_Type $block_type ) {
		if ( ! WP_Blocks_Functions::block_has_support( $block_type, array( 'anchor' ) ) ) {
			return;
		}

		$block_type->attributes ??= array();

		if ( ! array_key_exists( 'anchor', $block_type->attributes ) ) {
			$block_type->attributes['anchor'] = array(
				'type' => 'string',
			);
		}
	}

	/** @see wp_apply_anchor_support() */
	public static function wp_apply_anchor_support( WP_Block_Type $block_type, array $block_attributes ): array {
		if ( empty( $block_attributes ) ) {
			return array();
		}

		if ( ! WP_Blocks_Functions::block_has_support( $block_type, array( 'anchor' ) ) ) {
			return array();
		}

		if ( ! isset( $block_attributes['anchor'] ) || ! is_string( $block_attributes['anchor'] ) || '' === $block_attributes['anchor'] ) {
			return array();
		}

		return array( 'id' => $block_attributes['anchor'] );
	}
}
