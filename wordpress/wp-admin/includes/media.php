<?php
/**
 * WordPress Administration Media API.
 *
 * @package WordPress
 * @subpackage Administration
 */

/**
 * Defines the default media upload tabs.
 *
 * @since 2.5.0
 *
 * @return string[] Default tabs.
 */
function media_upload_tabs() {
	return WP_Admin_Media_Functions::media_upload_tabs();
}

/**
 * Adds the gallery tab back to the tabs array if post has image attachments.
 *
 * @since 2.5.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 *
 * @param array $tabs Associative array of default tab names.
 * @return array Filtered tabs with gallery if post has image attachment.
 */
function update_gallery_tab( $tabs ) {
	return WP_Admin_Media_Functions::update_gallery_tab( $tabs );
}

/**
 * Outputs the legacy media upload tabs UI.
 *
 * @since 2.5.0
 *
 * @global string $redir_tab The name of the tab to redirect to.
 */
function the_media_upload_tabs() {
	return WP_Admin_Media_Functions::the_media_upload_tabs();
}

/**
 * Retrieves the image HTML to send to the editor.
 *
 * @since 2.5.0
 *
 * @param int          $id      Image attachment ID.
 * @param string       $caption Image caption.
 * @param string       $title   Image title attribute.
 * @param string       $align   Image CSS alignment property.
 * @param string       $url     Optional. Image src URL. Default empty.
 * @param bool|string  $rel     Optional. Value for rel attribute or whether to add a default value. Default false.
 * @param string|int[] $size    Optional. Image size. Accepts any registered image size name, or an array of
 *                              width and height values in pixels (in that order). Default 'medium'.
 * @param string       $alt     Optional. Image alt attribute. Default empty.
 * @return string The HTML output to insert into the editor.
 */
function get_image_send_to_editor( $id, $caption, $title, $align, $url = '', $rel = false, $size = 'medium', $alt = '' ) {
	return WP_Admin_Media_Functions::get_image_send_to_editor( $id, $caption, $title, $align, $url, $rel, $size, $alt );
}

/**
 * Adds image shortcode with caption to editor.
 *
 * @since 2.6.0
 *
 * @param string  $html    The image HTML markup to send.
 * @param int     $id      Image attachment ID.
 * @param string  $caption Image caption.
 * @param string  $title   Image title attribute (not used).
 * @param string  $align   Image CSS alignment property.
 * @param string  $url     Image source URL (not used).
 * @param string  $size    Image size (not used).
 * @param string  $alt     Image `alt` attribute (not used).
 * @return string The image HTML markup with caption shortcode.
 */
function image_add_caption( $html, $id, $caption, $title, $align, $url, $size, $alt = '' ) {
	return WP_Admin_Media_Functions::image_add_caption( $html, $id, $caption, $title, $align, $url, $size, $alt );
}

/**
 * Private preg_replace callback used in image_add_caption().
 *
 * @access private
 * @since 3.4.0
 *
 * @param array $matches Single regex match.
 * @return string Cleaned up HTML for caption.
 */
function _cleanup_image_add_caption( $matches ) {
	return WP_Admin_Media_Functions::_cleanup_image_add_caption( $matches );
}

/**
 * Adds image HTML to editor.
 *
 * @since 2.5.0
 *
 * @param string $html
 * @return never
 */
function media_send_to_editor( $html ) {
	return WP_Admin_Media_Functions::media_send_to_editor( $html );
}

/**
 * Saves a file submitted from a POST request and create an attachment post for it.
 *
 * @since 2.5.0
 *
 * @param string $file_id   Index of the `$_FILES` array that the file was sent.
 * @param int    $post_id   The post ID of a post to attach the media item to. Required, but can
 *                          be set to 0, creating a media item that has no relationship to a post.
 * @param array  $post_data Optional. Overwrite some of the attachment.
 * @param array  $overrides Optional. Override the wp_handle_upload() behavior.
 * @return int|WP_Error ID of the attachment or a WP_Error object on failure.
 */
