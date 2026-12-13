<?php
/**
 * Options Management Administration Screen.
 *
 * If accessed directly in a browser this page shows a list of all saved options
 * along with editable fields for their values. Serialized data is not supported
 * and there is no way to remove options via this page. It is not linked to from
 * anywhere else in the admin.
 *
 * This file is also the target of the forms in core and custom options pages
 * that use the Settings API. In this case it saves the new option values
 * and returns the user to their page of origin.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

// Used in the HTML title tag.
$title       = __( 'Settings' );
$this_file   = 'options.php';
$parent_file = 'options-general.php';

$action      = ! empty( $_REQUEST['action'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['action'] ) : '';
$option_page = ! empty( $_REQUEST['option_page'] ) ? WP_Formatting_Functions::sanitize_text_field( $_REQUEST['option_page'] ) : '';

$capability = 'manage_options';

// This is for back compat and will eventually be removed.
if ( empty( $option_page ) ) {
	$option_page = 'options';
}

/**
 * Filters the capability required when using the Settings API.
 *
 * By default, the options groups for all registered settings require the manage_options capability.
 * This filter is required to change the capability required for a certain options page.
 *
 * @since 3.2.0
 * @since 7.0.0 Applied when `wp-admin/options.php` is accessed directly.
 *
 * @param string $capability The capability used for the page, which is manage_options by default.
 */
$capability = apply_filters( "option_page_capability_{$option_page}", $capability );

if ( ! WP_Capabilities_Functions::current_user_can( $capability ) ) {
	\wp_die(
		'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
		'<p>' . __( 'Sorry, you are not allowed to manage options for this site.' ) . '</p>',
		403
	);
}

$controller = WP_Page_Controller_Factories::for_page( __FILE__, 'admin-options', $_lab_page_factory ?? null )();
$redirect = $controller->handle_admin_email( $_GET );
if ( null !== $redirect ) {
	wp_redirect( WP_Link_Template_Functions::admin_url( $redirect ) );
	exit;
}

if ( WP_Load_Functions::is_multisite() && ! WP_Capabilities_Functions::current_user_can( 'manage_network_options' ) && 'update' !== $action ) {
	\wp_die(
		'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
		'<p>' . __( 'Sorry, you are not allowed to delete these items.' ) . '</p>',
		403
	);
}

$allowed_options            = array(
	'general'    => array(
		'blogname',
		'blogdescription',
		'site_icon',
		'gmt_offset',
		'date_format',
		'time_format',
		'start_of_week',
		'timezone_string',
		'WPLANG',
		'new_admin_email',
	),
	'discussion' => array(
		'default_pingback_flag',
		'default_ping_status',
		'default_comment_status',
		'comments_notify',
		'moderation_notify',
		'comment_moderation',
		'require_name_email',
		'comment_previously_approved',
		'comment_max_links',
		'moderation_keys',
		'disallowed_keys',
		'show_avatars',
		'avatar_rating',
		'avatar_default',
		'close_comments_for_old_posts',
		'close_comments_days_old',
		'thread_comments',
		'thread_comments_depth',
		'page_comments',
		'comments_per_page',
		'default_comments_page',
		'comment_order',
		'comment_registration',
		'show_comments_cookies_opt_in',
		'wp_notes_notify',
	),
	'media'      => array(
		'thumbnail_size_w',
		'thumbnail_size_h',
		'thumbnail_crop',
		'medium_size_w',
		'medium_size_h',
		'large_size_w',
		'large_size_h',
		'image_default_size',
		'image_default_align',
		'image_default_link_type',
	),
	'reading'    => array(
		'posts_per_page',
		'posts_per_rss',
		'rss_use_excerpt',
		'show_on_front',
		'page_on_front',
		'page_for_posts',
		'blog_public',
	),
	'writing'    => array(
		'default_category',
		'default_email_category',
		'default_link_category',
		'default_post_format',
	),
);
$allowed_options['misc']    = array();
$allowed_options['options'] = array();
$allowed_options['privacy'] = array();

/**
 * Filters whether the post-by-email functionality is enabled.
 *
 * @since 3.0.0
 *
 * @param bool $enabled Whether post-by-email configuration is enabled. Default true.
 */
