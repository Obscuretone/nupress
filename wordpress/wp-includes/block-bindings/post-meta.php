<?php
/**
 * Post Meta source for the block bindings.
 *
 * @since 6.5.0
 * @package WordPress
 * @subpackage Block Bindings
 */

/**
 * Gets value for Post Meta source.
 *
 * @since 6.5.0
 * @access private
 *
 * @param array    $source_args    Array containing source arguments used to look up the override value.
 *                                 Example: array( "key" => "foo" ).
 * @param WP_Block $block_instance The block instance.
 * @return mixed The value computed for the source.
 */
function _block_bindings_post_meta_get_value( array $source_args, $block_instance ) {
	return WP_Block_Bindings_Post_Meta_Functions::_block_bindings_post_meta_get_value( $source_args, $block_instance );
}

/**
 * Registers Post Meta source in the block bindings registry.
 *
 * @since 6.5.0
 * @access private
 */
function _register_block_bindings_post_meta_source() {
	return WP_Block_Bindings_Post_Meta_Functions::_register_block_bindings_post_meta_source();
}

WP_Plugin_Functions::add_action( 'init', '_register_block_bindings_post_meta_source' );
