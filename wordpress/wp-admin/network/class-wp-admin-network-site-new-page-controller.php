<?php
/**
 * Handles site creation from the network administration screen.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_Network_Site_New_Page_Controller {
	private array $post;

	public function __construct(
		array &$post,
		private Closure $check_referer,
		private Closure $create_site
	) {
		$this->post =& $post;
	}

	public function create( &$wpdb ): ?string {
		($this->check_referer)( 'add-blog', '_wpnonce_add-blog' );

		if ( ! is_array( $this->post['blog'] ) ) {
			\wp_die( __( 'Cannot create an empty site.' ) );
		}

		$blog   = $this->post['blog'];
		$domain = '';

		$blog['domain'] = trim( $blog['domain'] );
		if ( preg_match( '|^([a-zA-Z0-9-])+$|', $blog['domain'] ) ) {
			$domain = strtolower( $blog['domain'] );
		}

		// If not a subdomain installation, make sure the domain isn't a reserved word.
		if ( ! WP_MS_Load_Functions::is_subdomain_install() ) {
			$subdirectory_reserved_names = WP_MS_Functions_Functions::get_subdirectory_reserved_names();

			if ( in_array( $domain, $subdirectory_reserved_names, true ) ) {
				\wp_die(
					sprintf(
						/* translators: %s: Reserved names list. */
						__( 'The following words are reserved for use by WordPress functions and cannot be used as site names: %s' ),
						'<code>' . implode( '</code>, <code>', $subdirectory_reserved_names ) . '</code>'
					)
				);
			}
		}

		$title = $blog['title'];

		$meta = array(
			'public' => 1,
		);

		// Handle translation installation for the new site.
		if ( isset( $this->post['WPLANG'] ) ) {
			if ( '' === $this->post['WPLANG'] ) {
				$meta['WPLANG'] = ''; // en_US
			} elseif ( in_array( $this->post['WPLANG'], \get_available_languages(), true ) ) {
				$meta['WPLANG'] = $this->post['WPLANG'];
			} elseif ( WP_Capabilities_Functions::current_user_can( 'install_languages' ) && WP_Admin_Translation_Install_Functions::wp_can_install_language_pack() ) {
				$language = WP_Admin_Translation_Install_Functions::wp_download_language_pack( WP_Formatting_Functions::wp_unslash( $this->post['WPLANG'] ) );
				if ( $language ) {
					$meta['WPLANG'] = $language;
				}
			}
		}

		if ( empty( $title ) ) {
			\wp_die( __( 'Missing site title.' ) );
		}

		if ( empty( $domain ) ) {
			\wp_die( __( 'Missing or invalid site address.' ) );
		}

		if ( isset( $blog['email'] ) && '' === trim( $blog['email'] ) ) {
			\wp_die( __( 'Missing email address.' ) );
		}

		$email = WP_Formatting_Functions::sanitize_email( $blog['email'] );
		if ( ! WP_Formatting_Functions::is_email( $email ) ) {
			\wp_die( __( 'Invalid email address.' ) );
		}

		if ( WP_MS_Load_Functions::is_subdomain_install() ) {
			$newdomain = $domain . '.' . preg_replace( '|^www\.|', '', \get_network()->domain );
			$path      = \get_network()->path;
		} else {
			$newdomain = \get_network()->domain;
			$path      = \get_network()->path . $domain . '/';
		}

		$password = 'N/A';
		$user_id  = WP_User_Functions::email_exists( $email );
		if ( ! $user_id ) { // Create a new user with a random password.
			/**
			 * Fires immediately before a new user is created via the network site-new.php page.
			 *
			 * @since 4.5.0
			 *
			 * @param string $email Email of the non-existent user.
			 */
			do_action( 'pre_network_site_new_created_user', $email );

			$user_id = WP_User_Functions::username_exists( $domain );
			if ( $user_id ) {
				\wp_die( __( 'The domain or path entered conflicts with an existing username.' ) );
			}
			$password = wp_generate_password( 12, false );
			$user_id  = WP_MS_Functions_Functions::wpmu_create_user( $domain, $password, $email );
			if ( false === $user_id ) {
				\wp_die( __( 'There was an error creating the user.' ) );
			}

			/**
			 * Fires after a new user has been created via the network site-new.php page.
			 *
			 * @since 4.4.0
			 *
			 * @param int $user_id ID of the newly created user.
			 */
			do_action( 'network_site_new_created_user', $user_id );
		}

		$wpdb->hide_errors();
		$id = ($this->create_site)( $newdomain, $path, $title, $user_id, $meta, WP_Load_Functions::get_current_network_id() );
		$wpdb->show_errors();

		if ( ! WP_Load_Functions::is_wp_error( $id ) ) {
			if ( ! WP_Capabilities_Functions::is_super_admin( $user_id ) && ! \get_user_option( 'primary_blog', $user_id ) ) {
				\update_user_option( $user_id, 'primary_blog', $id, true );
			}

			WP_MS_Functions_Functions::wpmu_new_site_admin_notification( $id, $user_id );
			WP_MS_Functions_Functions::wpmu_welcome_notification( $id, $user_id, $password, $title, array( 'public' => 1 ) );
			return \add_query_arg(
				array(
					'update' => 'added',
					'id'     => $id,
				),
				'site-new.php'
			);
		} else {
			\wp_die( $id->get_error_message() );
		}

		return null;
	}

	public function messages( array $query ): array {
		$messages = array();

		if ( isset( $query['update'] ) ) {
			if ( 'added' === $query['update'] ) {
				$messages[] = sprintf(
					/* translators: 1: Dashboard URL, 2: Network admin edit URL. */
					__( 'Site added. <a href="%1$s">Visit Dashboard</a> or <a href="%2$s">Edit Site</a>' ),
					WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_admin_url( WP_Load_Functions::absint( $query['id'] ) ) ),
					WP_Link_Template_Functions::network_admin_url( 'site-info.php?id=' . WP_Load_Functions::absint( $query['id'] ) )
				);
			}
		}

		return $messages;
	}
}
