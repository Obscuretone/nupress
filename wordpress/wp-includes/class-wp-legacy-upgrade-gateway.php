<?php
/**
 * Data queries for historical WordPress upgrades.
 *
 * @package WordPress
 */

class WP_Legacy_Upgrade_Gateway {
	public static function rename_old_slug_metadata( $wpdb ) {
		return $wpdb->query( "UPDATE $wpdb->postmeta SET meta_key = '_wp_old_slug' WHERE meta_key = 'old_slug'" );
	}

	public static function clear_legacy_activation_keys( $wpdb ) {
		return $wpdb->query( "UPDATE $wpdb->users SET user_activation_key = ''" );
	}

	public static function restore_missing_post_dates( $wpdb ) {
		return $wpdb->query( "UPDATE $wpdb->posts SET post_date = post_modified WHERE post_date = '0000-00-00 00:00:00'" );
	}

	public static function read_option_batch( $wpdb, $start ) {
		$start = (int) $start;

		return $wpdb->get_results( "SELECT option_name, option_value FROM $wpdb->options ORDER BY option_id LIMIT {$start}, 20" );
	}

	public static function read_network_option_batch( $wpdb, $start ) {
		$start = (int) $start;

		return $wpdb->get_results( "SELECT meta_key, meta_value FROM {$wpdb->sitemeta} ORDER BY meta_id LIMIT {$start}, 20" );
	}

	public static function delete_obsolete_admin_preferences( $wpdb ) {
		return $wpdb->query( "DELETE FROM $wpdb->usermeta WHERE meta_key IN ('show_admin_bar_admin', 'plugins_last_view')" );
	}

	public static function delete_obsolete_theme_preferences( $wpdb ) {
		return $wpdb->query( "DELETE FROM $wpdb->usermeta WHERE meta_key = 'themes_last_view'" );
	}

	public static function get_legacy_uninstall_autoload( $wpdb ) {
		return $wpdb->get_var( "SELECT autoload FROM $wpdb->options WHERE option_name = 'uninstall_plugins'" );
	}

	public static function find_any_bookmark( $wpdb ) {
		return $wpdb->get_var( "SELECT link_id FROM $wpdb->links LIMIT 1" );
	}

	public static function delete_legacy_email_confirmations( $wpdb ) {
		return $wpdb->query( "DELETE FROM $wpdb->options WHERE option_name REGEXP '^[0-9]+_new_email$'" );
	}

	public static function delete_legacy_screen_preferences( $wpdb ) {
		$sql    = "DELETE FROM $wpdb->usermeta
		WHERE meta_key LIKE %s
		OR meta_key LIKE %s
		OR meta_key LIKE %s
		OR meta_key LIKE %s
		OR meta_key LIKE %s
		OR meta_key LIKE %s
		OR meta_key = 'manageedittagscolumnshidden'
		OR meta_key = 'managecategoriescolumnshidden'
		OR meta_key = 'manageedit-tagscolumnshidden'
		OR meta_key = 'manageeditcolumnshidden'
		OR meta_key = 'categories_per_page'
		OR meta_key = 'edit_tags_per_page'";
		$prefix = $wpdb->esc_like( $wpdb->base_prefix );
		$wpdb->query(
			$wpdb->prepare(
				$sql,
				$prefix . '%' . $wpdb->esc_like( 'meta-box-hidden' ) . '%',
				$prefix . '%' . $wpdb->esc_like( 'closedpostboxes' ) . '%',
				$prefix . '%' . $wpdb->esc_like( 'manage-' ) . '%' . $wpdb->esc_like( '-columns-hidden' ) . '%',
				$prefix . '%' . $wpdb->esc_like( 'meta-box-order' ) . '%',
				$prefix . '%' . $wpdb->esc_like( 'metaboxorder' ) . '%',
				$prefix . '%' . $wpdb->esc_like( 'screen_layout' ) . '%'
			)
		);
	}

	public static function read_legacy_categories( $wpdb ) {
		return $wpdb->get_results( "SELECT * FROM $wpdb->categories ORDER BY cat_ID" );
	}

	public static function read_legacy_bookmark_categories( $wpdb ) {
		return $wpdb->get_results( 'SELECT cat_id, cat_name FROM ' . $wpdb->prefix . 'linkcategories' );
	}

