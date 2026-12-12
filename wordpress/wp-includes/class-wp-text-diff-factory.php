<?php
/**
 * Constructs text diffs and their renderers.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Text_Diff_Factory {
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
