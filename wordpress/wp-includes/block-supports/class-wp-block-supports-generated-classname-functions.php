<?php
/**
 * Implements functions declared in generated-classname.php.
 *
 * @package WordPress
 */

class WP_Block_Supports_Generated_Classname_Functions {
	/** @see wp_get_block_default_classname() */
	public static function wp_get_block_default_classname( $block_name ) {
		// Generated HTML classes for blocks follow the `wp-block-{name}` nomenclature.
		// Blocks provided by WordPress drop the prefixes 'core/' or 'core-' (historically used in 'core-embed/').
		$classname = 'wp-block-' . preg_replace(
			'/^core-/',
			'',
			str_replace( '/', '-', $block_name )
		);

		/**
		 * Filters the default block className for server rendered blocks.
		 *
		 * @since 5.6.0
		 *
		 * @param string $class_name The current applied classname.
		 * @param string $block_name The block name.
		 */
		$classname = apply_filters( 'block_default_classname', $classname, $block_name );

		return $classname;
	}

	/** @see wp_apply_generated_classname_support() */
	public static function wp_apply_generated_classname_support( $block_type ) {
		$attributes                      = array();
		$has_generated_classname_support = WP_Blocks_Functions::block_has_support( $block_type, 'className', true );
		if ( $has_generated_classname_support ) {
			$block_classname = WP_Block_Supports_Generated_Classname_Functions::wp_get_block_default_classname( $block_type->name );

			if ( $block_classname ) {
				$attributes['class'] = $block_classname;
			}
		}

		return $attributes;
	}
}