	public static function read_legacy_bookmark_rows( $wpdb ) {
		return $wpdb->get_results( "SELECT link_id, link_category FROM $wpdb->links" );
	}

	public static function read_legacy_bookmark_relationships( $wpdb ) {
		return $wpdb->get_results( "SELECT link_id, category_id FROM $wpdb->link2cat GROUP BY link_id, category_id" );
	}

	public static function read_taxonomy_rows( $wpdb ) {
		return $wpdb->get_results( "SELECT term_taxonomy_id, taxonomy FROM $wpdb->term_taxonomy" );
	}

	public static function find_legacy_term_group( $wpdb ) {
		return $wpdb->get_var( "SELECT MAX(term_group) FROM $wpdb->terms GROUP BY term_group" );
	}

	public static function find_legacy_terms_by_slug( $wpdb, $slug ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT term_id, term_group FROM $wpdb->terms WHERE slug = %s", $slug ) );
	}

	public static function read_legacy_post_relationships( $wpdb, $have_tags ) {
		$select = 'post_id, category_id';
		if ( $have_tags ) {
			$select .= ', rel_type';
		}

		return $wpdb->get_results( "SELECT $select FROM $wpdb->post2cat GROUP BY post_id, category_id" );
	}

	public static function read_posts_without_slugs( $wpdb ) {
		return $wpdb->get_results( "SELECT ID, post_title, post_name FROM $wpdb->posts WHERE post_name = ''" );
	}

	public static function read_legacy_category_slugs( $wpdb ) {
		return $wpdb->get_results( "SELECT cat_ID, cat_name, category_nicename FROM $wpdb->categories" );
	}

	public static function read_migrated_post_ids( $wpdb ) {
		return $wpdb->get_results( "SELECT DISTINCT post_id FROM $wpdb->post2cat" );
	}

	public static function read_legacy_user_nicknames( $wpdb ) {
		return $wpdb->get_results( "SELECT ID, user_nickname, user_nicename FROM $wpdb->users" );
	}

	public static function read_legacy_post_content( $wpdb ) {
		return $wpdb->get_results( "SELECT ID, post_title, post_content, post_excerpt, guid, post_date, post_name, post_status, post_author FROM $wpdb->posts" );
	}

	public static function read_legacy_comments( $wpdb ) {
		return $wpdb->get_results( "SELECT comment_ID, comment_author, comment_content FROM $wpdb->comments" );
	}

	public static function read_legacy_bookmark_content( $wpdb ) {
		return $wpdb->get_results( "SELECT link_id, link_name, link_description FROM $wpdb->links" );
	}

	public static function get_latest_legacy_gmt_date( $wpdb ) {
		return $wpdb->get_var( "SELECT MAX(post_date_gmt) FROM $wpdb->posts" );
	}

	public static function convert_legacy_timestamps( $wpdb, $add_hours, $add_minutes ) {
		$wpdb->query( "UPDATE $wpdb->posts SET post_date_gmt = DATE_ADD(post_date, INTERVAL '$add_hours:$add_minutes' HOUR_MINUTE)" );
		$wpdb->query( "UPDATE $wpdb->posts SET post_modified = post_date" );
		$wpdb->query( "UPDATE $wpdb->posts SET post_modified_gmt = DATE_ADD(post_modified, INTERVAL '$add_hours:$add_minutes' HOUR_MINUTE) WHERE post_modified != '0000-00-00 00:00:00'" );
		$wpdb->query( "UPDATE $wpdb->comments SET comment_date_gmt = DATE_ADD(comment_date, INTERVAL '$add_hours:$add_minutes' HOUR_MINUTE)" );
		$wpdb->query( "UPDATE $wpdb->users SET user_registered = DATE_ADD(user_registered, INTERVAL '$add_hours:$add_minutes' HOUR_MINUTE)" );
	}

	public static function write_post_slug( $wpdb, $post_id, $slug ) {
		return $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET post_name = %s WHERE ID = %d", $slug, $post_id ) );
	}

	public static function write_category_slug( $wpdb, $category_id, $slug ) {
		return $wpdb->update( $wpdb->categories, array( 'category_nicename' => $slug ), array( 'cat_ID' => $category_id ) );
	}

	public static function find_old_post_category( $wpdb, $post_id, $category_id ) {
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->post2cat WHERE post_id = %d AND category_id = %d", $post_id, $category_id ) );
	}

