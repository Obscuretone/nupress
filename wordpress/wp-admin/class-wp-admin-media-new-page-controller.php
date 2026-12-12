<?php
/**
 * Handles the new media page request.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Media_New_Page_Controller {
	public function __construct(
		private array $request,
		private array $post,
		private array $files,
		private Closure $current_user_can,
		private Closure $get_post
	) {}

	/**
	 * Returns the form's post ID, or null when a POST should redirect to the library.
	 */
	public function __invoke(): ?int {
		if ( ! ($this->current_user_can)( 'upload_files' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to upload files.' ) );
		}

		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'plupload-handlers' );
		WP_Media_Functions::wp_enqueue_media_new_upload();

		$post_id = 0;
		if ( isset( $this->request['post_id'] ) ) {
			$post_id = WP_Load_Functions::absint( $this->request['post_id'] );
			if ( ! ($this->get_post)( $post_id ) || ! ($this->current_user_can)( 'edit_post', $post_id ) ) {
				$post_id = 0;
			}
		}

		if ( $this->post ) {
			if ( isset( $this->post['html-upload'] ) && ! empty( $this->files ) ) {
				check_admin_referer( 'media-form' );
				// Upload File button was clicked.
				$upload_id = \media_handle_upload( 'async-upload', $post_id );
				if ( WP_Load_Functions::is_wp_error( $upload_id ) ) {
					\wp_die( $upload_id );
				}
			}
			return null;
		}

		return $post_id;
	}
}
