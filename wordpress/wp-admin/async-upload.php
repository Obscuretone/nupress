<?php
/**
 * Server-side file upload handler from wp-plupload or other asynchronous upload methods.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( isset( $_REQUEST['action'] ) && 'upload-attachment' === $_REQUEST['action'] ) {
	define( 'DOING_AJAX', true );
}

if ( ! defined( 'WP_ADMIN' ) ) {
	define( 'WP_ADMIN', true );
}

/** Load WordPress Bootstrap */
require_once dirname( __DIR__ ) . '/wp-load.php';

require_once ABSPATH . 'wp-admin/admin.php';

WP_Page_Response::for_headers( array( 'Content-Type: text/plain; charset=' . \get_option( 'blog_charset' ) ) )->send();

if ( isset( $_REQUEST['action'] ) && 'upload-attachment' === $_REQUEST['action'] ) {
	WP_Admin_Ajax_Actions_Functions::register_legacy_functions();

	WP_Functions_Functions::send_nosniff_header();
	WP_Functions_Functions::nocache_headers();

	\wp_ajax_upload_attachment();
	die( '0' );
}

if ( ! WP_Capabilities_Functions::current_user_can( 'upload_files' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to upload files.' ) );
}

// Just fetch the detail form for that attachment.
if ( isset( $_REQUEST['attachment_id'] ) && (int) $_REQUEST['attachment_id'] && $_REQUEST['fetch'] ) {
	$id   = (int) $_REQUEST['attachment_id'];
	$post = \get_post( $id );
	if ( 'attachment' !== $post->post_type ) {
		\wp_die( __( 'Invalid post type.' ) );
	}

	switch ( $_REQUEST['fetch'] ) {
		case 3:
			$thumb_url = WP_Media_Functions::wp_get_attachment_image_src( $id, 'thumbnail', true );
			$file      = WP_Post_Functions::get_attached_file( $post->ID );
			$file_url  = \wp_get_attachment_url( $post->ID );
			$title     = $post->post_title ? $post->post_title : WP_Formatting_Functions::wp_basename( $file );

			WP_Page_Response::for_view(
				ABSPATH . 'views/wp-admin/async-upload-details.php',
				compact( 'id', 'thumb_url', 'file', 'file_url', 'title' )
			)->send();
			exit;
		case 2:
			\add_filter( 'attachment_fields_to_edit', 'media_single_attachment_fields_to_edit', 10, 2 );
			$body = \get_media_item(
				$id,
				array(
					'send'   => false,
					'delete' => true,
				)
			);
			break;
		default:
			\add_filter( 'attachment_fields_to_edit', 'media_post_single_attachment_fields_to_edit', 10, 2 );
			$body = \get_media_item( $id );
			break;
	}
	WP_Page_Response::for_view( ABSPATH . 'views/wp-admin/async-upload-result.php', array( 'body' => $body ) )->send();
	exit;
}

check_admin_referer( 'media-form' );

$post_id = 0;
if ( isset( $_REQUEST['post_id'] ) ) {
	$post_id = WP_Load_Functions::absint( $_REQUEST['post_id'] );
	if ( ! \get_post( $post_id ) || ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
		$post_id = 0;
	}
}

$id = \media_handle_upload( 'async-upload', $post_id );
if ( WP_Load_Functions::is_wp_error( $id ) ) {
	WP_Page_Response::for_view(
		ABSPATH . 'views/wp-admin/async-upload-error.php',
		array(
			'filename'      => $_FILES['async-upload']['name'],
			'error_message' => $id->get_error_message(),
		)
	)->send();
	exit;
}

if ( $_REQUEST['short'] ) {
	// Short form response - attachment ID only.
	$body = $id;
} else {
	// Long form response - big chunk of HTML.
	$type = $_REQUEST['type'];

	/**
	 * Filters the returned ID of an uploaded attachment.
	 *
	 * The dynamic portion of the hook name, `$type`, refers to the attachment type.
	 *
	 * Possible hook names include:
	 *
	 *  - `async_upload_audio`
	 *  - `async_upload_file`
	 *  - `async_upload_image`
	 *  - `async_upload_video`
	 *
	 * @since 2.5.0
	 *
	 * @param int $id Uploaded attachment ID.
	 */
	$body = apply_filters( "async_upload_{$type}", $id );
}

WP_Page_Response::for_view( ABSPATH . 'views/wp-admin/async-upload-result.php', array( 'body' => $body ) )->send();
