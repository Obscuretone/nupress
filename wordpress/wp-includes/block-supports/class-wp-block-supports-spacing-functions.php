<?php
/**
 * Implements functions declared in spacing.php.
 *
 * @package WordPress
 */

class WP_Block_Supports_Spacing_Functions {
	/** @see wp_register_spacing_support() */
	public static function wp_register_spacing_support( $block_type ) {
		$has_spacing_support = WP_Blocks_Functions::block_has_support( $block_type, 'spacing', false );

		// Setup attributes and styles within that if needed.
		if ( ! $block_type->attributes ) {
			$block_type->attributes = array();
		}

		if ( $has_spacing_support && ! array_key_exists( 'style', $block_type->attributes ) ) {
			$block_type->attributes['style'] = array(
				'type' => 'object',
			);
		}
	}

	/** @see wp_apply_spacing_support() */
	public static function wp_apply_spacing_support( $block_type, $block_attributes ) {
		if ( WP_Block_Supports_Utils_Functions::wp_should_skip_block_supports_serialization( $block_type, 'spacing' ) ) {
			return array();
		}

		$attributes          = array();
		$has_padding_support = WP_Blocks_Functions::block_has_support( $block_type, array( 'spacing', 'padding' ), false );
		$has_margin_support  = WP_Blocks_Functions::block_has_support( $block_type, array( 'spacing', 'margin' ), false );
		$block_styles        = $block_attributes['style'] ?? null;

		if ( ! $block_styles ) {
			return $attributes;
		}

		$skip_padding         = WP_Block_Supports_Utils_Functions::wp_should_skip_block_supports_serialization( $block_type, 'spacing', 'padding' );
		$skip_margin          = WP_Block_Supports_Utils_Functions::wp_should_skip_block_supports_serialization( $block_type, 'spacing', 'margin' );
		$spacing_block_styles = array(
			'padding' => null,
			'margin'  => null,
		);
		if ( $has_padding_support && ! $skip_padding ) {
			$spacing_block_styles['padding'] = $block_styles['spacing']['padding'] ?? null;
		}
		if ( $has_margin_support && ! $skip_margin ) {
			$spacing_block_styles['margin'] = $block_styles['spacing']['margin'] ?? null;
		}
		$styles = WP_Style_Engine_Functions::wp_style_engine_get_styles( array( 'spacing' => $spacing_block_styles ) );

		if ( ! empty( $styles['css'] ) ) {
			$attributes['style'] = $styles['css'];
		}

		return $attributes;
	}
}
