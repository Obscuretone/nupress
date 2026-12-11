<?php
/**
 * Implements functions declared in privacy-tools.php.
 *
 * @package WordPress
 */

class WP_Admin_Privacy_Tools_Functions {
	/** @see _wp_privacy_resend_request() */
	public static function _wp_privacy_resend_request( $request_id ) {
		$request_id = absint( $request_id );
		$request    = get_post( $request_id );

		if ( ! $request || 'user_request' !== $request->post_type ) {
			return new WP_Error( 'privacy_request_error', __( 'Invalid personal data request.' ) );
		}

		$result = wp_send_user_request( $request_id );

		if ( is_wp_error( $result ) ) {
			return $result;
		} elseif ( ! $result ) {
			return new WP_Error( 'privacy_request_error', __( 'Unable to initiate confirmation for personal data request.' ) );
		}

		return true;
	}

	/** @see _wp_privacy_completed_request() */
	public static function _wp_privacy_completed_request( $request_id ) {
		// Get the request.
		$request_id = absint( $request_id );
		$request    = wp_get_user_request( $request_id );

		if ( ! $request ) {
			return new WP_Error( 'privacy_request_error', __( 'Invalid personal data request.' ) );
		}

		update_post_meta( $request_id, '_wp_user_request_completed_timestamp', time() );

		$result = wp_update_post(
			array(
				'ID'          => $request_id,
				'post_status' => 'request-completed',
			)
		);

		return $result;
	}

