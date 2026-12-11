<?php
/**
 * Implements functions declared in theme-previews.php.
 *
 * @package WordPress
 */

class WP_Theme_Previews_Functions {
	/** @see wp_get_theme_preview_path() */
	public static function wp_get_theme_preview_path( $current_stylesheet = null ) {
		if ( ! current_user_can( 'switch_themes' ) ) {
			return $current_stylesheet;
		}

		$preview_stylesheet = ! empty( $_GET['wp_theme_preview'] ) ? sanitize_text_field( wp_unslash( $_GET['wp_theme_preview'] ) ) : null;
		$wp_theme           = WP_Theme_Functions::wp_get_theme( $preview_stylesheet );
		if ( ! is_wp_error( $wp_theme->errors() ) ) {
			if ( current_filter() === 'template' ) {
				$theme_path = $wp_theme->get_template();
			} else {
				$theme_path = $wp_theme->get_stylesheet();
			}

			return sanitize_text_field( $theme_path );
		}

		return $current_stylesheet;
	}

	/** @see wp_attach_theme_preview_middleware() */
	public static function wp_attach_theme_preview_middleware() {
		// Don't allow non-admins to preview themes.
		if ( ! current_user_can( 'switch_themes' ) ) {
			return;
		}

		wp_add_inline_script(
			'wp-api-fetch',
			sprintf(
				'wp.apiFetch.use( wp.apiFetch.createThemePreviewMiddleware( %s ) );',
				wp_json_encode( sanitize_text_field( wp_unslash( $_GET['wp_theme_preview'] ) ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES )
			),
			'after'
		);
	}

	/** @see wp_initialize_theme_preview_hooks() */
	public static function wp_initialize_theme_preview_hooks() {
		if ( ! empty( $_GET['wp_theme_preview'] ) ) {
			add_filter( 'stylesheet', 'wp_get_theme_preview_path' );
			add_filter( 'template', 'wp_get_theme_preview_path' );
			add_action( 'init', 'wp_attach_theme_preview_middleware' );
			add_action( 'admin_head', 'wp_block_theme_activate_nonce' );
		}
	}

	/** @see wp_block_theme_activate_nonce() */
	public static function wp_block_theme_activate_nonce() {
		$nonce_handle = 'switch-theme_' . wp_get_theme_preview_path();
		?>
	<script>
		window.WP_BLOCK_THEME_ACTIVATE_NONCE = <?php echo wp_json_encode( wp_create_nonce( $nonce_handle ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ); ?>;
	</script>
	<?php
	}
}
