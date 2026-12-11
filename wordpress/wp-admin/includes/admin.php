<?php
/**
 * Core Administration API
 *
 * @package WordPress
 * @subpackage Administration
 * @since 2.3.0
 */

if ( ! defined( 'WP_ADMIN' ) ) {
	/*
	 * This file is being included from a file other than wp-admin/admin.php, so
	 * some setup was skipped. Make sure the admin message catalog is loaded since
	 * load_default_textdomain() will not have done so in this context.
	 */
	$admin_locale = WP_L10n_Functions::get_locale();
	WP_L10n_Functions::load_textdomain( 'default', WP_LANG_DIR . '/admin-' . $admin_locale . '.mo', $admin_locale );
	unset( $admin_locale );
}

/** WordPress Administration Hooks */
require_once ABSPATH . 'wp-admin/includes/admin-filters.php';

/** WordPress Bookmark Administration API */
WP_Admin_Bookmark_Functions::register_legacy_functions();

/** WordPress Comment Administration API */
WP_Admin_Comment_Functions::register_legacy_functions();

/** WordPress Administration File API */
require_once ABSPATH . 'wp-admin/includes/file.php';

/** WordPress Image Administration API */
WP_Admin_Image_Functions::register_legacy_functions();

/** WordPress Media Administration API */
WP_Admin_Media_Functions::register_legacy_functions();

/** WordPress Import Administration API */
WP_Admin_Import_Functions::register_legacy_functions();

/** WordPress Misc Administration API */
WP_Admin_Misc_Functions::register_legacy_functions();

/** WordPress Misc Administration API */
class_exists( 'WP_Privacy_Policy_Content' );

/** WordPress Options Administration API */
WP_Admin_Options_Functions::register_legacy_functions();

/** WordPress Plugin Administration API */
WP_Admin_Plugin_Functions::register_legacy_functions();

/** WordPress Post Administration API */
WP_Admin_Post_Functions::register_legacy_functions();

/** WordPress Administration Screen API */
class_exists( 'WP_Screen' );
WP_Admin_Screen_Functions::register_legacy_functions();

/** WordPress Taxonomy Administration API */
WP_Admin_Taxonomy_Functions::register_legacy_functions();

/** WordPress Template Administration API */
require_once ABSPATH . 'wp-admin/includes/template.php';

/** WordPress List Table Administration API and base class */
class_exists( 'WP_List_Table' );
class_exists( '_WP_List_Table_Compat' );
WP_Admin_List_Table_Functions::register_legacy_functions();

/** WordPress Theme Administration API */
WP_Admin_Theme_Functions::register_legacy_functions();

/** WordPress Privacy Functions */
WP_Admin_Privacy_Tools_Functions::register_legacy_functions();

/** WordPress Privacy List Table classes. */
// Previously in wp-admin/includes/user.php. Need to be loaded for backward compatibility.
class_exists( 'WP_Privacy_Requests_Table' );
class_exists( 'WP_Privacy_Data_Export_Requests_List_Table' );
class_exists( 'WP_Privacy_Data_Removal_Requests_List_Table' );

/** WordPress User Administration API */
WP_Admin_User_Functions::register_legacy_functions();

/** WordPress Site Icon API */
class_exists( 'WP_Site_Icon' );

/** WordPress Update Administration API */
WP_Admin_Update_Functions::register_legacy_functions();

/** WordPress Deprecated Administration API */
require_once ABSPATH . 'wp-admin/includes/deprecated.php';

/** WordPress Multisite support API */
if ( WP_Load_Functions::is_multisite() ) {
	require_once ABSPATH . 'wp-admin/includes/ms-admin-filters.php';
	WP_Admin_MS_Functions::register_legacy_functions();
	require_once ABSPATH . 'wp-admin/includes/ms-deprecated.php';
}
