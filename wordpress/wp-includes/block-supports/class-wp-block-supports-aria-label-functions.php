<?php
/**
 * Implements functions declared in aria-label.php.
 *
 * @package WordPress
 */

class WP_Block_Supports_Aria_Label_Functions {
	/** @see wp_register_aria_label_support() */
	public static function wp_register_aria_label_support( $block_type ) {
		$has_aria_label_support = WP_Blocks_Functions::block_has_support( $block_type, array( 'ariaLabel' ), false );

		if ( ! $has_aria_label_support ) {
			return;
		}

		if ( ! $block_type->attributes ) {
			$block_type->attributes = array();
		}

		if ( ! array_key_exists( 'ariaLabel', $block_type->attributes ) ) {
			$block_type->attributes['ariaLabel'] = array(
				'type' => 'string',
			);
		}
	}

	/** @see wp_apply_aria_label_support() */
	public static function wp_apply_aria_label_support( $block_type, $block_attributes ) {
		if ( ! $block_attributes ) {
			return array();
		}

		$has_aria_label_support = WP_Blocks_Functions::block_has_support( $block_type, array( 'ariaLabel' ), false );
		if (
			! $has_aria_label_support ||
			WP_Block_Supports_Utils_Functions::wp_should_skip_block_supports_serialization( $block_type, 'ariaLabel' )
		) {
			return array();
		}

		$has_aria_label = array_key_exists( 'ariaLabel', $block_attributes );
		if ( ! $has_aria_label ) {
			return array();
		}
		return array( 'aria-label' => $block_attributes['ariaLabel'] );
	}
}
