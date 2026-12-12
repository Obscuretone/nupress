<?php
/**
 * Database access for site options.
 *
 * @package WordPress
 */

class WP_Option_Gateway {
	/** Read a raw option row directly from the current site table. */
	public static function find_value_row( $wpdb, $option ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT option_value FROM $wpdb->options WHERE option_name = %s LIMIT 1", $option ) );
	}

	public static function find_autoload_row( $wpdb, $option ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT autoload FROM $wpdb->options WHERE option_name = %s", $option ) );
	}

	public static function get_autoload( $wpdb, $option ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM $wpdb->options WHERE option_name = %s LIMIT 1", $option ) );
	}

	public static function delete( $wpdb, $option ) {
		return $wpdb->delete( $wpdb->options, array( 'option_name' => $option ) );
	}

	public static function update( $wpdb, $option, $fields ) {
		return $wpdb->update( $wpdb->options, $fields, array( 'option_name' => $option ) );
	}

	public static function upsert( $wpdb, $option, $serialized_value, $autoload ) {
		return $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO `$wpdb->options` (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, %s) ON DUPLICATE KEY UPDATE `option_name` = VALUES(`option_name`), `option_value` = VALUES(`option_value`), `autoload` = VALUES(`autoload`)",
				$option,
				$serialized_value,
				$autoload
			)
		);
	}
}
