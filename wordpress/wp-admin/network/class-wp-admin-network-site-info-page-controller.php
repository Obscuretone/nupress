<?php
/**
 * Updates site information from the network administration screen.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_Network_Site_Info_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function save( int $id, WP_Site $details, bool $is_main_site, $parsed_scheme, array &$post ): string {
		($this->check_referer)( 'edit-site' );
		\switch_to_blog( $id );

		try {
			// Rewrite rules can't be flushed during switch to blog.
			\delete_option( 'rewrite_rules' );

			$blog_data           = WP_Formatting_Functions::wp_unslash( $post['blog'] );
			$blog_data['scheme'] = $parsed_scheme;

			if ( $is_main_site ) {
				// On the network's main site, don't allow the domain or path to change.
				$blog_data['domain'] = $details->domain;
				$blog_data['path']   = $details->path;
			} else {
				// For any other site, the scheme, domain, and path can all be changed. We first
				// need to ensure a scheme has been provided, otherwise fallback to the existing.
				$new_url_scheme = parse_url( $blog_data['url'], PHP_URL_SCHEME );

				if ( ! $new_url_scheme ) {
					$blog_data['url'] = WP_Formatting_Functions::esc_url( $parsed_scheme . '://' . $blog_data['url'] );
				}
				$update_parsed_url = parse_url( $blog_data['url'] );

				// If a path is not provided, use the default of `/`.
				if ( ! isset( $update_parsed_url['path'] ) ) {
					$update_parsed_url['path'] = '/';
				}

				$blog_data['scheme'] = $update_parsed_url['scheme'];

				// Make sure to not lose the port if it was provided.
				$blog_data['domain'] = $update_parsed_url['host'];
				if ( isset( $update_parsed_url['port'] ) ) {
					$blog_data['domain'] .= ':' . $update_parsed_url['port'];
				}

				$blog_data['path'] = $update_parsed_url['path'];
			}

			$existing_details     = WP_MS_Site_Functions::get_site( $id );
			$blog_data_checkboxes = array( 'public', 'archived', 'spam', 'mature', 'deleted' );

			foreach ( $blog_data_checkboxes as $c ) {
				if ( ! in_array( (int) $existing_details->$c, array( 0, 1 ), true ) ) {
					$blog_data[ $c ] = $existing_details->$c;
				} else {
					$blog_data[ $c ] = isset( $post['blog'][ $c ] ) ? 1 : 0;
				}
			}

			WP_MS_Blogs_Functions::update_blog_details( $id, $blog_data );

			// Maybe update home and siteurl options.
			$new_details = WP_MS_Site_Functions::get_site( $id );

			$old_home_url    = WP_Formatting_Functions::trailingslashit( WP_Formatting_Functions::esc_url( \get_option( 'home' ) ) );
			$old_home_parsed = parse_url( $old_home_url );
			$old_home_host   = $old_home_parsed['host'] . ( isset( $old_home_parsed['port'] ) ? ':' . $old_home_parsed['port'] : '' );

			if ( $old_home_host === $existing_details->domain && $old_home_parsed['path'] === $existing_details->path ) {
				$new_home_url = WP_Formatting_Functions::untrailingslashit( WP_Formatting_Functions::sanitize_url( $blog_data['scheme'] . '://' . $new_details->domain . $new_details->path ) );
				\update_option( 'home', $new_home_url );
			}

			$old_site_url    = WP_Formatting_Functions::trailingslashit( WP_Formatting_Functions::esc_url( \get_option( 'siteurl' ) ) );
			$old_site_parsed = parse_url( $old_site_url );
			$old_site_host   = $old_site_parsed['host'] . ( isset( $old_site_parsed['port'] ) ? ':' . $old_site_parsed['port'] : '' );

			if ( $old_site_host === $existing_details->domain && $old_site_parsed['path'] === $existing_details->path ) {
				$new_site_url = WP_Formatting_Functions::untrailingslashit( WP_Formatting_Functions::sanitize_url( $blog_data['scheme'] . '://' . $new_details->domain . $new_details->path ) );
				\update_option( 'siteurl', $new_site_url );
			}
		} finally {
			\restore_current_blog();
		}

		return \add_query_arg(
			array( 'update' => 'updated', 'id' => $id ),
			'site-info.php'
		);
	}
}
