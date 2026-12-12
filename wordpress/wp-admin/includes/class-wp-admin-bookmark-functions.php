<?php
/**
 * Implements functions declared in bookmark.php.
 *
 * @package WordPress
 */

class WP_Admin_Bookmark_Functions {
	/** @see add_link() */
	public static function add_link( &$request_post, &$wpdb, &$current_link ) {
		return self::edit_link( $request_post, $wpdb, $current_link );
	}

	/** @see edit_link() */
	public static function edit_link( &$request_post, &$wpdb, &$current_link, $link_id = 0 ) {
		if ( ! WP_Capabilities_Functions::current_user_can( 'manage_links' ) ) {
			\wp_die(
				'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
				'<p>' . __( 'Sorry, you are not allowed to edit the links for this site.' ) . '</p>',
				403
			);
		}

		return WP_Bookmark_Transaction::save_form( $request_post, $wpdb, $current_link, $link_id );
	}

	/** @see get_default_link_to_edit() */
	public static function get_default_link_to_edit( &$request_get, ?callable $create_object = null ) {
		$create_object ??= array( WP_Object_Factory::class, 'create_std_class' );

		$link = $create_object();
		if ( isset( $request_get['linkurl'] ) ) {
			$link->link_url = WP_Formatting_Functions::esc_url( WP_Formatting_Functions::wp_unslash( $request_get['linkurl'] ) );
		} else {
			$link->link_url = '';
		}

		if ( isset( $request_get['name'] ) ) {
			$link->link_name = WP_Formatting_Functions::esc_attr( WP_Formatting_Functions::wp_unslash( $request_get['name'] ) );
		} else {
			$link->link_name = '';
		}

		$link->link_visible = 'Y';

		return $link;
	}

	/** @see wp_delete_link() */
	public static function wp_delete_link( &$wpdb, $link_id ) {
		return WP_Bookmark_Transaction::delete( $wpdb, $link_id );
	}

	/** @see wp_get_link_cats() */
	public static function wp_get_link_cats( $link_id = 0 ) {
		$cats = WP_Taxonomy_Functions::wp_get_object_terms( $link_id, 'link_category', array( 'fields' => 'ids' ) );
		if ( WP_Load_Functions::is_wp_error( $cats ) ) {
			return $cats;
		}
		return array_unique( $cats );
	}

	/** @see get_link_to_edit() */
	public static function get_link_to_edit( &$wpdb, &$current_link, $link ) {
		return WP_Bookmark_Functions::get_bookmark( $wpdb, $current_link, $link, OBJECT, 'edit' );
	}

	/** @see wp_insert_link() */
	public static function wp_insert_link( &$wpdb, $linkdata, $wp_error = false, ?callable $create_error = null ) {
		return WP_Bookmark_Transaction::insert( $wpdb, $linkdata, $wp_error, $create_error );
	}

	/** @see wp_set_link_cats() */
	public static function wp_set_link_cats( $link_id = 0, $link_categories = array() ) {
		return WP_Bookmark_Transaction::set_categories( $link_id, $link_categories );
	}

	/** @see wp_update_link() */
	public static function wp_update_link( &$wpdb, &$current_link, $linkdata ) {
		return WP_Bookmark_Transaction::update( $wpdb, $current_link, $linkdata );
	}

	/** @see wp_link_manager_disabled_message() */
	public static function wp_link_manager_disabled_message( &$pagenow ) {
		if ( ! in_array( $pagenow, array( 'link-manager.php', 'link-add.php', 'link.php' ), true ) ) {
			return;
		}

		\add_filter( 'pre_option_link_manager_enabled', '__return_true', 100 );
		$really_can_manage_links = WP_Capabilities_Functions::current_user_can( 'manage_links' );
		\remove_filter( 'pre_option_link_manager_enabled', '__return_true', 100 );

		if ( $really_can_manage_links ) {
			$plugins = WP_Admin_Plugin_Functions::get_plugins();

			if ( empty( $plugins['link-manager/link-manager.php'] ) ) {
				if ( WP_Capabilities_Functions::current_user_can( 'install_plugins' ) ) {
					$install_url = WP_Functions_Functions::wp_nonce_url(
						WP_Link_Template_Functions::self_admin_url( 'update.php?action=install-plugin&plugin=link-manager' ),
						'install-plugin_link-manager'
					);

					\wp_die(
						sprintf(
							/* translators: %s: A link to install the Link Manager plugin. */
							__( 'If you are looking to use the link manager, please install the <a href="%s">Link Manager plugin</a>.' ),
							WP_Formatting_Functions::esc_url( $install_url )
						)
					);
				}
			} elseif ( WP_Admin_Plugin_Functions::is_plugin_inactive( 'link-manager/link-manager.php' ) ) {
				if ( WP_Capabilities_Functions::current_user_can( 'activate_plugins' ) ) {
					$activate_url = WP_Functions_Functions::wp_nonce_url(
						WP_Link_Template_Functions::self_admin_url( 'plugins.php?action=activate&plugin=link-manager/link-manager.php' ),
						'activate-plugin_link-manager/link-manager.php'
					);

					\wp_die(
						sprintf(
							/* translators: %s: A link to activate the Link Manager plugin. */
							__( 'Please activate the <a href="%s">Link Manager plugin</a> to use the link manager.' ),
							WP_Formatting_Functions::esc_url( $activate_url )
						)
					);
				}
			}
		}

		\wp_die( __( 'Sorry, you are not allowed to edit the links for this site.' ) );
	}

