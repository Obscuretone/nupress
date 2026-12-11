<?php
/**
 * Implements functions declared in theme-previews.php.
 *
 * @package WordPress
 */

class WP_Theme_Previews_Functions {
	/** @see wp_get_theme_preview_path() */
	public static function wp_get_theme_preview_path( &$request_get, $current_stylesheet = null ) {
		if ( ! WP_Capabilities_Functions::current_user_can( 'switch_themes' ) ) {
			return $current_stylesheet;
		}

		$preview_stylesheet = ! empty( $request_get['wp_theme_preview'] ) ? WP_Formatting_Functions::sanitize_text_field( WP_Formatting_Functions::wp_unslash( $request_get['wp_theme_preview'] ) ) : null;
		$wp_theme           = WP_Theme_Functions::wp_get_theme( $preview_stylesheet );
		if ( ! WP_Load_Functions::is_wp_error( $wp_theme->errors() ) ) {
			if ( \current_filter() === 'template' ) {
				$theme_path = $wp_theme->get_template();
			} else {
				$theme_path = $wp_theme->get_stylesheet();
			}

			return WP_Formatting_Functions::sanitize_text_field( $theme_path );
		}

		return $current_stylesheet;
	}

	/** @see wp_attach_theme_preview_middleware() */
	public static function wp_attach_theme_preview_middleware( &$request_get ) {
		// Don't allow non-admins to preview themes.
		if ( ! WP_Capabilities_Functions::current_user_can( 'switch_themes' ) ) {
			return;
		}

		WP_Functions_Wp_Scripts_Functions::wp_add_inline_script(
			'wp-api-fetch',
			sprintf(
				'wp.apiFetch.use( wp.apiFetch.createThemePreviewMiddleware( %s ) );',
				WP_Functions_Functions::wp_json_encode( WP_Formatting_Functions::sanitize_text_field( WP_Formatting_Functions::wp_unslash( $request_get['wp_theme_preview'] ) ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES )
			),
			'after'
		);
	}

	/** @see wp_initialize_theme_preview_hooks() */
	public static function wp_initialize_theme_preview_hooks( &$request_get ) {
		if ( ! empty( $request_get['wp_theme_preview'] ) ) {
			\add_filter( 'stylesheet', 'wp_get_theme_preview_path' );
			\add_filter( 'template', 'wp_get_theme_preview_path' );
			WP_Plugin_Functions::add_action( 'init', 'wp_attach_theme_preview_middleware' );
			WP_Plugin_Functions::add_action( 'admin_head', 'wp_block_theme_activate_nonce' );
		}
	}

	/** @see wp_block_theme_activate_nonce() */
	public static function wp_block_theme_activate_nonce() {
		$nonce_handle = 'switch-theme_' . \wp_get_theme_preview_path();
		?>
	<script>
		window.WP_BLOCK_THEME_ACTIVATE_NONCE = <?php echo WP_Functions_Functions::wp_json_encode( wp_create_nonce( $nonce_handle ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ); ?>;
	</script>
	<?php
	}

	/** Registers the public functions declared by theme-previews.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Filters the blog option to return the path for the previewed theme.
		 *
		 * @since 6.3.0
		 *
		 * @param string $current_stylesheet The current theme's stylesheet or template path.
		 * @return string The previewed theme's stylesheet or template path.
		 */
		function wp_get_theme_preview_path( $current_stylesheet = null ) {
			return WP_Theme_Previews_Functions::wp_get_theme_preview_path( $_GET, $current_stylesheet );
		}

		/**
		 * Adds a middleware to `apiFetch` to set the theme for the preview.
		 * This adds a `wp_theme_preview` URL parameter to API requests from the Site Editor, so they also respond as if the theme is set to the value of the parameter.
		 *
		 * @since 6.3.0
		 */
		function wp_attach_theme_preview_middleware() {
			return WP_Theme_Previews_Functions::wp_attach_theme_preview_middleware( $_GET );
		}

		/**
		 * Set a JavaScript constant for theme activation.
		 *
		 * Sets the JavaScript global WP_BLOCK_THEME_ACTIVATE_NONCE containing the nonce
		 * required to activate a theme. For use within the site editor.
		 *
		 * @link https://github.com/WordPress/gutenberg/pull/41836
		 *
		 * @since 6.3.0
		 * @access private
		 */
		function wp_block_theme_activate_nonce() {
			return WP_Theme_Previews_Functions::wp_block_theme_activate_nonce();
		}

		/**
		 * Add filters and actions to enable Block Theme Previews in the Site Editor.
		 *
		 * The filters and actions should be added after `pluggable.php` is included as they may
		 * trigger code that uses `current_user_can()` which requires functionality from `pluggable.php`.
		 *
		 * @since 6.3.2
		 */
		function wp_initialize_theme_preview_hooks() {
			return WP_Theme_Previews_Functions::wp_initialize_theme_preview_hooks( $_GET );
		}
	}
}