if ( apply_filters( 'enable_post_by_email_configuration', true ) ) {
	$allowed_options['writing'][] = 'mailserver_url';
	$allowed_options['writing'][] = 'mailserver_port';
	$allowed_options['writing'][] = 'mailserver_login';
	$allowed_options['writing'][] = 'mailserver_pass';
}

if ( ! WP_Functions_Functions::is_utf8_charset() ) {
	$allowed_options['reading'][] = 'blog_charset';
}

if ( WP_Option_Functions::get_site_option( 'initial_db_version' ) < 32453 ) {
	$allowed_options['writing'][] = 'use_smilies';
	$allowed_options['writing'][] = 'use_balanceTags';
}

if ( ! WP_Load_Functions::is_multisite() ) {
	if ( ! defined( 'WP_SITEURL' ) ) {
		$allowed_options['general'][] = 'siteurl';
	}
	if ( ! defined( 'WP_HOME' ) ) {
		$allowed_options['general'][] = 'home';
	}

	$allowed_options['general'][] = 'users_can_register';
	$allowed_options['general'][] = 'default_role';

	if ( '1' === \get_option( 'blog_public' ) ) {
		$allowed_options['writing'][] = 'ping_sites';
	}

	$allowed_options['media'][] = 'uploads_use_yearmonth_folders';

	/*
	 * If upload_url_path is not the default (empty),
	 * or upload_path is not the default ('wp-content/uploads' or empty),
	 * they can be edited, otherwise they're locked.
	 */
	if ( \get_option( 'upload_url_path' )
		|| \get_option( 'upload_path' ) && 'wp-content/uploads' !== \get_option( 'upload_path' )
	) {
		$allowed_options['media'][] = 'upload_path';
		$allowed_options['media'][] = 'upload_url_path';
	}
}

/**
 * Filters the allowed options list.
 *
 * @since 2.7.0
 * @deprecated 5.5.0 Use {@see 'allowed_options'} instead.
 *
 * @param array $allowed_options The allowed options list.
 */
$allowed_options = WP_Plugin_Functions::apply_filters_deprecated(
	'whitelist_options',
	array( $allowed_options ),
	'5.5.0',
	'allowed_options',
	__( 'Please consider writing more inclusive code.' )
);

/**
 * Filters the allowed options list.
 *
 * @since 5.5.0
 *
 * @param array $allowed_options The allowed options list.
 */
$allowed_options = apply_filters( 'allowed_options', $allowed_options );

if ( 'update' === $action ) {
	wp_redirect( $controller->save_settings( $option_page, $allowed_options, $_POST ) );
	exit;
}

require_once ABSPATH . 'wp-admin/admin-header.php';
/**
 * @global wpdb $wpdb WordPress database abstraction object.
 */
global $wpdb;

$options = WP_Settings_Transaction::list_settings( $wpdb );

$rows              = array();
$options_to_update = array();
foreach ( (array) $options as $option ) {
	$disabled = false;

	if ( '' === $option->option_name ) {
		continue;
	}

	if ( 'home' === $option->option_name && defined( 'WP_HOME' ) ) {
		$disabled = true;
	}

	if ( 'siteurl' === $option->option_name && defined( 'WP_SITEURL' ) ) {
		$disabled = true;
	}

	if ( WP_Functions_Functions::is_serialized( $option->option_value ) ) {
		if ( WP_Functions_Functions::is_serialized_string( $option->option_value ) ) {
			// This is a serialized string, so we should display it.
			$value               = WP_Functions_Functions::maybe_unserialize( $option->option_value );
			$options_to_update[] = $option->option_name;
		} else {
			$value    = 'SERIALIZED DATA';
			$disabled = true;
		}
	} elseif ( str_starts_with( $option->option_name, 'connectors_' )
		&& str_ends_with( $option->option_name, '_api_key' )
	) {
		// Mask connector API keys and prevent updates from this screen.
		$value    = WP_Connectors_Functions::_wp_connectors_mask_api_key( $option->option_value );
		$disabled = true;
	} else {
		$value               = $option->option_value;
		$options_to_update[] = $option->option_name;
	}

	$rows[] = array(
		'name'     => $option->option_name,
		'value'    => $value,
		'disabled' => $disabled,
	);
}

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/options.php',
	array(
		'rows'              => $rows,
		'options_to_update' => $options_to_update,
	)
);
return $response->finish( __FILE__ );
