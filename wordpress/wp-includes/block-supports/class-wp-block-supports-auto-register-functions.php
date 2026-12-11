<?php
/**
 * Implements functions declared in auto-register.php.
 *
 * @package WordPress
 */

class WP_Block_Supports_Auto_Register_Functions {
	/** @see wp_mark_auto_generate_control_attributes() */
	public static function wp_mark_auto_generate_control_attributes( array $args ): array {
		if ( empty( $args['attributes'] ) || ! is_array( $args['attributes'] ) ) {
			return $args;
		}

		$has_auto_register = ! empty( $args['supports']['autoRegister'] );
		if ( ! $has_auto_register ) {
			return $args;
		}

		foreach ( $args['attributes'] as $attr_key => $attr_schema ) {
			// Skip HTML-derived attributes (edited inline, not via inspector).
			if ( ! empty( $attr_schema['source'] ) ) {
				continue;
			}
			// Skip internal attributes (not user-configurable).
			if ( isset( $attr_schema['role'] ) && 'local' === $attr_schema['role'] ) {
				continue;
			}
			// Skip unsupported types (only 'string', 'number', 'integer', 'boolean' are supported).
			$type = $attr_schema['type'] ?? null;
			if ( ! in_array( $type, array( 'string', 'number', 'integer', 'boolean' ), true ) ) {
				continue;
			}
			$args['attributes'][ $attr_key ]['autoGenerateControl'] = true;
		}

		return $args;
	}
}