	public static function relocate_link_rating_images( $wpdb ) {
		$sql = "UPDATE $wpdb->options
		SET option_value = REPLACE(option_value, 'wp-links/links-images/', 'wp-images/links/')
		WHERE option_name LIKE %s
		AND option_value LIKE %s";
		$wpdb->query( $wpdb->prepare( $sql, $wpdb->esc_like( 'links_rating_image' ) . '%', $wpdb->esc_like( 'wp-links/links-images/' ) . '%' ) );
	}

	public static function read_posts_pending_category_migration( $wpdb, $done_ids ) {
		$catwhere = '';
		if ( $done_ids ) {
			$done_posts = array();
			foreach ( $done_ids as $done_id ) {
				$done_posts[] = (int) $done_id->post_id;
			}
			$catwhere = ' AND ID NOT IN (' . implode( ',', $done_posts ) . ')';
		}

		return $wpdb->get_results( "SELECT ID, post_category FROM $wpdb->posts WHERE post_category != '0' $catwhere" );
	}

	public static function insert_old_post_category( $wpdb, $post_id, $category_id ) {
		return $wpdb->insert(
			$wpdb->post2cat,
			array(
				'post_id'     => $post_id,
				'category_id' => $category_id,
			)
		);
	}

	public static function drop_legacy_option_tables( $wpdb ) {
		// Obsolete tables.
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'optionvalues' );
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'optiontypes' );
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'optiongroups' );
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'optiongroup_options' );
	}

	public static function convert_legacy_comment_types( $wpdb ) {
		// Update comments table to use comment_type.
		$wpdb->query( "UPDATE $wpdb->comments SET comment_type='trackback', comment_content = REPLACE(comment_content, '<trackback />', '') WHERE comment_content LIKE '<trackback />%'" );
		$wpdb->query( "UPDATE $wpdb->comments SET comment_type='pingback', comment_content = REPLACE(comment_content, '<pingback />', '') WHERE comment_content LIKE '<pingback />%'" );
	}

	public static function remove_duplicate_legacy_options( $wpdb ) {
		// Some versions have multiple duplicate option_name rows with the same values.
		$options = $wpdb->get_results( "SELECT option_name, COUNT(option_name) AS dupes FROM `$wpdb->options` GROUP BY option_name" );
		foreach ( $options as $option ) {
			if ( $option->dupes > 1 ) { // Could this be done in the query?
				$limit    = $option->dupes - 1;
				$dupe_ids = $wpdb->get_col( $wpdb->prepare( "SELECT option_id FROM $wpdb->options WHERE option_name = %s LIMIT %d", $option->option_name, $limit ) );
				if ( $dupe_ids ) {
					$dupe_ids = implode( ',', $dupe_ids );
					$wpdb->query( "DELETE FROM $wpdb->options WHERE option_id IN ($dupe_ids)" );
				}
			}
		}
	}

	public static function drop_legacy_category_tables( $wpdb ) {
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'categories' );
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'link2cat' );
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'post2cat' );
	}

	public static function drop_legacy_bookmark_categories( $wpdb ) {
		return $wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'linkcategories' );
	}

	public static function read_legacy_user_rows( $wpdb ) {
		return $wpdb->get_results( "SELECT * FROM $wpdb->users" );
	}

	public static function read_approved_comment_counts( $wpdb ) {
		return $wpdb->get_results( "SELECT comment_post_ID, COUNT(*) as c FROM $wpdb->comments WHERE comment_approved = '1' GROUP BY comment_post_ID" );
	}

	public static function read_legacy_attachments( $wpdb ) {
		return $wpdb->get_results( "SELECT ID, post_type FROM $wpdb->posts WHERE post_status = 'object'" );
	}

	public static function read_legacy_post_statuses( $wpdb ) {
		return $wpdb->get_results( "SELECT ID, post_status FROM $wpdb->posts" );
	}

	public static function read_future_posts( $wpdb ) {
		return $wpdb->get_results( "SELECT ID, post_date FROM $wpdb->posts WHERE post_status ='future'" );
	}

	public static function mark_future_posts( $wpdb, $now ) {
		return $wpdb->query( "UPDATE $wpdb->posts SET post_status = 'future' WHERE post_status = 'publish' AND post_date_gmt > '$now'" );
	}

	public static function write_legacy_post_status( $wpdb, $status, $type, $post_id ) {
		return $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET post_status = %s, post_type = %s WHERE ID = %d", $status, $type, $post_id ) );
	}

	public static function drop_legacy_user_column( $wpdb, $column ) {
		return $wpdb->query( "ALTER TABLE $wpdb->users DROP $column" );
	}

	public static function drop_legacy_option_column( $wpdb, $column ) {
		return $wpdb->query( "ALTER TABLE $wpdb->options DROP $column" );
	}

	public static function assign_legacy_term_group( $wpdb, $term_group, $term_id ) {
		return $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->terms SET term_group = %d WHERE term_id = %d", $term_group, $term_id ) );
	}

	public static function insert_legacy_term( $wpdb, $term_id, $name, $slug, $term_group ) {
		return $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO $wpdb->terms (term_id, name, slug, term_group) VALUES
	(%d, %s, %s, %d)",
				$term_id,
				$name,
				$slug,
				$term_group
			)
		);
	}

	public static function insert_legacy_term_taxonomy( $wpdb, $term_id, $taxonomy, $description, $parent, $count ) {
		return $wpdb->query( $wpdb->prepare( "INSERT INTO $wpdb->term_taxonomy (term_id, taxonomy, description, parent, count) VALUES ( %d, %s, %s, %d, %d)", $term_id, $taxonomy, $description, $parent, $count ) );
	}

	public static function count_legacy_published_posts( $wpdb, $tt_id ) {
		return $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $wpdb->term_relationships, $wpdb->posts WHERE $wpdb->posts.ID = $wpdb->term_relationships.object_id AND post_status = 'publish' AND post_type = 'post' AND term_taxonomy_id = %d", $tt_id ) );
	}

	public static function find_legacy_oversize_comments( $wpdb, $allowed_length ) {
		return $wpdb->get_results(
			"SELECT `comment_ID` FROM `{$wpdb->comments}`
			WHERE `comment_date_gmt` > '2015-04-26'
			AND LENGTH( `comment_content` ) >= {$allowed_length}
			AND ( `comment_content` LIKE '%<%' OR `comment_content` LIKE '%>%' )"
		);
	}

	public static function find_legacy_password_usage( $wpdb ) {
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT 1 FROM {$wpdb->usermeta} WHERE meta_key = %s LIMIT 1",
				WP_Application_Passwords::USERMETA_KEY_APPLICATION_PASSWORDS
			)
		);
	}

	public static function find_other_autoloaded_theme_mods( $wpdb, $stylesheet ) {
		return $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM $wpdb->options WHERE autoload = 'yes' AND option_name != %s AND option_name LIKE %s",
				"theme_mods_$stylesheet",
				$wpdb->esc_like( 'theme_mods_' ) . '%'
			)
		);
	}

	public static function migrate_legacy_admin_color( $wpdb ) {
		return $wpdb->update(
			$wpdb->usermeta,
			array( 'meta_value' => 'modern' ),
			array(
				'meta_key'   => 'admin_color',
				'meta_value' => 'fresh',
			)
		);
	}

	public static function remove_primary_blog_capabilities( $wpdb, $user_id ) {
		return $wpdb->delete(
			$wpdb->usermeta,
			array(
				'user_id'  => $user_id,
				'meta_key' => $wpdb->base_prefix . '1_capabilities',
			)
		);
	}

	public static function remove_other_user_permissions( $wpdb, $user_id, $key ) {
		return $wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->usermeta WHERE user_id != %d AND meta_key = %s", $user_id, $key ) );
	}

	public static function delete_legacy_paging_preferences( $wpdb, $keys ) {
		$meta_keys = implode( "', '", $wpdb->_escape( $keys ) );

		return $wpdb->query( "DELETE FROM $wpdb->usermeta WHERE meta_key IN ('$meta_keys')" );
	}

	public static function delete_legacy_rss_cache( $wpdb ) {
		return $wpdb->query( "DELETE FROM $wpdb->options WHERE option_name REGEXP '^rss_[0-9a-f]{32}(_ts)?$'" );
	}

	public static function find_existing_network_id( $wpdb, $network_id ) {
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM $wpdb->site WHERE id = %d", $network_id )
		);
	}

	public static function find_old_network_admin_id( $wpdb, $network_id ) {
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT meta_value
			FROM $wpdb->sitemeta
			WHERE meta_key = %s AND site_id = %d",
				'admin_user_id',
				$network_id
			)
		);
	}
}
