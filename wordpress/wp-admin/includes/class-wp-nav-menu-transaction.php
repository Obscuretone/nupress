<?php
/**
 * Navigation menu maintenance and saves.
 *
 * @package WordPress
 */

class WP_Nav_Menu_Transaction {
	public static function delete_expired_orphans( $wpdb ) {
		$delete_timestamp = time() - ( DAY_IN_SECONDS * EMPTY_TRASH_DAYS );

		// Delete orphaned draft menu items.
		$menu_items_to_delete = WP_Post_Gateway::find_orphaned_menu_item_ids( $wpdb, $delete_timestamp );

		foreach ( (array) $menu_items_to_delete as $menu_item_id ) {
			\wp_delete_post( $menu_item_id, true );
		}
	}

	public static function save_items( &$request_post, $nav_menu_selected_id ): Generator {
		$unsorted_menu_items = WP_Nav_Menu_Functions::wp_get_nav_menu_items(
			$nav_menu_selected_id,
			array(
				'orderby'     => 'ID',
				'output'      => ARRAY_A,
				'output_key'  => 'ID',
				'post_status' => 'draft,publish',
			)
		);

		$menu_items = array();

		// Index menu items by DB ID.
		foreach ( $unsorted_menu_items as $_item ) {
			$menu_items[ $_item->db_id ] = $_item;
		}

		$post_fields = array(
			'menu-item-db-id',
			'menu-item-object-id',
			'menu-item-object',
			'menu-item-parent-id',
			'menu-item-position',
			'menu-item-type',
			'menu-item-title',
			'menu-item-url',
			'menu-item-description',
			'menu-item-attr-title',
			'menu-item-target',
			'menu-item-classes',
			'menu-item-xfn',
		);

		WP_Taxonomy_Functions::wp_defer_term_counting( true );

		// Loop through all the menu items' POST variables.
		if ( ! empty( $request_post['menu-item-db-id'] ) ) {
			foreach ( (array) $request_post['menu-item-db-id'] as $_key => $k ) {

				// Menu item title can't be blank.
				if ( ! isset( $request_post['menu-item-title'][ $_key ] ) || '' === $request_post['menu-item-title'][ $_key ] ) {
					continue;
				}

				$args = array();
				foreach ( $post_fields as $field ) {
					$args[ $field ] = $request_post[ $field ][ $_key ] ?? '';
				}

				$menu_item_db_id = WP_Nav_Menu_Functions::wp_update_nav_menu_item(
					$nav_menu_selected_id,
					( (int) $request_post['menu-item-db-id'][ $_key ] !== $_key ? 0 : $_key ),
					$args
				);

				if ( WP_Load_Functions::is_wp_error( $menu_item_db_id ) ) {
					yield $menu_item_db_id->get_error_message();
				} else {
					unset( $menu_items[ $menu_item_db_id ] );
				}
			}
		}

		// Remove menu items from the menu that weren't in $_POST.
		if ( ! empty( $menu_items ) ) {
			foreach ( array_keys( $menu_items ) as $menu_item_id ) {
				if ( WP_Nav_Menu_Functions::is_nav_menu_item( $menu_item_id ) ) {
					\wp_delete_post( $menu_item_id );
				}
			}
		}

		// Store 'auto-add' pages.
		$auto_add        = ! empty( $request_post['auto-add-pages'] );
		$nav_menu_option = (array) \get_option( 'nav_menu_options' );

		$nav_menu_option['auto_add'] ??= array();

		if ( $auto_add ) {
			if ( ! in_array( $nav_menu_selected_id, $nav_menu_option['auto_add'], true ) ) {
				$nav_menu_option['auto_add'][] = $nav_menu_selected_id;
			}
		} else {
			$key = array_search( $nav_menu_selected_id, $nav_menu_option['auto_add'], true );
			if ( false !== $key ) {
				unset( $nav_menu_option['auto_add'][ $key ] );
			}
		}

		// Remove non-existent/deleted menus.
		$nav_menu_option['auto_add'] = array_intersect(
			$nav_menu_option['auto_add'],
			WP_Nav_Menu_Functions::wp_get_nav_menus( array( 'fields' => 'ids' ) )
		);

		\update_option( 'nav_menu_options', $nav_menu_option, false );

		WP_Taxonomy_Functions::wp_defer_term_counting( false );

		/** This action is documented in wp-includes/nav-menu.php */
		do_action( 'wp_update_nav_menu', $nav_menu_selected_id, array() );
	}
}
