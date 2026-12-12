<?php
/**
 * Handles personal data requests from the Export and Erase administrative screens.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Privacy_Requests_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function handle( array &$post ): void {
		if ( isset( $post['privacy_action_email_retry'] ) ) {
			($this->check_referer)( 'bulk-privacy_requests' );

			$request_id = WP_Load_Functions::absint( array_key_first( (array) WP_Formatting_Functions::wp_unslash( $post['privacy_action_email_retry'] ) ) );
			$result     = WP_Admin_Privacy_Tools_Functions::_wp_privacy_resend_request( $request_id );

			if ( WP_Load_Functions::is_wp_error( $result ) ) {
				\add_settings_error(
					'privacy_action_email_retry',
					'privacy_action_email_retry',
					$result->get_error_message(),
					'error'
				);
			} else {
				\add_settings_error(
					'privacy_action_email_retry',
					'privacy_action_email_retry',
					__( 'Confirmation request sent again successfully.' ),
					'success'
				);
			}
		} elseif ( isset( $post['action'] ) ) {
			$action = ! empty( $post['action'] ) ? WP_Formatting_Functions::sanitize_key( WP_Formatting_Functions::wp_unslash( $post['action'] ) ) : '';

			switch ( $action ) {
				case 'add_export_personal_data_request':
				case 'add_remove_personal_data_request':
					($this->check_referer)( 'personal-data-request' );

					if ( ! isset( $post['type_of_action'], $post['username_or_email_for_privacy_request'] ) ) {
						\add_settings_error(
							'action_type',
							'action_type',
							__( 'Invalid personal data action.' ),
							'error'
						);
					}
					$action_type               = WP_Formatting_Functions::sanitize_text_field( WP_Formatting_Functions::wp_unslash( $post['type_of_action'] ) );
					$username_or_email_address = WP_Formatting_Functions::sanitize_text_field( WP_Formatting_Functions::wp_unslash( $post['username_or_email_for_privacy_request'] ) );
					$email_address             = '';
					$status                    = 'pending';

					if ( ! isset( $post['send_confirmation_email'] ) ) {
						$status = 'confirmed';
					}

					if ( ! in_array( $action_type, WP_User_Functions::_wp_privacy_action_request_types(), true ) ) {
						\add_settings_error(
							'action_type',
							'action_type',
							__( 'Invalid personal data action.' ),
							'error'
						);
					}

					if ( ! WP_Formatting_Functions::is_email( $username_or_email_address ) ) {
						$user = get_user_by( 'login', $username_or_email_address );
						if ( ! $user instanceof WP_User ) {
							\add_settings_error(
								'username_or_email_for_privacy_request',
								'username_or_email_for_privacy_request',
								__( 'Unable to add this request. A valid email address or username must be supplied.' ),
								'error'
							);
						} else {
							$email_address = $user->user_email;
						}
					} else {
						$email_address = $username_or_email_address;
					}

					if ( empty( $email_address ) ) {
						break;
					}

					$request_id = WP_User_Functions::wp_create_user_request( $email_address, $action_type, array(), $status );
					$message    = '';

					if ( WP_Load_Functions::is_wp_error( $request_id ) ) {
						$message = $request_id->get_error_message();
					} elseif ( ! $request_id ) {
						$message = __( 'Unable to initiate confirmation request.' );
					}

					if ( $message ) {
						\add_settings_error(
							'username_or_email_for_privacy_request',
							'username_or_email_for_privacy_request',
							$message,
							'error'
						);
						break;
					}

					if ( 'pending' === $status ) {
						WP_User_Functions::wp_send_user_request( $request_id );

						$message = __( 'Confirmation request initiated successfully.' );
					} elseif ( 'confirmed' === $status ) {
						$message = __( 'Request added successfully.' );
					}

					if ( $message ) {
						\add_settings_error(
							'username_or_email_for_privacy_request',
							'username_or_email_for_privacy_request',
							$message,
							'success'
						);
						break;
					}
			}
		}
	}
}
