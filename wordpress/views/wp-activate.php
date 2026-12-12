<?php
/**
 * Multisite account and site activation view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>

<div id="signup-content" class="widecolumn">
	<div class="wp-activate-container">
	<?php if ( ! $key ) { ?>

		<h2><?php _e( 'Activation Key Required' ); ?></h2>
		<form name="activateform" id="activateform" method="post" action="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::network_site_url( $blog_details->path . 'wp-activate.php' ) ); ?>">
			<p>
				<label for="key"><?php _e( 'Activation Key:' ); ?></label>
				<br /><input type="text" name="key" id="key" value="" size="50" autofocus="autofocus" />
			</p>
			<p class="submit">
				<input id="submit" type="submit" name="Submit" class="submit" value="<?php esc_attr_e( 'Activate' ); ?>" />
			</p>
		</form>

		<?php
	} else {
		if ( WP_Load_Functions::is_wp_error( $result ) && in_array( $result->get_error_code(), $valid_error_codes, true ) ) {
			/** @var object{ signup_id: string, domain: string, path: string, title: string, user_login: string, user_email: string, registered: string, activated: string, active: string, activation_key: string, meta: string|null } $signup */
			$signup = $result->get_error_data();
			?>
			<h2><?php _e( 'Your account is now active!' ); ?></h2>
			<?php
			echo '<p class="lead-in">';
			if ( '' === $signup->domain . $signup->path ) {
				printf(
					/* translators: 1: Login URL, 2: Username, 3: User email address, 4: Lost password URL. */
					__( 'Your account has been activated. You may now <a href="%1$s">log in</a> to the site using your chosen username of &#8220;%2$s&#8221;. Please check your email inbox at %3$s for your password and login instructions. If you do not receive an email, please check your junk or spam folder. If you still do not receive an email within an hour, you can <a href="%4$s">reset your password</a>.' ),
					WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::network_site_url( $blog_details->path . 'wp-login.php', 'login' ) ),
					WP_Formatting_Functions::esc_html( $signup->user_login ),
					WP_Formatting_Functions::esc_html( $signup->user_email ),
					WP_Formatting_Functions::esc_url( WP_General_Template_Functions::wp_lostpassword_url() )
				);
			} else {
				$url = ( \is_ssl() ? 'https://' : 'http://' ) . $signup->domain . $blog_details->path;

				printf(
					/* translators: 1: Site URL, 2: Username, 3: User email address, 4: Lost password URL. */
					__( 'Your site at %1$s is active. You may now log in to your site using your chosen username of &#8220;%2$s&#8221;. Please check your email inbox at %3$s for your password and login instructions. If you do not receive an email, please check your junk or spam folder. If you still do not receive an email within an hour, you can <a href="%4$s">reset your password</a>.' ),
					sprintf( '<a href="%1$s">%1$s</a>', WP_Formatting_Functions::esc_url( $url ) ),
					WP_Formatting_Functions::esc_html( $signup->user_login ),
					WP_Formatting_Functions::esc_html( $signup->user_email ),
					WP_Formatting_Functions::esc_url( WP_General_Template_Functions::wp_lostpassword_url() )
				);
			}
			echo '</p>';
		} elseif ( null === $result || WP_Load_Functions::is_wp_error( $result ) ) {
			?>
			<h2><?php _e( 'An error occurred during the activation' ); ?></h2>
			<?php if ( WP_Load_Functions::is_wp_error( $result ) ) : ?>
				<p><?php echo WP_Formatting_Functions::esc_html( $result->get_error_message() ); ?></p>
			<?php endif; ?>
			<?php
		} else {
			?>
			<h2><?php _e( 'Your account is now active!' ); ?></h2>

			<div id="signup-welcome">
			<p><span class="h3"><?php _e( 'Username:' ); ?></span> <?php echo WP_Formatting_Functions::esc_html( $user->user_login ); ?></p>
			<p><span class="h3"><?php _e( 'Password:' ); ?></span> <?php echo WP_Formatting_Functions::esc_html( $result['password'] ); ?></p>
			</div>

			<?php
			if ( $show_site_link ) :
				?>
				<p class="view">
				<?php
					/* translators: 1: Site URL, 2: Login URL. */
					printf( __( 'Your account is now activated. <a href="%1$s">View your site</a> or <a href="%2$s">Log in</a>' ), WP_Formatting_Functions::esc_url( $url ), WP_Formatting_Functions::esc_url( $login_url ) );
				?>
				</p>
			<?php else : ?>
				<p class="view">
				<?php
					printf(
						/* translators: 1: Login URL, 2: Network home URL. */
						__( 'Your account is now activated. <a href="%1$s">Log in</a> or go back to the <a href="%2$s">homepage</a>.' ),
						WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::network_site_url( $blog_details->path . 'wp-login.php', 'login' ) ),
						WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::network_home_url( $blog_details->path ) )
					);
				?>
				</p>
				<?php
				endif;
		}
	}
	?>
	</div>
</div>
<?php
WP_General_Template_Functions::get_footer( 'wp-activate' );
