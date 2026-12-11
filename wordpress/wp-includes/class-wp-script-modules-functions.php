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
}
