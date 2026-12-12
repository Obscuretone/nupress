<?php
/**
 * Lost Password view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

		?>

		<form name="lostpasswordform" id="lostpasswordform" action="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::network_site_url( 'wp-login.php?action=lostpassword', 'login_post' ) ); ?>" method="post">
			<p>
				<label for="user_login"><?php _e( 'Username or Email Address' ); ?></label>
				<input type="text" name="user_login" id="user_login" class="input ltr" value="<?php echo WP_Formatting_Functions::esc_attr( $user_login ); ?>" size="20" autocapitalize="off" autocomplete="username" required="required" />
			</p>
			<?php

			/**
			 * Fires inside the lostpassword form tags, before the hidden fields.
			 *
			 * @since 2.1.0
			 */
			do_action( 'lostpassword_form' );

			?>
			<input type="hidden" name="redirect_to" value="<?php echo WP_Formatting_Functions::esc_attr( $redirect_to ); ?>" />
			<p class="submit">
				<input type="submit" name="wp-submit" id="wp-submit" class="button button-primary button-large" value="<?php esc_attr_e( 'Get New Password' ); ?>" />
			</p>
		</form>

		<p id="nav">
			<a class="wp-login-log-in" href="<?php echo WP_Formatting_Functions::esc_url( WP_General_Template_Functions::wp_login_url() ); ?>"><?php _e( 'Log in' ); ?></a>
			<?php

			if ( \get_option( 'users_can_register' ) ) {
				$registration_url = sprintf( '<a class="wp-login-register" href="%s">%s</a>', WP_Formatting_Functions::esc_url( WP_General_Template_Functions::wp_registration_url() ), __( 'Register' ) );

				echo WP_Formatting_Functions::esc_html( $login_link_separator );

				/** This filter is documented in wp-includes/general-template.php */
				echo apply_filters( 'register', $registration_url );
			}

			?>
		</p>
		<?php

		\login_footer( 'user_login' );
