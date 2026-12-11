<?php
/**
 * Entity view configuration API.
 *
 * Builds the default view configuration for an entity and exposes it through
 * the dynamic `get_entity_view_config_{$kind}_{$name}` filter so core and third
 * parties can provide the configuration for a specific entity. The dynamic
 * portions of the hook name are lowercased, e.g.
 * `get_entity_view_config_posttype_page` for the `page` post type.
 *
 * @package WordPress
 * @since 7.1.0
 */

/**
 * Builds the name of the dynamic filter that provides the view configuration
 * for an entity.
 *
 * The entity kind and name are embedded in the hook name lowercased, so the
 * hook follows the WordPress convention of lowercase hook names regardless of
 * how the entity identifiers are spelled: the `postType`/`page` entity maps to
 * the `get_entity_view_config_posttype_page` hook.
 *
 * @since 7.1.0
 *
 * @param string $kind The entity kind (e.g. `postType`).
 * @param string $name The entity name (e.g. `page`).
 * @return string The filter name.
 */
function wp_get_entity_view_config_hook_name( $kind, $name ) {
	return WP_View_Config_Functions::wp_get_entity_view_config_hook_name( $kind, $name );
}

/**
 * Builds the default `form` configuration for post types that don't provide their own.
 *
 * It is a sensible default for `post`, `page`, and custom post types alike rather
 * than being tailored per type. Post types that need a different shape can replace
 * it entirely with a dedicated `form` through their own filter callback.
 *
 * It is intentionally NOT gated by `supports`. The registered fields are the
 * single source of truth for what applies: each field is registered for a post
 * type based on its `supports` (and related flags such as `theme_supports`), and
 * the editor drops any form field whose definition is absent or whose `isVisible`
 * returns `false`.
 *
 * @since 7.1.0
 * @since 7.2.0 Shows a placeholder for an empty excerpt and a missing author,
 *              and summarizes the `date` panel with the `publish_date` field.
 *
 * @return array The default form configuration.
 */
function _wp_get_default_posttype_form() {
	return WP_View_Config_Functions::_wp_get_default_posttype_form();
}

/**
 * Returns the view configuration for the given entity.
 *
 * Builds the default configuration shared by all entities and then exposes it
 * through the dynamic `get_entity_view_config_{$kind}_{$name}` filter — with the
 * dynamic portions lowercased, see wp_get_entity_view_config_hook_name()
 * — so that core and third parties can provide the configuration for a
 * specific entity.
 *
 * @since 7.1.0
 *
 * @param string $kind The entity kind (e.g. `postType`).
 * @param string $name The entity name (e.g. `page`).
 * @return array {
 *     The view configuration for the entity.
 *
 *     @type array $default_view    Default view configuration.
 *     @type array $default_layouts Default layouts configuration.
 *     @type array $view_list       List of available views.
 *     @type array $form            Form configuration.
 * }
 */
function wp_get_entity_view_config( $kind, $name ) {
	return WP_View_Config_Functions::wp_get_entity_view_config( $kind, $name );
}

/**
 * Provides the view configuration for the `page` post type.
 *
 * @since 7.1.0
 *
 * @param WP_View_Config_Data $data The view configuration container for the entity.
 * @return WP_View_Config_Data The updated view configuration container.
 */
function _wp_get_entity_view_config_posttype_page( $data ) {
	return WP_View_Config_Functions::_wp_get_entity_view_config_posttype_page( $data );
}

/**
 * Provides the view configuration for the `wp_block` post type.
 *
 * @since 7.1.0
 * @since 7.2.0 Shows a placeholder for an empty excerpt.
 *
 * @param WP_View_Config_Data $data The view configuration container for the entity.
 * @return WP_View_Config_Data The updated view configuration container.
 */
function _wp_get_entity_view_config_posttype_wp_block( $data ) {
	return WP_View_Config_Functions::_wp_get_entity_view_config_posttype_wp_block( $data );
}

/**
 * Provides the view configuration for the `wp_template_part` post type.
 *
 * @since 7.1.0
 *
 * @param WP_View_Config_Data $data The view configuration container for the entity.
 * @return WP_View_Config_Data The updated view configuration container.
 */
function _wp_get_entity_view_config_posttype_wp_template_part( $data ) {
	return WP_View_Config_Functions::_wp_get_entity_view_config_posttype_wp_template_part( $data );
}

/**
 * Provides the view configuration for the `wp_template` post type.
 *
 * @since 7.1.0
 * @since 7.2.0 Shows a placeholder for an empty description.
 *
 * @param WP_View_Config_Data $data The view configuration container for the entity.
 * @return WP_View_Config_Data The updated view configuration container.
 */
function _wp_get_entity_view_config_posttype_wp_template( $data ) {
	return WP_View_Config_Functions::_wp_get_entity_view_config_posttype_wp_template( $data );
}

/**
 * Provides the view configuration for the `attachment` post type.
 *
 * An attachment is edited through a form (the media editor) that shares
 * nothing with the default post type form, so the `form` is replaced: the
 * editable fields first, in a regular layout, then the metadata and the file
 * information, in panels. The generic `default_view`, `default_layouts`, and
 * `view_list` built by wp_get_entity_view_config() are left untouched.
 *
 * @since 7.2.0
 *
 * @param WP_View_Config_Data $data The view configuration container for the entity.
 * @return WP_View_Config_Data The updated view configuration container.
 */
function _wp_get_entity_view_config_posttype_attachment( $data ) {
	return WP_View_Config_Functions::_wp_get_entity_view_config_posttype_attachment( $data );
}

/**
 * Provides the view configuration for the `root`/`site` entity.
 *
 * The site settings are a singleton record edited through a form (the site
 * editor's Identity screen) rather than listed in a view, so only the `form`
 * is defined here. The generic `default_view`, `default_layouts`, and
 * `view_list` built by wp_get_entity_view_config() are left untouched.
 *
 * @since 7.2.0
 *
 * @param WP_View_Config_Data $data The view configuration container for the entity.
 * @return WP_View_Config_Data The updated view configuration container.
 */
function _wp_get_entity_view_config_root_site( $data ) {
	return WP_View_Config_Functions::_wp_get_entity_view_config_root_site( $data );
}
