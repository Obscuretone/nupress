<?php
/**
 * Administration API: Core Ajax handlers
 *
 * @package WordPress
 * @subpackage Administration
 * @since 2.1.0
 */

//
// No-privilege Ajax handlers.
//

/**
 * Handles the Heartbeat API in the no-privilege context via AJAX.
 *
 * Runs when the user is not logged in.
 *
 * @since 3.6.0
 */
function wp_ajax_nopriv_heartbeat() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_nopriv_heartbeat();
}

//
// GET-based Ajax handlers.
//

/**
 * Handles fetching a list table via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_fetch_list() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_fetch_list();
}

/**
 * Handles tag search via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_ajax_tag_search() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_ajax_tag_search();
}

/**
 * Handles image editor previews via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_imgedit_preview() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_imgedit_preview();
}

/**
 * Handles oEmbed caching via AJAX.
 *
 * @since 3.1.0
 *
 * @global WP_Embed $wp_embed WordPress Embed object.
 */
function wp_ajax_oembed_cache() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_oembed_cache();
}

/**
 * Handles user autocomplete via AJAX.
 *
 * @since 3.4.0
 * @since 7.1.0 The search term is now sanitized, and a missing, non-string,
 *              or empty term results in a `0` response instead of an empty array.
 *
 * @return never
 */
function wp_ajax_autocomplete_user() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_autocomplete_user();
}

/**
 * Handles Ajax requests for community events
 *
 * @since 4.8.0
 */
function wp_ajax_get_community_events() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_community_events();
}

/**
 * Handles dashboard widgets via AJAX.
 *
 * @since 3.4.0
 */
function wp_ajax_dashboard_widgets() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_dashboard_widgets();
}

/**
 * Handles Customizer preview logged-in status via AJAX.
 *
 * @since 3.4.0
 */
function wp_ajax_logged_in() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_logged_in();
}

//
// Ajax helpers.
//

/**
 * Sends back current comment total and new page links if they need to be updated.
 *
 * Contrary to normal success Ajax response ("1"), die with time() on success.
 *
 * @since 2.7.0
 * @access private
 *
 * @param int $comment_id Comment ID.
 * @param int $delta      Optional. Change in the number of total comments. Default -1.
 */
function _wp_ajax_delete_comment_response( $comment_id, $delta = -1 ) {
	return WP_Admin_Ajax_Actions_Functions::_wp_ajax_delete_comment_response( $comment_id, $delta );
}

//
// POST-based Ajax handlers.
//

/**
 * Handles adding a hierarchical term via AJAX.
 *
 * @since 3.1.0
 * @access private
 */
function _wp_ajax_add_hierarchical_term() {
	return WP_Admin_Ajax_Actions_Functions::_wp_ajax_add_hierarchical_term();
}

/**
 * Handles deleting a comment via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_delete_comment() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_comment();
}

/**
 * Handles deleting a tag via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_delete_tag() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_tag();
}

/**
 * Handles deleting a link via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_delete_link() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_link();
}

/**
 * Handles deleting meta via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_delete_meta() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_meta();
}

/**
 * Handles deleting a post via AJAX.
 *
 * @since 3.1.0
 *
 * @param string $action Action to perform.
 */
function wp_ajax_delete_post( $action ) {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_post( $action );
}

/**
 * Handles sending a post to the Trash via AJAX.
 *
 * @since 3.1.0
 *
 * @param string $action Action to perform.
 */
function wp_ajax_trash_post( $action ) {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_trash_post( $action );
}

/**
 * Handles restoring a post from the Trash via AJAX.
 *
 * @since 3.1.0
 *
 * @param string $action Action to perform.
 */
function wp_ajax_untrash_post( $action ) {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_untrash_post( $action );
}

/**
 * Handles deleting a page via AJAX.
 *
 * @since 3.1.0
 *
 * @param string $action Action to perform.
 */
function wp_ajax_delete_page( $action ) {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_page( $action );
}

/**
 * Handles dimming a comment via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_dim_comment() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_dim_comment();
}

/**
 * Handles adding a link category via AJAX.
 *
 * @since 3.1.0
 *
 * @param string $action Action to perform.
 */
function wp_ajax_add_link_category( $action ) {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_add_link_category( $action );
}

/**
 * Handles adding a tag via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_add_tag() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_add_tag();
}

/**
 * Handles getting a tagcloud via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_get_tagcloud() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_tagcloud();
}

/**
 * Handles getting comments via AJAX.
 *
 * @since 3.1.0
 *
 * @global int $post_id Post ID.
 *
 * @param string $action Action to perform.
 */
function wp_ajax_get_comments( $action ) {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_comments( $action );
}

