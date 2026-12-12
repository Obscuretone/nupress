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

	public static function create_settings_abilities(): WP_Abilities_Settings {
		return new WP_Abilities_Settings();
	}

	public static function create_user_abilities(): WP_Abilities_Users {
		return new WP_Abilities_Users();
	}

	public static function create_content_abilities(): WP_Abilities_Content {
		return new WP_Abilities_Content( _wp_compose_instance_dependencies( array( '@key_exists', '@read', '@set', '@unset', 'wp_actions' ) ) );
	}
}
