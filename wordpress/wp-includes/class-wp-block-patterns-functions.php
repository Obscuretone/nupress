<?php
/**
 * Implements functions declared in block-patterns.php.
 *
 * @package WordPress
 */

class WP_Block_Patterns_Functions {
	/** @see register_block_pattern() */
	public static function register_block_pattern( $pattern_name, $pattern_properties ) {
		return WP_Block_Patterns_Registry::get_instance()->register( $pattern_name, $pattern_properties );
	}

	/** @see unregister_block_pattern() */
	public static function unregister_block_pattern( $pattern_name ) {
		return WP_Block_Patterns_Registry::get_instance()->unregister( $pattern_name );
	}

	/** @see register_block_pattern_category() */
	public static function register_block_pattern_category( $category_name, $category_properties ) {
		return WP_Block_Pattern_Categories_Registry::get_instance()->register( $category_name, $category_properties );
	}

	/** @see unregister_block_pattern_category() */
	public static function unregister_block_pattern_category( $category_name ) {
		return WP_Block_Pattern_Categories_Registry::get_instance()->unregister( $category_name );
	}

	/** @see wp_normalize_remote_block_pattern() */
	public static function wp_normalize_remote_block_pattern( $pattern ) {
		if ( isset( $pattern['block_types'] ) ) {
			$pattern['blockTypes'] = $pattern['block_types'];
			unset( $pattern['block_types'] );
		}

		if ( isset( $pattern['viewport_width'] ) ) {
			$pattern['viewportWidth'] = $pattern['viewport_width'];
			unset( $pattern['viewport_width'] );
		}

		return (array) $pattern;
	}

	/** @see _load_remote_featured_patterns() */
	public static function _load_remote_featured_patterns() {
		$supports_core_patterns = get_theme_support( 'core-block-patterns' );

		/** This filter is documented in wp-includes/block-patterns.php */
		$should_load_remote = apply_filters( 'should_load_remote_block_patterns', true );

		if ( ! $should_load_remote || ! $supports_core_patterns ) {
			return;
		}

		$request         = new WP_REST_Request( 'GET', '/wp/v2/pattern-directory/patterns' );
		$featured_cat_id = 26; // This is the `Featured` category id from pattern directory.
		$request->set_param( 'category', $featured_cat_id );
		$response = rest_do_request( $request );
		if ( $response->is_error() ) {
			return;
		}
		$patterns = $response->get_data();
		$registry = WP_Block_Patterns_Registry::get_instance();
		foreach ( $patterns as $pattern ) {
			$pattern['source']  = 'pattern-directory/featured';
			$normalized_pattern = wp_normalize_remote_block_pattern( $pattern );
			$pattern_name       = sanitize_title( $normalized_pattern['title'] );
			// Some patterns might be already registered as core patterns with the `core` prefix.
			$is_registered = $registry->is_registered( $pattern_name ) || $registry->is_registered( "core/$pattern_name" );
			if ( ! $is_registered ) {
				register_block_pattern( $pattern_name, $normalized_pattern );
			}
		}
	}

	/** @see _register_remote_theme_patterns() */
	public static function _register_remote_theme_patterns() {
		/** This filter is documented in wp-includes/block-patterns.php */
		if ( ! apply_filters( 'should_load_remote_block_patterns', true ) ) {
			return;
		}

		if ( ! wp_theme_has_theme_json() ) {
			return;
		}

		$pattern_settings = wp_get_theme_directory_pattern_slugs();
		if ( empty( $pattern_settings ) ) {
			return;
		}

		$request         = new WP_REST_Request( 'GET', '/wp/v2/pattern-directory/patterns' );
		$request['slug'] = $pattern_settings;
		$response        = rest_do_request( $request );
		if ( $response->is_error() ) {
			return;
		}
		$patterns          = $response->get_data();
		$patterns_registry = WP_Block_Patterns_Registry::get_instance();
		foreach ( $patterns as $pattern ) {
			$pattern['source']  = 'pattern-directory/theme';
			$normalized_pattern = wp_normalize_remote_block_pattern( $pattern );
			$pattern_name       = sanitize_title( $normalized_pattern['title'] );
			// Some patterns might be already registered as core patterns with the `core` prefix.
			$is_registered = $patterns_registry->is_registered( $pattern_name ) || $patterns_registry->is_registered( "core/$pattern_name" );
			if ( ! $is_registered ) {
				register_block_pattern( $pattern_name, $normalized_pattern );
			}
		}
	}
}
