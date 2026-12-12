<?php
/**
 * Constructs text diffs and their renderers.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Text_Diff_Factory {
	/** Loads the bundled diff classes and WordPress renderers. */
	public static function load_legacy_renderers(): void {
		if ( ! class_exists( Text_Diff::class, false ) ) {
			class_exists( Text_Diff::class );
			class_exists( Text_Diff_Renderer::class );
			class_exists( Text_Diff_Renderer_inline::class );
			class_exists( Text_Exception::class );
		}

		class_exists( WP_Text_Diff_Renderer_Table::class );
		class_exists( WP_Text_Diff_Renderer_inline::class );
	}

	public static function create_diff( $engine, $params ): Text_Diff {
		return new Text_Diff( $engine, $params );
	}

	public static function create_table_renderer( $args ): WP_Text_Diff_Renderer_Table {
		return new WP_Text_Diff_Renderer_Table( $args );
	}

	public static function create_inline_renderer( $class ): object {
		// Preserve access to constructors visible from the table renderer.
		static $create = null;
		$create ??= Closure::bind(
			static function ( $class ): object {
				return new $class();
			},
			null,
			WP_Text_Diff_Renderer_Table::class
		);

		return $create( $class );
	}
}
