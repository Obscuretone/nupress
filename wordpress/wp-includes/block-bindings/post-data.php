<?php
/**
 * Post Data source for Block Bindings.
 *
 * @since 6.9.0
 * @package WordPress
 * @subpackage Block Bindings
 */

/**
 * Gets value for Post Data source.
 *
 * @since 6.9.0
 * @access private
 *
 * @param array    $source_args    Array containing arguments used to look up the source value.
 *                                 Example: array( "field" => "foo" ).
 * @param WP_Block $block_instance The block instance.
 * @return mixed The value computed for the source.
 */
function _block_bindings_post_data_get_value( array $source_args, $block_instance ) {
	return WP_Block_Bindings_Post_Data_Functions::_block_bindings_post_data_get_value( $source_args, $block_instance );
}

/**
 * Registers Post Data source in the block bindings registry.
 *
 * @since 6.9.0
 * @access private
 */
function _register_block_bindings_post_data_source() {
	return WP_Block_Bindings_Post_Data_Functions::_register_block_bindings_post_data_source();
}

WP_Plugin_Functions::add_action( 'init', '_register_block_bindings_post_data_source' );
