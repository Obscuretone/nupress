<?php
/**
 * Handles network site settings.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_Network_Site_Settings_Page_Controller {
	public function __construct(
		private Closure $check_referer,
		private Closure $save_settings
	) {}

	public function site( int $id ) {
		if ( ! $id ) {
			\wp_die( __( 'Invalid site ID.' ) );
		}

		$details = WP_MS_Site_Functions::get_site( $id );
		if ( ! $details ) {
			\wp_die( __( 'The requested site does not exist.' ) );
		}

		if ( ! WP_Admin_MS_Functions::can_edit_network( $details->site_id ) ) {
			\wp_die( __( 'Sorry, you are not allowed to access this page.' ), 403 );
		}

		return $details;
	}

	public function save( int $id, array &$options ): string {
		($this->check_referer)( 'edit-site' );
		($this->save_settings)( $id, $options );

		return \add_query_arg(
			array( 'update' => 'updated', 'id' => $id ),
			'site-settings.php'
		);
	}

	public function messages( $update ): array {
		return 'updated' === $update ? array( __( 'Site options updated.' ) ) : array();
	}

	public function form( &$wpdb, int $id, bool $is_main_site, &$title, array $messages ): WP_Page_Response {
		return WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/network/site-settings.php',
			array(
				'title'        => &$title,
				'id'           => $id,
				'is_main_site' => $is_main_site,
				'messages'     => $messages,
				'options'      => WP_Settings_Transaction::list_site_settings( $wpdb, $id ),
			)
		);
	}
}
