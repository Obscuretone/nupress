<?php
/**
 * Constructs style engine rules, declarations, stores, and processors.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Style_Engine_Factory {
	public static function create_rule( $selector = '', $declarations = array(), $rules_group = '' ): WP_Style_Engine_CSS_Rule {
		return new WP_Style_Engine_CSS_Rule( $selector, $declarations, $rules_group );
	}

	public static function create_declarations( $declarations = array() ): WP_Style_Engine_CSS_Declarations {
		return new WP_Style_Engine_CSS_Declarations( $declarations );
	}

	/** @param class-string<WP_Style_Engine_CSS_Rules_Store> $class */
	public static function create_store( string $class ): WP_Style_Engine_CSS_Rules_Store {
		// Preserve the original constructor visibility when a store is subclassed.
		static $create = null;
		$create ??= Closure::bind(
			static function ( string $class ): WP_Style_Engine_CSS_Rules_Store {
				return new $class();
			},
			null,
			WP_Style_Engine_CSS_Rules_Store::class
		);

		return $create( $class );
	}

	public static function create_processor(): WP_Style_Engine_Processor {
		return new WP_Style_Engine_Processor();
	}
}
