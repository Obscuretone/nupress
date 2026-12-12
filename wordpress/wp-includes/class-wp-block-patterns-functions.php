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
	public static function _load_remote_featured_patterns( ?callable $create_request = null ) {
		$supports_core_patterns = \get_theme_support( 'core-block-patterns' );

		/** This filter is documented in wp-includes/block-patterns.php */
		$should_load_remote = apply_filters( 'should_load_remote_block_patterns', true );

		if ( ! $should_load_remote || ! $supports_core_patterns ) {
			return;
		}

		$create_request ??= array( WP_Block_Factory::class, 'create_pattern_directory_request' );
		$request         = $create_request();
		$featured_cat_id = 26; // This is the `Featured` category id from pattern directory.
		$request->set_param( 'category', $featured_cat_id );
		$response = WP_REST_Api_Functions::rest_do_request( $request );
		if ( $response->is_error() ) {
			return;
		}
		$patterns = $response->get_data();
		$registry = WP_Block_Patterns_Registry::get_instance();
		foreach ( $patterns as $pattern ) {
			$pattern['source']  = 'pattern-directory/featured';
			$normalized_pattern = WP_Block_Patterns_Functions::wp_normalize_remote_block_pattern( $pattern );
			$pattern_name       = WP_Formatting_Functions::sanitize_title( $normalized_pattern['title'] );
			// Some patterns might be already registered as core patterns with the `core` prefix.
			$is_registered = $registry->is_registered( $pattern_name ) || $registry->is_registered( "core/$pattern_name" );
			if ( ! $is_registered ) {
				WP_Block_Patterns_Functions::register_block_pattern( $pattern_name, $normalized_pattern );
			}
		}
	}

	/** @see _register_remote_theme_patterns() */
	public static function _register_remote_theme_patterns( ?callable $create_request = null ) {
		/** This filter is documented in wp-includes/block-patterns.php */
		if ( ! apply_filters( 'should_load_remote_block_patterns', true ) ) {
			return;
		}

		if ( ! WP_Global_Styles_And_Settings_Functions::wp_theme_has_theme_json() ) {
			return;
		}

		$pattern_settings = WP_Global_Styles_And_Settings_Functions::wp_get_theme_directory_pattern_slugs();
		if ( empty( $pattern_settings ) ) {
			return;
		}

		$create_request ??= array( WP_Block_Factory::class, 'create_pattern_directory_request' );
		$request         = $create_request();
		$request['slug'] = $pattern_settings;
		$response        = WP_REST_Api_Functions::rest_do_request( $request );
		if ( $response->is_error() ) {
			return;
		}
		$patterns          = $response->get_data();
		$patterns_registry = WP_Block_Patterns_Registry::get_instance();
		foreach ( $patterns as $pattern ) {
			$pattern['source']  = 'pattern-directory/theme';
			$normalized_pattern = WP_Block_Patterns_Functions::wp_normalize_remote_block_pattern( $pattern );
			$pattern_name       = WP_Formatting_Functions::sanitize_title( $normalized_pattern['title'] );
			// Some patterns might be already registered as core patterns with the `core` prefix.
			$is_registered = $patterns_registry->is_registered( $pattern_name ) || $patterns_registry->is_registered( "core/$pattern_name" );
			if ( ! $is_registered ) {
				WP_Block_Patterns_Functions::register_block_pattern( $pattern_name, $normalized_pattern );
			}
		}
	}

	/** @see _load_remote_block_patterns() */
	public static function _load_remote_block_patterns($deprecated = null, ?callable $create_request = null ) {
		if ( ! empty( $deprecated ) ) {
			WP_Functions_Functions::_deprecated_argument( '_load_remote_block_patterns', '5.9.0' );
			$current_screen = $deprecated;
			if ( ! $current_screen->is_block_editor ) {
				return;
			}
		}

		$supports_core_patterns = \get_theme_support( 'core-block-patterns' );

		/**
		 * Filter to disable remote block patterns.
		 *
		 * @since 5.8.0
		 *
		 * @param bool $should_load_remote
		 */
		$should_load_remote = apply_filters( 'should_load_remote_block_patterns', true );

		if ( $supports_core_patterns && $should_load_remote ) {
			$create_request ??= array( WP_Block_Factory::class, 'create_pattern_directory_request' );
			$request         = $create_request();
			$core_keyword_id = 11; // 11 is the ID for "core".
			$request->set_param( 'keyword', $core_keyword_id );
			$response = WP_REST_Api_Functions::rest_do_request( $request );
			if ( $response->is_error() ) {
				return;
			}
			$patterns = $response->get_data();

			foreach ( $patterns as $pattern ) {
				$pattern['source']  = 'pattern-directory/core';
				$normalized_pattern = WP_Block_Patterns_Functions::wp_normalize_remote_block_pattern( $pattern );
				$pattern_name       = 'core/' . WP_Formatting_Functions::sanitize_title( $normalized_pattern['title'] );
				WP_Block_Patterns_Functions::register_block_pattern( $pattern_name, $normalized_pattern );
			}
		}
	}

	/** @see _register_theme_block_patterns() */
	public static function _register_theme_block_patterns() {

		/*
		 * During the bootstrap process, a check for active and valid themes is run.
		 * If no themes are returned, the theme's functions.php file will not be loaded,
		 * which can lead to errors if patterns expect some variables or constants to
		 * already be set at this point, so bail early if that is the case.
		 */
		if ( empty( \wp_get_active_and_valid_themes() ) ) {
			return;
		}

		/*
		 * Register patterns for the active theme. If the theme is a child theme,
		 * let it override any patterns from the parent theme that shares the same slug.
		 */
		$themes   = array();
		$theme    = \wp_get_theme();
		$themes[] = $theme;
		if ( $theme->parent() ) {
			$themes[] = $theme->parent();
		}
		$registry = WP_Block_Patterns_Registry::get_instance();

		foreach ( $themes as $theme ) {
			$patterns    = $theme->get_block_patterns();
			$dirpath     = $theme->get_stylesheet_directory() . '/patterns/';
			$text_domain = $theme->get( 'TextDomain' );

			foreach ( $patterns as $file => $pattern_data ) {
				if ( $registry->is_registered( $pattern_data['slug'] ) ) {
					continue;
				}

				$file_path = $dirpath . $file;

				if ( ! file_exists( $file_path ) ) {
					WP_Functions_Functions::_doing_it_wrong(
						'_register_theme_block_patterns',
						sprintf(
							/* translators: %s: file name. */
							__( 'Could not register file "%s" as a block pattern as the file does not exist.' ),
							$file
						),
						'6.4.0'
					);
					$theme->delete_pattern_cache();
					continue;
				}

				$pattern_data['filePath'] = $file_path;

				// Translate the pattern metadata.
				// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText,WordPress.WP.I18n.NonSingularStringLiteralDomain,WordPress.WP.I18n.LowLevelTranslationFunction
				$pattern_data['title'] = WP_L10n_Functions::translate_with_gettext_context( $pattern_data['title'], 'Pattern title', $text_domain );
				if ( ! empty( $pattern_data['description'] ) ) {
					// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText,WordPress.WP.I18n.NonSingularStringLiteralDomain,WordPress.WP.I18n.LowLevelTranslationFunction
					$pattern_data['description'] = WP_L10n_Functions::translate_with_gettext_context( $pattern_data['description'], 'Pattern description', $text_domain );
				}

				WP_Block_Patterns_Functions::register_block_pattern( $pattern_data['slug'], $pattern_data );
			}
		}
	}

	/** @see _register_core_block_patterns_and_categories() */
	public static function _register_core_block_patterns_and_categories() {
		$should_register_core_patterns = \get_theme_support( 'core-block-patterns' );

		if ( $should_register_core_patterns ) {
			$core_block_patterns = array(
				'query-standard-posts',
				'query-medium-posts',
				'query-small-posts',
				'query-grid-posts',
				'query-large-title-posts',
				'query-offset-posts',
				'navigation-overlay',
				'navigation-overlay-black-bg',
				'navigation-overlay-accent-bg',
				'navigation-overlay-centered',
				'navigation-overlay-centered-with-extras',
			);

			foreach ( $core_block_patterns as $core_block_pattern ) {
				$pattern           = _wp_read_generated_manifest( __DIR__ . '/block-patterns/' . $core_block_pattern . '.php' );
				$pattern['source'] = 'core';
				WP_Block_Patterns_Functions::register_block_pattern( 'core/' . $core_block_pattern, $pattern );
			}
		}

		WP_Block_Patterns_Functions::register_block_pattern_category(
			'banner',
			array(
				'label'       => _x( 'Banners', 'Block pattern category' ),
				'description' => __( 'Bold sections designed to showcase key content.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'buttons',
			array(
				'label'       => _x( 'Buttons', 'Block pattern category' ),
				'description' => __( 'Patterns that contain buttons and call to actions.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'columns',
			array(
				'label'       => _x( 'Columns', 'Block pattern category' ),
				'description' => __( 'Multi-column patterns with more complex layouts.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'text',
			array(
				'label'       => _x( 'Text', 'Block pattern category' ),
				'description' => __( 'Patterns containing mostly text.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'query',
			array(
				'label'       => _x( 'Posts', 'Block pattern category' ),
				'description' => __( 'Display your latest posts in lists, grids or other layouts.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'featured',
			array(
				'label'       => _x( 'Featured', 'Block pattern category' ),
				'description' => __( 'A set of high quality curated patterns.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'call-to-action',
			array(
				'label'       => _x( 'Call to action', 'Block pattern category' ),
				'description' => __( 'Sections whose purpose is to trigger a specific action.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'team',
			array(
				'label'       => _x( 'Team', 'Block pattern category' ),
				'description' => __( 'A variety of designs to display your team members.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'testimonials',
			array(
				'label'       => _x( 'Testimonials', 'Block pattern category' ),
				'description' => __( 'Share reviews and feedback about your brand/business.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'services',
			array(
				'label'       => _x( 'Services', 'Block pattern category' ),
				'description' => __( 'Briefly describe what your business does and how you can help.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'contact',
			array(
				'label'       => _x( 'Contact', 'Block pattern category' ),
				'description' => __( 'Display your contact information.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'about',
			array(
				'label'       => _x( 'About', 'Block pattern category' ),
				'description' => __( 'Introduce yourself.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'portfolio',
			array(
				'label'       => _x( 'Portfolio', 'Block pattern category' ),
				'description' => __( 'Showcase your latest work.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'gallery',
			array(
				'label'       => _x( 'Gallery', 'Block pattern category' ),
				'description' => __( 'Different layouts for displaying images.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'media',
			array(
				'label'       => _x( 'Media', 'Block pattern category' ),
				'description' => __( 'Different layouts containing video or audio.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'videos',
			array(
				'label'       => _x( 'Videos', 'Block pattern category' ),
				'description' => __( 'Different layouts containing videos.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'audio',
			array(
				'label'       => _x( 'Audio', 'Block pattern category' ),
				'description' => __( 'Different layouts containing audio.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'posts',
			array(
				'label'       => _x( 'Posts', 'Block pattern category' ),
				'description' => __( 'Display your latest posts in lists, grids or other layouts.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'footer',
			array(
				'label'       => _x( 'Footers', 'Block pattern category' ),
				'description' => __( 'A variety of footer designs displaying information and site navigation.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'header',
			array(
				'label'       => _x( 'Headers', 'Block pattern category' ),
				'description' => __( 'A variety of header designs displaying your site title and navigation.' ),
			)
		);
		WP_Block_Patterns_Functions::register_block_pattern_category(
			'navigation',
			array(
				'label'       => _x( 'Navigation', 'Block pattern category' ),
				'description' => __( 'A variety of designs displaying site navigation.' ),
			)
		);
	}
}
