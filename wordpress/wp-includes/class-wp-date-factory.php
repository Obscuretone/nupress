<?php
/**
 * Constructs native date and time objects.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Date_Factory {
	public static function create_timezone( string $timezone ): DateTimeZone {
		return new DateTimeZone( $timezone );
	}

	public static function create_datetime( string $time = 'now', ?DateTimeZone $timezone = null ): DateTime {
		return new DateTime( $time, $timezone );
	}

	public static function create_immutable_datetime( string $time, DateTimeZone $timezone ): DateTimeImmutable {
		return new DateTimeImmutable( $time, $timezone );
	}
}
