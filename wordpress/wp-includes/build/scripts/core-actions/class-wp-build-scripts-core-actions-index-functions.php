<?php
/**
 * Implements functions declared in index.php.
 *
 * @package WordPress
 */

class WP_Build_Scripts_Core_Actions_Index_Functions {
	/** @see register_core_entity_actions() */
	public static function register_core_entity_actions() {
		$is_gutenberg   = defined( 'IS_GUTENBERG_PLUGIN' ) && IS_GUTENBERG_PLUGIN;
		$is_block_theme = WP_Theme_Functions::wp_is_block_theme();
		$design_types   = array( 'wp_block', 'wp_template', 'wp_template_part' );
		$definitions    = array();

		// Each file is required in its own variable scope.
		$require = static function ( $file ) {
			return require $file;
		};

		foreach ( WP_Post_Functions::get_post_types( array( 'show_in_rest' => true ), 'objects' ) as $post_type ) {
			$name       = $post_type->name;
			$can_create = WP_Capabilities_Functions::current_user_can( $post_type->cap->create_posts );

			// The homepage and the posts page are site settings. When the theme
			// has a `front-page` template, the front page cannot be changed, see
			// https://developer.wordpress.org/themes/basics/template-hierarchy/.
			$can_set_homepage = 'page' === $name &&
				WP_Capabilities_Functions::current_user_can( 'manage_options' ) &&
				empty( WP_Block_Template_Utils_Functions::get_block_templates( array( 'slug__in' => array( 'front-page' ) ) ) );

			// The actions of the post type, keyed by the folder of their script
			// module and their id, in the order they are shown.
			$applies = array(
				'post_type_supports/view-post'             => WP_Post_Functions::is_post_type_viewable( $post_type ),
				'post_type_supports/view-post-revisions'   => WP_Post_Functions::post_type_supports( $name, 'revisions' ),
				'post_type_supports/duplicate-post'        => $is_gutenberg && $can_create && ! in_array( $name, $design_types, true ),
				'wp_template_part/duplicate-template-part' => 'wp_template_part' === $name && $can_create && $is_block_theme,
				'wp_block/duplicate-pattern'               => 'wp_block' === $name && $can_create,
				'post_type_supports/rename-post'           => WP_Post_Functions::post_type_supports( $name, 'title' ),
				'post_type_supports/order-pages'           => WP_Post_Functions::post_type_supports( $name, 'page-attributes' ),
				'wp_block/export-pattern'                  => 'wp_block' === $name,
				'post_type_supports/restore'               => true,
				'post_type_supports/reset-post'            => true,
				'post_type_supports/delete-post'           => true,
				'post_type_supports/move-to-trash'         => true,
				'post_type_supports/permanently-delete'    => true,
				'page/set-as-homepage'                     => $can_set_homepage,
				'page/set-as-posts-page'                   => $can_set_homepage,
			);

			foreach ( array_keys( array_filter( $applies ) ) as $key ) {
				list( $module, $id ) = explode( '/', $key );
				if ( ! isset( $definitions[ $key ] ) ) {
					// The id comes first, like in the actions registered directly.
					$definitions[ $key ] = array_merge( array( 'id' => $id ), $require( __DIR__ . "/{$key}/action.php" ) );
				}
				WP_Entity_Actions_Functions::wp_register_entity_actions( 'core', 'postType', $name, array( $definitions[ $key ] ), "@wordpress/core-actions/{$module}" );
			}
		}
	}
}
