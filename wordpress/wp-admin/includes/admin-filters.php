<?php
/**
 * Administration API: Default admin hooks
 *
 * @package WordPress
 * @subpackage Administration
 * @since 4.3.0
 */

// Bookmark hooks.
WP_Plugin_Functions::add_action( 'admin_page_access_denied', 'wp_link_manager_disabled_message' );

// Dashboard hooks.
WP_Plugin_Functions::add_action( 'activity_box_end', 'wp_dashboard_quota' );
WP_Plugin_Functions::add_action( 'welcome_panel', 'wp_welcome_panel' );

// Media hooks.
WP_Plugin_Functions::add_action( 'attachment_submitbox_misc_actions', 'attachment_submitbox_metadata' );
WP_Plugin_Functions::add_filter( 'plupload_init', 'wp_show_heic_upload_error' );

WP_Plugin_Functions::add_action( 'media_upload_image', 'wp_media_upload_handler' );
WP_Plugin_Functions::add_action( 'media_upload_audio', 'wp_media_upload_handler' );
WP_Plugin_Functions::add_action( 'media_upload_video', 'wp_media_upload_handler' );
WP_Plugin_Functions::add_action( 'media_upload_file', 'wp_media_upload_handler' );

WP_Plugin_Functions::add_action( 'post-plupload-upload-ui', 'media_upload_flash_bypass' );

WP_Plugin_Functions::add_action( 'post-html-upload-ui', 'media_upload_html_bypass' );

WP_Plugin_Functions::add_filter( 'async_upload_image', 'get_media_item', 10, 2 );
WP_Plugin_Functions::add_filter( 'async_upload_audio', 'get_media_item', 10, 2 );
WP_Plugin_Functions::add_filter( 'async_upload_video', 'get_media_item', 10, 2 );
WP_Plugin_Functions::add_filter( 'async_upload_file', 'get_media_item', 10, 2 );

WP_Plugin_Functions::add_filter( 'media_upload_gallery', 'media_upload_gallery' );
WP_Plugin_Functions::add_filter( 'media_upload_library', 'media_upload_library' );

WP_Plugin_Functions::add_filter( 'media_upload_tabs', 'update_gallery_tab' );

// Admin color schemes.
WP_Plugin_Functions::add_action( 'admin_init', 'register_admin_color_schemes', 1 );
WP_Plugin_Functions::add_action( 'admin_head', 'wp_color_scheme_settings' );
WP_Plugin_Functions::add_action( 'admin_enqueue_scripts', 'wp_color_scheme_menu_icon_styles' );
WP_Plugin_Functions::add_action( 'admin_color_scheme_picker', 'admin_color_scheme_picker' );

// Misc hooks.
WP_Plugin_Functions::add_action( 'admin_init', 'wp_admin_headers' );
WP_Plugin_Functions::add_action( 'admin_init', 'send_frame_options_header', 10, 0 );
WP_Plugin_Functions::add_action( 'admin_head', 'wp_admin_canonical_url' );
WP_Plugin_Functions::add_action( 'admin_head', 'wp_site_icon' );
WP_Plugin_Functions::add_action( 'admin_head', 'wp_admin_viewport_meta' );
WP_Plugin_Functions::add_action( 'admin_head', 'wp_prefetch_admin_assets' );
WP_Plugin_Functions::add_action( 'customize_controls_head', 'wp_admin_viewport_meta' );
WP_Plugin_Functions::add_filter( 'nav_menu_meta_box_object', '_wp_nav_menu_meta_box_object' );

// Prerendering.
if ( ! WP_Theme_Functions::is_customize_preview() ) {
	WP_Plugin_Functions::add_action( 'admin_print_styles', 'wp_resource_hints', 1 );
}

WP_Plugin_Functions::add_action( 'admin_print_scripts', 'print_emoji_detection_script' );
WP_Plugin_Functions::add_action( 'admin_print_scripts', 'print_head_scripts', 20 );
WP_Plugin_Functions::add_action( 'admin_print_footer_scripts', '_wp_footer_scripts' );
WP_Plugin_Functions::add_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
WP_Plugin_Functions::add_action( 'admin_print_styles', 'print_emoji_styles' ); // Retained for backwards-compatibility. Unhooked by wp_enqueue_emoji_styles().
WP_Plugin_Functions::add_action( 'admin_print_styles', 'print_admin_styles', 20 );

