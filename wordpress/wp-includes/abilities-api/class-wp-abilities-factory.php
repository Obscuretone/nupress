<?php
/**
 * Constructs Abilities API registries, definitions, and execution sentinels.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Abilities_Factory {
	public static function create_registry(): WP_Abilities_Registry {
		return new WP_Abilities_Registry();
	}

	public static function create_categories_registry(): WP_Ability_Categories_Registry {
		return new WP_Ability_Categories_Registry();
	}

	/** @param class-string<WP_Ability>|WP_Ability $class */
	public static function create_ability( $class, string $name, array $args ): WP_Ability {
		return new $class( $name, $args );
	}

	public static function create_category( string $slug, array $args ): WP_Ability_Category {
		return new WP_Ability_Category( $slug, $args );
	}

	public static function create_sentinel(): WP_Filter_Sentinel {
		return new WP_Filter_Sentinel();
	}
}