/**
 * Handles replying to a comment via AJAX.
 *
 * @since 3.1.0
 *
 * @param string $action Action to perform.
 */
function wp_ajax_replyto_comment( $action ) {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_replyto_comment( $action );
}

/**
 * Handles editing a comment via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_edit_comment() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_edit_comment();
}

/**
 * Handles adding a menu item via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_add_menu_item() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_add_menu_item();
}

/**
 * Handles adding meta via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_add_meta() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_add_meta();
}

/**
 * Handles adding a user via AJAX.
 *
 * @since 3.1.0
 *
 * @param string $action Action to perform.
 */
function wp_ajax_add_user( $action ) {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_add_user( $action );
}

/**
 * Handles closed post boxes via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_closed_postboxes() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_closed_postboxes();
}

/**
 * Handles hidden columns via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_hidden_columns() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_hidden_columns();
}

/**
 * Handles the meta box reordering setting via Ajax.
 *
 * @since 7.2.0
 */
function wp_ajax_meta_box_reordering() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_meta_box_reordering();
}

/**
 * Handles updating whether to display the welcome panel via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_update_welcome_panel() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_update_welcome_panel();
}

/**
 * Handles for retrieving menu meta boxes via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_menu_get_metabox() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_menu_get_metabox();
}

/**
 * Handles internal linking via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_wp_link_ajax() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_wp_link_ajax();
}

/**
 * Handles saving menu locations via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_menu_locations_save() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_menu_locations_save();
}

/**
 * Handles saving the meta box order via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_meta_box_order() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_meta_box_order();
}

/**
 * Handles menu quick searching via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_menu_quick_search() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_menu_quick_search();
}

/**
 * Handles retrieving a permalink via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_get_permalink() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_permalink();
}

/**
 * Handles retrieving a sample permalink via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_sample_permalink() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_sample_permalink();
}

/**
 * Handles Quick Edit saving a post from a list table via AJAX.
 *
 * @since 3.1.0
 *
 * @global string $mode List table view mode.
 */
function wp_ajax_inline_save() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_inline_save();
}

/**
 * Handles Quick Edit saving for a term via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_inline_save_tax() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_inline_save_tax();
}

/**
 * Handles querying posts for the Find Posts modal via AJAX.
 *
 * @see window.findPosts
 *
 * @since 3.1.0
 */
function wp_ajax_find_posts() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_find_posts();
}

/**
 * Handles saving the widgets order via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_widgets_order() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_widgets_order();
}

/**
 * Handles saving a widget via AJAX.
 *
 * @since 3.1.0
 *
 * @global array $wp_registered_widgets         Registered widgets.
 * @global array $wp_registered_widget_controls Registered widget controls.
 * @global array $wp_registered_widget_updates  Registered widget updates.
 */
function wp_ajax_save_widget() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_save_widget();
}

/**
 * Handles updating a widget via AJAX.
 *
 * @since 3.9.0
 *
 * @global WP_Customize_Manager $wp_customize Customizer manager object.
 */
function wp_ajax_update_widget() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_update_widget();
}

/**
 * Handles removing inactive widgets via AJAX.
 *
 * @since 4.4.0
 */
function wp_ajax_delete_inactive_widgets() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_inactive_widgets();
}

/**
 * Handles creating missing image sub-sizes for just uploaded images via AJAX.
 *
 * @since 5.3.0
 */
function wp_ajax_media_create_image_subsizes() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_media_create_image_subsizes();
}

/**
 * Handles uploading attachments via AJAX.
 *
 * @since 3.3.0
 */
function wp_ajax_upload_attachment() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_upload_attachment();
}

/**
 * Handles image editing via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_image_editor() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_image_editor();
}

/**
 * Handles setting the featured image via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_set_post_thumbnail() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_set_post_thumbnail();
}

/**
 * Handles retrieving HTML for the featured image via AJAX.
 *
 * @since 4.6.0
 */
function wp_ajax_get_post_thumbnail_html() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_post_thumbnail_html();
}

/**
 * Handles setting the featured image for an attachment via AJAX.
 *
 * @since 4.0.0
 *
 * @see set_post_thumbnail()
 */
function wp_ajax_set_attachment_thumbnail() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_set_attachment_thumbnail();
}

/**
 * Handles formatting a date via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_date_format() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_date_format();
}

/**
 * Handles formatting a time via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_time_format() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_time_format();
}

/**
 * Handles saving posts from the fullscreen editor via AJAX.
 *
 * @since 3.1.0
 * @deprecated 4.3.0
 */
function wp_ajax_wp_fullscreen_save_post() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_wp_fullscreen_save_post();
}

