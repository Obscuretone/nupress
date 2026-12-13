<?php
/**
 * Composes WordPress controllers at their page entry points.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Page_Controller_Factories {
	public static function for_page( string $page, string $id, ?Closure $resolve = null ): Closure {
		return $resolve?->__invoke( $page ) ?? self::get( $id );
	}

	public static function get( string $id ): Closure {
		static $factories = null;
		$factories ??= self::public_factories() + self::admin_factories();

		return $factories[ $id ] ?? throw new InvalidArgumentException( "Unknown page controller: $id" );
	}

	/** @return array<string, Closure> */
	private static function public_factories(): array {
		return array(
			'activate'      => static fn ( array $query, array $post, array $cookies, string $cookie_name, string $cookie_path ) =>
				new WP_Activate_Page_Controller( $query, $post, $cookies, $cookie_name, $cookie_path, \wpmu_activate_signup( ... ) ),
			'comments-post' => static fn ( array &$post ) =>
				new WP_Comments_Post_Page_Controller( $post, WP_Comment_Functions::wp_handle_comment_submission( ... ), wp_get_current_user( ... ) ),
			'links-opml'    => static fn ( array $query ) =>
				new WP_Links_Opml_Page_Controller( $query, WP_Category_Functions::get_categories( ... ), get_bookmarks( ... ) ),
			'post-by-email' => static fn ( $interval ) => new WP_Mail_Page_Controller( $interval, WP_Mail_Factory::create_pop3( ... ) ),
			'signup'        => static fn ( array &$post ) => new WP_Signup_Page_Controller( $post ),
			'trackback'     => static fn ( array $query, array $post, string $request_uri ) =>
				new WP_Trackback_Page_Controller( $query, $post, $request_uri, WP_Page_Wp_Trackback_Functions::trackback_response( ... ) ),
			'xmlrpc'        => static fn () => new WP_Xmlrpc_Page_Controller( \get_option( ... ), WP_XMLRPC_Factory::create_server( ... ) ),
		);
	}

	/** @return array<string, Closure> */
	private static function admin_factories(): array {
		return array(
			'admin-async-upload' => static fn ( array $request, array $files ) => new WP_Admin_Async_Upload_Page_Controller(
				$request,
				$files,
				WP_Capabilities_Functions::current_user_can( ... ),
				\get_post( ... ),
				check_admin_referer( ... ),
				\media_handle_upload( ... ),
				static fn () => $_FILES
			),
			'admin-authorize-application' => static fn () => new WP_Admin_Authorize_Application_Page_Controller(
				check_admin_referer( ... ),
				WP_Application_Passwords::create_new_application_password( ... )
			),
			'admin-comment' => static fn ( array $request, array $post ) => new WP_Admin_Comment_Page_Controller(
				$request,
				$post,
				check_admin_referer( ... ),
				\get_comment( ... ),
				WP_Capabilities_Functions::current_user_can( ... ),
				\edit_comment( ... ),
				static fn () => $_POST
			),
			'admin-comments-list' => static fn () => new WP_Admin_Comments_List_Page_Controller( check_admin_referer( ... ) ),
			'admin-customizer' => static fn () => new WP_Admin_Customizer_Page_Controller(),
			'admin-database-upgrade' => static fn () => new WP_Admin_Database_Upgrade_Page_Controller( wp_upgrade( ... ) ),
			'admin-export' => static fn () => new WP_Admin_Export_Page_Controller( \export_wp( ... ) ),
			'admin-file-editor' => static fn () => new WP_Admin_File_Editor_Page_Controller(
				\wp_edit_theme_plugin_file( ... ),
				check_ajax_referer( ... )
			),
			'admin-import' => static fn () => new WP_Admin_Import_Page_Controller( \get_importers( ... ) ),
			'admin-install' => static fn () => new WP_Admin_Install_Page_Controller( display_setup_form( ... ), wp_install( ... ) ),
			'admin-link' => static fn ( string $action, string $list_url, array $query, array $post ) => new WP_Admin_Link_Page_Controller(
				$action,
				$list_url,
				$query,
				$post,
				check_admin_referer( ... ),
				add_link( ... )
			),
			'admin-links-list' => static fn () => new WP_Admin_Links_List_Page_Controller( check_admin_referer( ... ) ),
			'admin-media-library' => static fn () => new WP_Admin_Media_Library_Page_Controller( check_admin_referer( ... ) ),
			'admin-media-new' => static fn ( array $request, array $post, array $files ) => new WP_Admin_Media_New_Page_Controller(
				$request,
				$post,
				$files,
				WP_Capabilities_Functions::current_user_can( ... ),
				\get_post( ... )
			),
			'admin-ms-delete-site' => static fn () => new WP_Admin_MS_Delete_Site_Page_Controller(
				WP_Admin_MS_Functions::wpmu_delete_blog( ... ),
				check_admin_referer( ... )
			),
			'admin-my-sites' => static fn () => new WP_Admin_My_Sites_Page_Controller(
				check_admin_referer( ... ),
				WP_MS_Site_Functions::get_site( ... ),
				WP_User_Functions::update_user_meta( ... )
			),
			'admin-nav-menus' => static fn () => new WP_Admin_Nav_Menus_Page_Controller( check_admin_referer( ... ) ),
			'admin-network-settings' => static fn ( array &$post ) => new WP_Admin_Network_Settings_Page_Controller(
				$post,
				check_admin_referer( ... ),
				WP_Option_Functions::update_site_option( ... )
			),
			'admin-network-setup' => static fn () => new WP_Admin_Network_Setup_Page_Controller(
				\network_domain_check( ... ),
				WP_Admin_Network_Functions::get_clean_basedomain( ... ),
				static function () {
					install_network();
				},
				static function ( ...$args ) {
					return \populate_network( ...$args );
				}
			),
			'admin-network-site-info' => static fn () => new WP_Admin_Network_Site_Info_Page_Controller( check_admin_referer( ... ) ),
			'admin-network-site-new' => static fn ( array &$post ) => new WP_Admin_Network_Site_New_Page_Controller(
				$post,
				check_admin_referer( ... ),
				WP_MS_Functions_Functions::wpmu_create_blog( ... )
			),
			'admin-network-site-settings' => static fn () => new WP_Admin_Network_Site_Settings_Page_Controller(
				check_admin_referer( ... ),
				WP_Settings_Transaction::save_site_settings( ... )
			),
			'admin-network-site-themes' => static fn () => new WP_Admin_Network_Site_Themes_Page_Controller(
				check_admin_referer( ... )
			),
			'admin-network-site-users' => static fn () => new WP_Admin_Network_Site_Users_Page_Controller(
				check_admin_referer( ... )
			),
			'admin-network-sites' => static fn () => new WP_Admin_Network_Sites_Page_Controller(
				\update_blog_status( ... ),
				check_admin_referer( ... ),
				WP_Admin_MS_Functions::wpmu_delete_blog( ... )
			),
			'admin-network-themes' => static fn () => new WP_Admin_Network_Themes_Page_Controller(
				check_admin_referer( ... ),
				WP_Theme::network_enable_theme( ... ),
				WP_Theme::network_disable_theme( ... )
			),
			'admin-network-upgrade' => static fn ( int $db_version ) => new WP_Admin_Network_Upgrade_Page_Controller(
				$db_version,
				WP_MS_Site_Functions::get_sites( ... ),
				WP_HTTP_Functions::wp_remote_get( ... )
			),
			'admin-network-user-new' => static fn () => new WP_Admin_Network_User_New_Page_Controller(
				check_admin_referer( ... ),
				\wpmu_validate_user_signup( ... )
			),
			'admin-network-users' => static fn () => new WP_Admin_Network_Users_Page_Controller(
				check_admin_referer( ... ),
				WP_Capabilities_Functions::current_user_can( ... ),
				WP_User_Deletion_Transaction::delete_network_users( ... )
			),
			'admin-options' => static fn () => new WP_Admin_Options_Page_Controller( check_admin_referer( ... ) ),
			'admin-permalink-settings' => static fn () => new WP_Admin_Permalink_Settings_Page_Controller(
				check_admin_referer( ... )
			),
			'admin-plugins' => static fn () => new WP_Admin_Plugins_Page_Controller( check_admin_referer( ... ) ),
			'admin-post' => static fn () => new WP_Admin_Post_Page_Controller( check_admin_referer( ... ) ),
			'admin-posts-list' => static fn () => new WP_Admin_Posts_List_Page_Controller( check_admin_referer( ... ) ),
			'admin-privacy-requests' => static fn () => new WP_Admin_Privacy_Requests_Page_Controller( check_admin_referer( ... ) ),
			'admin-privacy-settings' => static fn () => new WP_Admin_Privacy_Settings_Page_Controller(
				check_admin_referer( ... ),
				\wp_insert_post( ... )
			),
			'admin-revision' => static fn ( ?int $revision_id, string $action ) => new WP_Admin_Revision_Page_Controller(
				$revision_id,
				$action,
				WP_Revision_Functions::wp_get_post_revision( ... ),
				\get_post( ... ),
				WP_Capabilities_Functions::current_user_can( ... )
			),
			'admin-setup-config' => static fn () => new WP_Admin_Setup_Config_Page_Controller(),
			'admin-site-health' => static fn () => new WP_Admin_Site_Health_Action_Controller(),
			'admin-terms-list' => static fn () => new WP_Admin_Terms_List_Page_Controller( check_admin_referer( ... ) ),
			'admin-theme-install' => static fn () => new WP_Admin_Theme_Install_Page_Controller(),
			'admin-themes' => static fn () => new WP_Admin_Themes_Page_Controller( check_admin_referer( ... ) ),
			'admin-update' => static fn () => new WP_Admin_Update_Page_Controller( check_admin_referer( ... ) ),
			'admin-update-core' => static fn () => new WP_Admin_Update_Core_Page_Controller( check_admin_referer( ... ) ),
			'admin-user-edit' => static fn ( bool $is_profile_page ) => new WP_Admin_User_Edit_Page_Controller(
				$is_profile_page,
				check_admin_referer( ... )
			),
			'admin-user-new' => static fn () => new WP_Admin_User_New_Page_Controller( check_admin_referer( ... ) ),
			'admin-users' => static fn () => new WP_Admin_Users_Page_Controller( check_admin_referer( ... ) ),
			'admin-widgets' => static fn () => new WP_Admin_Widgets_Action_Controller(),
		);
	}
}