function media_handle_upload( $file_id, $post_id, $post_data = array(), $overrides = array( 'test_form' => false ) ) {
	return WP_Admin_Media_Functions::media_handle_upload( $file_id, $post_id, $post_data, $overrides );
}

/**
 * Handles a side-loaded file in the same way as an uploaded file is handled by media_handle_upload().
 *
 * @since 2.6.0
 * @since 5.3.0 The `$post_id` parameter was made optional.
 *
 * @param string[] $file_array Array that represents a `$_FILES` upload array.
 * @param int      $post_id    Optional. The post ID the media is associated with.
 * @param string   $desc       Optional. Description of the side-loaded file. Default null.
 * @param array    $post_data  Optional. Post data to override. Default empty array.
 * @return int|WP_Error The ID of the attachment or a WP_Error on failure.
 */
function media_handle_sideload( $file_array, $post_id = 0, $desc = null, $post_data = array() ) {
	return WP_Admin_Media_Functions::media_handle_sideload( $file_array, $post_id, $desc, $post_data );
}

/**
 * Outputs the iframe to display the media upload page.
 *
 * @since 2.5.0
 * @since 5.3.0 Formalized the existing and already documented `...$args` parameter
 *              by adding it to the function signature.
 *
 * @global string $body_id The ID attribute value for the body element.
 *
 * @param callable $content_func Function that outputs the content.
 * @param mixed    ...$args      Optional additional parameters to pass to the callback function when it's called.
 */
function wp_iframe( $content_func, ...$args ) {
	return WP_Admin_Media_Functions::wp_iframe( $content_func, ...$args );
}

/**
 * Adds the media button to the editor.
 *
 * @since 2.5.0
 *
 * @global int $post_ID
 *
 * @param string $editor_id
 */
function media_buttons( $editor_id = 'content' ) {
	return WP_Admin_Media_Functions::media_buttons( $editor_id );
}

/**
 * Retrieves the upload iframe source URL.
 *
 * @since 3.0.0
 *
 * @global int $post_ID
 *
 * @param string $type    Media type.
 * @param int    $post_id Post ID.
 * @param string $tab     Media upload tab.
 * @return string Upload iframe source URL.
 */
function get_upload_iframe_src( $type = null, $post_id = null, $tab = null ) {
	return WP_Admin_Media_Functions::get_upload_iframe_src( $type, $post_id, $tab );
}

/**
 * Handles form submissions for the legacy media uploader.
 *
 * @since 2.5.0
 *
 * @return null|array Array of error messages keyed by attachment ID, null on success, or exit.
 */
function media_upload_form_handler() {
	return WP_Admin_Media_Functions::media_upload_form_handler();
}

/**
 * Handles the process of uploading media.
 *
 * @since 2.5.0
 *
 * @return null|string The form handler result or null.
 */
function wp_media_upload_handler() {
	return WP_Admin_Media_Functions::wp_media_upload_handler();
}

/**
 * Downloads an image from the specified URL, saves it as an attachment, and optionally attaches it to a post.
 *
 * @since 2.6.0
 * @since 4.2.0 Introduced the `$return_type` parameter.
 * @since 4.8.0 Introduced the 'id' option for the `$return_type` parameter.
 * @since 5.3.0 The `$post_id` parameter was made optional.
 * @since 5.4.0 The original URL of the attachment is stored in the `_source_url`
 *              post meta value.
 * @since 5.8.0 Added 'webp' to the default list of allowed file extensions.
 *
 * @param string $file        The URL of the image to download.
 * @param int    $post_id     Optional. The post ID the media is to be associated with.
 * @param string $desc        Optional. Description of the image.
 * @param string $return_type Optional. Accepts 'html' (image tag html) or 'src' (URL),
 *                            or 'id' (attachment ID). Default 'html'.
 * @return string|int|WP_Error Populated HTML img tag, attachment ID, or attachment source
 *                             on success, WP_Error object otherwise.
 */
function media_sideload_image( $file, $post_id = 0, $desc = null, $return_type = 'html' ) {
	return WP_Admin_Media_Functions::media_sideload_image( $file, $post_id, $desc, $return_type );
}