/**
 * Handles removing a post lock via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_wp_remove_post_lock() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_wp_remove_post_lock();
}

/**
 * Handles dismissing a WordPress pointer via AJAX.
 *
 * @since 3.1.0
 */
function wp_ajax_dismiss_wp_pointer() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_dismiss_wp_pointer();
}

/**
 * Handles getting an attachment via AJAX.
 *
 * @since 3.5.0
 */
function wp_ajax_get_attachment() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_attachment();
}

/**
 * Handles querying attachments via AJAX.
 *
 * @since 3.5.0
 */
function wp_ajax_query_attachments() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_query_attachments();
}

/**
 * Handles updating attachment attributes via AJAX.
 *
 * @since 3.5.0
 */
function wp_ajax_save_attachment() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_save_attachment();
}

/**
 * Handles saving backward compatible attachment attributes via AJAX.
 *
 * @since 3.5.0
 */
function wp_ajax_save_attachment_compat() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_save_attachment_compat();
}

/**
 * Handles saving the attachment order via AJAX.
 *
 * @since 3.5.0
 */
function wp_ajax_save_attachment_order() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_save_attachment_order();
}

/**
 * Handles sending an attachment to the editor via AJAX.
 *
 * Generates the HTML to send an attachment to the editor.
 * Backward compatible with the {@see 'media_send_to_editor'} filter
 * and the chain of filters that follow.
 *
 * @since 3.5.0
 */
function wp_ajax_send_attachment_to_editor() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_send_attachment_to_editor();
}

/**
 * Handles sending a link to the editor via AJAX.
 *
 * Generates the HTML to send a non-image embed link to the editor.
 *
 * Backward compatible with the following filters:
 * - file_send_to_editor_url
 * - audio_send_to_editor_url
 * - video_send_to_editor_url
 *
 * @since 3.5.0
 *
 * @global WP_Post  $post     Global post object.
 * @global WP_Embed $wp_embed WordPress Embed object.
 */
function wp_ajax_send_link_to_editor() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_send_link_to_editor();
}

/**
 * Handles the Heartbeat API via AJAX.
 *
 * Runs when the user is logged in.
 *
 * @since 3.6.0
 */
function wp_ajax_heartbeat() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_heartbeat();
}

/**
 * Handles getting revision diffs via AJAX.
 *
 * @since 3.6.0
 */
function wp_ajax_get_revision_diffs() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_get_revision_diffs();
}

/**
 * Handles auto-saving the selected color scheme for
 * a user's own profile via AJAX.
 *
 * @since 3.8.0
 *
 * @global array $_wp_admin_css_colors Registered admin CSS color schemes.
 */
function wp_ajax_save_user_color_scheme() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_save_user_color_scheme();
}

/**
 * Handles getting themes from themes_api() via AJAX.
 *
 * @since 3.9.0
 *
 * @global array $themes_allowedtags   Allowed HTML tags for theme descriptions.
 * @global array $theme_field_defaults Default theme fields.
 */
function wp_ajax_query_themes() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_query_themes();
}

/**
 * Applies [embed] Ajax handlers to a string.
 *
 * @since 4.0.0
 *
 * @global WP_Post    $post          Global post object.
 * @global WP_Embed   $wp_embed      WordPress Embed object.
 * @global WP_Scripts $wp_scripts    Script dependencies object.
 * @global int        $content_width Shared post content width.
 */
function wp_ajax_parse_embed() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_parse_embed();
}

/**
 * @since 4.0.0
 *
 * @global WP_Post    $post       Global post object.
 * @global WP_Scripts $wp_scripts Script dependencies object.
 */
function wp_ajax_parse_media_shortcode() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_parse_media_shortcode();
}

/**
 * Handles destroying multiple open sessions for a user via AJAX.
 *
 * @since 4.1.0
 */
function wp_ajax_destroy_sessions() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_destroy_sessions();
}

/**
 * Handles cropping an image via AJAX.
 *
 * @since 4.3.0
 */
function wp_ajax_crop_image() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_crop_image();
}

/**
 * Handles generating a password via AJAX.
 *
 * @since 4.4.0
 */
function wp_ajax_generate_password() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_generate_password();
}

/**
 * Handles generating a password in the no-privilege context via AJAX.
 *
 * @since 5.7.0
 */
function wp_ajax_nopriv_generate_password() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_nopriv_generate_password();
}

/**
 * Handles saving the user's WordPress.org username via AJAX.
 *
 * @since 4.4.0
 */
function wp_ajax_save_wporg_username() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_save_wporg_username();
}

/**
 * Handles installing a theme via AJAX.
 *
 * @since 4.6.0
 *
 * @see Theme_Upgrader
 *
 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
 */
