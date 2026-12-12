<?php
/**
 * Handles requests to delete the current multisite site.
 *
 * @package WordPress
 * @subpackage Multisite
 */

class WP_Admin_MS_Delete_Site_Page_Controller {
	public function __construct(
		private Closure $delete_site,
		private Closure $check_referer
	) {}

	public function confirm_deletion( array $query ): void {
		if ( isset( $query['h'] ) && '' !== $query['h'] && false !== \get_option( 'delete_blog_hash' ) ) {
			if ( hash_equals( \get_option( 'delete_blog_hash' ), $query['h'] ) ) {
				($this->delete_site)( \get_current_blog_id() );
				\wp_die(
					sprintf(
						/* translators: %s: Network title. */
						__( 'Thank you for using %s, your site has been deleted. Happy trails to you until we meet again.' ),
						\get_network()->site_name
					)
				);
			} else {
				\wp_die( __( 'Sorry, the link you clicked is stale. Please select another option.' ) );
			}
		}
	}

	public function request_confirmation( array $post, WP_User $user ): bool {
		if ( ! ( isset( $post['action'] ) && 'deleteblog' === $post['action'] && isset( $post['confirmdelete'] ) && '1' === $post['confirmdelete'] ) ) {
			return false;
		}

		($this->check_referer)( 'delete-blog' );

		$hash = wp_generate_password( 20, false );
		\update_option( 'delete_blog_hash', $hash, false );

		$url_delete = WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'ms-delete-site.php?h=' . $hash ) );

		$switched_locale = \switch_to_locale( \get_locale() );

		/* translators: Do not translate USERNAME, URL_DELETE, SITENAME, SITEURL: those are placeholders. */
		$content = __(
			"Howdy ###USERNAME###,

You recently clicked the 'Delete Site' link on your site and filled in a
form on that page.

If you really want to delete your site, click the link below. You will not
be asked to confirm again so only click this link if you are absolutely certain:
###URL_DELETE###

If you delete your site, please consider opening a new site here some time in
the future! (But remember that your current site and username are gone forever.)

Thank you for using the site,
All at ###SITENAME###
###SITEURL###"
		);
		/**
		 * Filters the text for the email sent to the site admin when a request to delete a site in a Multisite network is submitted.
		 *
		 * The following strings have a special meaning and will get replaced dynamically:
		 *
		 *  - `###USERNAME###`   The current user's username.
		 *  - `###URL_DELETE###` The link to click on to confirm the site deletion.
		 *  - `###SITENAME###`   The name of the site.
		 *  - `###SITEURL###`    The URL to the site.
		 *
		 * @since 3.0.0
		 *
		 * @param string $content The email text.
		 */
		$content = apply_filters( 'delete_site_email_content', $content );

		$content = str_replace( '###USERNAME###', $user->user_login, $content );
		$content = str_replace( '###URL_DELETE###', $url_delete, $content );
		$content = str_replace( '###SITENAME###', \get_network()->site_name, $content );
		$content = str_replace( '###SITEURL###', WP_Link_Template_Functions::network_home_url(), $content );

		wp_mail(
			\get_option( 'admin_email' ),
			sprintf(
				/* translators: %s: Site title. */
				__( '[%s] Delete My Site' ),
				WP_Formatting_Functions::wp_specialchars_decode( \get_option( 'blogname' ) )
			),
			$content
		);

		if ( $switched_locale ) {
			\restore_previous_locale();
		}

		return true;
	}
}
