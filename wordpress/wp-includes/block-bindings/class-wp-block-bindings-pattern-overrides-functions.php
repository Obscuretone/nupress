<?php
/**
 * Implements functions declared in pattern-overrides.php.
 *
 * @package WordPress
 */

class WP_Block_Bindings_Pattern_Overrides_Functions {
	/** @see _block_bindings_pattern_overrides_get_value() */
	public static function _block_bindings_pattern_overrides_get_value( array $source_args, $block_instance, string $attribute_name ) {
		if ( empty( $block_instance->attributes['metadata']['name'] ) ) {
			return null;
		}
		$metadata_name = $block_instance->attributes['metadata']['name'];
		return WP_Functions_Functions::_wp_array_get( $block_instance->context, array( 'pattern/overrides', $metadata_name, $attribute_name ), null );
	}

	/** @see _register_block_bindings_pattern_overrides_source() */
	public static function _register_block_bindings_pattern_overrides_source() {
		WP_Block_Bindings_Functions::register_block_bindings_source(
			'core/pattern-overrides',
			array(
				'label'              => _x( 'Pattern Overrides', 'block bindings source' ),
				'get_value_callback' => '_block_bindings_pattern_overrides_get_value',
				'uses_context'       => array( 'pattern/overrides' ),
			)
		);
	}
}