WP_Plugin_Functions::add_action( 'admin_print_scripts-index.php', 'wp_localize_community_events' );
WP_Plugin_Functions::add_action( 'admin_print_scripts-post.php', 'wp_page_reload_on_back_button_js' );
WP_Plugin_Functions::add_action( 'admin_print_scripts-post-new.php', 'wp_page_reload_on_back_button_js' );

WP_Plugin_Functions::add_action( 'update_option_home', 'update_home_siteurl', 10, 2 );
WP_Plugin_Functions::add_action( 'update_option_siteurl', 'update_home_siteurl', 10, 2 );
WP_Plugin_Functions::add_action( 'update_option_page_on_front', 'update_home_siteurl', 10, 2 );
WP_Plugin_Functions::add_action( 'update_option_admin_email', 'wp_site_admin_email_change_notification', 10, 3 );

WP_Plugin_Functions::add_action( 'add_option_new_admin_email', 'update_option_new_admin_email', 10, 2 );
WP_Plugin_Functions::add_action( 'update_option_new_admin_email', 'update_option_new_admin_email', 10, 2 );

WP_Plugin_Functions::add_filter( 'heartbeat_received', 'wp_check_locked_posts', 10, 3 );
WP_Plugin_Functions::add_filter( 'heartbeat_received', 'wp_refresh_post_lock', 10, 3 );
WP_Plugin_Functions::add_filter( 'heartbeat_received', 'heartbeat_autosave', 500, 2 );

WP_Plugin_Functions::add_filter( 'wp_refresh_nonces', 'wp_refresh_post_nonces', 10, 3 );
WP_Plugin_Functions::add_filter( 'wp_refresh_nonces', 'wp_refresh_metabox_loader_nonces', 10, 2 );
WP_Plugin_Functions::add_filter( 'wp_refresh_nonces', 'wp_refresh_heartbeat_nonces' );

WP_Plugin_Functions::add_filter( 'heartbeat_settings', 'wp_heartbeat_set_suspension' );

WP_Plugin_Functions::add_filter( 'use_block_editor_for_post_type', '_disable_block_editor_for_navigation_post_type', 10, 2 );
WP_Plugin_Functions::add_action( 'edit_form_after_title', '_disable_content_editor_for_navigation_post_type' );
WP_Plugin_Functions::add_action( 'edit_form_after_editor', '_enable_content_editor_for_navigation_post_type' );

// Nav Menu hooks.
WP_Plugin_Functions::add_action( 'admin_head-nav-menus.php', '_wp_delete_orphaned_draft_menu_items' );

// Plugin hooks.
WP_Plugin_Functions::add_filter( 'allowed_options', 'option_update_filter' );

// Plugin Install hooks.
WP_Plugin_Functions::add_action( 'install_plugins_featured', 'install_dashboard' );
WP_Plugin_Functions::add_action( 'install_plugins_upload', 'install_plugins_upload' );
WP_Plugin_Functions::add_action( 'install_plugins_search', 'display_plugins_table' );
WP_Plugin_Functions::add_action( 'install_plugins_popular', 'display_plugins_table' );
WP_Plugin_Functions::add_action( 'install_plugins_recommended', 'display_plugins_table' );
WP_Plugin_Functions::add_action( 'install_plugins_new', 'display_plugins_table' );
WP_Plugin_Functions::add_action( 'install_plugins_beta', 'display_plugins_table' );
WP_Plugin_Functions::add_action( 'install_plugins_favorites', 'display_plugins_table' );
WP_Plugin_Functions::add_action( 'install_plugins_pre_plugin-information', 'install_plugin_information' );

// Template hooks.
WP_Plugin_Functions::add_action( 'admin_enqueue_scripts', array( 'WP_Internal_Pointers', 'enqueue_scripts' ) );
WP_Plugin_Functions::add_action( 'user_register', array( 'WP_Internal_Pointers', 'dismiss_pointers_for_new_users' ) );

