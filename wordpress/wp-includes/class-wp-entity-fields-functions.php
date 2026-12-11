<?php
/**
 * Implements the functions in entity-fields.php.
 *
 * @package WordPress
 */

class WP_Entity_Fields_Functions {
	/** @see wp_register_entity_fields() */
	public static function wp_register_entity_fields( $origin, $kind, $name, $fields, $script_module = null ) {
		return WP_Entity_Fields_Registry::get_instance()->register( $origin, $kind, $name, $fields, $script_module );
	}

	/** @see wp_update_entity_fields() */
	public static function wp_update_entity_fields( $origin, $kind, $name, $fields, $script_module = null ) {
		return WP_Entity_Fields_Registry::get_instance()->update( $origin, $kind, $name, $fields, $script_module );
	}

	/** @see wp_unregister_entity_fields() */
	public static function wp_unregister_entity_fields( $kind, $name, $ids = null ) {
		return WP_Entity_Fields_Registry::get_instance()->unregister( $kind, $name, $ids );
	}

	/** @see wp_get_registered_entity_fields() */
	public static function wp_get_registered_entity_fields( $kind, $name ) {
		return WP_Entity_Fields_Registry::get_instance()->get_registered( $kind, $name );
	}

	/** @see wp_get_registered_entity_field_modules() */
	public static function wp_get_registered_entity_field_modules( $kind, $name ) {
		return WP_Entity_Fields_Registry::get_instance()->get_registered_field_modules( $kind, $name );
	}

	/** @see wp_get_all_registered_entity_field_modules() */
	public static function wp_get_all_registered_entity_field_modules() {
		return WP_Entity_Fields_Registry::get_instance()->get_all_registered_field_modules();
	}

	/** @see _wp_add_entity_field_modules_to_editor_script() */
	public static function _wp_add_entity_field_modules_to_editor_script( $scripts = null ) {
		_wp_add_entity_modules_to_editor_script( $scripts, 'wp_get_all_registered_entity_field_modules' );
	}

	/** @see wp_get_entity_field_collection_fields() */
	public static function wp_get_entity_field_collection_fields( $directory ) {
		return WP_Entity_Fields_Registry::get_instance()->get_collection_fields( $directory );
	}

	/** @see wp_register_entity_field_collection() */
	public static function wp_register_entity_field_collection( $directory ) {
		return WP_Entity_Fields_Registry::get_instance()->register_collection( $directory );
	}

	/** @see _wp_preload_entity_fields() */
	public static function _wp_preload_entity_fields( $paths, $context = null ) {
		return _wp_add_entity_preload_paths( $paths, $context, '/wp/v2/entity-fields' );
	}
}
