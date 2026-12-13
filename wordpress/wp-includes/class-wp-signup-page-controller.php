<?php
/**
 * Dispatches the stages of multisite signup.
 *
 * @package WordPress
 */

class WP_Signup_Page_Controller {
	private array $post;

	public function __construct( array &$post ) {
		$this->post =& $post;
	}

	public function __invoke( &$active_signup, $newblogname, $stage, bool $show_network_notice, bool $signup_needs_login ): WP_Page_Response {
		// Run the stage inside the view to keep its hooks and output in page order.
		$render_signup = function () use ( &$active_signup, $newblogname, $stage ) {
			return $this->render_stage( $stage, $active_signup, $newblogname );
		};

		return WP_Page_Response::for_view(
			ABSPATH . 'views/wp-signup.php',
			array(
				'active_signup'            => &$active_signup,
				'show_network_notice'      => $show_network_notice,
				'signup_needs_login'       => $signup_needs_login,
				'render_signup'            => $render_signup,
				'newblogname'              => $newblogname,
				'show_missing_site_notice' => ! in_array( $stage, array( 'validate-user-signup', 'validate-blog-signup', 'gimmeanotherblog' ), true ),
			)
		);
	}

	public function render_stage( $stage, &$active_signup, $newblogname ): ?string {
		switch ( $stage ) {
			case 'validate-user-signup':
				if ( 'all' === $active_signup
					|| ( 'blog' === $this->post['signup_for'] && 'blog' === $active_signup )
					|| ( 'user' === $this->post['signup_for'] && 'user' === $active_signup )
				) {
					\validate_user_signup();
				} else {
					return __( 'User registration has been disabled.' );
				}
				break;

			case 'validate-blog-signup':
				if ( 'all' === $active_signup || 'blog' === $active_signup ) {
					\validate_blog_signup();
				} else {
					return __( 'Site registration has been disabled.' );
				}
				break;

			case 'gimmeanotherblog':
				if ( 'all' === $active_signup || 'blog' === $active_signup ) {
					\validate_another_blog_signup();
				} else {
					return __( 'Site registration has been disabled.' );
				}
				break;

			default:
				$user_email = $this->post['user_email'] ?? '';
				/**
				 * Fires when the site sign-up form is sent.
				 *
				 * @since 3.0.0
				 */
				do_action( 'preprocess_signup_form' );

				if ( is_user_logged_in() && ( 'all' === $active_signup || 'blog' === $active_signup ) ) {
					WP_Page_Wp_Signup_Functions::signup_another_blog( $newblogname );
				} elseif ( ! is_user_logged_in() && ( 'all' === $active_signup || 'user' === $active_signup ) ) {
					\signup_user( $newblogname, $user_email );
				} elseif ( ! is_user_logged_in() && ( 'blog' === $active_signup ) ) {
					return __( 'Sorry, new registrations are not allowed at this time.' );
				} else {
					return __( 'You are logged in already. No need to register again!' );
				}
				break;
		}

		return null;
	}
}
