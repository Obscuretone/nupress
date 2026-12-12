<?php
/**
 * Handles Permalink Settings submissions.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Permalink_Settings_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function save(
		array &$post,
		&$wp_rewrite,
		&$index_php_prefix,
		&$blog_prefix,
		&$permalink_structure,
		&$category_base,
		&$tag_base,
		&$random_base,
		&$structure_updated
	): void {
		if ( isset( $post['permalink_structure'] ) || isset( $post['category_base'] ) ) {
			($this->check_referer)( 'update-permalink' );

			if ( isset( $post['permalink_structure'] ) ) {
				if ( isset( $post['selection'] ) && 'custom' !== $post['selection'] ) {
					$permalink_structure = $post['selection'];
				} else {
					$permalink_structure = $post['permalink_structure'];
				}

				if ( ! empty( $permalink_structure ) ) {
					$permalink_structure = preg_replace( '#/+#', '/', '/' . str_replace( '#', '', $permalink_structure ) );

					if ( $index_php_prefix && $blog_prefix ) {
						$permalink_structure = $index_php_prefix . preg_replace( '#^/?index\.php#', '', $permalink_structure );
					} else {
						$permalink_structure = $blog_prefix . $permalink_structure;
					}
				}

				$permalink_structure = \sanitize_option( 'permalink_structure', $permalink_structure );

				$wp_rewrite->set_permalink_structure( $permalink_structure );

				$structure_updated = true;
			}

			if ( isset( $post['category_base'] ) ) {
				$category_base = $post['category_base'];

				if ( ! empty( $category_base ) ) {
					$category_base = $blog_prefix . preg_replace( '#/+#', '/', '/' . str_replace( '#', '', $category_base ) );
				}

				$wp_rewrite->set_category_base( $category_base );
			}

			if ( isset( $post['tag_base'] ) ) {
				$tag_base = $post['tag_base'];

				if ( ! empty( $tag_base ) ) {
					$tag_base = $blog_prefix . preg_replace( '#/+#', '/', '/' . str_replace( '#', '', $tag_base ) );
				}

				$wp_rewrite->set_tag_base( $tag_base );
			}

			if ( WP_Query_Functions::wp_is_random_content_redirect_enabled() && isset( $post['wp_random_base'] ) && is_string( $post['wp_random_base'] ) ) {
				$random_base = $post['wp_random_base'];

				if ( ! empty( $random_base ) ) {
					$random_base = $blog_prefix . preg_replace( '#/+#', '/', '/' . str_replace( '#', '', $random_base ) );
				}

				$wp_rewrite->set_random_base( $random_base );
			}
		}
	}

	public function record_update_notice(
		$permalink_structure,
		$using_index_permalinks,
		$iis7_permalinks,
		$writable,
		$is_nginx,
		$is_caddy,
		$htaccess_update_required
	): void {
		$message = __( 'Permalink structure updated.' );

		if ( ! WP_Load_Functions::is_multisite() && $permalink_structure && ! $using_index_permalinks ) {
			if ( $iis7_permalinks ) {
				if ( ! $writable ) {
					$message = sprintf(
						/* translators: %s: web.config */
						__( 'You should update your %s file now.' ),
						'<code>web.config</code>'
					);
				} else {
					$message = sprintf(
						/* translators: %s: web.config */
						__( 'Permalink structure updated. Remove write access on %s file now!' ),
						'<code>web.config</code>'
					);
				}
			} elseif ( ! $is_nginx && ! $is_caddy && $htaccess_update_required && ! $writable ) {
				$message = sprintf(
					/* translators: %s: .htaccess */
					__( 'You should update your %s file now.' ),
					'<code>.htaccess</code>'
				);
			}
		}

		if ( ! \get_settings_errors() ) {
			\add_settings_error( 'general', 'settings_updated', $message, 'success' );
		}

		WP_Option_Functions::set_transient( 'settings_errors', \get_settings_errors(), 30 ); // 30 seconds.
	}
}
