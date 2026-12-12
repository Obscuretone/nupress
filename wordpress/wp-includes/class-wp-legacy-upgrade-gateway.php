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
}
