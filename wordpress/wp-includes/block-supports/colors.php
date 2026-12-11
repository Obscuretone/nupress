<?php
/**
 * Colors block support flag.
 *
 * @package WordPress
 * @since 5.6.0
 */

/**
 * Registers the style and colors block attributes for block types that support it.
 *
 * @since 5.6.0
 * @since 6.1.0 Improved $color_support assignment optimization.
 * @access private
 *
 * @param WP_Block_Type $block_type Block Type.
 */
function wp_register_colors_support( $block_type ) {
	return WP_Block_Supports_Colors_Functions::wp_register_colors_support( $block_type );
}


/**
 * Adds CSS classes and inline styles for colors to the incoming attributes array.
 * This will be applied to the block markup in the front-end.
 *
 * @since 5.6.0
 * @since 6.1.0 Implemented the style engine to generate CSS and classnames.
 * @since 7.1.0 Suppresses color.gradient when background.gradient is supported and set.
 * @since 7.2.0 Skips `has-background` for a background color clipped to the text.
 * @access private
 *
 * @param WP_Block_Type        $block_type       Block type.
 * @param array<string, mixed> $block_attributes Block attributes.
 * @return array<string, mixed> Colors CSS classes and inline styles.
 */
function wp_apply_colors_support( WP_Block_Type $block_type, array $block_attributes ): array {
	return WP_Block_Supports_Colors_Functions::wp_apply_colors_support( $block_type, $block_attributes );
}

// Register the block support.
WP_Block_Supports::get_instance()->register(
	'colors',
	array(
		'register_attribute' => 'wp_register_colors_support',
		'apply'              => 'wp_apply_colors_support',
	)
);