/**
 * Retrieves the legacy media uploader form in an iframe.
 *
 * @since 2.5.0
 *
 * @return string|null The form handler result or null.
 */
function media_upload_gallery() {
	return WP_Admin_Media_Functions::media_upload_gallery();
}

/**
 * Retrieves the legacy media library form in an iframe.
 *
 * @since 2.5.0
 *
 * @return string|null The form handler result or null.
 */
function media_upload_library() {
	return WP_Admin_Media_Functions::media_upload_library();
}

/**
 * Retrieves HTML for the image alignment radio buttons with the specified one checked.
 *
 * @since 2.7.0
 *
 * @param WP_Post $post
 * @param string  $checked
 * @return string HTML for the image alignment radio buttons.
 */
function image_align_input_fields( $post, $checked = '' ) {
	return WP_Admin_Media_Functions::image_align_input_fields( $post, $checked );
}

/**
 * Retrieves HTML for the size radio buttons with the specified one checked.
 *
 * @since 2.7.0
 *
 * @param WP_Post     $post
 * @param bool|string $check
 * @return array<string, string> An array of data for the image size input fields.
 */
function image_size_input_fields( $post, $check = '' ) {
	return WP_Admin_Media_Functions::image_size_input_fields( $post, $check );
}

/**
 * Retrieves HTML for the Link URL buttons with the default link type as specified.
 *
 * @since 2.7.0
 *
 * @param WP_Post $post
 * @param string  $url_type
 * @return string HTML markup for the link URL buttons.
 *
 * @phpstan-return non-falsy-string
 */
function image_link_input_fields( $post, $url_type = '' ) {
	return WP_Admin_Media_Functions::image_link_input_fields( $post, $url_type );
}

/**
 * Outputs a textarea element for inputting an attachment caption.
 *
 * @since 3.4.0
 *
 * @param WP_Post $edit_post Attachment WP_Post object.
 * @return string HTML markup for the textarea element.
 *
 * @phpstan-return non-falsy-string
 */
function wp_caption_input_textarea( $edit_post ) {
	return WP_Admin_Media_Functions::wp_caption_input_textarea( $edit_post );
}

/**
 * Retrieves the image attachment fields to edit form fields.
 *
 * @since 2.5.0
 *
 * @param array  $form_fields
 * @param object $post
 * @return array<string, array<string, mixed>> The attachment form fields.
 */
function image_attachment_fields_to_edit( $form_fields, $post ) {
	return WP_Admin_Media_Functions::image_attachment_fields_to_edit( $form_fields, $post );
}

/**
 * Retrieves the single non-image attachment fields to edit form fields.
 *
 * @since 2.5.0
 *
 * @param array   $form_fields An array of attachment form fields.
 * @param WP_Post $post        The WP_Post attachment object.
 * @return array Filtered attachment form fields.
 */
function media_single_attachment_fields_to_edit( $form_fields, $post ) {
	return WP_Admin_Media_Functions::media_single_attachment_fields_to_edit( $form_fields, $post );
}

/**
 * Retrieves the post non-image attachment fields to edit form fields.
 *
 * @since 2.8.0
 *
 * @param array   $form_fields An array of attachment form fields.
 * @param WP_Post $post        The WP_Post attachment object.
 * @return array Filtered attachment form fields.
 */
function media_post_single_attachment_fields_to_edit( $form_fields, $post ) {
	return WP_Admin_Media_Functions::media_post_single_attachment_fields_to_edit( $form_fields, $post );
}

/**
 * Retrieves the media element HTML to send to the editor.
 *
 * @since 2.5.0
 *
 * @param string  $html
 * @param int     $attachment_id
 * @param array   $attachment
 * @return string HTML markup for the media element.
 */
function image_media_send_to_editor( $html, $attachment_id, $attachment ) {
	return WP_Admin_Media_Functions::image_media_send_to_editor( $html, $attachment_id, $attachment );
}

