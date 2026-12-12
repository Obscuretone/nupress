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

	public function save_menu(
		array &$request,
		array &$post,
		&$nav_menu_selected_id,
		&$nav_menu_selected_title,
		&$locations,
		&$menu_locations,
		array &$messages
	): ?string {
		($this->check_referer)( 'update-nav_menu', 'update-nav-menu-nonce' );

		// Merge new and existing menu locations if any new ones are set.
		$new_menu_locations = array();
		if ( isset( $post['menu-locations'] ) ) {
			$new_menu_locations = array_map( 'absint', $post['menu-locations'] );
			$menu_locations     = array_merge( $menu_locations, $new_menu_locations );
		}

		// Add Menu.
		if ( 0 === $nav_menu_selected_id ) {
			$new_menu_title = trim( WP_Formatting_Functions::esc_html( $post['menu-name'] ) );

			if ( $new_menu_title ) {
				$_nav_menu_selected_id = WP_Nav_Menu_Functions::wp_update_nav_menu_object( 0, array( 'menu-name' => $new_menu_title ) );

				if ( WP_Load_Functions::is_wp_error( $_nav_menu_selected_id ) ) {
					$messages[] = WP_Functions_Functions::wp_get_admin_notice(
						$_nav_menu_selected_id->get_error_message(),
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'error' ),
							'dismissible'        => true,
						)
					);
				} else {
					$_menu_object            = WP_Nav_Menu_Functions::wp_get_nav_menu_object( $_nav_menu_selected_id );
					$nav_menu_selected_id    = $_nav_menu_selected_id;
					$nav_menu_selected_title = $_menu_object->name;

					if ( isset( $request['menu-item'] ) ) {
						WP_Admin_Nav_Menu_Functions::wp_save_nav_menu_items( $nav_menu_selected_id, WP_Load_Functions::absint( $request['menu-item'] ) );
					}

					if ( isset( $request['zero-menu-state'] ) || ! empty( $post['auto-add-pages'] ) ) {
						// If there are menu items, add them.
						\wp_nav_menu_update_menu_items( $nav_menu_selected_id, $nav_menu_selected_title );
					}

					if ( isset( $request['zero-menu-state'] ) ) {
						// Auto-save nav_menu_locations.
						$locations = WP_Nav_Menu_Functions::get_nav_menu_locations();

						foreach ( $locations as $location => $menu_id ) {
								$locations[ $location ] = $nav_menu_selected_id;
								break; // There should only be 1.
						}

						WP_Theme_Functions::set_theme_mod( 'nav_menu_locations', $locations );
					} elseif ( count( $new_menu_locations ) > 0 ) {
						// If locations have been selected for the new menu, save those.
						$locations = WP_Nav_Menu_Functions::get_nav_menu_locations();

						foreach ( array_keys( $new_menu_locations ) as $location ) {
							$locations[ $location ] = $nav_menu_selected_id;
						}

						WP_Theme_Functions::set_theme_mod( 'nav_menu_locations', $locations );
					}

					if ( isset( $request['use-location'] ) ) {
						$locations      = \get_registered_nav_menus();
						$menu_locations = WP_Nav_Menu_Functions::get_nav_menu_locations();

						if ( isset( $locations[ $request['use-location'] ] ) ) {
							$menu_locations[ $request['use-location'] ] = $nav_menu_selected_id;
						}

						WP_Theme_Functions::set_theme_mod( 'nav_menu_locations', $menu_locations );
					}

					return WP_Link_Template_Functions::admin_url( 'nav-menus.php?menu=' . $_nav_menu_selected_id );
				}
			} else {
				$messages[] = WP_Functions_Functions::wp_get_admin_notice(
					__( 'Please enter a valid menu name.' ),
					array(
						'id'                 => 'message',
						'additional_classes' => array( 'error' ),
						'dismissible'        => true,
					)
				);
			}

			// Update existing menu.
		} else {
			// Remove menu locations that have been unchecked.
			foreach ( $locations as $location => $description ) {
				if ( ( empty( $post['menu-locations'] ) || empty( $post['menu-locations'][ $location ] ) )
					&& isset( $menu_locations[ $location ] ) && $menu_locations[ $location ] === $nav_menu_selected_id
				) {
					unset( $menu_locations[ $location ] );
				}
			}

			// Set menu locations.
			WP_Theme_Functions::set_theme_mod( 'nav_menu_locations', $menu_locations );

			$_menu_object = WP_Nav_Menu_Functions::wp_get_nav_menu_object( $nav_menu_selected_id );

			$menu_title = trim( WP_Formatting_Functions::esc_html( $post['menu-name'] ) );

			if ( ! $menu_title ) {
				$messages[] = WP_Functions_Functions::wp_get_admin_notice(
					__( 'Please enter a valid menu name.' ),
					array(
						'id'                 => 'message',
						'additional_classes' => array( 'error' ),
						'dismissible'        => true,
					)
				);
				$menu_title = $_menu_object->name;
			}

			if ( ! WP_Load_Functions::is_wp_error( $_menu_object ) ) {
				$_nav_menu_selected_id = WP_Nav_Menu_Functions::wp_update_nav_menu_object( $nav_menu_selected_id, array( 'menu-name' => $menu_title ) );

				if ( WP_Load_Functions::is_wp_error( $_nav_menu_selected_id ) ) {
					$_menu_object = $_nav_menu_selected_id;
					$messages[]   = WP_Functions_Functions::wp_get_admin_notice(
						$_nav_menu_selected_id->get_error_message(),
						array(
							'id'                 => 'message',
							'additional_classes' => array( 'error' ),
							'dismissible'        => true,
						)
					);
				} else {
					$_menu_object            = WP_Nav_Menu_Functions::wp_get_nav_menu_object( $_nav_menu_selected_id );
					$nav_menu_selected_title = $_menu_object->name;
				}
			}

			// Update menu items.
			if ( ! WP_Load_Functions::is_wp_error( $_menu_object ) ) {
				$messages = array_merge( $messages, \wp_nav_menu_update_menu_items( $_nav_menu_selected_id, $nav_menu_selected_title ) );

				// If the menu ID changed, redirect to the new URL.
				if ( $nav_menu_selected_id !== $_nav_menu_selected_id ) {
					return WP_Link_Template_Functions::admin_url( 'nav-menus.php?menu=' . (int) $_nav_menu_selected_id );
				}
			}
		}

		return null;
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
