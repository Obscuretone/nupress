<?php
/**
 * Selects and restores post revisions for the administration page.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Revision_Page_Controller {
	public function __construct(
		private ?int $revision_id,
		private string $action,
		private Closure $get_revision,
		private Closure $get_post,
		private Closure $current_user_can
	) {}

	/**
	 * Returns the redirect for a completed or unavailable action, or false to render the comparison.
	 */
	public function __invoke( &$post, &$revision ): string|false {
		$redirect = 'edit.php';

		switch ( $this->action ) {
			case 'restore':
				$revision = ($this->get_revision)( $this->revision_id );
				if ( ! $revision ) {
					break;
				}

				if ( ! ($this->current_user_can)( 'edit_post', $revision->post_parent ) ) {
					break;
				}

				$post = ($this->get_post)( $revision->post_parent );
				if ( ! $post ) {
					break;
				}

				// Don't restore if revisions are disabled and this is not an autosave.
				if ( ! WP_Revision_Functions::wp_revisions_enabled( $post ) && ! WP_Revision_Functions::wp_is_post_autosave( $revision ) ) {
					$redirect = 'edit.php?post_type=' . $post->post_type;
					break;
				}

				// Don't restore if the post is locked.
				if ( WP_Admin_Post_Functions::wp_check_post_lock( $post->ID ) ) {
					break;
				}

				check_admin_referer( "restore-post_{$revision->ID}" );

				/*
				 * Ensure the global $post remains the same after revision is restored.
				 * Because wp_insert_post() and wp_transition_post_status() are called
				 * during the process, plugins can unexpectedly modify $post.
				 */
				$backup_global_post = clone $post;

				WP_Revision_Functions::wp_restore_post_revision( $revision->ID );

				// Restore the global $post as it was before.
				$post = $backup_global_post;

				$redirect = \add_query_arg(
					array(
						'message'  => 5,
						'revision' => $revision->ID,
					),
					WP_Link_Template_Functions::get_edit_post_link( $post->ID, 'url' )
				);
				break;
			case 'view':
			case 'edit':
			default:
				$revision = ($this->get_revision)( $this->revision_id );
				if ( ! $revision ) {
					break;
				}

				$post = ($this->get_post)( $revision->post_parent );
				if ( ! $post ) {
					break;
				}

				if ( ! ($this->current_user_can)( 'read_post', $revision->ID ) || ! ($this->current_user_can)( 'edit_post', $revision->post_parent ) ) {
					break;
				}

				// Bail if revisions are disabled and this is not an autosave.
				if ( ! WP_Revision_Functions::wp_revisions_enabled( $post ) && ! WP_Revision_Functions::wp_is_post_autosave( $revision ) ) {
					$redirect = 'edit.php?post_type=' . $post->post_type;
					break;
				}


				$redirect = false;
				break;
		}

		// Empty post_type means either malformed object found, or no valid parent was found.
		if ( ! $redirect && empty( $post->post_type ) ) {
			$redirect = 'edit.php';
		}

		return $redirect;
	}
}
