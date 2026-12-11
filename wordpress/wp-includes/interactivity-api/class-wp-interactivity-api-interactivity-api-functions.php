<?php
/**
 * Implements functions declared in interactivity-api.php.
 *
 * @package WordPress
 */

class WP_Interactivity_Api_Interactivity_Api_Functions {
	/** @see wp_interactivity() */
	public static function wp_interactivity(): WP_Interactivity_API {
		global $wp_interactivity;
		if ( ! ( $wp_interactivity instanceof WP_Interactivity_API ) ) {
			$wp_interactivity = new WP_Interactivity_API();
		}
		return $wp_interactivity;
	}

	/** @see wp_interactivity_process_directives() */
	public static function wp_interactivity_process_directives( string $html ): string {
		return wp_interactivity()->process_directives( $html );
	}

	/** @see wp_interactivity_state() */
	public static function wp_interactivity_state( ?string $store_namespace = null, array $state = array() ): array {
		return wp_interactivity()->state( $store_namespace, $state );
	}

	/** @see wp_interactivity_config() */
	public static function wp_interactivity_config( string $store_namespace, array $config = array() ): array {
		return wp_interactivity()->config( $store_namespace, $config );
	}

	/** @see wp_interactivity_data_wp_context() */
	public static function wp_interactivity_data_wp_context( array $context, string $store_namespace = '' ): string {
		return 'data-wp-context=\'' .
			( $store_namespace ? esc_attr( $store_namespace ) . '::' : '' ) .
			( empty( $context ) ? '{}' : wp_json_encode( $context, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP ) ) .
			'\'';
	}

	/** @see wp_interactivity_get_context() */
	public static function wp_interactivity_get_context( ?string $store_namespace = null ): array {
		return wp_interactivity()->get_context( $store_namespace );
	}

	/** @see wp_interactivity_get_element() */
	public static function wp_interactivity_get_element(): ?array {
		return wp_interactivity()->get_element();
	}

	/** @see wp_interactivity_as_dangerous_html() */
	public static function wp_interactivity_as_dangerous_html( string $html ): WP_Interactivity_Dangerous_HTML {
		return new WP_Interactivity_Dangerous_HTML( $html );
	}
}
