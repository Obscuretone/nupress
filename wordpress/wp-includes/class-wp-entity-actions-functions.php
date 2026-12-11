<?php
/**
 * Implements the functions in entity-actions.php.
 *
 * @package WordPress
 */

class WP_Entity_Actions_Functions {
	/** @see wp_register_entity_actions() */
	public static function wp_register_entity_actions( $origin, $kind, $name, $actions, $script_module = null ) {
		return WP_Entity_Actions_Registry::get_instance()->register( $origin, $kind, $name, $actions, $script_module );
	}

	/** @see wp_unregister_entity_actions() */
	public static function wp_unregister_entity_actions( $kind, $name, $ids = null ) {
		return WP_Entity_Actions_Registry::get_instance()->unregister( $kind, $name, $ids );
	}

	/** @see wp_get_registered_entity_actions() */
	public static function wp_get_registered_entity_actions( $kind, $name ) {
		return WP_Entity_Actions_Registry::get_instance()->get_registered( $kind, $name );
	}

	/** @see wp_get_registered_entity_action_modules() */
	public static function wp_get_registered_entity_action_modules( $kind, $name ) {
		return WP_Entity_Actions_Registry::get_instance()->get_registered_action_modules( $kind, $name );
	}

	/** @see wp_get_all_registered_entity_action_modules() */
	public static function wp_get_all_registered_entity_action_modules() {
		return WP_Entity_Actions_Registry::get_instance()->get_all_registered_action_modules();
	}

	/** @see _wp_add_entity_action_modules_to_editor_script() */
	public static function _wp_add_entity_action_modules_to_editor_script( $scripts = null ) {
		_wp_add_entity_modules_to_editor_script( $scripts, 'wp_get_all_registered_entity_action_modules' );
	}

	/** @see _wp_preload_entity_actions() */
	public static function _wp_preload_entity_actions( $paths, $context = null ) {
		return _wp_add_entity_preload_paths( $paths, $context, '/wp/v2/entity-actions' );
	}
}
