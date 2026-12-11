<?php
/**
 * Implements functions declared in index.php.
 *
 * @package WordPress
 */

class WP_Build_Scripts_Core_Fields_Index_Functions {
	/** @see wp_register_core_post_type_supports_fields() */
	public static function wp_register_core_post_type_supports_fields() {
		$definitions = WP_Entity_Fields_Functions::wp_get_entity_field_collection_fields( __DIR__ . '/post_type_supports' );

		foreach ( WP_Post_Functions::get_post_types( array( 'show_in_rest' => true ) ) as $post_type ) {
			// WordPress stores the arguments of a support as a list of argument
			// arrays, and a support without arguments as `true`.
			$editor = WP_Post_Functions::get_all_post_type_supports( $post_type )['editor'] ?? null;

			$applies = array(
				'author'            => WP_Post_Functions::post_type_supports( $post_type, 'author' ),
				'comment_status'    => WP_Post_Functions::post_type_supports( $post_type, 'comments' ),
				'date'              => true,
				'discussion'        => WP_Post_Functions::post_type_supports( $post_type, 'comments' ) || WP_Post_Functions::post_type_supports( $post_type, 'trackbacks' ),
				'excerpt'           => WP_Post_Functions::post_type_supports( $post_type, 'excerpt' ),
				'featured_media'    => WP_Post_Functions::post_type_supports( $post_type, 'thumbnail' ) && WP_Theme_Functions::current_theme_supports( 'post-thumbnails', $post_type ),
				'format'            => WP_Post_Functions::post_type_supports( $post_type, 'post-formats' ) && WP_Theme_Functions::current_theme_supports( 'post-formats' ),
				'last_edited_date'  => true,
				'notesCount'        => is_array( $editor ) && (bool) array_filter( array_column( $editor, 'notes' ) ),
				'parent'            => WP_Post_Functions::is_post_type_hierarchical( $post_type ) && WP_Post_Functions::post_type_supports( $post_type, 'page-attributes' ),
				'password'          => true,
				'ping_status'       => WP_Post_Functions::post_type_supports( $post_type, 'trackbacks' ),
				'post-content-info' => WP_Post_Functions::post_type_supports( $post_type, 'editor' ),
				'publish_date'      => true,
				'scheduled_date'    => true,
				'slug'              => WP_Post_Functions::is_post_type_viewable( $post_type ),
				'status'            => true,
				'sticky'            => 'post' === $post_type,
				'template'          => true,
				'title'             => WP_Post_Functions::post_type_supports( $post_type, 'title' ),
			);

			// Keeps the alphabetical order of the folders.
			$fields = array_values( array_intersect_key( $definitions, array_filter( $applies ) ) );
			if ( $fields ) {
				WP_Entity_Fields_Functions::wp_register_entity_fields( 'core', 'postType', $post_type, $fields, '@wordpress/core-fields/post_type_supports' );
			}
		}
	}

	/** @see wp_register_core_field_collections() */
	public static function wp_register_core_field_collections() {
		// Defaults registered for all post types based on their supports.
		WP_Build_Scripts_Core_Fields_Index_Functions::wp_register_core_post_type_supports_fields();

		// page: unregister unwanted default fields, and register its own.
		WP_Entity_Fields_Functions::wp_unregister_entity_fields( 'postType', 'page', array( 'title' ) );
		WP_Entity_Fields_Functions::wp_register_entity_field_collection( __DIR__ . '/page' );

		// wp_template: unregister unwanted default fields, and register its own.
		WP_Entity_Fields_Functions::wp_unregister_entity_fields( 'postType', 'wp_template', array( 'author', 'date', 'excerpt', 'password', 'post-content-info', 'publish_date', 'scheduled_date', 'slug', 'status', 'template', 'title' ) );
		WP_Entity_Fields_Functions::wp_register_entity_field_collection( __DIR__ . '/wp_template' );

		// wp_template_part: unregister unwanted default fields, and register its own.
		WP_Entity_Fields_Functions::wp_unregister_entity_fields( 'postType', 'wp_template_part', array( 'author', 'date', 'excerpt', 'password', 'post-content-info', 'publish_date', 'scheduled_date', 'slug', 'status', 'template', 'title' ) );
		WP_Entity_Fields_Functions::wp_register_entity_field_collection( __DIR__ . '/wp_template_part' );

		// wp_block: unregister unwanted default fields, and register its own.
		WP_Entity_Fields_Functions::wp_unregister_entity_fields( 'postType', 'wp_block', array( 'date', 'excerpt', 'password', 'publish_date', 'scheduled_date', 'slug', 'status', 'template', 'title' ) );
		WP_Entity_Fields_Functions::wp_register_entity_field_collection( __DIR__ . '/wp_block' );
		// Patterns are sorted client-side, where the author's ID isn't a useful
		// order, like the template authors.
		if ( WP_Post_Functions::post_type_supports( 'wp_block', 'author' ) ) {
			WP_Entity_Fields_Functions::wp_update_entity_fields(
				'core',
				'postType',
				'wp_block',
				array(
					array(
						'id'            => 'author',
						'enableSorting' => false,
					),
				)
			);
		}

		// attachment: unregister all default fields, and register its own.
		WP_Entity_Fields_Functions::wp_unregister_entity_fields( 'postType', 'attachment' );
		WP_Entity_Fields_Functions::wp_register_entity_field_collection( __DIR__ . '/attachment' );

		// wp_navigation: unregister unwanted default fields.
		WP_Entity_Fields_Functions::wp_unregister_entity_fields( 'postType', 'wp_navigation', array( 'date', 'password', 'post-content-info', 'publish_date', 'scheduled_date', 'slug', 'status', 'template' ) );

		// Register fields for root/site (entity/kind).
		WP_Entity_Fields_Functions::wp_register_entity_field_collection( __DIR__ . '/root_site' );
	}
}
