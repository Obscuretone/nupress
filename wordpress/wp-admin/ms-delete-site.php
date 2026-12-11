<?php
/**
 * Multisite delete site panel.
 *
 * @package WordPress
 * @subpackage Multisite
 * @since 3.0.0
 */

require_once __DIR__ . '/admin.php';

if ( ! WP_Load_Functions::is_multisite() ) {
	WP_Functions_Functions::wp_die( __( 'Multisite support is not enabled.' ) );
}

if ( ! WP_Capabilities_Functions::current_user_can( 'delete_site' ) ) {
	WP_Functions_Functions::wp_die( __( 'Sorry, you are not allowed to delete this site.' ) );
}

if ( isset( $_GET['h'] ) && '' !== $_GET['h'] && false !== WP_Option_Functions::get_option( 'delete_blog_hash' ) ) {
	if ( hash_equals( WP_Option_Functions::get_option( 'delete_blog_hash' ), $_GET['h'] ) ) {
		WP_Admin_MS_Functions::wpmu_delete_blog( WP_Load_Functions::get_current_blog_id() );
		WP_Functions_Functions::wp_die(
			sprintf(
				/* translators: %s: Network title. */
				__( 'Thank you for using %s, your site has been deleted. Happy trails to you until we meet again.' ),
				WP_MS_Network_Functions::get_network()->site_name
			)
		);
	} else {
		WP_Functions_Functions::wp_die( __( 'Sorry, the link you clicked is stale. Please select another option.' ) );
	}
}

$blog = WP_MS_Site_Functions::get_site();
$user = wp_get_current_user();

// Used in the HTML title tag.
$title       = __( 'Delete Site' );
$parent_file = 'tools.php';

require_once ABSPATH . 'wp-admin/admin-header.php';

echo '<div class="wrap">';
echo '<h1>' . WP_Formatting_Functions::esc_html( $title ) . '</h1>';

if ( isset( $_POST['action'] ) && 'deleteblog' === $_POST['action'] && isset( $_POST['confirmdelete'] ) && '1' === $_POST['confirmdelete'] ) {
	check_admin_referer( 'delete-blog' );

	$hash = wp_generate_password( 20, false );
	WP_Option_Functions::update_option( 'delete_blog_hash', $hash, false );

	$url_delete = WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'ms-delete-site.php?h=' . $hash ) );

	$switched_locale = WP_L10n_Functions::switch_to_locale( WP_L10n_Functions::get_locale() );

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
	$content = str_replace( '###SITENAME###', WP_MS_Network_Functions::get_network()->site_name, $content );
	$content = str_replace( '###SITEURL###', WP_Link_Template_Functions::network_home_url(), $content );

	wp_mail(
		WP_Option_Functions::get_option( 'admin_email' ),
		sprintf(
			/* translators: %s: Site title. */
			__( '[%s] Delete My Site' ),
			WP_Formatting_Functions::wp_specialchars_decode( WP_Option_Functions::get_option( 'blogname' ) )
		),
		$content
	);

	if ( $switched_locale ) {
		WP_L10n_Functions::restore_previous_locale();
	}
	?>

	<p><?php _e( 'Thank you. Please check your email for a link to confirm your action. Your site will not be deleted until this link is clicked.' ); ?></p>

	<?php
} else {
	?>
	<p>
	<?php
		printf(
			/* translators: %s: Network title. */
			__( 'If you do not want to use your %s site any more, you can delete it using the form below. When you click <strong>Delete My Site Permanently</strong> you will be sent an email with a link in it. Click on this link to delete your site.' ),
			WP_MS_Network_Functions::get_network()->site_name
		);
	?>
	</p>
	<p><?php _e( 'Remember, once deleted your site cannot be restored.' ); ?></p>

	<form method="post" name="deletedirect">
		<?php WP_Functions_Functions::wp_nonce_field( 'delete-blog' ); ?>
		<input type="hidden" name="action" value="deleteblog" />
		<p><input id="confirmdelete" type="checkbox" name="confirmdelete" value="1" /> <label for="confirmdelete"><strong>
		<?php
			printf(
				/* translators: %s: Site address. */
				__( "I'm sure I want to permanently delete my site, and I am aware I can never get it back or use %s again." ),
				$blog->domain . $blog->path
			);
		?>
		</strong></label></p>
		<?php WP_Admin_Template_Functions::submit_button( __( 'Delete My Site Permanently' ) ); ?>
	</form>
	<?php
}
echo '</div>';

require_once ABSPATH . 'wp-admin/admin-footer.php';
