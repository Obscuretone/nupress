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
		WP_Entity_Utils_Functions::_wp_add_entity_modules_to_editor_script( $scripts, 'wp_get_all_registered_entity_field_modules' );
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
		return WP_Entity_Utils_Functions::_wp_add_entity_preload_paths( $paths, $context, '/wp/v2/entity-fields' );
	}

	/** Registers the public functions declared by entity-fields.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Registers fields for an entity, see
		 * {@see WP_Entity_Fields_Registry::register()}.
		 *
		 * It only runs on the `wp_entity_fields_api_init` action.
		 *
		 * @since 7.2.0
		 *
		 * @param string      $origin        Who registers the fields: `core`, or
		 *                                   the slug of the plugin or theme.
		 * @param string      $kind          The entity kind (e.g. `postType`).
		 * @param string      $name          The entity name (e.g. `page`).
		 * @param array[]     $fields        The list of field definitions, each with an `id`.
		 * @param string|null $script_module The id of the script module providing
		 *                                   the JavaScript parts of the fields, if any.
		 * @return string[] The ids of the fields registered, in the order of the
		 *                  call. Empty when none is.
		 */
		function wp_register_entity_fields( $origin, $kind, $name, $fields, $script_module = null ) {
			return WP_Entity_Fields_Functions::wp_register_entity_fields( $origin, $kind, $name, $fields, $script_module );
		}

		/**
		 * Updates registered fields of an entity, see
		 * {@see WP_Entity_Fields_Registry::update()}.
		 *
		 * It only runs on the `wp_entity_fields_api_init` action.
		 *
		 * @since 7.2.0
		 *
		 * @param string      $origin        Who updates the fields: `core`, or
		 *                                   the slug of the plugin or theme.
		 * @param string      $kind          The entity kind (e.g. `postType`).
		 * @param string      $name          The entity name (e.g. `page`).
		 * @param array[]     $fields        The list of partial field definitions,
		 *                                   each with the `id` of a registered field.
		 * @param string|null $script_module The id of the script module providing
		 *                                   the JavaScript parts of the fields, if any.
		 * @return string[] The ids of the fields updated, in the order of the
		 *                  call. Empty when none is.
		 */
		function wp_update_entity_fields( $origin, $kind, $name, $fields, $script_module = null ) {
			return WP_Entity_Fields_Functions::wp_update_entity_fields( $origin, $kind, $name, $fields, $script_module );
		}

		/**
		 * Unregisters fields of an entity, see
		 * {@see WP_Entity_Fields_Registry::unregister()}.
		 *
		 * It only runs on the `wp_entity_fields_api_init` action.
		 *
		 * @since 7.2.0
		 *
		 * @param string        $kind The entity kind (e.g. `postType`).
		 * @param string        $name The entity name (e.g. `page`).
		 * @param string[]|null $ids  The ids of the fields to unregister. Default
		 *                            null, every field of the entity.
		 * @return array[] The list of the definitions unregistered, in
		 *                 registration order. Empty when none is.
		 */
		function wp_unregister_entity_fields( $kind, $name, $ids = null ) {
			return WP_Entity_Fields_Functions::wp_unregister_entity_fields( $kind, $name, $ids );
		}

		/**
		 * Returns the fields registered for the given entity.
		 *
		 * @since 7.2.0
		 *
		 * @param string $kind The entity kind (e.g. `postType`).
		 * @param string $name The entity name (e.g. `page`).
		 * @return array[] The list of registered field definitions, in registration
		 *                 order. Empty until the `init` action has completed: a
		 *                 read before then is refused.
		 */
		function wp_get_registered_entity_fields( $kind, $name ) {
			return WP_Entity_Fields_Functions::wp_get_registered_entity_fields( $kind, $name );
		}

		/**
		 * Returns the script modules registered for the given entity.
		 *
		 * @since 7.2.0
		 *
		 * @param string $kind The entity kind (e.g. `postType`).
		 * @param string $name The entity name (e.g. `page`).
		 * @return array[] {
		 *     The script modules, in registration order. Empty until the `init`
		 *     action has completed: a read before then is refused.
		 *
		 *     @type array ...$0 {
		 *         @type string   $id     The id of the script module.
		 *         @type string[] $fields The ids of the fields the module applies to,
		 *                                in registration order.
		 *     }
		 * }
		 */
		function wp_get_registered_entity_field_modules( $kind, $name ) {
			return WP_Entity_Fields_Functions::wp_get_registered_entity_field_modules( $kind, $name );
		}

		/**
		 * Returns the ids of all script modules registered for any entity.
		 *
		 * @since 7.2.0
		 *
		 * @return array<string, array<string, string[]>> The lists of module ids,
		 *                                                keyed by kind, then by
		 *                                                name. Empty until the
		 *                                                `init` action has
		 *                                                completed: a read before
		 *                                                then is refused.
		 */
		function wp_get_all_registered_entity_field_modules() {
			return WP_Entity_Fields_Functions::wp_get_all_registered_entity_field_modules();
		}

		/**
		 * Declares the script modules of the entity fields as dependencies of the
		 * editor script, see _wp_add_entity_modules_to_editor_script().
		 *
		 * The fields are loaded by the editor package, see
		 * packages/editor/src/dataviews/store/private-resolvers.ts in Gutenberg, which
		 * means any screen that wants to use this mechanism needs to load the editor
		 * script.
		 *
		 * It is hooked to `admin_footer` without arguments, so the global scripts
		 * registry is used. In other scenarios (tests), the scripts are given directly.
		 *
		 * @since 7.2.0
		 * @access private
		 *
		 * @param WP_Scripts|null $scripts Optional. The scripts registry. Default null,
		 *                                 the global one.
		 */
		function _wp_add_entity_field_modules_to_editor_script( $scripts = null ) {
			return WP_Entity_Fields_Functions::_wp_add_entity_field_modules_to_editor_script( $scripts );
		}

		/**
		 * Returns the fields of a field collection, see
		 * {@see WP_Entity_Fields_Registry::get_collection_fields()}.
		 *
		 * @since 7.2.0
		 *
		 * @param string $directory The directory of the collection.
		 * @return array<string, array> The fields of the collection, keyed by id, in
		 *                              the alphabetical order of their folders.
		 */
		function wp_get_entity_field_collection_fields( $directory ) {
			return WP_Entity_Fields_Functions::wp_get_entity_field_collection_fields( $directory );
		}

		/**
		 * Registers the fields of a field collection, see
		 * {@see WP_Entity_Fields_Registry::register_collection()} for the format of a
		 * collection.
		 *
		 * Like wp_register_entity_fields(), it only runs on the `wp_entity_fields_api_init`
		 * action.
		 *
		 * @since 7.2.0
		 *
		 * @param string $directory The directory of the collection.
		 * @return bool Whether the collection is valid and all of its fields are
		 *              registered. True as well when it has no fields.
		 */
		function wp_register_entity_field_collection( $directory ) {
			return WP_Entity_Fields_Functions::wp_register_entity_field_collection( $directory );
		}

		/**
		 * Preloads the fields of the post types the editors list.
		 *
		 * The editors read them from the `/wp/v2/entity-fields` route, see `useFields`
		 * in packages/editor/src/dataviews/fields-loader/index.ts in Gutenberg. The
		 * post editor reads those of the edited post in the post summary of its
		 * inspector. The site editor reads those of the edited post, if any, and of
		 * the post types of the screen it opens on. A path must match the request of
		 * the `getFieldsConfig` core data resolver, see
		 * packages/core-data/src/resolvers.js in Gutenberg.
		 *
		 * @since 7.2.0
		 * @access private
		 *
		 * @param mixed $paths   REST API paths to preload.
		 * @param mixed $context Optional. Block editor context. Default null.
		 * @return mixed Filtered preload paths. See _wp_add_entity_preload_paths().
		 */
		function _wp_preload_entity_fields( $paths, $context = null ) {
			return WP_Entity_Fields_Functions::_wp_preload_entity_fields( $paths, $context );
		}
	}
}
