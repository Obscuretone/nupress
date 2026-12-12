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

		$request_post['link_url']   = WP_Formatting_Functions::esc_url( $request_post['link_url'] );
		$request_post['link_name']  = WP_Formatting_Functions::esc_html( $request_post['link_name'] );
		$request_post['link_image'] = WP_Formatting_Functions::esc_html( $request_post['link_image'] );
		$request_post['link_rss']   = WP_Formatting_Functions::esc_url( $request_post['link_rss'] );
		if ( ! isset( $request_post['link_visible'] ) || 'N' !== $request_post['link_visible'] ) {
			$request_post['link_visible'] = 'Y';
		}

		if ( ! empty( $link_id ) ) {
			$request_post['link_id'] = $link_id;
			return self::wp_update_link( $wpdb, $current_link, $request_post );
		} else {
			return WP_Admin_Bookmark_Functions::wp_insert_link( $wpdb, $request_post );
		}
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
		/**
		 * Fires before a link is deleted.
		 *
		 * @since 2.0.0
		 *
		 * @param int $link_id ID of the link to delete.
		 */
		do_action( 'delete_link', $link_id );

		WP_Taxonomy_Functions::wp_delete_object_term_relationships( $link_id, 'link_category' );

		$wpdb->delete( $wpdb->links, array( 'link_id' => $link_id ) );

		/**
		 * Fires after a link has been deleted.
		 *
		 * @since 2.2.0
		 *
		 * @param int $link_id ID of the deleted link.
		 */
		do_action( 'deleted_link', $link_id );

		WP_Bookmark_Functions::clean_bookmark_cache( $link_id );

		return true;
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
		$create_error ??= array( WP_Error_Factory::class, 'create' );

		$defaults = array(
			'link_id'     => 0,
			'link_name'   => '',
			'link_url'    => '',
			'link_rating' => 0,
		);

		$parsed_args = WP_Functions_Functions::wp_parse_args( $linkdata, $defaults );
		$parsed_args = WP_Formatting_Functions::wp_unslash( WP_Bookmark_Functions::sanitize_bookmark( $parsed_args, 'db' ) );

		$link_id   = $parsed_args['link_id'];
		$link_name = $parsed_args['link_name'];
		$link_url  = $parsed_args['link_url'];

		$update = false;
		if ( ! empty( $link_id ) ) {
			$update = true;
		}

		if ( '' === trim( $link_name ) ) {
			if ( '' !== trim( $link_url ) ) {
				$link_name = $link_url;
			} else {
				return 0;
			}
		}

		if ( '' === trim( $link_url ) ) {
			return 0;
		}

		$link_rating      = ( ! empty( $parsed_args['link_rating'] ) ) ? $parsed_args['link_rating'] : 0;
		$link_image       = ( ! empty( $parsed_args['link_image'] ) ) ? $parsed_args['link_image'] : '';
		$link_target      = ( ! empty( $parsed_args['link_target'] ) ) ? $parsed_args['link_target'] : '';
		$link_visible     = ( ! empty( $parsed_args['link_visible'] ) ) ? $parsed_args['link_visible'] : 'Y';
		$link_owner       = ( ! empty( $parsed_args['link_owner'] ) ) ? $parsed_args['link_owner'] : WP_User_Functions::get_current_user_id();
		$link_notes       = ( ! empty( $parsed_args['link_notes'] ) ) ? $parsed_args['link_notes'] : '';
		$link_description = ( ! empty( $parsed_args['link_description'] ) ) ? $parsed_args['link_description'] : '';
		$link_rss         = ( ! empty( $parsed_args['link_rss'] ) ) ? $parsed_args['link_rss'] : '';
		$link_rel         = ( ! empty( $parsed_args['link_rel'] ) ) ? $parsed_args['link_rel'] : '';
		$link_category    = ( ! empty( $parsed_args['link_category'] ) ) ? $parsed_args['link_category'] : array();
		$link_updated     = gmdate( 'Y-m-d H:i:s', WP_Functions_Functions::current_time( 'timestamp', 0 ) );

		// Make sure we set a valid category.
		if ( ! is_array( $link_category ) || 0 === count( $link_category ) ) {
			$link_category = array( \get_option( 'default_link_category' ) );
		}

		if ( $update ) {
			if ( false === $wpdb->update( $wpdb->links, compact( 'link_url', 'link_name', 'link_image', 'link_target', 'link_description', 'link_visible', 'link_owner', 'link_rating', 'link_rel', 'link_notes', 'link_rss', 'link_updated' ), compact( 'link_id' ) ) ) {
				if ( $wp_error ) {
					return $create_error( 'db_update_error', __( 'Could not update link in the database.' ), $wpdb->last_error );
				} else {
					return 0;
				}
			}
		} else {
			if ( false === $wpdb->insert( $wpdb->links, compact( 'link_url', 'link_name', 'link_image', 'link_target', 'link_description', 'link_visible', 'link_owner', 'link_rating', 'link_rel', 'link_notes', 'link_rss', 'link_updated' ) ) ) {
				if ( $wp_error ) {
					return $create_error( 'db_insert_error', __( 'Could not insert link into the database.' ), $wpdb->last_error );
				} else {
					return 0;
				}
			}
			$link_id = (int) $wpdb->insert_id;
		}

		WP_Admin_Bookmark_Functions::wp_set_link_cats( $link_id, $link_category );

		if ( $update ) {
			/**
			 * Fires after a link was updated in the database.
			 *
			 * @since 2.0.0
			 *
			 * @param int $link_id ID of the link that was updated.
			 */
			do_action( 'edit_link', $link_id );
		} else {
			/**
			 * Fires after a link was added to the database.
			 *
			 * @since 2.0.0
			 *
			 * @param int $link_id ID of the link that was added.
			 */
			do_action( 'add_link', $link_id );
		}
		WP_Bookmark_Functions::clean_bookmark_cache( $link_id );

		return $link_id;
	}

	/** @see wp_set_link_cats() */
	public static function wp_set_link_cats( $link_id = 0, $link_categories = array() ) {
		// If $link_categories isn't already an array, make it one:
		if ( ! is_array( $link_categories ) || 0 === count( $link_categories ) ) {
			$link_categories = array( \get_option( 'default_link_category' ) );
		}

		$link_categories = array_map( 'intval', $link_categories );
		$link_categories = array_unique( $link_categories );

		\wp_set_object_terms( $link_id, $link_categories, 'link_category' );

		WP_Bookmark_Functions::clean_bookmark_cache( $link_id );
	}

	/** @see wp_update_link() */
	public static function wp_update_link( &$wpdb, &$current_link, $linkdata ) {
		$link_id = (int) $linkdata['link_id'];

		$link = WP_Bookmark_Functions::get_bookmark( $wpdb, $current_link, $link_id, ARRAY_A );

		// Escape data pulled from DB.
		$link = WP_Formatting_Functions::wp_slash( $link );

		// Passed link category list overwrites existing category list if not empty.
		if ( isset( $linkdata['link_category'] ) && is_array( $linkdata['link_category'] )
			&& count( $linkdata['link_category'] ) > 0
		) {
			$link_cats = $linkdata['link_category'];
		} else {
			$link_cats = $link['link_category'];
		}

		// Merge old and new fields with new fields overwriting old ones.
		$linkdata                  = array_merge( $link, $linkdata );
		$linkdata['link_category'] = $link_cats;

		return self::wp_insert_link( $wpdb, $linkdata );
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
