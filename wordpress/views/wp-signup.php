<?php
/**
 * Multisite signup view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="signup-content" class="widecolumn">
<div class="mu_register wp-signup-container" role="main">
<?php
if ( $show_network_notice ) {
	echo '<div class="mu_alert">';
	_e( 'Greetings Network Administrator!' );
	echo ' ';

	switch ( $active_signup ) {
		case 'none':
			_e( 'The network currently disallows registrations.' );
			break;
		case 'blog':
			_e( 'The network currently allows site registrations.' );
			break;
		case 'user':
			_e( 'The network currently allows user registrations.' );
			break;
		default:
			_e( 'The network currently allows both site and user registrations.' );
			break;
	}

	echo ' ';

	/* translators: %s: URL to Network Settings screen. */
	printf( __( 'To change or disable registration go to your <a href="%s">Options page</a>.' ), WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::network_admin_url( 'settings.php' ) ) );
	echo '</div>';
}

if ( 'none' === $active_signup ) {
	_e( 'Registration has been disabled.' );
} elseif ( $signup_needs_login ) {
	$login_url = WP_General_Template_Functions::wp_login_url( WP_Link_Template_Functions::network_site_url( 'wp-signup.php' ) );
	/* translators: %s: Login URL. */
	printf( __( 'You must first <a href="%s">log in</a>, and then you can create a new site.' ), $login_url );
} else {
	$signup_notice = $render_signup();
	if ( null !== $signup_notice ) {
		echo $signup_notice;
	}

	if ( $newblogname && $show_missing_site_notice ) {
		$newblog = WP_MS_Blogs_Functions::get_blogaddress_by_name( $newblogname );

		if ( 'blog' === $active_signup || 'all' === $active_signup ) {
			printf(
				/* translators: %s: Site address. */
				'<p>' . __( 'The site you were looking for, %s, does not exist, but you can create it now!' ) . '</p>',
				'<strong>' . $newblog . '</strong>'
			);
		} else {
			printf(
				/* translators: %s: Site address. */
				'<p>' . __( 'The site you were looking for, %s, does not exist.' ) . '</p>',
				'<strong>' . $newblog . '</strong>'
			);
		}
	}
}
?>
</div>
</div>
<?php
/**
 * Fires after the sign-up forms, before wp_footer.
 *
 * @since 3.0.0
 */
do_action( 'after_signup_form' );
?>

<?php
WP_General_Template_Functions::get_footer( 'wp-signup' );
