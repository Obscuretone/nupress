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

	public function move_item_down( array &$request ): void {
		// Moving down a menu item is the same as moving up the next in order.
		($this->check_referer)( 'move-menu_item' );

		$menu_item_id = isset( $request['menu-item'] ) ? (int) $request['menu-item'] : 0;

		if ( WP_Nav_Menu_Functions::is_nav_menu_item( $menu_item_id ) ) {
			$menus = isset( $request['menu'] ) ? array( (int) $request['menu'] ) : WP_Taxonomy_Functions::wp_get_object_terms( $menu_item_id, 'nav_menu', array( 'fields' => 'ids' ) );

			if ( ! WP_Load_Functions::is_wp_error( $menus ) && ! empty( $menus[0] ) ) {
				$menu_id            = (int) $menus[0];
				$ordered_menu_items = WP_Nav_Menu_Functions::wp_get_nav_menu_items( $menu_id );
				$menu_item_data     = (array) WP_Nav_Menu_Functions::wp_setup_nav_menu_item( \get_post( $menu_item_id ) );

				// Set up the data we need in one pass through the array of menu items.
				$dbids_to_orders = array();
				$orders_to_dbids = array();

				foreach ( (array) $ordered_menu_items as $ordered_menu_item_object ) {
					if ( isset( $ordered_menu_item_object->ID ) ) {
						if ( isset( $ordered_menu_item_object->menu_order ) ) {
							$dbids_to_orders[ $ordered_menu_item_object->ID ]         = $ordered_menu_item_object->menu_order;
							$orders_to_dbids[ $ordered_menu_item_object->menu_order ] = $ordered_menu_item_object->ID;
						}
					}
				}

				// Get next in order.
				if ( isset( $orders_to_dbids[ $dbids_to_orders[ $menu_item_id ] + 1 ] ) ) {
					$next_item_id   = $orders_to_dbids[ $dbids_to_orders[ $menu_item_id ] + 1 ];
					$next_item_data = (array) WP_Nav_Menu_Functions::wp_setup_nav_menu_item( \get_post( $next_item_id ) );

					// If not siblings of same parent, bubble menu item up but keep order.
					if ( ! empty( $menu_item_data['menu_item_parent'] )
						&& ( empty( $next_item_data['menu_item_parent'] )
							|| (int) $next_item_data['menu_item_parent'] !== (int) $menu_item_data['menu_item_parent'] )
					) {
						if ( in_array( (int) $menu_item_data['menu_item_parent'], $orders_to_dbids, true ) ) {
							$parent_db_id = (int) $menu_item_data['menu_item_parent'];
						} else {
							$parent_db_id = 0;
						}

						$parent_object = WP_Nav_Menu_Functions::wp_setup_nav_menu_item( \get_post( $parent_db_id ) );

						if ( ! WP_Load_Functions::is_wp_error( $parent_object ) ) {
							$parent_data                        = (array) $parent_object;
							$menu_item_data['menu_item_parent'] = $parent_data['menu_item_parent'];

							// Reset invalid `menu_item_parent`.
							$menu_item_data = WP_Nav_Menu_Functions::_wp_reset_invalid_menu_item_parent( $menu_item_data );

							WP_Post_Functions::update_post_meta( $menu_item_data['ID'], '_menu_item_menu_item_parent', (int) $menu_item_data['menu_item_parent'] );
						}

						// Make menu item a child of its next sibling.
					} else {
						$next_item_data['menu_order'] = $next_item_data['menu_order'] - 1;
						$menu_item_data['menu_order'] = $menu_item_data['menu_order'] + 1;

						$menu_item_data['menu_item_parent'] = $next_item_data['ID'];

						// Reset invalid `menu_item_parent`.
						$menu_item_data = WP_Nav_Menu_Functions::_wp_reset_invalid_menu_item_parent( $menu_item_data );

						WP_Post_Functions::update_post_meta( $menu_item_data['ID'], '_menu_item_menu_item_parent', (int) $menu_item_data['menu_item_parent'] );

						WP_Post_Functions::wp_update_post( $menu_item_data );
						WP_Post_Functions::wp_update_post( $next_item_data );
					}

					// The item is last but still has a parent, so bubble up.
				} elseif ( ! empty( $menu_item_data['menu_item_parent'] )
					&& in_array( (int) $menu_item_data['menu_item_parent'], $orders_to_dbids, true )
				) {
					$menu_item_data['menu_item_parent'] = (int) WP_Post_Functions::get_post_meta( $menu_item_data['menu_item_parent'], '_menu_item_menu_item_parent', true );

					// Reset invalid `menu_item_parent`.
					$menu_item_data = WP_Nav_Menu_Functions::_wp_reset_invalid_menu_item_parent( $menu_item_data );

					WP_Post_Functions::update_post_meta( $menu_item_data['ID'], '_menu_item_menu_item_parent', (int) $menu_item_data['menu_item_parent'] );
				}
			}
		}
	}

	public function move_item_up( array &$request ): void {
		($this->check_referer)( 'move-menu_item' );

		$menu_item_id = isset( $request['menu-item'] ) ? (int) $request['menu-item'] : 0;

		if ( WP_Nav_Menu_Functions::is_nav_menu_item( $menu_item_id ) ) {
			if ( isset( $request['menu'] ) ) {
				$menus = array( (int) $request['menu'] );
			} else {
				$menus = WP_Taxonomy_Functions::wp_get_object_terms( $menu_item_id, 'nav_menu', array( 'fields' => 'ids' ) );
			}

			if ( ! WP_Load_Functions::is_wp_error( $menus ) && ! empty( $menus[0] ) ) {
				$menu_id            = (int) $menus[0];
				$ordered_menu_items = WP_Nav_Menu_Functions::wp_get_nav_menu_items( $menu_id );
				$menu_item_data     = (array) WP_Nav_Menu_Functions::wp_setup_nav_menu_item( \get_post( $menu_item_id ) );

				// Set up the data we need in one pass through the array of menu items.
				$dbids_to_orders = array();
				$orders_to_dbids = array();

				foreach ( (array) $ordered_menu_items as $ordered_menu_item_object ) {
					if ( isset( $ordered_menu_item_object->ID ) ) {
						if ( isset( $ordered_menu_item_object->menu_order ) ) {
							$dbids_to_orders[ $ordered_menu_item_object->ID ]         = $ordered_menu_item_object->menu_order;
							$orders_to_dbids[ $ordered_menu_item_object->menu_order ] = $ordered_menu_item_object->ID;
						}
					}
				}

				// If this menu item is not first.
				if ( ! empty( $dbids_to_orders[ $menu_item_id ] )
					&& ! empty( $orders_to_dbids[ $dbids_to_orders[ $menu_item_id ] - 1 ] )
				) {

					// If this menu item is a child of the previous.
					if ( ! empty( $menu_item_data['menu_item_parent'] )
						&& isset( $dbids_to_orders[ (int) $menu_item_data['menu_item_parent'] ] )
						&& ( (int) $menu_item_data['menu_item_parent'] === $orders_to_dbids[ $dbids_to_orders[ $menu_item_id ] - 1 ] )
					) {
						if ( in_array( (int) $menu_item_data['menu_item_parent'], $orders_to_dbids, true ) ) {
							$parent_db_id = (int) $menu_item_data['menu_item_parent'];
						} else {
							$parent_db_id = 0;
						}

						$parent_object = WP_Nav_Menu_Functions::wp_setup_nav_menu_item( \get_post( $parent_db_id ) );

						if ( ! WP_Load_Functions::is_wp_error( $parent_object ) ) {
							$parent_data = (array) $parent_object;

							/*
							 * If there is something before the parent and parent a child of it,
							 * make menu item a child also of it.
							 */
							if ( ! empty( $dbids_to_orders[ $parent_db_id ] )
								&& ! empty( $orders_to_dbids[ $dbids_to_orders[ $parent_db_id ] - 1 ] )
								&& ! empty( $parent_data['menu_item_parent'] )
							) {
								$menu_item_data['menu_item_parent'] = $parent_data['menu_item_parent'];

								/*
								* Else if there is something before parent and parent not a child of it,
								* make menu item a child of that something's parent
								*/
							} elseif ( ! empty( $dbids_to_orders[ $parent_db_id ] )
								&& ! empty( $orders_to_dbids[ $dbids_to_orders[ $parent_db_id ] - 1 ] )
							) {
								$_possible_parent_id = (int) WP_Post_Functions::get_post_meta( $orders_to_dbids[ $dbids_to_orders[ $parent_db_id ] - 1 ], '_menu_item_menu_item_parent', true );

								if ( isset( $dbids_to_orders[ $_possible_parent_id ] ) ) {
									$menu_item_data['menu_item_parent'] = $_possible_parent_id;
								} else {
									$menu_item_data['menu_item_parent'] = 0;
								}

								// Else there isn't something before the parent.
							} else {
								$menu_item_data['menu_item_parent'] = 0;
							}

							// Set former parent's [menu_order] to that of menu-item's.
							$parent_data['menu_order'] = $parent_data['menu_order'] + 1;

							// Set menu-item's [menu_order] to that of former parent.
							$menu_item_data['menu_order'] = $menu_item_data['menu_order'] - 1;

							// Save changes.
							WP_Post_Functions::update_post_meta( $menu_item_data['ID'], '_menu_item_menu_item_parent', (int) $menu_item_data['menu_item_parent'] );
							WP_Post_Functions::wp_update_post( $menu_item_data );
							WP_Post_Functions::wp_update_post( $parent_data );
						}

						// Else this menu item is not a child of the previous.
					} elseif ( empty( $menu_item_data['menu_order'] )
						|| empty( $menu_item_data['menu_item_parent'] )
						|| ! isset( $dbids_to_orders[ (int) $menu_item_data['menu_item_parent'] ] )
						|| empty( $orders_to_dbids[ $dbids_to_orders[ $menu_item_id ] - 1 ] )
						|| $orders_to_dbids[ $dbids_to_orders[ $menu_item_id ] - 1 ] !== (int) $menu_item_data['menu_item_parent']
					) {
						// Just make it a child of the previous; keep the order.
						$menu_item_data['menu_item_parent'] = (int) $orders_to_dbids[ $dbids_to_orders[ $menu_item_id ] - 1 ];

						// Reset invalid `menu_item_parent`.
						$menu_item_data = WP_Nav_Menu_Functions::_wp_reset_invalid_menu_item_parent( $menu_item_data );

						WP_Post_Functions::update_post_meta( $menu_item_data['ID'], '_menu_item_menu_item_parent', (int) $menu_item_data['menu_item_parent'] );
						WP_Post_Functions::wp_update_post( $menu_item_data );
					}
				}
			}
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
