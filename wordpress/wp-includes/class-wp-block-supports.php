<?php
/**
 * Block support flags.
 *
 * @package WordPress
 *
 * @since 5.6.0
 */

require_once __DIR__ . '/autoload.php';

class_exists( 'WP_Block_Supports' );

/**
 * Generates a string of attributes by applying to the current block being
 * rendered all of the features that the block supports.
 *
 * @since 5.6.0
 *
 * @param array<string, string|int|float> $extra_attributes Optional. Extra attributes to render on the block wrapper,
 *                                                          keyed by attribute name. Values are unescaped strings or
 *                                                          numbers. This function escapes them, so do not escape them
 *                                                          first. Numbers are cast to strings, and values of other
 *                                                          types are ignored. Default empty array.
 * @return string String of HTML attributes with escaped values, ready to print inside an HTML tag.
 */
function get_block_wrapper_attributes( $extra_attributes = array() ) {
	return WP_Block_Supports::get_block_wrapper_attributes( $extra_attributes );
}
