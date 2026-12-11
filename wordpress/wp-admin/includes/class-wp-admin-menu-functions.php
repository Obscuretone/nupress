<?php
/**
 * Implements functions declared in menu.php.
 *
 * @package WordPress
 */

class WP_Admin_Menu_Functions {
	/** @see add_cssclass() */
	public static function add_cssclass( $class_to_add, $classes ) {
		if ( empty( $classes ) ) {
			return $class_to_add;
		}

		return $classes . ' ' . $class_to_add;
	}

	/** @see add_menu_classes() */
	public static function add_menu_classes( $menu ) {
		$first_item  = false;
		$last_order  = false;
		$items_count = count( $menu );

		$i = 0;

		foreach ( $menu as $order => $top ) {
			++$i;

			if ( 0 === $order ) { // Dashboard is always shown/single.
				$menu[0][4] = WP_Admin_Menu_Functions::add_cssclass( 'menu-top-first', $top[4] );
				$last_order = 0;
				continue;
			}

			if ( str_starts_with( $top[2], 'separator' ) && false !== $last_order ) { // If separator.
				$first_item = true;
				$classes    = $menu[ $last_order ][4];

				$menu[ $last_order ][4] = WP_Admin_Menu_Functions::add_cssclass( 'menu-top-last', $classes );
				continue;
			}

			if ( $first_item ) {
				$first_item = false;
				$classes    = $menu[ $order ][4];

				$menu[ $order ][4] = WP_Admin_Menu_Functions::add_cssclass( 'menu-top-first', $classes );
			}

			if ( $i === $items_count ) { // Last item.
				$classes = $menu[ $order ][4];

				$menu[ $order ][4] = WP_Admin_Menu_Functions::add_cssclass( 'menu-top-last', $classes );
			}

			$last_order = $order;
		}

		/**
		 * Filters administration menu array with classes added for top-level items.
		 *
		 * @since 2.7.0
		 *
		 * @param array $menu Associative array of administration menu items.
		 */
		return apply_filters( 'add_menu_classes', $menu );
	}

	/** @see sort_menu() */
	public static function sort_menu( $a, $b ) {
		global $menu_order, $default_menu_order;

		$a = $a[2];
		$b = $b[2];

		if ( isset( $menu_order[ $a ] ) && ! isset( $menu_order[ $b ] ) ) {
			return -1;
		} elseif ( ! isset( $menu_order[ $a ] ) && isset( $menu_order[ $b ] ) ) {
			return 1;
		} elseif ( isset( $menu_order[ $a ] ) && isset( $menu_order[ $b ] ) ) {
			return $menu_order[ $a ] <=> $menu_order[ $b ];
		} else {
			return $default_menu_order[ $a ] <=> $default_menu_order[ $b ];
		}
	}
}