/**
 * Retrieves the attachment fields to edit form fields.
 *
 * @since 2.5.0
 *
 * @param WP_Post $post
 * @param array   $errors
 * @return array<string, array<string, mixed>|string> The attachment fields, keyed by field name. Each value is a
 *                                                    field definition array, except for the `_final` key, which the
 *                                                    `attachment_fields_to_edit` filter may set to raw HTML that is
 *                                                    rendered after all other fields.
 *
 * @phpstan-return array{
 *     _final?: string,
 *     menu_order?: array<string, mixed>, // Listed explicitly so that unsetting it in get_media_item() does not collapse this shape.
 *     ...<string, array<string, mixed>>
 * }
 */
function get_attachment_fields_to_edit( $post, $errors = null ) {
	return WP_Admin_Media_Functions::get_attachment_fields_to_edit( $post, $errors );
}

/**
 * Retrieves HTML for media items of post gallery.
 *
 * The HTML markup retrieved will be created for the progress of SWF Upload
 * component. Will also create link for showing and hiding the form to modify
 * the image attachment.
 *
 * @since 2.5.0
 *
 * @global WP_Query $wp_the_query WordPress Query object.
 *
 * @param int   $post_id Post ID.
 * @param array $errors  Errors for attachment, if any.
 * @return string HTML content for media items of post gallery.
 */
function get_media_items( $post_id, $errors ) {
	return WP_Admin_Media_Functions::get_media_items( $post_id, $errors );
}

/**
 * Retrieves HTML form for modifying the image attachment.
 *
 * @since 2.5.0
 *
 * @global string $redir_tab
 *
 * @param int          $attachment_id Attachment ID for modification.
 * @param string|array $args          Optional. Override defaults.
 * @return string HTML form for attachment.
 *
 * @phpstan-return non-falsy-string
 */
function get_media_item( $attachment_id, $args = null ) {
	return WP_Admin_Media_Functions::get_media_item( $attachment_id, $args );
}

/**
 * Retrieves the media markup for an attachment.
 *
 * @since 3.5.0
 *
 * @param int   $attachment_id
 * @param array $args
 * @return array<string, string> An array containing the media item and its metadata.
 */
function get_compat_media_markup( $attachment_id, $args = null ) {
	return WP_Admin_Media_Functions::get_compat_media_markup( $attachment_id, $args );
}

/**
 * Outputs the legacy media upload header.
 *
 * @since 2.5.0
 */
function media_upload_header() {
	return WP_Admin_Media_Functions::media_upload_header();
}

/**
 * Outputs the legacy media upload form.
 *
 * @since 2.5.0
 *
 * @global string $type
 * @global string $tab
 *
 * @param array $errors
 */
function media_upload_form( $errors = null ) {
	return WP_Admin_Media_Functions::media_upload_form( $errors );
}

/**
 * Outputs the legacy media upload form for a given media type.
 *
 * @since 2.5.0
 *
 * @param string       $type
 * @param array        $errors
 * @param int|WP_Error $id
 */
function media_upload_type_form( $type = 'file', $errors = null, $id = null ) {
	return WP_Admin_Media_Functions::media_upload_type_form( $type, $errors, $id );
}

/**
 * Outputs the legacy media upload form for external media.
 *
 * @since 2.7.0
 *
 * @param string  $type
 * @param object  $errors
 * @param int     $id
 */
function media_upload_type_url_form( $type = null, $errors = null, $id = null ) {
	return WP_Admin_Media_Functions::media_upload_type_url_form( $type, $errors, $id );
}

/**
 * Adds gallery form to upload iframe.
 *
 * @since 2.5.0
 *
 * @global string $redir_tab
 * @global string $type
 * @global string $tab
 *
 * @param array $errors
 */
function media_upload_gallery_form( $errors ) {
	return WP_Admin_Media_Functions::media_upload_gallery_form( $errors );
}

/**
 * Outputs the legacy media upload form for the media library.
 *
 * @since 2.5.0
 *
 * @global wpdb      $wpdb            WordPress database abstraction object.
 * @global WP_Query  $wp_query        WordPress Query object.
 * @global WP_Locale $wp_locale       WordPress date and time locale object.
 * @global string    $type
 * @global string    $tab
 * @global array     $post_mime_types
 *
 * @param array $errors
 */
function media_upload_library_form( $errors ) {
	return WP_Admin_Media_Functions::media_upload_library_form( $errors );
}

