<?php
/**
 * SQL expressions for date queries.
 *
 * @package WordPress
 */

class WP_Date_Query_Gateway {
	public static function build_bound( $wpdb, $column, $operator, $datetime ) {
		return $wpdb->prepare( "$column $operator %s", $datetime );
	}

	public static function build_unit_comparison( $unit, $column, $compare, $value ) {
		switch ( $unit ) {
			case '_wp_mysql_week':
				return WP_Functions_Functions::_wp_mysql_week( $column ) . " $compare $value";
			case 'WEEKDAY':
				return "WEEKDAY( $column ) + 1 $compare $value";
			default:
				return "$unit( $column ) $compare $value";
		}
	}

	public static function build_time_comparison( $wpdb, $column, $compare, $format, $time ) {
		return $wpdb->prepare( "DATE_FORMAT( $column, %s ) $compare %f", $format, $time );
	}
}
