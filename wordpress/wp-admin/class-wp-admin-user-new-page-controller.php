<?php
/**
 * Handles account creation and site invitations from Add User.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_User_New_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function add_existing( array &$request, array &$post, &$blog_id ): string {
		($this->check_referer)( 'add-user', '_wpnonce_add-user' );

		$user_details = null;
		$user_email   = WP_Formatting_Functions::wp_unslash( $request['email'] );

		if ( str_contains( $user_email, '@' ) ) {
			$user_details = get_user_by( 'email', $user_email );
		} else {
			if ( WP_Capabilities_Functions::current_user_can( 'manage_network_users' ) ) {
				$user_details = get_user_by( 'login', $user_email );
			} else {
				return \add_query_arg( array( 'update' => 'enter_email' ), 'user-new.php' );
			}
		}

		if ( ! $user_details ) {
			return \add_query_arg( array( 'update' => 'does_not_exist' ), 'user-new.php' );
		}

		if ( ! WP_Capabilities_Functions::current_user_can( 'promote_user', $user_details->ID ) ) {
			\wp_die(
				'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
				'<p>' . __( 'Sorry, you are not allowed to add users to this network.' ) . '</p>',
				403
			);
		}

		// Adding an existing user to this blog.
		$new_user_email = array();
		$redirect       = 'user-new.php';
		$username       = $user_details->user_login;
		$user_id        = $user_details->ID;

		if ( array_key_exists( $blog_id, \get_blogs_of_user( $user_id ) ) ) {
			$redirect = \add_query_arg( array( 'update' => 'addexisting' ), 'user-new.php' );
		} else {
			if ( isset( $post['noconfirmation'] ) && WP_Capabilities_Functions::current_user_can( 'manage_network_users' ) ) {

				WP_Admin_MS_Functions::wp_ensure_editable_role( $request['role'] );

				$result = WP_MS_Functions_Functions::add_existing_user_to_blog(
					array(
						'user_id' => $user_id,
						'role'    => $request['role'],
					)
				);

				if ( ! WP_Load_Functions::is_wp_error( $result ) ) {
					$redirect = \add_query_arg(
						array(
							'update'  => 'addnoconfirmation',
							'user_id' => $user_id,
						),
						'user-new.php'
					);
				} else {
					$redirect = \add_query_arg( array( 'update' => 'could_not_add' ), 'user-new.php' );
				}
			} else {
				$newuser_key = wp_generate_password( 20, false );
				\add_option(
					'new_user_' . $newuser_key,
					array(
						'user_id' => $user_id,
						'email'   => $user_details->user_email,
						'role'    => $request['role'],
					)
				);

				$roles = WP_Admin_User_Functions::get_editable_roles();
				$role  = $roles[ $request['role'] ];

				/**
				 * Fires immediately after an existing user is invited to join the site, but before the notification is sent.
				 *
				 * @since 4.4.0
				 *
				 * @param int    $user_id     The invited user's ID.
				 * @param array  $role        Array containing role information for the invited user.
				 * @param string $newuser_key The key of the invitation.
				 */
				do_action( 'invite_user', $user_id, $role, $newuser_key );

				$switched_locale = \switch_to_user_locale( $user_id );

				if ( '' !== \get_option( 'blogname' ) ) {
					$site_title = WP_Formatting_Functions::wp_specialchars_decode( \get_option( 'blogname' ), ENT_QUOTES );
				} else {
					$site_title = parse_url( WP_Link_Template_Functions::home_url(), PHP_URL_HOST );
				}

				/* translators: 1: Site title, 2: Site URL, 3: User role, 4: Activation URL. */
				$message = __(
					'Hi,

You\'ve been invited to join \'%1$s\' at
%2$s with the role of %3$s.

Please click the following link to confirm the invite:
%4$s'
				);

				$new_user_email['to']      = $user_details->user_email;
				$new_user_email['subject'] = sprintf(
					/* translators: Joining confirmation notification email subject. %s: Site title. */
					__( '[%s] Joining Confirmation' ),
					$site_title
				);
				$new_user_email['message'] = sprintf(
					$message,
					\get_option( 'blogname' ),
					WP_Link_Template_Functions::home_url(),
					WP_Formatting_Functions::wp_specialchars_decode( WP_L10n_Functions::translate_user_role( $role['name'] ) ),
					WP_Link_Template_Functions::home_url( "/newbloguser/$newuser_key/" )
				);
				$new_user_email['headers'] = '';

				/**
				 * Filters the contents of the email sent when an existing user is invited to join the site.
				 *
				 * @since 5.6.0
				 *
				 * @param array  $new_user_email {
				 *     Used to build wp_mail().
				 *
				 *     @type string $to      The email address of the invited user.
				 *     @type string $subject The subject of the email.
				 *     @type string $message The content of the email.
				 *     @type string $headers Headers.
				 * }
				 * @param int    $user_id        The invited user's ID.
				 * @param array  $role           Array containing role information for the invited user.
				 * @param string $newuser_key    The key of the invitation.
				 *
				 */
				$new_user_email = apply_filters( 'invited_user_email', $new_user_email, $user_id, $role, $newuser_key );

				wp_mail(
					$new_user_email['to'],
					$new_user_email['subject'],
					$new_user_email['message'],
					$new_user_email['headers']
				);

				if ( $switched_locale ) {
					\restore_previous_locale();
				}

				$redirect = \add_query_arg( array( 'update' => 'add' ), 'user-new.php' );
			}
		}

		return $redirect;
	}

	public function create( array &$request, array &$post, &$wpdb, &$add_user_errors ): ?string {
		($this->check_referer)( 'create-user', '_wpnonce_create-user' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'create_users' ) ) {
			\wp_die(
				'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
				'<p>' . __( 'Sorry, you are not allowed to create users.' ) . '</p>',
				403
			);
		}

		if ( ! WP_Load_Functions::is_multisite() ) {
			$user_id = \edit_user();

			if ( WP_Load_Functions::is_wp_error( $user_id ) ) {
				$add_user_errors = $user_id;
			} else {
				if ( WP_Capabilities_Functions::current_user_can( 'list_users' ) ) {
					$redirect = 'users.php?update=add&id=' . $user_id;
				} else {
					$redirect = \add_query_arg( 'update', 'add', 'user-new.php' );
				}

				return $redirect;
			}
		} else {
			// Adding a new user to this site.
			$new_user_email = WP_Formatting_Functions::wp_unslash( $request['email'] );
			$user_details   = \wpmu_validate_user_signup( $request['user_login'], $new_user_email );

			if ( WP_Load_Functions::is_wp_error( $user_details['errors'] ) && $user_details['errors']->has_errors() ) {
				$add_user_errors = $user_details['errors'];
			} else {
				/** This filter is documented in wp-includes/user.php */
				$new_user_login = apply_filters( 'pre_user_login', WP_Formatting_Functions::sanitize_user( WP_Formatting_Functions::wp_unslash( $request['user_login'] ), true ) );

				if ( isset( $post['noconfirmation'] ) && WP_Capabilities_Functions::current_user_can( 'manage_network_users' ) ) {
					\add_filter( 'wpmu_signup_user_notification', '__return_false' );  // Disable confirmation email.
					\add_filter( 'wpmu_welcome_user_notification', '__return_false' ); // Disable welcome email.
				}

				WP_Admin_MS_Functions::wp_ensure_editable_role( $request['role'] );

				\wpmu_signup_user(
					$new_user_login,
					$new_user_email,
					array(
						'add_to_blog' => \get_current_blog_id(),
						'new_role'    => $request['role'],
					)
				);

				if ( isset( $post['noconfirmation'] ) && WP_Capabilities_Functions::current_user_can( 'manage_network_users' ) ) {
					$new_user = WP_User_Profile_Transaction::activate_site_signup( $wpdb, $new_user_login, $new_user_email );
					if ( WP_Load_Functions::is_wp_error( $new_user ) ) {
						$redirect = \add_query_arg( array( 'update' => 'addnoconfirmation' ), 'user-new.php' );
					} elseif ( ! \is_user_member_of_blog( $new_user['user_id'] ) ) {
						$redirect = \add_query_arg( array( 'update' => 'created_could_not_add' ), 'user-new.php' );
					} else {
						$redirect = \add_query_arg(
							array(
								'update'  => 'addnoconfirmation',
								'user_id' => $new_user['user_id'],
							),
							'user-new.php'
						);
					}
				} else {
					$redirect = \add_query_arg( array( 'update' => 'newuserconfirmation' ), 'user-new.php' );
				}

				return $redirect;
			}
		}

		return null;
	}
}
