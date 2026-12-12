<?php
/**
 * Database access for multisite signups.
 *
 * @package WordPress
 */

class WP_Signup_Gateway {
	public static function find_by_login( $wpdb, $login ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->signups WHERE user_login = %s", $login ) );
	}

	public static function find_by_email( $wpdb, $email ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->signups WHERE user_email = %s", $email ) );
	}

	public static function find_by_address( $wpdb, $domain, $path ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->signups WHERE domain = %s AND path = %s", $domain, $path ) );
	}

	public static function find_by_activation_key( $wpdb, $key ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->signups WHERE activation_key = %s", $key ) );
	}

	public static function find_login( $wpdb, $login ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT user_login FROM {$wpdb->signups} WHERE user_login = %s", $login ) );
	}

	public static function find_activation_key( $wpdb, $login, $email ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT activation_key FROM {$wpdb->signups} WHERE user_login = %s AND user_email = %s", $login, $email ) );
	}

	public static function update_email( $wpdb, $email, $login ) {
		return $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->signups} SET user_email = %s WHERE user_login = %s", $email, $login ) );
	}

	public static function insert( $wpdb, $fields ) {
		return $wpdb->insert( $wpdb->signups, $fields );
	}

	public static function delete( $wpdb, $where ) {
		return $wpdb->delete( $wpdb->signups, $where );
	}

	public static function mark_active( $wpdb, $key, $activated ) {
		return $wpdb->update(
			(string) $wpdb->signups,
			array(
				'active'    => 1,
				'activated' => $activated,
			),
			array( 'activation_key' => $key )
		);
	}
}
