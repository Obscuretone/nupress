<?php
/**
 * Profile email changes and site user registration.
 *
 * @package WordPress
 */

class WP_User_Profile_Transaction {
	public static function confirm_email_change( $wpdb, $current_user, $confirmation ) {
		$new_email = WP_User_Functions::get_user_meta( $current_user->ID, '_new_email', true );
		if ( ! $new_email || ! hash_equals( $new_email['hash'], $confirmation ) ) {
			return false;
		}

		$user             = WP_Object_Factory::create_std_class();
		$user->ID         = $current_user->ID;
		$user->user_email = WP_Formatting_Functions::esc_html( trim( $new_email['newemail'] ) );
		if ( WP_Load_Functions::is_multisite() && WP_Signup_Gateway::find_login( $wpdb, $current_user->user_login ) ) {
			WP_Signup_Gateway::update_email( $wpdb, $user->user_email, $current_user->user_login );
		}

		WP_User_Functions::wp_update_user( $user );
		WP_User_Functions::delete_user_meta( $current_user->ID, '_new_email' );

		return true;
	}

	public static function sync_signup_email( $wpdb, $user_id, $user_login, $email ) {
		if ( ! WP_Load_Functions::is_multisite() ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( $user->user_login && null !== $email && WP_Formatting_Functions::is_email( $email ) && WP_Signup_Gateway::find_login( $wpdb, $user->user_login ) ) {
			WP_Signup_Gateway::update_email( $wpdb, $email, $user_login );
		}
	}

	public static function activate_site_signup( $wpdb, $login, $email ) {
		$key = WP_Signup_Gateway::find_activation_key( $wpdb, $login, $email );

		return \wpmu_activate_signup( $key );
	}
}