	/** Registers the public functions declared by bookmark.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Adds a link using values provided in $_POST.
		 *
		 * @since 2.0.0
		 *
		 * @return int The link ID on success. The value 0 on failure.
		 */
		function add_link() {
			global $wpdb;

			$current_link =& _wp_bookmark_current_link();

			return WP_Admin_Bookmark_Functions::add_link( $_POST, $wpdb, $current_link );
		}

		/**
		 * Updates or inserts a link using values provided in $_POST.
		 *
		 * @since 2.0.0
		 *
		 * @param int $link_id Optional. ID of the link to edit. Default 0.
		 * @return int The link ID on success. The value 0 on failure.
		 */
		function edit_link( $link_id = 0 ) {
			global $wpdb;

			$current_link =& _wp_bookmark_current_link();

			return WP_Admin_Bookmark_Functions::edit_link( $_POST, $wpdb, $current_link, $link_id );
		}

		/**
		 * Retrieves the default link for editing.
		 *
		 * @since 2.0.0
		 *
		 * @return stdClass Default link object.
		 */
		function get_default_link_to_edit() {
			return WP_Admin_Bookmark_Functions::get_default_link_to_edit( $_GET );
		}

		/**
		 * Deletes a specified link from the database.
		 *
		 * @since 2.0.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param int $link_id ID of the link to delete.
		 * @return true Always true.
		 */
		function wp_delete_link( $link_id ) {
			global $wpdb;

			return WP_Admin_Bookmark_Functions::wp_delete_link( $wpdb, $link_id );
		}

		/**
		 * Retrieves the link category IDs associated with the link specified.
		 *
		 * @since 2.1.0
		 *
		 * @param int $link_id Link ID to look up.
		 * @return int[]|WP_Error The IDs of the requested link's categories, or else a WP_Error if the `link_category` taxonomy was unregistered.
		 */
		function wp_get_link_cats( $link_id = 0 ) {
			return WP_Admin_Bookmark_Functions::wp_get_link_cats( $link_id );
		}

		/**
		 * Retrieves link data based on its ID.
		 *
		 * @since 2.0.0
		 *
		 * @param int|stdClass $link Link ID or object to retrieve.
		 * @return object Link object for editing.
		 */
		function get_link_to_edit( $link ) {
			global $wpdb;

			$current_link =& _wp_bookmark_current_link();

			return WP_Admin_Bookmark_Functions::get_link_to_edit( $wpdb, $current_link, $link );
		}

		/**
		 * Inserts a link into the database, or updates an existing link.
		 *
		 * Runs all the necessary sanitizing, provides default values if arguments are missing,
		 * and finally saves the link.
		 *
		 * @since 2.0.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @param array $linkdata {
		 *     Elements that make up the link to insert.
		 *
		 *     @type int    $link_id          Optional. The ID of the existing link if updating.
		 *     @type string $link_url         The URL the link points to.
		 *     @type string $link_name        The title of the link.
		 *     @type string $link_image       Optional. A URL of an image.
		 *     @type string $link_target      Optional. The target element for the anchor tag.
		 *     @type string $link_description Optional. A short description of the link.
		 *     @type string $link_visible     Optional. 'Y' means visible, anything else means not.
		 *     @type int    $link_owner       Optional. A user ID.
		 *     @type int    $link_rating      Optional. A rating for the link.
		 *     @type string $link_rel         Optional. A relationship of the link to you.
		 *     @type string $link_notes       Optional. An extended description of or notes on the link.
		 *     @type string $link_rss         Optional. A URL of an associated RSS feed.
		 *     @type int    $link_category    Optional. The term ID of the link category.
		 *                                    If empty, uses default link category.
		 * }
		 * @param bool  $wp_error Optional. Whether to return a WP_Error object on failure. Default false.
		 * @return int|WP_Error The link ID on success. The value 0 or WP_Error on failure.
		 *
		 * @phpstan-return ( $wp_error is false ? int : int|WP_Error )
		 */
		function wp_insert_link( $linkdata, $wp_error = false ) {
			global $wpdb;

			return WP_Admin_Bookmark_Functions::wp_insert_link( $wpdb, $linkdata, $wp_error );
		}

		/**
		 * Updates link with the specified link categories.
		 *
		 * @since 2.1.0
		 *
		 * @param int   $link_id         ID of the link to update.
		 * @param int[] $link_categories Array of link category IDs to add the link to.
		 */
		function wp_set_link_cats( $link_id = 0, $link_categories = array() ) {
			return WP_Admin_Bookmark_Functions::wp_set_link_cats( $link_id, $link_categories );
		}

		/**
		 * Updates a link in the database.
		 *
		 * @since 2.0.0
		 *
		 * @param array $linkdata Link data to update. See wp_insert_link() for accepted arguments.
		 * @return int The updated link ID on success. The value 0 on failure.
		 */
		function wp_update_link( $linkdata ) {
			global $wpdb;

			$current_link =& _wp_bookmark_current_link();

			return WP_Admin_Bookmark_Functions::wp_update_link( $wpdb, $current_link, $linkdata );
		}

		/**
		 * Outputs the 'disabled' message for the WordPress Link Manager.
		 *
		 * @since 3.5.0
		 * @access private
		 *
		 * @global string $pagenow The filename of the current screen.
		 */
		function wp_link_manager_disabled_message() {
			global $pagenow;

			return WP_Admin_Bookmark_Functions::wp_link_manager_disabled_message( $pagenow );
		}
	}
}
