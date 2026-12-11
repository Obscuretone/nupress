<?php
/**
 * Core Abilities registration.
 *
 * @package WordPress
 * @subpackage Abilities_API
 * @since 6.9.0
 */

declare( strict_types = 1 );

class_exists( 'WP_Abilities_Content' );
class_exists( 'WP_Abilities_Settings' );
class_exists( 'WP_Abilities_Users' );

/**
 * Registers the core ability categories.
 *
 * @since 6.9.0
 * @since 7.2.0 Added the `content` category.
 */
function wp_register_core_ability_categories(): void {
	WP_Abilities_Functions::wp_register_core_ability_categories();
}

/**
 * Registers the default core abilities.
 *
 * @since 6.9.0
 * @since 7.2.0 Added the `core/content-query`, `core/settings-get`, and `core/users-query` abilities.
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 */
function wp_register_core_abilities(): void {
	global $wpdb;

	WP_Abilities_Functions::wp_register_core_abilities( $wpdb );
}
