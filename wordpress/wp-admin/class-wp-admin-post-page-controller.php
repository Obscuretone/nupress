<?php
/**
 * Handles actions submitted to the post administration screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Post_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function save_quick_draft( array &$request, array &$post_data, &$post ): array {
		// Check nonce and capabilities.
		$nonce     = $request['_wpnonce'];
		$error_msg = false;

		// For output of the Quick Draft dashboard widget.
		WP_Admin_Dashboard_Functions::register_legacy_functions();

		if ( ! wp_verify_nonce( $nonce, 'add-post' ) ) {
			$error_msg = __( 'Unable to submit this form, please refresh and try again.' );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( \get_post_type_object( 'post' )->cap->create_posts ) ) {
			return array( true, null );
		}

		if ( $error_msg ) {
			return array( false, \wp_dashboard_quick_press( $error_msg ) );
		}

		$post = \get_post( $request['post_ID'] );
		($this->check_referer)( 'add-' . $post->post_type );

		$post_data['comment_status'] = WP_Comment_Functions::get_default_comment_status( $post->post_type );
		$post_data['ping_status']    = WP_Comment_Functions::get_default_comment_status( $post->post_type, 'pingback' );

		$quickdraft_post_title   = trim( $post_data['post_title'] );
		$quickdraft_post_content = trim( $post_data['content'] );

		if ( empty( $quickdraft_post_title ) && empty( $quickdraft_post_content ) ) {
			return array( false, \wp_dashboard_quick_press( __( 'Cannot create a draft post with empty title and content.' ) ) );
		}

		// Wrap Quick Draft content in a Paragraph block.
		if (
			WP_Post_Functions::use_block_editor_for_post_type( $post->post_type ) &&
			! empty( $quickdraft_post_content ) &&
			! str_contains( $quickdraft_post_content, '<!-- wp:paragraph -->' )
		) {
			// Note that `edit_post()` reads from the $_POST superglobal by reference.
			$post_data['content'] = sprintf(
				'<!-- wp:paragraph -->%s<!-- /wp:paragraph -->',
				str_replace( array( "\r\n", "\r", "\n" ), '<br />', $quickdraft_post_content )
			);
		}

		\edit_post();
		\wp_dashboard_quick_press( __( 'Draft created successfully.' ), 'success' );
		return array( true, null );
	}

	public function create( &$action, &$post_type ) {
		($this->check_referer)( 'add-' . $post_type );
		return 'postajaxpost' === $action ? \edit_post() : WP_Admin_Post_Functions::write_post();
	}

	public function update_attachment( &$post_id, array &$post_data ): void {
		($this->check_referer)( 'update-post_' . $post_id );

		// Don't let these be changed.
		unset( $post_data['guid'] );
		$post_data['post_type'] = 'attachment';

		// Update the thumbnail filename.
		$newmeta          = WP_Post_Functions::wp_get_attachment_metadata( $post_id, true );
		$newmeta['thumb'] = WP_Formatting_Functions::wp_basename( $post_data['thumb'] );

		WP_Post_Functions::wp_update_attachment_metadata( $post_id, $newmeta );
	}

	public function save( &$post_id, array &$cookies ): void {
		($this->check_referer)( 'update-post_' . $post_id );

		$post_id = \edit_post();

		// Session cookie flag that the post was saved.
		if ( isset( $cookies['wp-saving-post'] ) && $cookies['wp-saving-post'] === $post_id . '-check' ) {
			WP_Page_Response::for_headers(
				cookies: array( array( 'wp-saving-post', $post_id . '-saved', time() + DAY_IN_SECONDS, ADMIN_COOKIE_PATH, COOKIE_DOMAIN, \is_ssl() ) )
			)->send();
		}
	}

	public function authorize_edit( &$post_id, &$post, &$post_type_object, &$typenow ): void {
		if ( ! $post ) {
			\wp_die( __( 'You attempted to edit an item that does not exist. Perhaps it was deleted?' ), 404 );
		}

		if ( ! $post_type_object ) {
			\wp_die( __( 'Invalid post type.' ), 400 );
		}

		if ( ! in_array( $typenow, \get_post_types( array( 'show_ui' => true ) ), true ) ) {
			\wp_die( __( 'Sorry, you are not allowed to edit posts in this post type.' ), 403 );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
			\wp_die( __( 'Sorry, you are not allowed to edit this item.' ), 403 );
		}

		if ( 'trash' === $post->post_status ) {
			\wp_die( __( 'You cannot edit this item because it is in the Trash. Please restore it and try again.' ), 409 );
		}
	}

	public function take_edit_lock( &$post_id ) {
		($this->check_referer)( 'lock-post_' . $post_id );
		WP_Admin_Post_Functions::wp_set_post_lock( $post_id );

		return WP_Link_Template_Functions::get_edit_post_link( $post_id, 'url' );
	}

	public function prepare_classic_edit_lock( &$post, &$post_type, &$active_post_lock ): void {
		if ( ! WP_Admin_Post_Functions::wp_check_post_lock( $post->ID ) ) {
			$active_post_lock = WP_Admin_Post_Functions::wp_set_post_lock( $post->ID );

			if ( 'attachment' !== $post_type ) {
				WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'autosave' );
			}
		}
	}

	public function preview( &$post_id ) {
		($this->check_referer)( 'update-post_' . $post_id );

		return \post_preview();
	}

	public function toggle_custom_fields(): void {
		($this->check_referer)( 'toggle-custom-fields', 'toggle-custom-fields-nonce' );

		$current_user_id = WP_User_Functions::get_current_user_id();
		if ( $current_user_id ) {
			$enable_custom_fields = (bool) WP_User_Functions::get_user_meta( $current_user_id, 'enable_custom_fields', true );
			WP_User_Functions::update_user_meta( $current_user_id, 'enable_custom_fields', ! $enable_custom_fields );
		}
	}

	public function trash( &$post_id, &$post, &$post_type_object, &$sendback ): string {
		($this->check_referer)( 'trash-post_' . $post_id );

		if ( ! $post ) {
			\wp_die( __( 'The item you are trying to move to the Trash no longer exists.' ), 410 );
		}

		if ( ! $post_type_object ) {
			\wp_die( __( 'Invalid post type.' ), 400 );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_post', $post_id ) ) {
			\wp_die( __( 'Sorry, you are not allowed to move this item to the Trash.' ), 403 );
		}

		$user_id = WP_Admin_Post_Functions::wp_check_post_lock( $post_id );
		if ( $user_id ) {
			$user = get_userdata( $user_id );
			/* translators: %s: User's display name. */
			\wp_die( sprintf( __( 'You cannot move this item to the Trash. %s is currently editing.' ), $user->display_name ), 409 );
		}

		if ( ! WP_Post_Functions::wp_trash_post( $post_id ) ) {
			\wp_die( __( 'Error in moving the item to Trash.' ), 500 );
		}

		return \add_query_arg(
			array(
				'trashed' => 1,
				'ids'     => $post_id,
			),
			$sendback
		);
	}

	public function untrash( &$post_id, &$post, &$post_type_object, &$sendback ): string {
		($this->check_referer)( 'untrash-post_' . $post_id );

		if ( ! $post ) {
			\wp_die( __( 'The item you are trying to restore from the Trash no longer exists.' ), 410 );
		}

		if ( ! $post_type_object ) {
			\wp_die( __( 'Invalid post type.' ), 400 );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_post', $post_id ) ) {
			\wp_die( __( 'Sorry, you are not allowed to restore this item from the Trash.' ), 403 );
		}

		if ( ! WP_Post_Functions::wp_untrash_post( $post_id ) ) {
			\wp_die( __( 'Error in restoring the item from Trash.' ), 500 );
		}

		$sendback = \add_query_arg(
			array(
				'untrashed' => 1,
				'ids'       => $post_id,
			),
			$sendback
		);
		return $sendback;
	}

	public function delete( &$post_id, &$post, &$post_type_object, &$sendback ): string {
		($this->check_referer)( 'delete-post_' . $post_id );

		if ( ! $post ) {
			\wp_die( __( 'This item has already been deleted.' ), 410 );
		}

		if ( ! $post_type_object ) {
			\wp_die( __( 'Invalid post type.' ), 400 );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'delete_post', $post_id ) ) {
			\wp_die( __( 'Sorry, you are not allowed to delete this item.' ), 403 );
		}

		if ( 'attachment' === $post->post_type ) {
			$force = ( ! MEDIA_TRASH );
			if ( ! \wp_delete_attachment( $post_id, $force ) ) {
				\wp_die( __( 'Error in deleting the attachment.' ), 500 );
			}
		} else {
			if ( ! \wp_delete_post( $post_id, true ) ) {
				\wp_die( __( 'Error in deleting the item.' ), 500 );
			}
		}

		return \add_query_arg( 'deleted', 1, $sendback );
	}
}
