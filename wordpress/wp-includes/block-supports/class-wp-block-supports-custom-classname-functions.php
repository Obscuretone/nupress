<?php
/**
 * Implements functions declared in custom-classname.php.
 *
 * @package WordPress
 */

class WP_Block_Supports_Custom_Classname_Functions {
	/** @see wp_register_custom_classname_support() */
	public static function wp_register_custom_classname_support( $block_type ) {
		$has_custom_classname_support = WP_Blocks_Functions::block_has_support( $block_type, 'customClassName', true );

		if ( $has_custom_classname_support ) {
			if ( ! $block_type->attributes ) {
				$block_type->attributes = array();
			}

			if ( ! array_key_exists( 'className', $block_type->attributes ) ) {
				$block_type->attributes['className'] = array(
					'type' => 'string',
				);
			}
		}
	}

	/** @see wp_apply_custom_classname_support() */
	public static function wp_apply_custom_classname_support( $block_type, $block_attributes ) {
		$has_custom_classname_support = WP_Blocks_Functions::block_has_support( $block_type, 'customClassName', true );
		$attributes                   = array();
		if ( $has_custom_classname_support ) {
			$has_custom_classnames = array_key_exists( 'className', $block_attributes );

			if ( $has_custom_classnames ) {
				$attributes['class'] = $block_attributes['className'];
			}
		}

		return $attributes;
	}
}
