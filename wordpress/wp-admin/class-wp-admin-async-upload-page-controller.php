<?php
/**
 * Handles the legacy asynchronous media upload and attachment detail actions.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Async_Upload_Page_Controller {
	public function __construct(
		private array $request,
		private array $files,
		private Closure $current_user_can,
		private Closure $get_post,
		private Closure $check_referer,
		private Closure $upload,
		private ?Closure $read_files = null
	) {}

	public function __invoke( &$post ): WP_Page_Response {
		if ( ! ($this->current_user_can)( 'upload_files' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to upload files.' ) );
		}

		// Just fetch the detail form for that attachment.
		if ( isset( $this->request['attachment_id'] ) && (int) $this->request['attachment_id'] && $this->request['fetch'] ) {
			return $this->attachment_details( $post, (int) $this->request['attachment_id'], $this->request['fetch'] );
		}
		return $this->upload_attachment();
	}

	private function attachment_details( &$post, int $id, $fetch ): WP_Page_Response {
		$post = ($this->get_post)( $id );
		if ( 'attachment' !== $post->post_type ) {
			\wp_die( __( 'Invalid post type.' ) );
		}

		switch ( $fetch ) {
			case 3:
				$thumb_url = WP_Media_Functions::wp_get_attachment_image_src( $id, 'thumbnail', true );
				$file      = WP_Post_Functions::get_attached_file( $post->ID );
				$file_url  = \wp_get_attachment_url( $post->ID );
				$title     = $post->post_title ? $post->post_title : WP_Formatting_Functions::wp_basename( $file );

				return WP_Page_Response::for_view(
					ABSPATH . 'views/wp-admin/async-upload-details.php',
					compact( 'id', 'thumb_url', 'file', 'file_url', 'title' )
				)->terminate_after_send();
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
		return WP_Page_Response::for_view( ABSPATH . 'views/wp-admin/async-upload-result.php', array( 'body' => $body ) )->terminate_after_send();
	}

	private function upload_attachment(): WP_Page_Response {
		($this->check_referer)( 'media-form' );

		$post_id = 0;
		if ( isset( $this->request['post_id'] ) ) {
			$post_id = WP_Load_Functions::absint( $this->request['post_id'] );
			if ( ! ($this->get_post)( $post_id ) || ! ($this->current_user_can)( 'edit_post', $post_id ) ) {
				$post_id = 0;
			}
		}

		$id = ($this->upload)( 'async-upload', $post_id );
		if ( WP_Load_Functions::is_wp_error( $id ) ) {
			$files = $this->read_files ? ($this->read_files)() : $this->files;
			return WP_Page_Response::for_view(
				ABSPATH . 'views/wp-admin/async-upload-error.php',
				array(
					'filename'      => $files['async-upload']['name'],
					'error_message' => $id->get_error_message(),
				)
			)->terminate_after_send();
		}

		if ( $this->request['short'] ) {
			// Short form response - attachment ID only.
			$body = $id;
		} else {
			// Long form response - big chunk of HTML.
			$type = $this->request['type'];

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

		return WP_Page_Response::for_view( ABSPATH . 'views/wp-admin/async-upload-result.php', array( 'body' => $body ) );
	}
}
