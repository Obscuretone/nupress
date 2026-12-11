<?php
/**
 * Implements functions declared in functions.wp-styles.php.
 *
 * @package WordPress
 */

class WP_Functions_Wp_Styles_Functions {
	/** @see wp_styles() */
	public static function wp_styles() {
		global $wp_styles;

		if ( ! ( $wp_styles instanceof WP_Styles ) ) {
			$wp_styles = new WP_Styles();
		}

		return $wp_styles;
	}

	/** @see wp_style_add_data() */
	public static function wp_style_add_data( $handle, $key, $value ) {
		return wp_styles()->add_data( $handle, $key, $value );
	}

	/** @see wp_print_styles() */
	public static function wp_print_styles( $handles = false ) {
		global $wp_styles;

		if ( '' === $handles ) { // For 'wp_head'.
			$handles = false;
		}

		if ( ! $handles ) {
			/**
			 * Fires before styles in the $handles queue are printed.
			 *
			 * @since 2.6.0
			 */
			do_action( 'wp_print_styles' );
		}

		_wp_scripts_maybe_doing_it_wrong( 'wp_print_styles' );

		if ( ! ( $wp_styles instanceof WP_Styles ) ) {
			if ( ! $handles ) {
				return array(); // No need to instantiate if nothing is there.
			}
		}

		return wp_styles()->do_items( $handles );
	}

	/** @see wp_add_inline_style() */
	public static function wp_add_inline_style( $handle, $data ) {
		_wp_scripts_maybe_doing_it_wrong( 'wp_add_inline_style', $handle );

		if ( false !== stripos( $data, '</style>' ) ) {
			_doing_it_wrong(
				'wp_add_inline_style',
				sprintf(
					/* translators: 1: <style>, 2: wp_add_inline_style() */
					__( 'Do not pass %1$s tags to %2$s.' ),
					'<code>&lt;style&gt;</code>',
					'<code>wp_add_inline_style()</code>'
				),
				'3.7.0'
			);
			$data = trim( (string) preg_replace( '#<style[^>]*>(.*)</style>#is', '$1', $data ) );
		}

		return wp_styles()->add_inline_style( $handle, $data );
	}

	/** @see wp_register_style() */
	public static function wp_register_style( $handle, $src, $deps = array(), $ver = false, $media = 'all' ) {
		_wp_scripts_maybe_doing_it_wrong( 'wp_register_style', $handle );

		return wp_styles()->add( $handle, $src, $deps, $ver, $media );
	}

	/** @see wp_deregister_style() */
	public static function wp_deregister_style( $handle ) {
		_wp_scripts_maybe_doing_it_wrong( 'wp_deregister_style', $handle );

		wp_styles()->remove( $handle );
	}

	/** @see wp_enqueue_style() */
	public static function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false, $media = 'all' ) {
		_wp_scripts_maybe_doing_it_wrong( 'wp_enqueue_style', $handle );

		$wp_styles = wp_styles();

		if ( $src ) {
			$_handle = explode( '?', $handle );
			$wp_styles->add( $_handle[0], $src, $deps, $ver, $media );
		}

		$wp_styles->enqueue( $handle );
	}

	/** @see wp_dequeue_style() */
	public static function wp_dequeue_style( $handle ) {
		_wp_scripts_maybe_doing_it_wrong( 'wp_dequeue_style', $handle );

		wp_styles()->dequeue( $handle );
	}

	/** @see wp_style_is() */
	public static function wp_style_is( $handle, $status = 'enqueued' ) {
		_wp_scripts_maybe_doing_it_wrong( 'wp_style_is', $handle );

		return (bool) wp_styles()->query( $handle, $status );
	}
}