function wp_ajax_install_theme() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_install_theme();
}

/**
 * Handles updating a theme via AJAX.
 *
 * @since 4.6.0
 *
 * @see Theme_Upgrader
 *
 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
 */
function wp_ajax_update_theme() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_update_theme();
}

/**
 * Handles deleting a theme via AJAX.
 *
 * @since 4.6.0
 *
 * @see delete_theme()
 *
 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
 */
function wp_ajax_delete_theme() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_theme();
}

/**
 * Handles installing a plugin via AJAX.
 *
 * @since 4.6.0
 *
 * @see Plugin_Upgrader
 *
 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
 */
function wp_ajax_install_plugin() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_install_plugin();
}

/**
 * Handles activating a plugin via AJAX.
 *
 * @since 6.5.0
 */
function wp_ajax_activate_plugin() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_activate_plugin();
}

/**
 * Handles updating a plugin via AJAX.
 *
 * @since 4.2.0
 *
 * @see Plugin_Upgrader
 *
 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
 */
function wp_ajax_update_plugin() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_update_plugin();
}

/**
 * Handles deleting a plugin via AJAX.
 *
 * @since 4.6.0
 *
 * @see delete_plugins()
 *
 * @global WP_Filesystem_Base $wp_filesystem WordPress filesystem subclass.
 */
function wp_ajax_delete_plugin() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_delete_plugin();
}

/**
 * Handles searching plugins via AJAX.
 *
 * @since 4.6.0
 *
 * @global string $s Search term.
 */
function wp_ajax_search_plugins() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_search_plugins();
}

/**
 * Handles searching plugins to install via AJAX.
 *
 * @since 4.6.0
 */
function wp_ajax_search_install_plugins() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_search_install_plugins();
}

/**
 * Handles editing a theme or plugin file via AJAX.
 *
 * @since 4.9.0
 *
 * @see wp_edit_theme_plugin_file()
 */
function wp_ajax_edit_theme_plugin_file() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_edit_theme_plugin_file();
}

/**
 * Handles exporting a user's personal data via AJAX.
 *
 * @since 4.9.6
 */
function wp_ajax_wp_privacy_export_personal_data() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_wp_privacy_export_personal_data();
}

/**
 * Handles erasing personal data via AJAX.
 *
 * @since 4.9.6
 */
function wp_ajax_wp_privacy_erase_personal_data() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_wp_privacy_erase_personal_data();
}

/**
 * Handles site health checks on server communication via AJAX.
 *
 * @since 5.2.0
 * @deprecated 5.6.0 Use WP_REST_Site_Health_Controller::test_dotorg_communication()
 * @see WP_REST_Site_Health_Controller::test_dotorg_communication()
 */
function wp_ajax_health_check_dotorg_communication() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_health_check_dotorg_communication();
}

/**
 * Handles site health checks on background updates via AJAX.
 *
 * @since 5.2.0
 * @deprecated 5.6.0 Use WP_REST_Site_Health_Controller::test_background_updates()
 * @see WP_REST_Site_Health_Controller::test_background_updates()
 */
function wp_ajax_health_check_background_updates() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_health_check_background_updates();
}

/**
 * Handles site health checks on loopback requests via AJAX.
 *
 * @since 5.2.0
 * @deprecated 5.6.0 Use WP_REST_Site_Health_Controller::test_loopback_requests()
 * @see WP_REST_Site_Health_Controller::test_loopback_requests()
 */
function wp_ajax_health_check_loopback_requests() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_health_check_loopback_requests();
}

/**
 * Handles site health check to update the result status via AJAX.
 *
 * @since 5.2.0
 */
function wp_ajax_health_check_site_status_result() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_health_check_site_status_result();
}

/**
 * Handles site health check to get directories and database sizes via AJAX.
 *
 * @since 5.2.0
 * @deprecated 5.6.0 Use WP_REST_Site_Health_Controller::get_directory_sizes()
 * @see WP_REST_Site_Health_Controller::get_directory_sizes()
 */
function wp_ajax_health_check_get_sizes() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_health_check_get_sizes();
}

/**
 * Handles renewing the REST API nonce via AJAX.
 *
 * @since 5.3.0
 */
function wp_ajax_rest_nonce() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_rest_nonce();
}

/**
 * Handles enabling or disable plugin and theme auto-updates via AJAX.
 *
 * @since 5.5.0
 */
function wp_ajax_toggle_auto_updates() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_toggle_auto_updates();
}

/**
 * Handles sending a password reset link via AJAX.
 *
 * @since 5.7.0
 */
function wp_ajax_send_password_reset() {
	return WP_Admin_Ajax_Actions_Functions::wp_ajax_send_password_reset();
}
