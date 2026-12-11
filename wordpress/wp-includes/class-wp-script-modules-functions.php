<?php
/**
 * Implements functions declared in script-modules.php.
 *
 * @package WordPress
 */

class WP_Script_Modules_Functions {
	/** @see wp_register_script_module() */
	public static function wp_register_script_module( string $id, string $src, array $deps = array(), $version = false, array $args = array() ) {
		wp_script_modules()->register( $id, $src, $deps, $version, $args );
	}

	/** @see wp_enqueue_script_module() */
	public static function wp_enqueue_script_module( string $id, string $src = '', array $deps = array(), $version = false, array $args = array() ) {
		wp_script_modules()->enqueue( $id, $src, $deps, $version, $args );
	}

	/** @see wp_dequeue_script_module() */
	public static function wp_dequeue_script_module( string $id ) {
		wp_script_modules()->dequeue( $id );
	}

	/** @see wp_deregister_script_module() */
	public static function wp_deregister_script_module( string $id ) {
		wp_script_modules()->deregister( $id );
	}

	/** @see wp_enqueue_block_editor_script_modules() */
	public static function wp_enqueue_block_editor_script_modules() {
		/*
		 * Enqueue the LaTeX to MathML loader for the math block editor.
		 * The loader dynamically imports the main LaTeX to MathML module when needed.
		 */
		wp_enqueue_script_module( '@wordpress/latex-to-mathml/loader' );
	}

	/** @see wp_script_modules() */
	public static function wp_script_modules(): WP_Script_Modules {
		global $wp_script_modules;

		if ( ! ( $wp_script_modules instanceof WP_Script_Modules ) ) {
			$wp_script_modules = new WP_Script_Modules();
		}

		return $wp_script_modules;
	}

	/** @see wp_set_script_module_translations() */
	public static function wp_set_script_module_translations( string $id, string $domain = 'default', string $path = '' ): bool {
		return wp_script_modules()->set_translations( $id, $domain, $path );
	}

	/** @see wp_default_script_modules() */
	public static function wp_default_script_modules() {
		$suffix = defined( 'WP_RUN_CORE_TESTS' ) ? '.min' : wp_scripts_get_suffix();

		/*
		 * Expects multidimensional array like:
		 *
		 *     'interactivity/index.js' => array('dependencies' => array(…), 'version' => '…'),
		 *     'interactivity-router/index.js' => array('dependencies' => array(…), 'version' => '…'),
		 *     'block-library/navigation/view.js' => …
		 */
		$assets_file = ABSPATH . WPINC . '/assets/script-modules-packages.php';
		$assets      = file_exists( $assets_file ) ? include $assets_file : array();

		foreach ( $assets as $file_name => $script_module_data ) {
			/*
			 * Build the WordPress Script Module ID from the file name.
			 * Prepend `@wordpress/` and remove extensions and `/index` if present:
			 *   - interactivity/index.min.js         => @wordpress/interactivity
			 *   - interactivity-router/index.min.js  => @wordpress/interactivity-router
			 *   - block-library/navigation/view.js   => @wordpress/block-library/navigation/view
			 */
			$script_module_id = '@wordpress/' . preg_replace( '~(?:/index)?(?:\.min)?\.js$~D', '', $file_name, 1 );

			/*
			 * The Interactivity API is designed with server-side rendering as its primary goal, so all of its script modules
			 * should be loaded with low fetchpriority and printed in the footer since they should not be needed in the
			 * critical rendering path. Also, the @wordpress/a11y script module is intended to be used as a dynamic import
			 * dependency, in which case the fetchpriority is irrelevant. See <https://make.wordpress.org/core/2024/10/14/updates-to-script-modules-in-6-7/>.
			 * However, in case it is added as a static import dependency, the fetchpriority is explicitly set to be 'low'
			 * since the module should not be involved in the critical rendering path, and if it is, its fetchpriority will
			 * be bumped to match the fetchpriority of the dependent script.
			 */
			$args = array();
			if (
				str_starts_with( $script_module_id, '@wordpress/interactivity' ) ||
				str_starts_with( $script_module_id, '@wordpress/block-library' ) ||
				'@wordpress/a11y' === $script_module_id
			) {
				$args['fetchpriority'] = 'low';
				$args['in_footer']     = true;
			}

			// Marks all Core blocks as compatible with client-side navigation.
			if ( str_starts_with( $script_module_id, '@wordpress/block-library' ) ) {
				wp_interactivity()->add_client_navigation_support_to_script_module( $script_module_id );
			}

			// VIPS files and the video-conversion worker are always minified — the
			// non-minified versions are not shipped because they consist of large
			// inlined WASM/worker code with no debugging value.
			if ( str_starts_with( $file_name, 'vips/' ) || 'video-conversion/worker.js' === $file_name ) {
				$file_name = str_replace( '.js', '.min.js', $file_name );
			} elseif ( '' !== $suffix ) {
				$file_name = str_replace( '.js', $suffix . '.js', $file_name );
			}

			$path        = includes_url( "js/dist/script-modules/{$file_name}" );
			$module_deps = $script_module_data['module_dependencies'] ?? array();
			wp_register_script_module( $script_module_id, $path, $module_deps, $script_module_data['version'], $args );
		}
	}
}
