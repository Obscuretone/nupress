<?php
/**
 * Handles a public comment submission and its follow-up redirect.
 *
 * @package WordPress
 */

class WP_Comments_Post_Page_Controller {
	private array $post;

	public function __construct(
		array &$post,
		private Closure $submit,
		private Closure $get_user
	) {
		$this->post =& $post;
	}

	/**
	 * Returns redirect arguments, or null when a silent submission failure ends the request.
	 */
	public function __invoke( &$comment, &$user, &$cookies_consent ): ?array {
		$comment = ($this->submit)( WP_Formatting_Functions::wp_unslash( $this->post ) );
		if ( WP_Load_Functions::is_wp_error( $comment ) ) {
			$data = (int) $comment->get_error_data();
			if ( ! empty( $data ) ) {
				\wp_die(
					'<p>' . $comment->get_error_message() . '</p>',
					__( 'Comment Submission Failure' ),
					array(
						'response'  => $data,
						'back_link' => true,
					)
				);
			} else {
				return null;
			}
		}

		$user            = ($this->get_user)();
		$cookies_consent = ( isset( $this->post['wp-comment-cookies-consent'] ) );

		/**
		 * Fires after comment cookies are set.
		 *
		 * @since 3.4.0
		 * @since 4.9.6 The `$cookies_consent` parameter was added.
		 *
		 * @param WP_Comment $comment         Comment object.
		 * @param WP_User    $user            Comment author's user object. The user may not exist.
		 * @param bool       $cookies_consent Comment author's consent to store cookies.
		 */
		do_action( 'set_comment_cookies', $comment, $user, $cookies_consent );

		$location = empty( $this->post['redirect_to'] ) ? \get_comment_link( $comment ) : $this->post['redirect_to'] . '#comment-' . $comment->comment_ID;

		// If user didn't consent to cookies, add specific query arguments to display the awaiting moderation message.
		if ( ! $cookies_consent && 'unapproved' === WP_Comment_Functions::wp_get_comment_status( $comment ) && ! empty( $comment->comment_author_email ) ) {
			$location = \add_query_arg(
				array(
					'unapproved'      => $comment->comment_ID,
					'moderation-hash' => wp_hash( $comment->comment_date_gmt ),
				),
				$location
			);
		}

		/**
		 * Filters the location URI to send the commenter after posting.
		 *
		 * @since 2.0.5
		 *
		 * @param string     $location The 'redirect_to' URI sent via $this->post.
		 * @param WP_Comment $comment  Comment object.
		 */
		$location = apply_filters( 'comment_post_redirect', $location, $comment );

		return array( 'location' => $location );
	}
}