	/** @see _wp_personal_data_handle_actions() */
	public static function _wp_personal_data_handle_actions() {
		if ( isset( $_POST['privacy_action_email_retry'] ) ) {
			check_admin_referer( 'bulk-privacy_requests' );

			$request_id = absint( array_key_first( (array) wp_unslash( $_POST['privacy_action_email_retry'] ) ) );
			$result     = _wp_privacy_resend_request( $request_id );

			if ( is_wp_error( $result ) ) {
				add_settings_error(
					'privacy_action_email_retry',
					'privacy_action_email_retry',
					$result->get_error_message(),
					'error'
				);
			} else {
				add_settings_error(
					'privacy_action_email_retry',
					'privacy_action_email_retry',
					__( 'Confirmation request sent again successfully.' ),
					'success'
				);
			}
		} elseif ( isset( $_POST['action'] ) ) {
			$action = ! empty( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';

			switch ( $action ) {
				case 'add_export_personal_data_request':
				case 'add_remove_personal_data_request':
					check_admin_referer( 'personal-data-request' );

					if ( ! isset( $_POST['type_of_action'], $_POST['username_or_email_for_privacy_request'] ) ) {
						add_settings_error(
							'action_type',
							'action_type',
							__( 'Invalid personal data action.' ),
							'error'
						);
					}
					$action_type               = sanitize_text_field( wp_unslash( $_POST['type_of_action'] ) );
					$username_or_email_address = sanitize_text_field( wp_unslash( $_POST['username_or_email_for_privacy_request'] ) );
					$email_address             = '';
					$status                    = 'pending';

					if ( ! isset( $_POST['send_confirmation_email'] ) ) {
						$status = 'confirmed';
					}

					if ( ! in_array( $action_type, _wp_privacy_action_request_types(), true ) ) {
						add_settings_error(
							'action_type',
							'action_type',
							__( 'Invalid personal data action.' ),
							'error'
						);
					}

					if ( ! is_email( $username_or_email_address ) ) {
						$user = get_user_by( 'login', $username_or_email_address );
						if ( ! $user instanceof WP_User ) {
							add_settings_error(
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

					$request_id = wp_create_user_request( $email_address, $action_type, array(), $status );
					$message    = '';

					if ( is_wp_error( $request_id ) ) {
						$message = $request_id->get_error_message();
					} elseif ( ! $request_id ) {
						$message = __( 'Unable to initiate confirmation request.' );
					}

					if ( $message ) {
						add_settings_error(
							'username_or_email_for_privacy_request',
							'username_or_email_for_privacy_request',
							$message,
							'error'
						);
						break;
					}

					if ( 'pending' === $status ) {
						wp_send_user_request( $request_id );

						$message = __( 'Confirmation request initiated successfully.' );
					} elseif ( 'confirmed' === $status ) {
						$message = __( 'Request added successfully.' );
					}

					if ( $message ) {
						add_settings_error(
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

	/** @see _wp_personal_data_cleanup_requests() */
	public static function _wp_personal_data_cleanup_requests() {
		/** This filter is documented in wp-includes/user.php */
		$expires = (int) apply_filters( 'user_request_key_expiration', DAY_IN_SECONDS );

		$requests_query = new WP_Query(
			array(
				'post_type'      => 'user_request',
				'posts_per_page' => -1,
				'post_status'    => 'request-pending',
				'fields'         => 'ids',
				'date_query'     => array(
					array(
						/*
						 * The local-time column must be used here, not post_modified_gmt:
						 * WP_Date_Query resolves relative date strings like "N seconds ago"
						 * in the site's timezone, so comparing against the GMT column would
						 * shift the expiry window by the site's UTC offset.
						 */
						'column' => 'post_modified',
						'before' => $expires . ' seconds ago',
					),
				),
			)
		);

		$request_ids = $requests_query->posts;

		foreach ( $request_ids as $request_id ) {
			wp_update_post(
				array(
					'ID'            => $request_id,
					'post_status'   => 'request-failed',
					'post_password' => '',
				)
			);
		}
	}

	/** @see wp_privacy_generate_personal_data_export_group_html() */
	public static function wp_privacy_generate_personal_data_export_group_html( $group_data, $group_id = '', $groups_count = 1 ) {
		$group_id_attr = sanitize_title_with_dashes( $group_data['group_label'] . '-' . $group_id );

		$group_html  = '<h2 id="' . esc_attr( $group_id_attr ) . '">';
		$group_html .= esc_html( $group_data['group_label'] );

		$items_count = count( (array) $group_data['items'] );
		if ( $items_count > 1 ) {
			$group_html .= sprintf( ' <span class="count">(%d)</span>', $items_count );
		}

		$group_html .= '</h2>';

		if ( ! empty( $group_data['group_description'] ) ) {
			$group_html .= '<p>' . esc_html( $group_data['group_description'] ) . '</p>';
		}

		$group_html .= '<div>';

		foreach ( (array) $group_data['items'] as $group_item_id => $group_item_data ) {
			$group_html .= '<table>';
			$group_html .= '<tbody>';

			foreach ( (array) $group_item_data as $group_item_datum ) {
				$value = $group_item_datum['value'];
				// If it looks like a link, make it a link.
				if ( ! str_contains( $value, ' ' ) && ( str_starts_with( $value, 'http://' ) || str_starts_with( $value, 'https://' ) ) ) {
					$value = '<a href="' . esc_url( $value ) . '">' . esc_html( $value ) . '</a>';
				}

				$group_html .= '<tr>';
				$group_html .= '<th>' . esc_html( $group_item_datum['name'] ) . '</th>';
				$group_html .= '<td>' . wp_kses( $value, 'personal_data_export' ) . '</td>';
				$group_html .= '</tr>';
			}

			$group_html .= '</tbody>';
			$group_html .= '</table>';
		}

		if ( $groups_count > 1 ) {
			$group_html .= '<div class="return-to-top">';
			$group_html .= '<a href="#top"><span aria-hidden="true">&uarr; </span> ' . esc_html__( 'Go to top' ) . '</a>';
			$group_html .= '</div>';
		}

		$group_html .= '</div>';

		return $group_html;
	}

	/** @see wp_privacy_send_personal_data_export_email() */
	public static function wp_privacy_send_personal_data_export_email( $request_id ) {
		// Get the request.
		$request = wp_get_user_request( $request_id );

		if ( ! $request || 'export_personal_data' !== $request->action_name ) {
			return new WP_Error( 'invalid_request', __( 'Invalid request ID when sending personal data export email.' ) );
		}

		if ( ! in_array( $request->status, array( 'request-confirmed', 'request-completed' ), true ) ) {
			return new WP_Error( 'invalid_request', __( 'Invalid request status when sending personal data export email.' ) );
		}

		// Localize message content for user; fallback to site default for visitors.
		if ( ! empty( $request->user_id ) ) {
			$switched_locale = switch_to_user_locale( $request->user_id );
		} else {
			$switched_locale = switch_to_locale( get_locale() );
		}

		/** This filter is documented in wp-includes/functions.php */
		$expiration      = apply_filters( 'wp_privacy_export_expiration', 3 * DAY_IN_SECONDS );
		$expiration_date = date_i18n( get_option( 'date_format' ), time() + $expiration );

		$exports_url      = wp_privacy_exports_url();
		$export_file_name = get_post_meta( $request_id, '_export_file_name', true );
		$export_file_url  = $exports_url . $export_file_name;

		$site_name = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
		$site_url  = home_url();

		/**
		 * Filters the recipient of the personal data export email notification.
		 * Should be used with great caution to avoid sending the data export link to the wrong email.
		 *
		 * @since 5.3.0
		 *
		 * @param string          $request_email The email address of the notification recipient.
		 * @param WP_User_Request $request       The request that is initiating the notification.
		 */
		$request_email = apply_filters( 'wp_privacy_personal_data_email_to', $request->email, $request );

		$email_data = array(
			'request'           => $request,
			'expiration'        => $expiration,
			'expiration_date'   => $expiration_date,
			'message_recipient' => $request_email,
			'export_file_url'   => $export_file_url,
			'sitename'          => $site_name,
			'siteurl'           => $site_url,
		);

		/* translators: Personal data export notification email subject. %s: Site title. */
		$subject = sprintf( __( '[%s] Personal Data Export' ), $site_name );

		/**
		 * Filters the subject of the email sent when an export request is completed.
		 *
		 * @since 5.3.0
		 *
		 * @param string $subject    The email subject.
		 * @param string $sitename   The name of the site.
		 * @param array  $email_data {
		 *     Data relating to the account action email.
		 *
		 *     @type WP_User_Request $request           User request object.
		 *     @type int             $expiration        The time in seconds until the export file expires.
		 *     @type string          $expiration_date   The localized date and time when the export file expires.
		 *     @type string          $message_recipient The address that the email will be sent to. Defaults
		 *                                              to the value of `$request->email`, but can be changed
		 *                                              by the `wp_privacy_personal_data_email_to` filter.
		 *     @type string          $export_file_url   The export file URL.
		 *     @type string          $sitename          The site name sending the mail.
		 *     @type string          $siteurl           The site URL sending the mail.
		 * }
		 */
		$subject = apply_filters( 'wp_privacy_personal_data_email_subject', $subject, $site_name, $email_data );

		/* translators: Do not translate EXPIRATION, LINK, SITENAME, SITEURL: those are placeholders. */
		$email_text = __(
			'Howdy,

Your request for an export of personal data has been completed. You may
download your personal data by clicking on the link below. For privacy
and security, we will automatically delete the file on ###EXPIRATION###,
so please download it before then.

###LINK###

Regards,
All at ###SITENAME###
###SITEURL###'
		);

		/**
		 * Filters the text of the email sent with a personal data export file.
		 *
		 * The following strings have a special meaning and will get replaced dynamically:
		 *
		 *  - `###EXPIRATION###` The date when the URL will be automatically deleted.
		 *  - `###LINK###`       URL of the personal data export file for the user.
		 *  - `###SITENAME###`   The name of the site.
		 *  - `###SITEURL###`    The URL to the site.
		 *
		 * @since 4.9.6
		 * @since 5.3.0 Introduced the `$email_data` array.
		 *
		 * @param string $email_text Text in the email.
		 * @param int    $request_id The request ID for this personal data export.
		 * @param array  $email_data {
		 *     Data relating to the account action email.
		 *
		 *     @type WP_User_Request $request           User request object.
		 *     @type int             $expiration        The time in seconds until the export file expires.
		 *     @type string          $expiration_date   The localized date and time when the export file expires.
		 *     @type string          $message_recipient The address that the email will be sent to. Defaults
		 *                                              to the value of `$request->email`, but can be changed
		 *                                              by the `wp_privacy_personal_data_email_to` filter.
		 *     @type string          $export_file_url   The export file URL.
		 *     @type string          $sitename          The site name sending the mail.
		 *     @type string          $siteurl           The site URL sending the mail.
		 */
		$content = apply_filters( 'wp_privacy_personal_data_email_content', $email_text, $request_id, $email_data );

		$content = str_replace( '###EXPIRATION###', $expiration_date, $content );
		$content = str_replace( '###LINK###', sanitize_url( $export_file_url ), $content );
		$content = str_replace( '###EMAIL###', $request_email, $content );
		$content = str_replace( '###SITENAME###', $site_name, $content );
		$content = str_replace( '###SITEURL###', sanitize_url( $site_url ), $content );

		$headers = '';

		/**
		 * Filters the headers of the email sent with a personal data export file.
		 *
		 * @since 5.4.0
		 *
		 * @param string|array $headers    The email headers.
		 * @param string       $subject    The email subject.
		 * @param string       $content    The email content.
		 * @param int          $request_id The request ID.
		 * @param array        $email_data {
		 *     Data relating to the account action email.
		 *
		 *     @type WP_User_Request $request           User request object.
		 *     @type int             $expiration        The time in seconds until the export file expires.
		 *     @type string          $expiration_date   The localized date and time when the export file expires.
		 *     @type string          $message_recipient The address that the email will be sent to. Defaults
		 *                                              to the value of `$request->email`, but can be changed
		 *                                              by the `wp_privacy_personal_data_email_to` filter.
		 *     @type string          $export_file_url   The export file URL.
		 *     @type string          $sitename          The site name sending the mail.
		 *     @type string          $siteurl           The site URL sending the mail.
		 * }
		 */
		$headers = apply_filters( 'wp_privacy_personal_data_email_headers', $headers, $subject, $content, $request_id, $email_data );

		$mail_success = wp_mail( $request_email, $subject, $content, $headers );

		if ( $switched_locale ) {
			restore_previous_locale();
		}

		if ( ! $mail_success ) {
			return new WP_Error( 'privacy_email_error', __( 'Unable to send personal data export email.' ) );
		}

		return true;
	}

	/** @see wp_privacy_process_personal_data_export_page() */
	public static function wp_privacy_process_personal_data_export_page( $response, $exporter_index, $email_address, $page, $request_id, $send_as_email, $exporter_key ) {
		/* Do some simple checks on the shape of the response from the exporter.
		 * If the exporter response is malformed, don't attempt to consume it - let it
		 * pass through to generate a warning to the user by default Ajax processing.
		 */
		if ( ! is_array( $response ) ) {
			return $response;
		}

		if ( ! array_key_exists( 'done', $response ) ) {
			return $response;
		}

		if ( ! array_key_exists( 'data', $response ) ) {
			return $response;
		}

		if ( ! is_array( $response['data'] ) ) {
			return $response;
		}

		// Get the request.
		$request = wp_get_user_request( $request_id );

		if ( ! $request || 'export_personal_data' !== $request->action_name ) {
			wp_send_json_error( __( 'Invalid request ID when merging personal data to export.' ) );
		}

		$export_data = array();

		// First exporter, first page? Reset the report data accumulation array.
		if ( 1 === $exporter_index && 1 === $page ) {
			update_post_meta( $request_id, '_export_data_raw', $export_data );
		} else {
			$accumulated_data = get_post_meta( $request_id, '_export_data_raw', true );

			if ( $accumulated_data ) {
				$export_data = $accumulated_data;
			}
		}

		// Now, merge the data from the exporter response into the data we have accumulated already.
		$export_data = array_merge( $export_data, $response['data'] );
		update_post_meta( $request_id, '_export_data_raw', $export_data );

		// If we are not yet on the last page of the last exporter, return now.
		/** This filter is documented in wp-admin/includes/ajax-actions.php */
		$exporters        = apply_filters( 'wp_privacy_personal_data_exporters', array() );
		$is_last_exporter = count( $exporters ) === $exporter_index;
		$exporter_done    = $response['done'];
		if ( ! $is_last_exporter || ! $exporter_done ) {
			return $response;
		}

		// Last exporter, last page - let's prepare the export file.

		// First we need to re-organize the raw data hierarchically in groups and items.
		$groups = array();
		foreach ( (array) $export_data as $export_datum ) {
			$group_id    = $export_datum['group_id'];
			$group_label = $export_datum['group_label'];

			$group_description = '';
			if ( ! empty( $export_datum['group_description'] ) ) {
				$group_description = $export_datum['group_description'];
			}

			if ( ! array_key_exists( $group_id, $groups ) ) {
				$groups[ $group_id ] = array(
					'group_label'       => $group_label,
					'group_description' => $group_description,
					'items'             => array(),
				);
			}

			$item_id = $export_datum['item_id'];
			if ( ! array_key_exists( $item_id, $groups[ $group_id ]['items'] ) ) {
				$groups[ $group_id ]['items'][ $item_id ] = array();
			}

			$old_item_data                            = $groups[ $group_id ]['items'][ $item_id ];
			$merged_item_data                         = array_merge( $export_datum['data'], $old_item_data );
			$groups[ $group_id ]['items'][ $item_id ] = $merged_item_data;
		}

		// Then save the grouped data into the request.
		delete_post_meta( $request_id, '_export_data_raw' );
		update_post_meta( $request_id, '_export_data_grouped', $groups );

		/**
		 * Generate the export file from the collected, grouped personal data.
		 *
		 * @since 4.9.6
		 *
		 * @param int $request_id The export request ID.
		 */
		do_action( 'wp_privacy_personal_data_export_file', $request_id );

		// Clear the grouped data now that it is no longer needed.
		delete_post_meta( $request_id, '_export_data_grouped' );

		// If the destination is email, send it now.
		if ( $send_as_email ) {
			$mail_success = wp_privacy_send_personal_data_export_email( $request_id );
			if ( is_wp_error( $mail_success ) ) {
				wp_send_json_error( $mail_success->get_error_message() );
			}

			// Update the request to completed state when the export email is sent.
			_wp_privacy_completed_request( $request_id );
		} else {
			// Modify the response to include the URL of the export file so the browser can fetch it.
			$exports_url      = wp_privacy_exports_url();
			$export_file_name = get_post_meta( $request_id, '_export_file_name', true );
			$export_file_url  = $exports_url . $export_file_name;

			if ( ! empty( $export_file_url ) ) {
				$response['url'] = $export_file_url;
			}
		}

		return $response;
	}

	/** @see wp_privacy_process_personal_data_erasure_page() */
	public static function wp_privacy_process_personal_data_erasure_page( $response, $eraser_index, $email_address, $page, $request_id ) {
		/*
		 * If the eraser response is malformed, don't attempt to consume it; let it
		 * pass through, so that the default Ajax processing will generate a warning
		 * to the user.
		 */
		if ( ! is_array( $response ) ) {
			return $response;
		}

		if ( ! array_key_exists( 'done', $response ) ) {
			return $response;
		}

		if ( ! array_key_exists( 'items_removed', $response ) ) {
			return $response;
		}

		if ( ! array_key_exists( 'items_retained', $response ) ) {
			return $response;
		}

		if ( ! array_key_exists( 'messages', $response ) ) {
			return $response;
		}

		// Get the request.
		$request = wp_get_user_request( $request_id );

		if ( ! $request || 'remove_personal_data' !== $request->action_name ) {
			wp_send_json_error( __( 'Invalid request ID when processing personal data to erase.' ) );
		}

		/** This filter is documented in wp-admin/includes/ajax-actions.php */
		$erasers        = apply_filters( 'wp_privacy_personal_data_erasers', array() );
		$is_last_eraser = count( $erasers ) === $eraser_index;
		$eraser_done    = $response['done'];

		if ( ! $is_last_eraser || ! $eraser_done ) {
			return $response;
		}

		_wp_privacy_completed_request( $request_id );

		/**
		 * Fires immediately after a personal data erasure request has been marked completed.
		 *
		 * @since 4.9.6
		 *
		 * @param int $request_id The privacy request post ID associated with this request.
		 */
		do_action( 'wp_privacy_personal_data_erased', $request_id );

		return $response;
	}
}
