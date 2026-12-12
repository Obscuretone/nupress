<?php
/**
 * Handles navigation menu administration actions.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Nav_Menus_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function add_menu_item( array &$request, &$nav_menu_selected_id ): void {
		($this->check_referer)( 'add-menu_item', 'menu-settings-column-nonce' );

		if ( isset( $request['nav-menu-locations'] ) ) {
			WP_Theme_Functions::set_theme_mod( 'nav_menu_locations', array_map( 'absint', $request['menu-locations'] ) );
		} elseif ( isset( $request['menu-item'] ) ) {
			WP_Admin_Nav_Menu_Functions::wp_save_nav_menu_items( $nav_menu_selected_id, $request['menu-item'] );
		}
	}

	public function delete_menu_item( array &$request, array &$messages ): void {
		$menu_item_id = (int) $request['menu-item'];

		($this->check_referer)( 'delete-menu_item_' . $menu_item_id );

		if ( WP_Nav_Menu_Functions::is_nav_menu_item( $menu_item_id ) && \wp_delete_post( $menu_item_id, true ) ) {
			$messages[] = WP_Functions_Functions::wp_get_admin_notice(
				__( 'The menu item has been successfully deleted.' ),
				array(
					'id'                 => 'message',
					'additional_classes' => array( 'updated' ),
					'dismissible'        => true,
				)
			);
		}
	}

	public function delete_menu( array &$request, &$nav_menu_selected_id, array &$messages ): void {
		($this->check_referer)( 'delete-nav_menu-' . $nav_menu_selected_id );

		if ( WP_Nav_Menu_Functions::is_nav_menu( $nav_menu_selected_id ) ) {
			$deletion = WP_Nav_Menu_Functions::wp_delete_nav_menu( $nav_menu_selected_id );
		} else {
			// Reset the selected menu.
			$nav_menu_selected_id = 0;
			unset( $request['menu'] );
		}

		if ( ! isset( $deletion ) ) {
			return;
		}

		if ( WP_Load_Functions::is_wp_error( $deletion ) ) {
			$messages[] = WP_Functions_Functions::wp_get_admin_notice(
				$deletion->get_error_message(),
				array(
					'id'                 => 'message',
					'additional_classes' => array( 'error' ),
					'dismissible'        => true,
				)
			);
		} else {
			$messages[] = WP_Functions_Functions::wp_get_admin_notice(
				__( 'The menu has been successfully deleted.' ),
				array(
					'id'                 => 'message',
					'additional_classes' => array( 'updated' ),
					'dismissible'        => true,
				)
			);
		}
	}

	public function delete_menus( array &$request, array &$messages ): void {
		($this->check_referer)( 'nav_menus_bulk_actions' );

		foreach ( $request['delete_menus'] as $menu_id_to_delete ) {
			if ( ! WP_Nav_Menu_Functions::is_nav_menu( $menu_id_to_delete ) ) {
				continue;
			}

			$deletion = WP_Nav_Menu_Functions::wp_delete_nav_menu( $menu_id_to_delete );

			if ( WP_Load_Functions::is_wp_error( $deletion ) ) {
				$messages[]     = WP_Functions_Functions::wp_get_admin_notice(
					$deletion->get_error_message(),
					array(
						'id'                 => 'message',
						'additional_classes' => array( 'error' ),
						'dismissible'        => true,
					)
				);
				$deletion_error = true;
			}
		}

		if ( empty( $deletion_error ) ) {
			$messages[] = WP_Functions_Functions::wp_get_admin_notice(
				__( 'Selected menus have been successfully deleted.' ),
				array(
					'id'                 => 'message',
					'additional_classes' => array( 'updated' ),
					'dismissible'        => true,
				)
			);
		}
	}

	public function update_locations( array &$post, &$menu_locations, array &$messages ): void {
		\add_filter( 'screen_options_show_screen', '__return_false' );

		if ( isset( $post['menu-locations'] ) ) {
			($this->check_referer)( 'save-menu-locations' );

			$new_menu_locations = array_map( 'absint', $post['menu-locations'] );
			$menu_locations     = array_merge( $menu_locations, $new_menu_locations );
			// Set menu locations.
			WP_Theme_Functions::set_theme_mod( 'nav_menu_locations', $menu_locations );

			$messages[] = WP_Functions_Functions::wp_get_admin_notice(
				__( 'Menu locations updated.' ),
				array(
					'id'                 => 'message',
					'additional_classes' => array( 'updated' ),
					'dismissible'        => true,
				)
			);
		}
	}
}
