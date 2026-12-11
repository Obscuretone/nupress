<?php
/**
 * Implements the functions in fonts.php.
 *
 * @package WordPress
 */

class WP_Fonts_Functions {
	/** @see wp_print_font_faces() */
	public static function wp_print_font_faces( $fonts = array() ) {

		if ( empty( $fonts ) ) {
			$fonts = WP_Font_Face_Resolver::get_fonts_from_theme_json();
		}

		if ( empty( $fonts ) ) {
			return;
		}

		$wp_font_face = new WP_Font_Face();
		$wp_font_face->generate_and_print( $fonts );
	}

	/** @see wp_print_font_faces_from_style_variations() */
	public static function wp_print_font_faces_from_style_variations() {
		$fonts = WP_Font_Face_Resolver::get_fonts_from_style_variations();

		if ( empty( $fonts ) ) {
			return;
		}

		wp_print_font_faces( $fonts );
	}

	/** @see wp_register_font_collection() */
	public static function wp_register_font_collection( string $slug, array $args ) {
		return WP_Font_Library::get_instance()->register_font_collection( $slug, $args );
	}

	/** @see wp_unregister_font_collection() */
	public static function wp_unregister_font_collection( string $slug ) {
		return WP_Font_Library::get_instance()->unregister_font_collection( $slug );
	}

	/** @see wp_get_font_dir() */
	public static function wp_get_font_dir() {
		return wp_font_dir( false );
	}

	/** @see wp_font_dir() */
	public static function wp_font_dir( $create_dir = true ) {
		/*
		 * Allow extenders to manipulate the font directory consistently.
		 *
		 * Ensures the upload_dir filter is fired both when calling this function
		 * directly and when the upload directory is filtered in the Font Face
		 * REST API endpoint.
		 */
		add_filter( 'upload_dir', '_wp_filter_font_directory' );
		$font_dir = wp_upload_dir( null, $create_dir, false );
		remove_filter( 'upload_dir', '_wp_filter_font_directory' );
		return $font_dir;
	}

	/** @see _wp_filter_font_directory() */
	public static function _wp_filter_font_directory( $font_dir ) {
		if ( doing_filter( 'font_dir' ) ) {
			// Avoid an infinite loop.
			return $font_dir;
		}

		$font_dir = array(
			'path'    => untrailingslashit( $font_dir['basedir'] ) . '/fonts',
			'url'     => untrailingslashit( $font_dir['baseurl'] ) . '/fonts',
			'subdir'  => '',
			'basedir' => untrailingslashit( $font_dir['basedir'] ) . '/fonts',
			'baseurl' => untrailingslashit( $font_dir['baseurl'] ) . '/fonts',
			'error'   => false,
		);

		/**
		 * Filters the fonts directory data.
		 *
		 * This filter allows developers to modify the fonts directory data.
		 *
		 * @since 6.5.0
		 *
		 * @param array $font_dir {
		 *     Array of information about the font upload directory.
		 *
		 *     @type string       $path    Base directory and subdirectory or full path to the fonts upload directory.
		 *     @type string       $url     Base URL and subdirectory or absolute URL to the fonts upload directory.
		 *     @type string       $subdir  Subdirectory
		 *     @type string       $basedir Path without subdir.
		 *     @type string       $baseurl URL path without subdir.
		 *     @type string|false $error   False or error message.
		 * }
		 */
		return apply_filters( 'font_dir', $font_dir );
	}

	/** @see _wp_after_delete_font_family() */
	public static function _wp_after_delete_font_family( $post_id, $post ) {
		if ( 'wp_font_family' !== $post->post_type ) {
			return;
		}

		$font_faces_ids = get_children(
			array(
				'post_parent' => $post_id,
				'post_type'   => 'wp_font_face',
				'fields'      => 'ids',
			)
		);

		foreach ( $font_faces_ids as $font_faces_id ) {
			wp_delete_post( $font_faces_id, true );
		}
	}

	/** @see _wp_before_delete_font_face() */
	public static function _wp_before_delete_font_face( $post_id, $post ) {
		if ( 'wp_font_face' !== $post->post_type ) {
			return;
		}

		$font_files = get_post_meta( $post_id, '_wp_font_face_file', false );
		$font_dir   = untrailingslashit( wp_get_font_dir()['basedir'] );

		foreach ( $font_files as $font_file ) {
			wp_delete_file( $font_dir . '/' . $font_file );
		}
	}

	/** @see _wp_register_default_font_collections() */
	public static function _wp_register_default_font_collections() {
		wp_register_font_collection(
			'google-fonts',
			array(
				'name'          => _x( 'Google Fonts', 'font collection name' ),
				'description'   => __( 'Install from Google Fonts. Fonts are copied to and served from your site.' ),
				'font_families' => 'https://s.w.org/images/fonts/wp-7.2/collections/google-fonts-with-preview.json',
				'categories'    => array(
					array(
						'name' => _x( 'Sans Serif', 'font category' ),
						'slug' => 'sans-serif',
					),
					array(
						'name' => _x( 'Display', 'font category' ),
						'slug' => 'display',
					),
					array(
						'name' => _x( 'Serif', 'font category' ),
						'slug' => 'serif',
					),
					array(
						'name' => _x( 'Handwriting', 'font category' ),
						'slug' => 'handwriting',
					),
					array(
						'name' => _x( 'Monospace', 'font category' ),
						'slug' => 'monospace',
					),
				),
			)
		);
	}
}
