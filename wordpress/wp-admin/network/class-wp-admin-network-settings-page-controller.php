<?php
/**
 * Handles changes to the network settings.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_Network_Settings_Page_Controller {
	private array $post;

	public function __construct(
		array &$post,
		private Closure $check_referer,
		private Closure $update_option
	) {
		$this->post =& $post;
	}

	public function update_admin_email( array $query ): ?string {
		// Handle network admin email change requests.
		if ( ! empty( $query['network_admin_hash'] ) ) {
			$new_admin_details = WP_Option_Functions::get_site_option( 'network_admin_hash' );
			$redirect          = \add_query_arg( array( 'updated' => 'false' ), 'settings.php' );
			if ( is_array( $new_admin_details ) && hash_equals( $new_admin_details['hash'], $query['network_admin_hash'] ) && ! empty( $new_admin_details['newemail'] ) ) {
				WP_Option_Functions::update_site_option( 'admin_email', $new_admin_details['newemail'] );
				WP_Option_Functions::delete_site_option( 'network_admin_hash' );
				WP_Option_Functions::delete_site_option( 'new_admin_email' );
				$redirect = \add_query_arg(
					array(
						'updated'                     => 'true',
						'network_admin_email_updated' => 'true',
					),
					'settings.php'
				);
			}
			return WP_Link_Template_Functions::network_admin_url( $redirect );
		} elseif ( ! empty( $query['dismiss'] ) && 'new_network_admin_email' === $query['dismiss'] ) {
			($this->check_referer)( 'dismiss_new_network_admin_email' );
			WP_Option_Functions::delete_site_option( 'network_admin_hash' );
			WP_Option_Functions::delete_site_option( 'new_admin_email' );
			return WP_Link_Template_Functions::network_admin_url( 'settings.php' );
		}

		return null;
	}

	public function save(): string {
		/** This action is documented in wp-admin/network/edit.php */
		do_action( 'wpmuadminedit' );

		($this->check_referer)( 'siteoptions' );

		$checked_options = array(
			'menu_items'                  => array(),
			'registrationnotification'    => 'no',
			'upload_space_check_disabled' => 1,
			'add_new_users'               => 0,
		);
		foreach ( $checked_options as $option_name => $option_unchecked_value ) {
			if ( ! isset( $this->post[ $option_name ] ) ) {
				$this->post[ $option_name ] = $option_unchecked_value;
			}
		}

		$options = array(
			'registrationnotification',
			'registration',
			'add_new_users',
			'menu_items',
			'upload_space_check_disabled',
			'blog_upload_space',
			'upload_filetypes',
			'site_name',
			'first_post',
			'first_page',
			'first_comment',
			'first_comment_url',
			'first_comment_author',
			'welcome_email',
			'welcome_user_email',
			'fileupload_maxk',
			'illegal_names',
			'limited_email_domains',
			'banned_email_domains',
			'WPLANG',
			'new_admin_email',
			'first_comment_email',
		);

		// Handle translation installation.
		if ( ! empty( $this->post['WPLANG'] ) && WP_Capabilities_Functions::current_user_can( 'install_languages' ) && WP_Admin_Translation_Install_Functions::wp_can_install_language_pack() ) {
			$language = WP_Admin_Translation_Install_Functions::wp_download_language_pack( $this->post['WPLANG'] );
			if ( $language ) {
				$this->post['WPLANG'] = $language;
			}
		}

		foreach ( $options as $option_name ) {
			if ( ! isset( $this->post[ $option_name ] ) ) {
				continue;
			}
			$value = WP_Formatting_Functions::wp_unslash( $this->post[ $option_name ] );
			($this->update_option)( $option_name, $value );
		}

		/**
		 * Fires after the network options are updated.
		 *
		 * @since MU (3.0.0)
		 */
		do_action( 'update_wpmu_options' );

		return \add_query_arg( 'updated', 'true', WP_Link_Template_Functions::network_admin_url( 'settings.php' ) );
	}
}
