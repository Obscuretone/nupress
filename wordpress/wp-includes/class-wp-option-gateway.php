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

	public static function find_values( $wpdb, $options ) {
		return $wpdb->get_results(
			$wpdb->prepare(
				sprintf(
					"SELECT option_name, option_value FROM $wpdb->options WHERE option_name IN (%s)",
					implode( ',', array_fill( 0, count( $options ), '%s' ) )
				),
				$options
			)
		);
	}

	public static function find_options_needing_autoload_update( $wpdb, $grouped_options ) {
		$where      = array();
		$where_args = array();
		foreach ( $grouped_options as $autoload => $options ) {
			if ( ! $options ) {
				continue;
			}
			$placeholders = implode( ',', array_fill( 0, count( $options ), '%s' ) );
			$where[]      = "autoload != '%s' AND option_name IN ($placeholders)";
			$where_args[] = $autoload;
			foreach ( $options as $option ) {
				$where_args[] = $option;
			}
		}
		$where = 'WHERE ' . implode( ' OR ', $where );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		return $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM $wpdb->options $where", $where_args ) );
	}

	public static function update_autoload( $wpdb, $autoload, $options ) {
		return $wpdb->query(
			$wpdb->prepare(
				"UPDATE $wpdb->options SET autoload = %s WHERE option_name IN (" . implode( ',', array_fill( 0, count( $options ), '%s' ) ) . ')',
				array_merge(
					array( $autoload ),
					$options
				)
			)
		);
	}

	public static function find_autoloaded_values( $wpdb, $autoload_values ) {
		return $wpdb->get_results( "SELECT option_name, option_value FROM $wpdb->options WHERE autoload IN ( '" . implode( "', '", \esc_sql( $autoload_values ) ) . "' )" );
	}

	public static function find_all_values( $wpdb ) {
		return $wpdb->get_results( "SELECT option_name, option_value FROM $wpdb->options" );
	}

	public static function delete_expired_transients( $wpdb, $now ) {
		return $wpdb->query(
			$wpdb->prepare(
				"DELETE a, b FROM {$wpdb->options} a, {$wpdb->options} b
			WHERE a.option_name LIKE %s
			AND a.option_name NOT LIKE %s
			AND b.option_name = CONCAT( '_transient_timeout_', SUBSTRING( a.option_name, 12 ) )
			AND b.option_value < %d",
				$wpdb->esc_like( '_transient_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_' ) . '%',
				$now
			)
		);
	}

	public static function delete_expired_site_transients( $wpdb, $now ) {
		return $wpdb->query(
			$wpdb->prepare(
				"DELETE a, b FROM {$wpdb->options} a, {$wpdb->options} b
			WHERE a.option_name LIKE %s
			AND a.option_name NOT LIKE %s
			AND b.option_name = CONCAT( '_site_transient_timeout_', SUBSTRING( a.option_name, 17 ) )
			AND b.option_value < %d",
				$wpdb->esc_like( '_site_transient_' ) . '%',
				$wpdb->esc_like( '_site_transient_timeout_' ) . '%',
				$now
			)
		);
	}

	public static function insert_lock( $wpdb, $option, $timestamp, $autoload = 'no' ) {
		return $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO `$wpdb->options` ( `option_name`, `option_value`, `autoload` ) VALUES (%s, %s, %s) /* LOCK */", $option, $timestamp, $autoload ) );
	}

	public static function find_legacy_value( $wpdb, $setting ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM $wpdb->options WHERE option_name = %s", $setting ) );
	}

	public static function find_existing_names( $wpdb, $names ) {
		$keys = "'" . implode( "', '", $wpdb->_escape( $names ) ) . "'";

		return $wpdb->get_col( "SELECT option_name FROM $wpdb->options WHERE option_name in ( $keys )" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function insert_install_options( $wpdb, $rows ) {
		$values = array();
		foreach ( $rows as $row ) {
			$values[] = $wpdb->prepare( '(%s, %s, %s)', $row );
		}

		return $wpdb->query( "INSERT INTO $wpdb->options (option_name, option_value, autoload) VALUES " . implode( ', ', $values ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function find_all_ordered_by_name( $wpdb ) {
		return $wpdb->get_results( "SELECT * FROM $wpdb->options ORDER BY option_name" );
	}

	public static function find_site_settings( $wpdb, $id ) {
		$blog_prefix = $wpdb->get_blog_prefix( $id );
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i
				WHERE option_name NOT LIKE %s
				AND option_name NOT LIKE %s',
				"{$blog_prefix}options",
				$wpdb->esc_like( '_' ) . '%',
				'%' . $wpdb->esc_like( 'user_roles' )
			)
		);
	}
}
