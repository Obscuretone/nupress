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
}
