<?php
/**
 * Registers the fields of WordPress core through the Entity fields API, like a
 * plugin registers its own.
 *
 * The default fields every post type derives from its supports are
 * registered in code, see wp_register_core_post_type_supports_fields(). Their
 * definitions are the `field.php` files of the `post_type_supports` folder. The
 * post types whose fields differ from the defaults unregister the ones they
 * do not get, as a plugin would, see wp_register_core_field_collections().
 *
 * The fields of a single entity, a post type or the site, are declarative
 * collections, the other folders next to this file, see
 * wp_register_entity_field_collection() for their format.
 *
 * @package WordPress
 */

/**
 * Registers the default fields of each post type exposed in the REST API,
 * from what it supports, or whatever it supports:
 *
 * - `author`, for the post types supporting `author`.
 * - `comment_status`, for the post types supporting `comments`.
 * - `date`, for every post type but the design ones.
 * - `discussion`, for the post types supporting `comments` or `trackbacks`.
 * - `excerpt`, for the post types supporting `excerpt`.
 * - `featured_media`, for the post types supporting `thumbnail` when the
 *   theme supports post thumbnails for them.
 * - `format`, for the post types supporting `post-formats` when the theme
 *   supports post formats.
 * - `last_edited_date`, for every post type.
 * - `notesCount`, for the post types whose `editor` support has the `notes`
 *   argument.
 * - `parent`, for hierarchical post types supporting `page-attributes`.
 * - `password`, for every post type but the design ones.
 * - `ping_status`, for the post types supporting `trackbacks`.
 * - `post-content-info`, for the post types supporting `editor`.
 * - `publish_date`, for every post type but the design ones.
 * - `scheduled_date`, for every post type but the design ones.
 * - `slug`, for the viewable post types but the design ones.
 * - `status`, for every post type but the design ones.
 * - `sticky`, for posts, the only post type with sticky posts.
 * - `template`, for every post type but the design ones.
 * - `title`, for the post types supporting `title`.
 *
 * It makes no exception for any post type: the fields a post type does not
 * get are unregistered afterwards, see wp_register_core_field_collections().
 *
 * Only some fields have JavaScript parts, but every field is registered
 * with the script module of the folder: a post type supporting only
 * comments or notes lists the module too, which is small.
 *
 * @since 7.2.0
 */
function wp_register_core_post_type_supports_fields() {
	return WP_Build_Scripts_Core_Fields_Index_Functions::wp_register_core_post_type_supports_fields();
}

/**
 * Registers the fields of WordPress core: the defaults first, without the
 * ones the core post types do not get, then the collections of single post
 * types, then the collection of the site.
 *
 * Hooked at priority 0, so a plugin hooking `wp_entity_fields_api_init` at the
 * default priority sees the core fields registered, and can update or
 * unregister them.
 *
 * @since 7.2.0
 */
function wp_register_core_field_collections() {
	return WP_Build_Scripts_Core_Fields_Index_Functions::wp_register_core_field_collections();
}
WP_Plugin_Functions::add_action( 'wp_entity_fields_api_init', 'wp_register_core_field_collections', 0 );
