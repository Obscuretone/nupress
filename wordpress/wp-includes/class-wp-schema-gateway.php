<?php
/**
 * Database schema inspection and changes.
 *
 * @package WordPress
 */

class WP_Schema_Gateway {
	public static function maybe_create_table( &$wpdb, $table_name, $create_ddl ) {
		$query = $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) );

		if ( $wpdb->get_var( $query ) === $table_name ) {
			return true;
		}

		// Didn't find it, so try to create it.
		$wpdb->query( $create_ddl );

		// We cannot directly tell that whether this succeeded!
		if ( $wpdb->get_var( $query ) === $table_name ) {
			return true;
		}

		return false;
	}

	public static function drop_index( &$wpdb, $table, $index ) {
		$wpdb->hide_errors();

		$wpdb->query( "ALTER TABLE `$table` DROP INDEX `$index`" );

		// Now we need to take out all the extra ones we may have created.
		for ( $i = 0; $i < 25; $i++ ) {
			$wpdb->query( "ALTER TABLE `$table` DROP INDEX `{$index}_$i`" );
		}

		$wpdb->show_errors();

		return true;
	}

	public static function maybe_add_column( &$wpdb, $table_name, $column_name, $create_ddl ) {
		foreach ( self::list_column_names( $wpdb, $table_name ) as $column ) {
			if ( $column === $column_name ) {
				return true;
			}
		}

		// Didn't find it, so try to create it.
		$wpdb->query( $create_ddl );

		// We cannot directly tell that whether this succeeded!
		foreach ( self::list_column_names( $wpdb, $table_name ) as $column ) {
			if ( $column === $column_name ) {
				return true;
			}
		}

		return false;
	}

	public static function maybe_convert_table_to_utf8mb4( &$wpdb, $table ) {
		$results = $wpdb->get_results( "SHOW FULL COLUMNS FROM `$table`" );
		if ( ! $results ) {
			return false;
		}

		foreach ( $results as $column ) {
			if ( $column->Collation ) {
				list( $charset ) = explode( '_', $column->Collation );
				$charset         = strtolower( $charset );
				if ( 'utf8' !== $charset && 'utf8mb4' !== $charset ) {
					// Don't upgrade tables that have non-utf8 columns.
					return false;
				}
			}
		}

		$table_details = $wpdb->get_row( "SHOW TABLE STATUS LIKE '$table'" );
		if ( ! $table_details ) {
			return false;
		}

		list( $table_charset ) = explode( '_', $table_details->Collation );
		$table_charset         = strtolower( $table_charset );
		if ( 'utf8mb4' === $table_charset ) {
			return true;
		}

		return $wpdb->query( "ALTER TABLE $table CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" );
	}

	public static function add_index( $wpdb, $table, $index ) {
		return $wpdb->query( "ALTER TABLE `$table` ADD INDEX ( `$index` )" );
	}

	public static function describe_table( $wpdb, $table ) {
		return $wpdb->get_results( "DESCRIBE {$table};" );
	}

	public static function list_table_indexes( $wpdb, $table ) {
		return $wpdb->get_results( "SHOW INDEX FROM {$table};" );
	}

	public static function execute_delta_statement( $wpdb, $query ) {
		return $wpdb->query( $query );
	}

	public static function change_column_statement( $table, $column, $definition ) {
		return "ALTER TABLE {$table} CHANGE COLUMN `{$column}` " . $definition;
	}

	public static function change_default_statement( $table, $column, $default_value ) {
		return "ALTER TABLE {$table} ALTER COLUMN `{$column}` SET DEFAULT '{$default_value}'";
	}

	public static function add_column_statement( $table, $fielddef ) {
		return "ALTER TABLE {$table} ADD COLUMN $fielddef";
	}

	public static function add_index_statement( $table, $index ) {
		return "ALTER TABLE {$table} ADD $index";
	}

	public static function upgrade_legacy_options_key( &$wpdb ) {
		// Delete duplicate options. Keep the option with the highest option_id.
		$wpdb->query( "DELETE o1 FROM $wpdb->options AS o1 JOIN $wpdb->options AS o2 USING (`option_name`) WHERE o2.option_id > o1.option_id" );

		// Drop the old primary key and add the new.
		$wpdb->query( "ALTER TABLE $wpdb->options DROP PRIMARY KEY, ADD PRIMARY KEY(option_id)" );

		// Drop the old option_name index. dbDelta() doesn't do the drop.
		$wpdb->query( "ALTER TABLE $wpdb->options DROP INDEX option_name" );
	}

	public static function upgrade_signups_key( &$wpdb ) {
		// New primary key for signups.
		$wpdb->query( "ALTER TABLE $wpdb->signups ADD signup_id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST" );
		$wpdb->query( "ALTER TABLE $wpdb->signups DROP INDEX domain" );
	}

	public static function convert_archived_site_flag( &$wpdb ) {
		// Convert archived from enum to tinyint.
		$wpdb->query( "ALTER TABLE $wpdb->blogs CHANGE COLUMN archived archived varchar(1) NOT NULL default '0'" );
		$wpdb->query( "ALTER TABLE $wpdb->blogs CHANGE COLUMN archived archived tinyint(2) NOT NULL default 0" );
	}

	public static function convert_multisite_ids_to_unsigned( &$wpdb ) {
		// Convert ID columns from signed to unsigned
		$wpdb->query( "ALTER TABLE $wpdb->blogs MODIFY blog_id bigint(20) unsigned NOT NULL auto_increment" );
		$wpdb->query( "ALTER TABLE $wpdb->blogs MODIFY site_id bigint(20) unsigned NOT NULL default 0" );
		$wpdb->query( "ALTER TABLE $wpdb->blogmeta MODIFY blog_id bigint(20) unsigned NOT NULL default 0" );
		$wpdb->query( "ALTER TABLE $wpdb->registration_log MODIFY ID bigint(20) unsigned NOT NULL auto_increment" );
		$wpdb->query( "ALTER TABLE $wpdb->registration_log MODIFY blog_id bigint(20) unsigned NOT NULL default 0" );
		$wpdb->query( "ALTER TABLE $wpdb->site MODIFY id bigint(20) unsigned NOT NULL auto_increment" );
		$wpdb->query( "ALTER TABLE $wpdb->sitemeta MODIFY meta_id bigint(20) unsigned NOT NULL auto_increment" );
		$wpdb->query( "ALTER TABLE $wpdb->sitemeta MODIFY site_id bigint(20) unsigned NOT NULL default 0" );
		$wpdb->query( "ALTER TABLE $wpdb->signups MODIFY signup_id bigint(20) unsigned NOT NULL auto_increment" );
	}

	public static function shorten_site_indexes( &$wpdb ) {
		$wpdb->query( "ALTER TABLE $wpdb->terms DROP INDEX slug, ADD INDEX slug(slug(191))" );
		$wpdb->query( "ALTER TABLE $wpdb->terms DROP INDEX name, ADD INDEX name(name(191))" );
		$wpdb->query( "ALTER TABLE $wpdb->commentmeta DROP INDEX meta_key, ADD INDEX meta_key(meta_key(191))" );
		$wpdb->query( "ALTER TABLE $wpdb->postmeta DROP INDEX meta_key, ADD INDEX meta_key(meta_key(191))" );
		$wpdb->query( "ALTER TABLE $wpdb->posts DROP INDEX post_name, ADD INDEX post_name(post_name(191))" );
	}

	public static function shorten_user_meta_key_index( &$wpdb ) {
		return $wpdb->query( "ALTER TABLE $wpdb->usermeta DROP INDEX meta_key, ADD INDEX meta_key(meta_key(191))" );
	}

	public static function shorten_term_meta_key_index( &$wpdb ) {
		return $wpdb->query( "ALTER TABLE $wpdb->termmeta DROP INDEX meta_key, ADD INDEX meta_key(meta_key(191))" );
	}

	public static function has_legacy_term_meta_index( &$wpdb ) {
		return $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->termmeta}'" ) && $wpdb->get_results( "SHOW INDEX FROM {$wpdb->termmeta} WHERE Column_name = 'meta_key'" );
	}

	public static function shorten_network_domain_index( $wpdb ) {
		return $wpdb->query( "ALTER TABLE $wpdb->site DROP INDEX domain, ADD INDEX domain(domain(140),path(51))" );
	}

	public static function shorten_network_meta_key_index( $wpdb ) {
		return $wpdb->query( "ALTER TABLE $wpdb->sitemeta DROP INDEX meta_key, ADD INDEX meta_key(meta_key(191))" );
	}

	public static function shorten_signup_domain_path_index( $wpdb ) {
		return $wpdb->query( "ALTER TABLE $wpdb->signups DROP INDEX domain_path, ADD INDEX domain_path(domain(140),path(51))" );
	}

	public static function get_signup_indexes( $wpdb ) {
		return $wpdb->get_results( "SHOW INDEXES FROM $wpdb->signups" );
	}

	public static function has_legacy_site_categories( $wpdb, $table ) {
		return $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" );
	}

	public static function drop_options_blog_id( $wpdb ) {
		return $wpdb->query( "ALTER TABLE $wpdb->options DROP COLUMN blog_id" );
	}

	public static function drop_comment_approved_index( $wpdb ) {
		return $wpdb->query( "ALTER TABLE $wpdb->comments DROP INDEX comment_approved" );
	}

	public static function expand_legacy_option_name( $wpdb ) {
		return $wpdb->query( "ALTER TABLE {$wpdb->options} MODIFY option_name VARCHAR(191)" );
	}

	public static function drop_legacy_post_category( $wpdb ) {
		return $wpdb->query( "ALTER TABLE $wpdb->posts DROP COLUMN `post_category`" );
	}

	public static function has_legacy_post_category( $wpdb ) {
		return $wpdb->get_var( "SHOW COLUMNS FROM $wpdb->posts LIKE 'post_category'" );
	}

	public static function find_matching_table( $wpdb, $table ) {
		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
	}

	public static function list_table_names( $wpdb ) {
		return $wpdb->get_col( 'SHOW TABLES', 0 );
	}

	public static function list_column_names( $wpdb, $table ) {
		return $wpdb->get_col( "DESC $table", 0 );
	}

	public static function check_table( $wpdb, $table ) {
		return $wpdb->get_row( $wpdb->prepare( 'CHECK TABLE %i', $table ) );
	}

	public static function repair_table( $wpdb, $table ) {
		return $wpdb->get_row( $wpdb->prepare( 'REPAIR TABLE %i', $table ) );
	}

	public static function analyze_table( $wpdb, $table ) {
		return $wpdb->get_row( $wpdb->prepare( 'ANALYZE TABLE %i', $table ) );
	}

	public static function optimize_table( $wpdb, $table ) {
		return $wpdb->get_row( $wpdb->prepare( 'OPTIMIZE TABLE %i', $table ) );
	}

	public static function prefix_parses_as_value( $wpdb, $prefix ) {
		$errors = $wpdb->suppress_errors();
		$wpdb->query( "SELECT $prefix" );
		$wpdb->suppress_errors( $errors );

		return ! $wpdb->last_error;
	}

	public static function drop_table_if_exists( $wpdb, $table ) {
		return $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
	}

	public static function read_server_version( $wpdb ) {
		return $wpdb->get_var( 'SELECT VERSION()' );
	}

	public static function list_table_status( $wpdb ) {
		return $wpdb->get_results( 'SHOW TABLE STATUS', ARRAY_A );
	}

	public static function find_server_variable( $wpdb, $variable ) {
		return $wpdb->get_row( $wpdb->prepare( 'SHOW VARIABLES LIKE %s', $variable ), ARRAY_A );
	}

	public static function find_table_statistics( $wpdb, $database, $tables ) {
		$placeholders = implode( ',', array_fill( 0, count( $tables ), '%s' ) );
		$args         = array_merge( array( $database ), $tables );

		// InnoDB estimates TABLE_ROWS, which is faster than counting rows in each table.
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT TABLE_NAME AS 'table', TABLE_ROWS AS 'rows', SUM(data_length + index_length) as 'bytes' FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME IN ($placeholders) GROUP BY TABLE_NAME;",
				$args
			),
			OBJECT_K
		);
	}

	public static function find_tables_by_engine( $wpdb, $database, $tables, $engine ) {
		$placeholders = implode( ',', array_fill( 0, count( $tables ), '%s' ) );
		$args         = array_merge( array( $database ), array_values( $tables ), array( $engine ) );

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME IN ($placeholders) AND ENGINE = %s;",
				$args
			),
			OBJECT_K
		);
	}
}