/**
 * Creates the form for external url.
 *
 * @since 2.7.0
 *
 * @param string $default_view
 * @return string HTML content of the form.
 *
 * @phpstan-return non-falsy-string
 */
function wp_media_insert_url_form( $default_view = 'image' ) {
	return WP_Admin_Media_Functions::wp_media_insert_url_form( $default_view );
}

/**
 * Displays the multi-file uploader message.
 *
 * @since 2.6.0
 */
function media_upload_flash_bypass() {
	return WP_Admin_Media_Functions::media_upload_flash_bypass();
}

/**
 * Displays the browser's built-in uploader message.
 *
 * @since 2.6.0
 */
function media_upload_html_bypass() {
	return WP_Admin_Media_Functions::media_upload_html_bypass();
}

/**
 * Used to display a "After a file has been uploaded..." help message.
 *
 * @since 3.3.0
 */
function media_upload_text_after() {
	return WP_Admin_Media_Functions::media_upload_text_after();
}

/**
 * Displays the checkbox to scale images.
 *
 * @since 3.3.0
 */
function media_upload_max_image_resize() {
	return WP_Admin_Media_Functions::media_upload_max_image_resize();
}

/**
 * Displays the out of storage quota message in Multisite.
 *
 * @since 3.5.0
 */
function multisite_over_quota_message() {
	return WP_Admin_Media_Functions::multisite_over_quota_message();
}

/**
 * Displays the image and editor in the post editor
 *
 * @since 3.5.0
 *
 * @param WP_Post $post A post object.
 */
function edit_form_image_editor( $post ) {
	return WP_Admin_Media_Functions::edit_form_image_editor( $post );
}

/**
 * Displays non-editable attachment metadata in the publish meta box.
 *
 * @since 3.5.0
 */
function attachment_submitbox_metadata() {
	return WP_Admin_Media_Functions::attachment_submitbox_metadata();
}

/**
 * Parses ID3v2, ID3v1, and getID3 comments to extract usable data.
 *
 * @since 3.6.0
 *
 * @param array $metadata An existing array with data.
 * @param array $data     Data supplied by ID3 tags.
 */
function wp_add_id3_tag_data( &$metadata, $data ) {
	return WP_Admin_Media_Functions::wp_add_id3_tag_data( $metadata, $data );
}

/**
 * Retrieves metadata from a video file's ID3 tags.
 *
 * @since 3.6.0
 *
 * @param string $file Path to file.
 * @return array|false Returns array of metadata, if found.
 */
function wp_read_video_metadata( $file ) {
	return WP_Admin_Media_Functions::wp_read_video_metadata( $file );
}

/**
 * Retrieves metadata from an audio file's ID3 tags.
 *
 * @since 3.6.0
 *
 * @param string $file Path to file.
 * @return array|false Returns array of metadata, if found.
 */
function wp_read_audio_metadata( $file ) {
	return WP_Admin_Media_Functions::wp_read_audio_metadata( $file );
}

/**
 * Parses creation date from media metadata.
 *
 * The getID3 library doesn't have a standard method for getting creation dates,
 * so the location of this data can vary based on the MIME type.
 *
 * @since 4.9.0
 *
 * @link https://github.com/JamesHeinrich/getID3/blob/master/structure.txt
 *
 * @param array $metadata The metadata returned by getID3::analyze().
 * @return int|false A Unix timestamp for the media's creation date if available
 *                   or a boolean false if the timestamp could not be determined.
 */
function wp_get_media_creation_timestamp( $metadata ) {
	return WP_Admin_Media_Functions::wp_get_media_creation_timestamp( $metadata );
}

/**
 * Encapsulates the logic for Attach/Detach actions.
 *
 * @since 4.2.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 *
 * @param int    $parent_id Attachment parent ID.
 * @param string $action    Optional. Attach/detach action. Accepts 'attach' or 'detach'.
 *                          Default 'attach'.
 */
function wp_media_attach_action( $parent_id, $action = 'attach' ) {
	return WP_Admin_Media_Functions::wp_media_attach_action( $parent_id, $action );
}
