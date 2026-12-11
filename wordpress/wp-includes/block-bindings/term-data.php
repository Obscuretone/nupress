<?php
/**
 * Term Data source for Block Bindings.
 *
 * @since 6.9.0
 * @package WordPress
 * @subpackage Block Bindings
 */

/**
 * Gets value for Term Data source.
 *
 * @since 6.9.0
 * @access private
 *
 * @param array    $source_args    Array containing source arguments used to look up the override value.
 *                                 Example: array( "field" => "name" ).
 * @param WP_Block $block_instance The block instance.
 * @return mixed The value computed for the source.
 */
function _block_bindings_term_data_get_value( array $source_args, $block_instance ) {
	return WP_Block_Bindings_Term_Data_Functions::_block_bindings_term_data_get_value( $source_args, $block_instance );
}

/**
 * Registers Term Data source in the block bindings registry.
 *
 * @since 6.9.0
 * @access private
 */
function _register_block_bindings_term_data_source() {
	return WP_Block_Bindings_Term_Data_Functions::_register_block_bindings_term_data_source();
}

WP_Plugin_Functions::add_action( 'init', '_register_block_bindings_term_data_source' );
