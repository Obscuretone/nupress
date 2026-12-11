<?php
/**
 * Pattern Overrides source for the Block Bindings.
 *
 * @since 6.5.0
 * @package WordPress
 * @subpackage Block Bindings
 */

/**
 * Gets value for the Pattern Overrides source.
 *
 * @since 6.5.0
 * @access private
 *
 * @param array    $source_args    Array containing source arguments used to look up the override value.
 *                                 Example: array( "key" => "foo" ).
 * @param WP_Block $block_instance The block instance.
 * @param string   $attribute_name The name of the target attribute.
 * @return mixed The value computed for the source.
 */
function _block_bindings_pattern_overrides_get_value( array $source_args, $block_instance, string $attribute_name ) {
	return WP_Block_Bindings_Pattern_Overrides_Functions::_block_bindings_pattern_overrides_get_value( $source_args, $block_instance, $attribute_name );
}

/**
 * Registers Pattern Overrides source in the Block Bindings registry.
 *
 * @since 6.5.0
 * @access private
 */
function _register_block_bindings_pattern_overrides_source() {
	return WP_Block_Bindings_Pattern_Overrides_Functions::_register_block_bindings_pattern_overrides_source();
}

WP_Plugin_Functions::add_action( 'init', '_register_block_bindings_pattern_overrides_source' );