// Theme hooks.
WP_Plugin_Functions::add_action( 'customize_controls_print_footer_scripts', 'customize_themes_print_templates' );

// Theme Install hooks.
WP_Plugin_Functions::add_action( 'install_themes_pre_theme-information', 'install_theme_information' );

// User hooks.
WP_Plugin_Functions::add_action( 'admin_init', 'default_password_nag_handler' );

WP_Plugin_Functions::add_action( 'admin_notices', 'default_password_nag' );

WP_Plugin_Functions::add_action( 'profile_update', 'default_password_nag_edit_user', 10, 2 );

WP_Plugin_Functions::add_action( 'personal_options_update', 'send_confirmation_on_profile_email' );

// Update hooks.
WP_Plugin_Functions::add_action( 'load-plugins.php', 'wp_plugin_update_rows', 20 ); // After wp_update_plugins() is called.
WP_Plugin_Functions::add_action( 'load-themes.php', 'wp_theme_update_rows', 20 ); // After wp_update_themes() is called.

WP_Plugin_Functions::add_action( 'admin_notices', 'update_nag', 3 );
WP_Plugin_Functions::add_action( 'admin_notices', 'deactivated_plugins_notice', 5 );
WP_Plugin_Functions::add_action( 'admin_notices', 'paused_plugins_notice', 5 );
WP_Plugin_Functions::add_action( 'admin_notices', 'paused_themes_notice', 5 );
WP_Plugin_Functions::add_action( 'admin_notices', 'maintenance_nag', 10 );
WP_Plugin_Functions::add_action( 'admin_notices', 'wp_recovery_mode_nag', 1 );

WP_Plugin_Functions::add_filter( 'update_footer', 'core_update_footer' );

// Update Core hooks.
WP_Plugin_Functions::add_action( '_core_updated_successfully', '_redirect_to_about_wordpress' );

// Upgrade hooks.
WP_Plugin_Functions::add_action( 'upgrader_process_complete', array( 'Language_Pack_Upgrader', 'async_upgrade' ), 20 );
WP_Plugin_Functions::add_action( 'upgrader_process_complete', 'wp_version_check', 10, 0 );
WP_Plugin_Functions::add_action( 'upgrader_process_complete', 'wp_update_plugins', 10, 0 );
WP_Plugin_Functions::add_action( 'upgrader_process_complete', 'wp_update_themes', 10, 0 );

// Privacy hooks.
WP_Plugin_Functions::add_filter( 'wp_privacy_personal_data_erasure_page', 'wp_privacy_process_personal_data_erasure_page', 10, 5 );
WP_Plugin_Functions::add_filter( 'wp_privacy_personal_data_export_page', 'wp_privacy_process_personal_data_export_page', 10, 7 );
WP_Plugin_Functions::add_action( 'wp_privacy_personal_data_export_file', 'wp_privacy_generate_personal_data_export_file', 10 );
WP_Plugin_Functions::add_action( 'wp_privacy_personal_data_erased', '_wp_privacy_send_erasure_fulfillment_notification', 10 );

// Privacy policy text changes check.
WP_Plugin_Functions::add_action( 'admin_init', array( 'WP_Privacy_Policy_Content', 'text_change_check' ), 100 );

// Show a "postbox" with the text suggestions for a privacy policy.
WP_Plugin_Functions::add_action( 'admin_notices', array( 'WP_Privacy_Policy_Content', 'notice' ) );

// Add the suggested policy text from WordPress.
WP_Plugin_Functions::add_action( 'admin_init', array( 'WP_Privacy_Policy_Content', 'add_suggested_content' ), 1 );

// Update the cached policy info when the policy page is updated.
WP_Plugin_Functions::add_action( 'post_updated', array( 'WP_Privacy_Policy_Content', '_policy_page_updated' ) );

// Append '(Draft)' to draft page titles in the privacy page dropdown.
WP_Plugin_Functions::add_filter( 'list_pages', '_wp_privacy_settings_filter_draft_page_titles', 10, 2 );

// Font management.
WP_Plugin_Functions::add_action( 'admin_print_styles', 'wp_print_font_faces', 50 );
WP_Plugin_Functions::add_action( 'admin_print_styles', 'wp_print_font_faces_from_style_variations', 50 );
