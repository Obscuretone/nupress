<?php
/**
 * Implements functions declared in widgets.php.
 *
 * @package WordPress
 */

class WP_Widgets_Functions {
	/** @see register_widget() */
	public static function register_widget( &$wp_widget_factory, $widget ) {
		$wp_widget_factory->register( $widget );
	}

	/** @see unregister_widget() */
	public static function unregister_widget( &$wp_widget_factory, $widget ) {
		$wp_widget_factory->unregister( $widget );
	}

	/** @see register_sidebars() */
	public static function register_sidebars( &$wp_registered_sidebars, $number = 1, $args = array() ) {
		$number = (int) $number;

		if ( is_string( $args ) ) {
			parse_str( $args, $args );
		}

		for ( $i = 1; $i <= $number; $i++ ) {
			$_args = $args;

			if ( $number > 1 ) {
				if ( isset( $args['name'] ) ) {
					$_args['name'] = sprintf( $args['name'], $i );
				} else {
					/* translators: %d: Sidebar number. */
					$_args['name'] = sprintf( __( 'Sidebar %d' ), $i );
				}
			} else {
				$_args['name'] = $args['name'] ?? __( 'Sidebar' );
			}

			/*
			 * Custom specified ID's are suffixed if they exist already.
			 * Automatically generated sidebar names need to be suffixed regardless starting at -0.
			 */
			if ( isset( $args['id'] ) ) {
				$_args['id'] = $args['id'];
				$n           = 2; // Start at -2 for conflicting custom IDs.
				while ( WP_Widgets_Functions::is_registered_sidebar( $wp_registered_sidebars, $_args['id'] ) ) {
					$_args['id'] = $args['id'] . '-' . $n++;
				}
			} else {
				$n = count( $wp_registered_sidebars );
				do {
					$_args['id'] = 'sidebar-' . ++$n;
				} while ( WP_Widgets_Functions::is_registered_sidebar( $wp_registered_sidebars, $_args['id'] ) );
			}
			WP_Widgets_Functions::register_sidebar( $wp_registered_sidebars, $_args );
		}
	}

	/** @see unregister_sidebar() */
	public static function unregister_sidebar( &$wp_registered_sidebars, $sidebar_id ) {
		unset( $wp_registered_sidebars[ $sidebar_id ] );
	}

	/** @see is_registered_sidebar() */
	public static function is_registered_sidebar( &$wp_registered_sidebars, $sidebar_id ) {
		return isset( $wp_registered_sidebars[ $sidebar_id ] );
	}

	/** @see wp_widget_description() */
	public static function wp_widget_description( &$wp_registered_widgets, $id ) {
		if ( ! is_scalar( $id ) ) {
			return null;
		}

		if ( isset( $wp_registered_widgets[ $id ]['description'] ) ) {
			return WP_Formatting_Functions::esc_html( $wp_registered_widgets[ $id ]['description'] );
		}
		return null;
	}

	/** @see wp_sidebar_description() */
	public static function wp_sidebar_description( &$wp_registered_sidebars, $id ) {
		if ( ! is_scalar( $id ) ) {
			return null;
		}

		if ( isset( $wp_registered_sidebars[ $id ]['description'] ) ) {
			return \wp_kses( $wp_registered_sidebars[ $id ]['description'], 'sidebar_description' );
		}
		return null;
	}

	/** @see wp_unregister_sidebar_widget() */
	public static function wp_unregister_sidebar_widget( $id ) {

		/**
		 * Fires just before a widget is removed from a sidebar.
		 *
		 * @since 3.0.0
		 *
		 * @param int|string $id The widget ID.
		 */
		do_action( 'wp_unregister_sidebar_widget', $id );

		\wp_register_sidebar_widget( $id, '', '' );
		WP_Widgets_Functions::wp_unregister_widget_control( $id );
	}

	/** @see wp_unregister_widget_control() */
	public static function wp_unregister_widget_control( $id ) {
		\wp_register_widget_control( $id, '', '' );
	}

	/** @see dynamic_sidebar() */
	public static function dynamic_sidebar( &$wp_registered_sidebars, &$wp_registered_widgets, &$_wp_sidebars_widgets, $index = 1 ) {
		if ( is_int( $index ) ) {
			$index = "sidebar-$index";
		} else {
			$index = WP_Formatting_Functions::sanitize_title( $index );

			if ( empty( $wp_registered_sidebars[ $index ] ) ) {
				foreach ( (array) $wp_registered_sidebars as $key => $value ) {
					if ( WP_Formatting_Functions::sanitize_title( $value['name'] ) === $index ) {
						$index = $key;
						break;
					}
				}
			}
		}

		$sidebars_widgets = \wp_get_sidebars_widgets();
		if ( empty( $wp_registered_sidebars[ $index ] ) || empty( $sidebars_widgets[ $index ] ) || ! is_array( $sidebars_widgets[ $index ] ) ) {
			/** This action is documented in wp-includes/widgets.php */
			do_action( 'dynamic_sidebar_before', $index, false );
			/** This action is documented in wp-includes/widgets.php */
			do_action( 'dynamic_sidebar_after', $index, false );
			/** This filter is documented in wp-includes/widgets.php */
			return apply_filters( 'dynamic_sidebar_has_widgets', false, $index );
		}

		$sidebar = $wp_registered_sidebars[ $index ];

		$sidebar['before_sidebar'] = sprintf( $sidebar['before_sidebar'], $sidebar['id'], $sidebar['class'] );

		/**
		 * Fires before widgets are rendered in a dynamic sidebar.
		 *
		 * Note: The action also fires for empty sidebars, and on both the front end
		 * and back end, including the Inactive Widgets sidebar on the Widgets screen.
		 *
		 * @since 3.9.0
		 *
		 * @param int|string $index       Index, name, or ID of the dynamic sidebar.
		 * @param bool       $has_widgets Whether the sidebar is populated with widgets.
		 *                                Default true.
		 */
		do_action( 'dynamic_sidebar_before', $index, true );

		if ( ! \is_admin() && ! empty( $sidebar['before_sidebar'] ) ) {
			echo $sidebar['before_sidebar'];
		}

		$did_one = false;
		foreach ( (array) $sidebars_widgets[ $index ] as $id ) {

			if ( ! isset( $wp_registered_widgets[ $id ] ) ) {
				continue;
			}

			$params = array_merge(
				array(
					array_merge(
						$sidebar,
						array(
							'widget_id'   => $id,
							'widget_name' => $wp_registered_widgets[ $id ]['name'],
						)
					),
				),
				(array) $wp_registered_widgets[ $id ]['params']
			);

			// Substitute HTML `id` and `class` attributes into `before_widget`.
			$classname_ = '';
			foreach ( (array) $wp_registered_widgets[ $id ]['classname'] as $cn ) {
				if ( is_string( $cn ) ) {
					$classname_ .= '_' . $cn;
				} elseif ( is_object( $cn ) ) {
					$classname_ .= '_' . get_class( $cn );
				}
			}
			$classname_ = ltrim( $classname_, '_' );

			$params[0]['before_widget'] = sprintf(
				$params[0]['before_widget'],
				str_replace( '\\', '_', $id ),
				$classname_
			);

			/**
			 * Filters the parameters passed to a widget's display callback.
			 *
			 * Note: The filter is evaluated on both the front end and back end,
			 * including for the Inactive Widgets sidebar on the Widgets screen.
			 *
			 * @since 2.5.0
			 *
			 * @see register_sidebar()
			 *
			 * @param array $params {
			 *     The arguments the display callback is called with, in order.
			 *
			 *     @type array $0 {
			 *         An array of widget display arguments.
			 *
			 *         @type string $name          Name of the sidebar the widget is assigned to.
			 *         @type string $id            ID of the sidebar the widget is assigned to.
			 *         @type string $description   The sidebar description.
			 *         @type string $class         CSS class applied to the sidebar container.
			 *         @type string $before_widget HTML markup to prepend to each widget in the sidebar.
			 *         @type string $after_widget  HTML markup to append to each widget in the sidebar.
			 *         @type string $before_title  HTML markup to prepend to the widget title when displayed.
			 *         @type string $after_title   HTML markup to append to the widget title when displayed.
			 *         @type string $widget_id     ID of the widget.
			 *         @type string $widget_name   Name of the widget.
			 *     }
			 *     @type array ...$1 {
			 *         The parameters the widget was registered with, such as the multi-widget arguments.
			 *
			 *         @type int $number Number increment used for multiples of the same widget.
			 *     }
			 * }
			 */
			$params = apply_filters( 'dynamic_sidebar_params', $params );

			$callback = $wp_registered_widgets[ $id ]['callback'];

			/**
			 * Fires before a widget's display callback is called.
			 *
			 * Note: The action fires on both the front end and back end, including
			 * for widgets in the Inactive Widgets sidebar on the Widgets screen.
			 *
			 * The action is not fired for empty sidebars.
			 *
			 * @since 3.0.0
			 *
			 * @param array $widget {
			 *     An associative array of widget arguments.
			 *
			 *     @type string   $name        Name of the widget.
			 *     @type string   $id          Widget ID.
			 *     @type callable $callback    When the hook is fired on the front end, `$callback` is an array
			 *                                 containing the widget object. Fired on the back end, `$callback`
			 *                                 is 'wp_widget_control', see `$_callback`.
			 *     @type array    $params      An associative array of multi-widget arguments.
			 *     @type string   $classname   CSS class applied to the widget container.
			 *     @type string   $description The widget description.
			 *     @type array    $_callback   When the hook is fired on the back end, `$_callback` is populated
			 *                                 with an array containing the widget object, see `$callback`.
			 * }
			 */
			do_action( 'dynamic_sidebar', $wp_registered_widgets[ $id ] );

			if ( is_callable( $callback ) ) {
				call_user_func_array( $callback, $params );
				$did_one = true;
			}
		}

		if ( ! \is_admin() && ! empty( $sidebar['after_sidebar'] ) ) {
			echo $sidebar['after_sidebar'];
		}

		/**
		 * Fires after widgets are rendered in a dynamic sidebar.
		 *
		 * Note: The action also fires for empty sidebars, and on both the front end
		 * and back end, including the Inactive Widgets sidebar on the Widgets screen.
		 *
		 * @since 3.9.0
		 *
		 * @param int|string $index       Index, name, or ID of the dynamic sidebar.
		 * @param bool       $has_widgets Whether the sidebar is populated with widgets.
		 *                                Default true.
		 */
		do_action( 'dynamic_sidebar_after', $index, true );

		/**
		 * Filters whether a sidebar has widgets.
		 *
		 * Note: The filter is also evaluated for empty sidebars, and on both the front end
		 * and back end, including the Inactive Widgets sidebar on the Widgets screen.
		 *
		 * @since 3.9.0
		 *
		 * @param bool       $did_one Whether at least one widget was rendered in the sidebar.
		 *                            Default false.
		 * @param int|string $index   Index, name, or ID of the dynamic sidebar.
		 */
		return apply_filters( 'dynamic_sidebar_has_widgets', $did_one, $index );
	}

	/** @see is_active_widget() */
	public static function is_active_widget( &$wp_registered_widgets, &$_wp_sidebars_widgets, $callback = false, $widget_id = false, $id_base = false, $skip_inactive = true ) {
		$sidebars_widgets = \wp_get_sidebars_widgets();

		if ( is_array( $sidebars_widgets ) ) {
			foreach ( $sidebars_widgets as $sidebar => $widgets ) {
				if ( $skip_inactive && ( 'wp_inactive_widgets' === $sidebar || str_starts_with( $sidebar, 'orphaned_widgets' ) ) ) {
					continue;
				}

				if ( is_array( $widgets ) ) {
					foreach ( $widgets as $widget ) {
						if ( ( $callback && isset( $wp_registered_widgets[ $widget ]['callback'] ) && $wp_registered_widgets[ $widget ]['callback'] === $callback ) || ( $id_base && WP_Widgets_Functions::_get_widget_id_base( $widget ) === $id_base ) ) {
							if ( ! $widget_id || ( isset( $wp_registered_widgets[ $widget ]['id'] ) && $widget_id === $wp_registered_widgets[ $widget ]['id'] ) ) {
								return $sidebar;
							}
						}
					}
				}
			}
		}
		return false;
	}

	/** @see is_dynamic_sidebar() */
	public static function is_dynamic_sidebar( &$wp_registered_widgets, &$wp_registered_sidebars ) {
		$sidebars_widgets = \get_option( 'sidebars_widgets' );

		foreach ( (array) $wp_registered_sidebars as $index => $sidebar ) {
			if ( ! empty( $sidebars_widgets[ $index ] ) ) {
				foreach ( (array) $sidebars_widgets[ $index ] as $widget ) {
					if ( array_key_exists( $widget, $wp_registered_widgets ) ) {
						return true;
					}
				}
			}
		}

		return false;
	}

	/** @see is_active_sidebar() */
	public static function is_active_sidebar( $index ) {
		$index             = ( is_int( $index ) ) ? "sidebar-$index" : WP_Formatting_Functions::sanitize_title( $index );
		$sidebars_widgets  = \wp_get_sidebars_widgets();
		$is_active_sidebar = ! empty( $sidebars_widgets[ $index ] );

		/**
		 * Filters whether a dynamic sidebar is considered "active".
		 *
		 * @since 3.9.0
		 *
		 * @param bool       $is_active_sidebar Whether or not the sidebar should be considered "active".
		 *                                      In other words, whether the sidebar contains any widgets.
		 * @param int|string $index             Index, name, or ID of the dynamic sidebar.
		 */
		return apply_filters( 'is_active_sidebar', $is_active_sidebar, $index );
	}

	/** @see wp_get_sidebar() */
	public static function wp_get_sidebar( &$wp_registered_sidebars, $id ) {
		foreach ( (array) $wp_registered_sidebars as $sidebar ) {
			if ( $sidebar['id'] === $id ) {
				return $sidebar;
			}
		}

		if ( 'wp_inactive_widgets' === $id ) {
			return array(
				'id'   => 'wp_inactive_widgets',
				'name' => __( 'Inactive widgets' ),
			);
		}

		return null;
	}

	/** @see wp_set_sidebars_widgets() */
	public static function wp_set_sidebars_widgets( &$_wp_sidebars_widgets, $sidebars_widgets ) {
		// Clear cached value used in wp_get_sidebars_widgets().
		$_wp_sidebars_widgets = null;

		if ( ! isset( $sidebars_widgets['array_version'] ) ) {
			$sidebars_widgets['array_version'] = 3;
		}

		\update_option( 'sidebars_widgets', $sidebars_widgets );
	}

	/** @see wp_get_widget_defaults() */
	public static function wp_get_widget_defaults( &$wp_registered_sidebars ) {
		$defaults = array();

		foreach ( (array) $wp_registered_sidebars as $index => $sidebar ) {
			$defaults[ $index ] = array();
		}

		return $defaults;
	}

	/** @see wp_convert_widget_settings() */
	public static function wp_convert_widget_settings( callable $get_sidebars_widgets, $base_name, $option_name, $settings ) {
		// This test may need expanding.
		$single  = false;
		$changed = false;

		if ( empty( $settings ) ) {
			$single = true;
		} else {
			foreach ( array_keys( $settings ) as $number ) {
				if ( 'number' === $number ) {
					continue;
				}
				if ( ! is_numeric( $number ) ) {
					$single = true;
					break;
				}
			}
		}

		if ( $single ) {
			$settings = array( 2 => $settings );

			// If loading from the front page, update sidebar in memory but don't save to options.
			if ( \is_admin() ) {
				$sidebars_widgets = \get_option( 'sidebars_widgets' );
			} else {
				$sidebars_widgets =& $get_sidebars_widgets();
			}

			foreach ( (array) $sidebars_widgets as $index => $sidebar ) {
				if ( is_array( $sidebar ) ) {
					foreach ( $sidebar as $i => $name ) {
						if ( $base_name === $name ) {
							$sidebars_widgets[ $index ][ $i ] = "$name-2";
							$changed                          = true;
							break 2;
						}
					}
				}
			}

			if ( \is_admin() && $changed ) {
				\update_option( 'sidebars_widgets', $sidebars_widgets );
			}
		}

		$settings['_multiwidget'] = 1;
		if ( \is_admin() ) {
			\update_option( $option_name, $settings );
		}

		return $settings;
	}

	/** @see _get_widget_id_base() */
	public static function _get_widget_id_base( $id ) {
		return preg_replace( '/-[0-9]+$/', '', $id );
	}

	/** @see _wp_sidebars_changed() */
	public static function _wp_sidebars_changed( &$sidebars_widgets, &$_wp_sidebars_widgets, &$wp_registered_sidebars, &$wp_registered_widgets, &$wp_dependency_wp_registered_widgets ) {
		if ( ! is_array( $sidebars_widgets ) ) {
			$sidebars_widgets = WP_Widgets_Functions::wp_get_sidebars_widgets( $_wp_sidebars_widgets, $sidebars_widgets );
		}

		WP_Widgets_Functions::retrieve_widgets( $wp_registered_sidebars, $sidebars_widgets, $wp_registered_widgets, $wp_dependency_wp_registered_widgets, $_wp_sidebars_widgets, true );
	}

	/** @see retrieve_widgets() */
	public static function retrieve_widgets( &$wp_registered_sidebars, &$sidebars_widgets, &$wp_registered_widgets, &$wp_dependency_wp_registered_widgets, &$_wp_sidebars_widgets, $theme_changed = false ) {
		$registered_sidebars_keys = array_keys( $wp_registered_sidebars );
		$registered_widgets_ids   = array_keys( $wp_registered_widgets );

		if ( ! is_array( WP_Theme_Functions::get_theme_mod( 'sidebars_widgets' ) ) ) {
			if ( empty( $sidebars_widgets ) ) {
				return array();
			}

			unset( $sidebars_widgets['array_version'] );

			$sidebars_widgets_keys = array_keys( $sidebars_widgets );
			sort( $sidebars_widgets_keys );
			sort( $registered_sidebars_keys );

			if ( $sidebars_widgets_keys === $registered_sidebars_keys ) {
				$sidebars_widgets = WP_Widgets_Functions::_wp_remove_unregistered_widgets( $wp_dependency_wp_registered_widgets, $sidebars_widgets, $registered_widgets_ids );

				return $sidebars_widgets;
			}
		}

		// Discard invalid, theme-specific widgets from sidebars.
		$sidebars_widgets = WP_Widgets_Functions::_wp_remove_unregistered_widgets( $wp_dependency_wp_registered_widgets, $sidebars_widgets, $registered_widgets_ids );
		$sidebars_widgets = WP_Widgets_Functions::wp_map_sidebars_widgets( $wp_registered_sidebars, $wp_dependency_wp_registered_widgets, $sidebars_widgets );

		// Replace non-array values inside the array with an empty array.
		foreach ( $sidebars_widgets as $key => $value ) {
			if ( ! is_array( $value ) ) {
				$sidebars_widgets[ $key ] = array();
			}
		}

		// Find hidden/lost multi-widget instances.
		$shown_widgets = array_merge( ...array_values( $sidebars_widgets ) );
		$lost_widgets  = array_diff( $registered_widgets_ids, $shown_widgets );

		foreach ( $lost_widgets as $key => $widget_id ) {
			$number = preg_replace( '/.+?-([0-9]+)$/', '$1', $widget_id );

			// Only keep active and default widgets.
			if ( is_numeric( $number ) && (int) $number < 2 ) {
				unset( $lost_widgets[ $key ] );
			}
		}
		$sidebars_widgets['wp_inactive_widgets'] = array_merge( $lost_widgets, (array) $sidebars_widgets['wp_inactive_widgets'] );

		if ( 'customize' !== $theme_changed ) {
			// Update the widgets settings in the database.
			WP_Widgets_Functions::wp_set_sidebars_widgets( $_wp_sidebars_widgets, $sidebars_widgets );
		}

		return $sidebars_widgets;
	}

	/** @see wp_map_sidebars_widgets() */
	public static function wp_map_sidebars_widgets( &$wp_registered_sidebars, &$wp_dependency_wp_registered_widgets, $existing_sidebars_widgets ) {
		$new_sidebars_widgets = array(
			'wp_inactive_widgets' => array(),
		);

		// Short-circuit if there are no sidebars to map.
		if ( ! is_array( $existing_sidebars_widgets ) || empty( $existing_sidebars_widgets ) ) {
			return $new_sidebars_widgets;
		}

		foreach ( $existing_sidebars_widgets as $sidebar => $widgets ) {
			if ( 'wp_inactive_widgets' === $sidebar || str_starts_with( $sidebar, 'orphaned_widgets' ) ) {
				$new_sidebars_widgets['wp_inactive_widgets'] = array_merge( $new_sidebars_widgets['wp_inactive_widgets'], (array) $widgets );
				unset( $existing_sidebars_widgets[ $sidebar ] );
			}
		}

		// If old and new theme have just one sidebar, map it and we're done.
		if ( 1 === count( $existing_sidebars_widgets ) && 1 === count( $wp_registered_sidebars ) ) {
			$new_sidebars_widgets[ key( $wp_registered_sidebars ) ] = array_pop( $existing_sidebars_widgets );

			return $new_sidebars_widgets;
		}

		// Map locations with the same slug.
		$existing_sidebars = array_keys( $existing_sidebars_widgets );

		foreach ( $wp_registered_sidebars as $sidebar => $name ) {
			if ( in_array( $sidebar, $existing_sidebars, true ) ) {
				$new_sidebars_widgets[ $sidebar ] = $existing_sidebars_widgets[ $sidebar ];
				unset( $existing_sidebars_widgets[ $sidebar ] );
			} elseif ( ! array_key_exists( $sidebar, $new_sidebars_widgets ) ) {
				$new_sidebars_widgets[ $sidebar ] = array();
			}
		}

		// If there are more sidebars, try to map them.
		if ( ! empty( $existing_sidebars_widgets ) ) {

			/*
			 * If old and new theme both have sidebars that contain phrases
			 * from within the same group, make an educated guess and map it.
			 */
			$common_slug_groups = array(
				array( 'sidebar', 'primary', 'main', 'right' ),
				array( 'second', 'left' ),
				array( 'sidebar-2', 'footer', 'bottom' ),
				array( 'header', 'top' ),
			);

			// Go through each group...
			foreach ( $common_slug_groups as $slug_group ) {

				// ...and see if any of these slugs...
				foreach ( $slug_group as $slug ) {

					// ...and any of the new sidebars...
					foreach ( $wp_registered_sidebars as $new_sidebar => $args ) {

						// ...actually match!
						if ( false === stripos( $new_sidebar, $slug ) && false === stripos( $slug, $new_sidebar ) ) {
							continue;
						}

						// Then see if any of the existing sidebars...
						foreach ( $existing_sidebars_widgets as $sidebar => $widgets ) {

							// ...and any slug in the same group...
							foreach ( $slug_group as $slug ) {

								// ... have a match as well.
								if ( false === stripos( $sidebar, $slug ) && false === stripos( $slug, $sidebar ) ) {
									continue;
								}

								// Make sure this sidebar wasn't mapped and removed previously.
								if ( ! empty( $existing_sidebars_widgets[ $sidebar ] ) ) {

									// We have a match that can be mapped!
									$new_sidebars_widgets[ $new_sidebar ] = array_merge( $new_sidebars_widgets[ $new_sidebar ], $existing_sidebars_widgets[ $sidebar ] );

									// Remove the mapped sidebar so it can't be mapped again.
									unset( $existing_sidebars_widgets[ $sidebar ] );

									// Go back and check the next new sidebar.
									continue 3;
								}
							} // End foreach ( $slug_group as $slug ).
						} // End foreach ( $existing_sidebars_widgets as $sidebar => $widgets ).
					} // End foreach ( $wp_registered_sidebars as $new_sidebar => $args ).
				} // End foreach ( $slug_group as $slug ).
			} // End foreach ( $common_slug_groups as $slug_group ).
		}

		// Move any left over widgets to inactive sidebar.
		foreach ( $existing_sidebars_widgets as $widgets ) {
			if ( is_array( $widgets ) && ! empty( $widgets ) ) {
				$new_sidebars_widgets['wp_inactive_widgets'] = array_merge( $new_sidebars_widgets['wp_inactive_widgets'], $widgets );
			}
		}

		// Sidebars_widgets settings from when this theme was previously active.
		$old_sidebars_widgets = WP_Theme_Functions::get_theme_mod( 'sidebars_widgets' );
		$old_sidebars_widgets = $old_sidebars_widgets['data'] ?? false;

		if ( is_array( $old_sidebars_widgets ) ) {

			// Remove empty sidebars, no need to map those.
			$old_sidebars_widgets = array_filter( $old_sidebars_widgets );

			// Only check sidebars that are empty or have not been mapped to yet.
			foreach ( $new_sidebars_widgets as $new_sidebar => $new_widgets ) {
				if ( array_key_exists( $new_sidebar, $old_sidebars_widgets ) && ! empty( $new_widgets ) ) {
					unset( $old_sidebars_widgets[ $new_sidebar ] );
				}
			}

			// Remove orphaned widgets, we're only interested in previously active sidebars.
			foreach ( $old_sidebars_widgets as $sidebar => $widgets ) {
				if ( str_starts_with( $sidebar, 'orphaned_widgets' ) ) {
					unset( $old_sidebars_widgets[ $sidebar ] );
				}
			}

			$old_sidebars_widgets = WP_Widgets_Functions::_wp_remove_unregistered_widgets( $wp_dependency_wp_registered_widgets, $old_sidebars_widgets );

			// Replace non-array values inside the array with an empty array.
			foreach ( $new_sidebars_widgets as $key => $value ) {
				if ( ! is_array( $value ) ) {
					$new_sidebars_widgets[ $key ] = array();
				}
			}

			if ( ! empty( $old_sidebars_widgets ) ) {

				// Go through each remaining sidebar...
				foreach ( $old_sidebars_widgets as $old_sidebar => $old_widgets ) {

					// ...and check every new sidebar...
					foreach ( $new_sidebars_widgets as $new_sidebar => $new_widgets ) {

						// ...for every widget we're trying to revive.
						foreach ( $old_widgets as $key => $widget_id ) {
							$active_key = array_search( $widget_id, $new_widgets, true );

							// If the widget is used elsewhere...
							if ( false !== $active_key ) {

								// ...and that elsewhere is inactive widgets...
								if ( 'wp_inactive_widgets' === $new_sidebar ) {

									// ...remove it from there and keep the active version...
									unset( $new_sidebars_widgets['wp_inactive_widgets'][ $active_key ] );
								} else {

									// ...otherwise remove it from the old sidebar and keep it in the new one.
									unset( $old_sidebars_widgets[ $old_sidebar ][ $key ] );
								}
							} // End if ( $active_key ).
						} // End foreach ( $old_widgets as $key => $widget_id ).
					} // End foreach ( $new_sidebars_widgets as $new_sidebar => $new_widgets ).
				} // End foreach ( $old_sidebars_widgets as $old_sidebar => $old_widgets ).
			} // End if ( ! empty( $old_sidebars_widgets ) ).

			// Restore widget settings from when theme was previously active.
			$new_sidebars_widgets = array_merge( $new_sidebars_widgets, $old_sidebars_widgets );
		}

		return $new_sidebars_widgets;
	}

	/** @see _wp_remove_unregistered_widgets() */
	public static function _wp_remove_unregistered_widgets( &$wp_dependency_wp_registered_widgets, $sidebars_widgets, $allowed_widget_ids = array() ) {
		if ( empty( $allowed_widget_ids ) ) {
			$allowed_widget_ids = array_keys( $wp_dependency_wp_registered_widgets );
		}

		foreach ( $sidebars_widgets as $sidebar => $widgets ) {
			if ( is_array( $widgets ) ) {
				$sidebars_widgets[ $sidebar ] = array_intersect( $widgets, $allowed_widget_ids );
			}
		}

		return $sidebars_widgets;
	}

	/** @see wp_widget_rss_output() */
	public static function wp_widget_rss_output( $rss, $args = array() ) {
		if ( is_string( $rss ) ) {
			$rss = WP_Feed_Functions::fetch_feed( $rss );
		} elseif ( is_array( $rss ) && isset( $rss['url'] ) ) {
			$args = $rss;
			$rss  = WP_Feed_Functions::fetch_feed( $rss['url'] );
		} elseif ( ! is_object( $rss ) ) {
			return;
		}

		if ( WP_Load_Functions::is_wp_error( $rss ) ) {
			if ( \is_admin() || WP_Capabilities_Functions::current_user_can( 'manage_options' ) ) {
				echo '<p><strong>' . __( 'RSS Error:' ) . '</strong> ' . WP_Formatting_Functions::esc_html( $rss->get_error_message() ) . '</p>';
			}
			return;
		}

		$default_args = array(
			'show_author'  => 0,
			'show_date'    => 0,
			'show_summary' => 0,
			'items'        => 0,
		);
		$args         = WP_Functions_Functions::wp_parse_args( $args, $default_args );

		$items = (int) $args['items'];
		if ( $items < 1 || 20 < $items ) {
			$items = 10;
		}
		$show_summary = (int) $args['show_summary'];
		$show_author  = (int) $args['show_author'];
		$show_date    = (int) $args['show_date'];

		if ( ! $rss->get_item_quantity() ) {
			echo '<ul><li>' . __( 'An error has occurred, which probably means the feed is down. Try again later.' ) . '</li></ul>';
			$rss->__destruct();
			unset( $rss );
			return;
		}

		$blog_charset = \get_option( 'blog_charset' );
		$date_format  = $show_date ? \get_option( 'date_format' ) : '';

		echo '<ul>';
		foreach ( $rss->get_items( 0, $items ) as $item ) {
			$link = $item->get_link();
			while ( ! empty( $link ) && stristr( $link, 'http' ) !== $link ) {
				$link = substr( $link, 1 );
			}
			$link = WP_Formatting_Functions::esc_url( strip_tags( $link ) );

			$title = WP_Formatting_Functions::esc_html( trim( strip_tags( $item->get_title() ) ) );
			if ( empty( $title ) ) {
				$title = __( 'Untitled' );
			}

			$desc = html_entity_decode( $item->get_description(), ENT_QUOTES, $blog_charset );
			$desc = WP_Formatting_Functions::esc_attr( WP_Formatting_Functions::wp_trim_words( $desc, 55, ' [&hellip;]' ) );

			$summary = '';
			if ( $show_summary ) {
				$summary = $desc;

				// Change existing [...] to [&hellip;].
				if ( str_ends_with( $summary, '[...]' ) ) {
					$summary = substr( $summary, 0, -5 ) . '[&hellip;]';
				}

				$summary = '<div class="rssSummary">' . WP_Formatting_Functions::esc_html( $summary ) . '</div>';
			}

			$date = '';
			if ( $show_date ) {
				$date = $item->get_date( 'U' );

				if ( $date ) {
					$date = ' <span class="rss-date">' . WP_Functions_Functions::date_i18n( $date_format, $date ) . '</span>';
				}
			}

			$author = '';
			if ( $show_author ) {
				$author = $item->get_author();
				if ( is_object( $author ) ) {
					$author = $author->get_name();
					$author = ' <cite>' . WP_Formatting_Functions::esc_html( strip_tags( $author ) ) . '</cite>';
				}
			}

			if ( '' === $link ) {
				echo "<li>$title{$date}{$summary}{$author}</li>";
			} elseif ( $show_summary ) {
				echo "<li><a class='rsswidget' href='$link'>$title</a>{$date}{$summary}{$author}</li>";
			} else {
				echo "<li><a class='rsswidget' href='$link'>$title</a>{$date}{$author}</li>";
			}
		}
		echo '</ul>';
		$rss->__destruct();
		unset( $rss );
	}

	/** @see wp_widget_rss_process() */
	public static function wp_widget_rss_process( $widget_rss, $check_feed = true ) {
		$items = (int) $widget_rss['items'];
		if ( $items < 1 || 20 < $items ) {
			$items = 10;
		}
		$url          = WP_Formatting_Functions::sanitize_url( strip_tags( $widget_rss['url'] ) );
		$title        = trim( strip_tags( $widget_rss['title'] ?? '' ) );
		$show_summary = (int) ( $widget_rss['show_summary'] ?? 0 );
		$show_author  = (int) ( $widget_rss['show_author'] ?? 0 );
		$show_date    = (int) ( $widget_rss['show_date'] ?? 0 );
		$error        = false;
		$link         = '';

		if ( $check_feed ) {
			$rss = WP_Feed_Functions::fetch_feed( $url );

			if ( WP_Load_Functions::is_wp_error( $rss ) ) {
				$error = $rss->get_error_message();
			} else {
				$link = WP_Formatting_Functions::esc_url( strip_tags( $rss->get_permalink() ) );
				while ( stristr( $link, 'http' ) !== $link ) {
					$link = substr( $link, 1 );
				}

				$rss->__destruct();
				unset( $rss );
			}
		}

		return compact( 'title', 'url', 'link', 'items', 'error', 'show_summary', 'show_author', 'show_date' );
	}

	/** Makes the built-in widget classes available before registration hooks run. */
	public static function load_default_widget_classes(): void {
		class_exists( WP_Widget_Pages::class );
		class_exists( WP_Widget_Links::class );
		class_exists( WP_Widget_Search::class );
		class_exists( WP_Widget_Archives::class );
		class_exists( WP_Widget_Media::class );
		class_exists( WP_Widget_Media_Audio::class );
		class_exists( WP_Widget_Media_Image::class );
		class_exists( WP_Widget_Media_Video::class );
		class_exists( WP_Widget_Media_Gallery::class );
		class_exists( WP_Widget_Meta::class );
		class_exists( WP_Widget_Calendar::class );
		class_exists( WP_Widget_Text::class );
		class_exists( WP_Widget_Categories::class );
		class_exists( WP_Widget_Recent_Posts::class );
		class_exists( WP_Widget_Recent_Comments::class );
		class_exists( WP_Widget_RSS::class );
		class_exists( WP_Widget_Tag_Cloud::class );
		class_exists( WP_Nav_Menu_Widget::class );
		class_exists( WP_Widget_Custom_HTML::class );
		class_exists( WP_Widget_Block::class );
	}

	/** @see wp_widgets_init() */
	public static function wp_widgets_init() {
		if ( ! \is_blog_installed() ) {
			return;
		}

		\register_widget( 'WP_Widget_Pages' );

		\register_widget( 'WP_Widget_Calendar' );

		\register_widget( 'WP_Widget_Archives' );

		if ( \get_option( 'link_manager_enabled' ) ) {
			\register_widget( 'WP_Widget_Links' );
		}

		\register_widget( 'WP_Widget_Media_Audio' );

		\register_widget( 'WP_Widget_Media_Image' );

		\register_widget( 'WP_Widget_Media_Gallery' );

		\register_widget( 'WP_Widget_Media_Video' );

		\register_widget( 'WP_Widget_Meta' );

		\register_widget( 'WP_Widget_Search' );

		\register_widget( 'WP_Widget_Text' );

		\register_widget( 'WP_Widget_Categories' );

		\register_widget( 'WP_Widget_Recent_Posts' );

		\register_widget( 'WP_Widget_Recent_Comments' );

		\register_widget( 'WP_Widget_RSS' );

		\register_widget( 'WP_Widget_Tag_Cloud' );

		\register_widget( 'WP_Nav_Menu_Widget' );

		\register_widget( 'WP_Widget_Custom_HTML' );

		\register_widget( 'WP_Widget_Block' );

		/**
		 * Fires after all default WordPress widgets have been registered.
		 *
		 * @since 2.2.0
		 */
		do_action( 'widgets_init' );
	}

	/** @see wp_setup_widgets_block_editor() */
	public static function wp_setup_widgets_block_editor() {
		\add_theme_support( 'widgets-block-editor' );
	}

	/** @see wp_use_widgets_block_editor() */
	public static function wp_use_widgets_block_editor() {
		/**
		 * Filters whether to use the block editor to manage widgets.
		 *
		 * @since 5.8.0
		 *
		 * @param bool $use_widgets_block_editor Whether to use the block editor to manage widgets.
		 */
		return apply_filters(
			'use_widgets_block_editor',
			\get_theme_support( 'widgets-block-editor' )
		);
	}

	/** @see wp_parse_widget_id() */
	public static function wp_parse_widget_id( $id ) {
		$parsed = array();

		if ( preg_match( '/^(.+)-(\d+)$/', $id, $matches ) ) {
			$parsed['id_base'] = $matches[1];
			$parsed['number']  = (int) $matches[2];
		} else {
			// Likely an old single widget.
			$parsed['id_base'] = $id;
		}

		return $parsed;
	}

	/** @see wp_find_widgets_sidebar() */
	public static function wp_find_widgets_sidebar( $widget_id ) {
		foreach ( \wp_get_sidebars_widgets() as $sidebar_id => $widget_ids ) {
			foreach ( $widget_ids as $maybe_widget_id ) {
				if ( $maybe_widget_id === $widget_id ) {
					return (string) $sidebar_id;
				}
			}
		}

		return null;
	}

	/** @see wp_assign_widget_to_sidebar() */
	public static function wp_assign_widget_to_sidebar( $widget_id, $sidebar_id ) {
		$sidebars = \wp_get_sidebars_widgets();

		foreach ( $sidebars as $maybe_sidebar_id => $widgets ) {
			foreach ( $widgets as $i => $maybe_widget_id ) {
				if ( $widget_id === $maybe_widget_id && $sidebar_id !== $maybe_sidebar_id ) {
					unset( $sidebars[ $maybe_sidebar_id ][ $i ] );
					// We could technically break 2 here, but continue looping in case the ID is duplicated.
					continue 2;
				}
			}
		}

		if ( $sidebar_id ) {
			$sidebars[ $sidebar_id ][] = $widget_id;
		}

		\wp_set_sidebars_widgets( $sidebars );
	}

	/** @see wp_render_widget() */
	public static function wp_render_widget( &$wp_registered_widgets, &$wp_registered_sidebars, $widget_id, $sidebar_id ) {
		if ( ! isset( $wp_registered_widgets[ $widget_id ] ) ) {
			return '';
		}

		if ( isset( $wp_registered_sidebars[ $sidebar_id ] ) ) {
			$sidebar = $wp_registered_sidebars[ $sidebar_id ];
		} elseif ( 'wp_inactive_widgets' === $sidebar_id ) {
			$sidebar = array();
		} else {
			return '';
		}

		$params = array_merge(
			array(
				array_merge(
					$sidebar,
					array(
						'widget_id'   => $widget_id,
						'widget_name' => $wp_registered_widgets[ $widget_id ]['name'],
					)
				),
			),
			(array) $wp_registered_widgets[ $widget_id ]['params']
		);

		// Substitute HTML `id` and `class` attributes into `before_widget`.
		$classname_ = '';
		foreach ( (array) $wp_registered_widgets[ $widget_id ]['classname'] as $cn ) {
			if ( is_string( $cn ) ) {
				$classname_ .= '_' . $cn;
			} elseif ( is_object( $cn ) ) {
				$classname_ .= '_' . get_class( $cn );
			}
		}
		$classname_                 = ltrim( $classname_, '_' );
		$params[0]['before_widget'] = sprintf( $params[0]['before_widget'], $widget_id, $classname_ );

		/** This filter is documented in wp-includes/widgets.php */
		$params = apply_filters( 'dynamic_sidebar_params', $params );

		$callback = $wp_registered_widgets[ $widget_id ]['callback'];

		ob_start();

		/** This filter is documented in wp-includes/widgets.php */
		do_action( 'dynamic_sidebar', $wp_registered_widgets[ $widget_id ] );

		if ( is_callable( $callback ) ) {
			call_user_func_array( $callback, $params );
		}

		return ob_get_clean();
	}

	/** @see wp_render_widget_control() */
	public static function wp_render_widget_control( &$wp_registered_widget_controls, $id ) {
		if ( ! isset( $wp_registered_widget_controls[ $id ]['callback'] ) ) {
			return null;
		}

		$callback = $wp_registered_widget_controls[ $id ]['callback'];
		$params   = $wp_registered_widget_controls[ $id ]['params'];

		ob_start();

		if ( is_callable( $callback ) ) {
			call_user_func_array( $callback, $params );
		}

		return ob_get_clean();
	}

	/** @see wp_check_widget_editor_deps() */
	public static function wp_check_widget_editor_deps( &$wp_scripts, &$wp_styles ) {
		if (
			$wp_scripts->query( 'wp-edit-widgets', 'enqueued' ) ||
			$wp_scripts->query( 'wp-customize-widgets', 'enqueued' )
		) {
			if ( $wp_scripts->query( 'wp-editor', 'enqueued' ) ) {
				WP_Functions_Functions::_doing_it_wrong(
					'wp_enqueue_script()',
					sprintf(
						/* translators: 1: 'wp-editor', 2: 'wp-edit-widgets', 3: 'wp-customize-widgets'. */
						__( '"%1$s" script should not be enqueued together with the new widgets editor (%2$s or %3$s).' ),
						'wp-editor',
						'wp-edit-widgets',
						'wp-customize-widgets'
					),
					'5.8.0'
				);
			}
			if ( $wp_styles->query( 'wp-edit-post', 'enqueued' ) ) {
				WP_Functions_Functions::_doing_it_wrong(
					'wp_enqueue_style()',
					sprintf(
						/* translators: 1: 'wp-edit-post', 2: 'wp-edit-widgets', 3: 'wp-customize-widgets'. */
						__( '"%1$s" style should not be enqueued together with the new widgets editor (%2$s or %3$s).' ),
						'wp-edit-post',
						'wp-edit-widgets',
						'wp-customize-widgets'
					),
					'5.8.0'
				);
			}
		}
	}

	/** @see _wp_block_theme_register_classic_sidebars() */
	public static function _wp_block_theme_register_classic_sidebars( &$wp_registered_sidebars ) {
		if ( ! \wp_is_block_theme() ) {
			return;
		}

		$classic_sidebars = WP_Theme_Functions::get_theme_mod( 'wp_classic_sidebars' );
		if ( empty( $classic_sidebars ) ) {
			return;
		}

		// Don't use `register_sidebar` since it will enable the `widgets` support for a theme.
		foreach ( $classic_sidebars as $sidebar ) {
			$wp_registered_sidebars[ $sidebar['id'] ] = $sidebar;
		}
	}

	/** @see register_sidebar() */
	public static function register_sidebar( &$wp_registered_sidebars, $args = array() ) {
		$i = count( $wp_registered_sidebars ) + 1;

		$id_is_empty = empty( $args['id'] );

		$defaults = array(
			/* translators: %d: Sidebar number. */
			'name'           => sprintf( __( 'Sidebar %d' ), $i ),
			'id'             => "sidebar-$i",
			'description'    => '',
			'class'          => '',
			'before_widget'  => '<li id="%1$s" class="widget %2$s">',
			'after_widget'   => "</li>\n",
			'before_title'   => '<h2 class="widgettitle">',
			'after_title'    => "</h2>\n",
			'before_sidebar' => '',
			'after_sidebar'  => '',
			'show_in_rest'   => false,
		);

		/**
		 * Filters the sidebar default arguments.
		 *
		 * @since 5.3.0
		 *
		 * @see register_sidebar()
		 *
		 * @param array $defaults The default sidebar arguments.
		 */
		$sidebar = WP_Functions_Functions::wp_parse_args( $args, apply_filters( 'register_sidebar_defaults', $defaults ) );

		if ( $id_is_empty ) {
			WP_Functions_Functions::_doing_it_wrong(
				'register_sidebar',
				sprintf(
					/* translators: 1: The 'id' argument, 2: Sidebar name, 3: Recommended 'id' value. */
					__( 'No %1$s was set in the arguments array for the "%2$s" sidebar. Defaulting to "%3$s". Manually set the %1$s to "%3$s" to silence this notice and keep existing sidebar content.' ),
					'<code>id</code>',
					$sidebar['name'],
					$sidebar['id']
				),
				'4.2.0'
			);
		}

		$wp_registered_sidebars[ $sidebar['id'] ] = $sidebar;

		\add_theme_support( 'widgets' );

		/**
		 * Fires once a sidebar has been registered.
		 *
		 * @since 3.0.0
		 *
		 * @param array $sidebar Parsed arguments for the registered sidebar.
		 */
		do_action( 'register_sidebar', $sidebar );

		return $sidebar['id'];
	}

	/** @see wp_register_sidebar_widget() */
	public static function wp_register_sidebar_widget( &$wp_registered_widgets, &$wp_registered_widget_controls, &$wp_registered_widget_updates, &$_wp_deprecated_widgets_callbacks, $id, $name, $output_callback, $options = array(), ...$params ) {
		$id = strtolower( $id );

		if ( empty( $output_callback ) ) {
			unset( $wp_registered_widgets[ $id ] );
			return;
		}

		$id_base = WP_Widgets_Functions::_get_widget_id_base( $id );
		if ( in_array( $output_callback, $_wp_deprecated_widgets_callbacks, true ) && ! is_callable( $output_callback ) ) {
			unset( $wp_registered_widget_controls[ $id ] );
			unset( $wp_registered_widget_updates[ $id_base ] );
			return;
		}

		$defaults = array( 'classname' => $output_callback );
		$options  = WP_Functions_Functions::wp_parse_args( $options, $defaults );
		$widget   = array(
			'name'     => $name,
			'id'       => $id,
			'callback' => $output_callback,
			'params'   => $params,
		);
		$widget   = array_merge( $widget, $options );

		if ( is_callable( $output_callback ) && ( ! isset( $wp_registered_widgets[ $id ] ) || \did_action( 'widgets_init' ) ) ) {

			/**
			 * Fires once for each registered widget.
			 *
			 * @since 3.0.0
			 *
			 * @param array $widget An array of default widget arguments.
			 */
			do_action( 'wp_register_sidebar_widget', $widget );
			$wp_registered_widgets[ $id ] = $widget;
		}
	}

	/** @see wp_register_widget_control() */
	public static function wp_register_widget_control( &$wp_registered_widget_controls, &$wp_registered_widget_updates, &$wp_registered_widgets, &$_wp_deprecated_widgets_callbacks, $id, $name, $control_callback, $options = array(), ...$params ) {
		$id      = strtolower( $id );
		$id_base = WP_Widgets_Functions::_get_widget_id_base( $id );

		if ( empty( $control_callback ) ) {
			unset( $wp_registered_widget_controls[ $id ] );
			unset( $wp_registered_widget_updates[ $id_base ] );
			return;
		}

		if ( in_array( $control_callback, $_wp_deprecated_widgets_callbacks, true ) && ! is_callable( $control_callback ) ) {
			unset( $wp_registered_widgets[ $id ] );
			return;
		}

		if ( isset( $wp_registered_widget_controls[ $id ] ) && ! \did_action( 'widgets_init' ) ) {
			return;
		}

		$defaults          = array(
			'width'  => 250,
			'height' => 200,
		); // Height is never used.
		$options           = WP_Functions_Functions::wp_parse_args( $options, $defaults );
		$options['width']  = (int) $options['width'];
		$options['height'] = (int) $options['height'];

		$widget = array(
			'name'     => $name,
			'id'       => $id,
			'callback' => $control_callback,
			'params'   => $params,
		);
		$widget = array_merge( $widget, $options );

		$wp_registered_widget_controls[ $id ] = $widget;

		if ( isset( $wp_registered_widget_updates[ $id_base ] ) ) {
			return;
		}

		if ( isset( $widget['params'][0]['number'] ) ) {
			$widget['params'][0]['number'] = -1;
		}

		unset( $widget['width'], $widget['height'], $widget['name'], $widget['id'] );
		$wp_registered_widget_updates[ $id_base ] = $widget;
	}

	/** @see _register_widget_update_callback() */
	public static function _register_widget_update_callback( &$wp_registered_widget_updates, $id_base, $update_callback, $options = array(), ...$params ) {
		if ( isset( $wp_registered_widget_updates[ $id_base ] ) ) {
			if ( empty( $update_callback ) ) {
				unset( $wp_registered_widget_updates[ $id_base ] );
			}
			return;
		}

		$widget = array(
			'callback' => $update_callback,
			'params'   => $params,
		);

		$widget                                   = array_merge( $widget, $options );
		$wp_registered_widget_updates[ $id_base ] = $widget;
	}

	/** @see _register_widget_form_callback() */
	public static function _register_widget_form_callback( &$wp_registered_widget_controls, $id, $name, $form_callback, $options = array(), ...$params ) {
		$id = strtolower( $id );

		if ( empty( $form_callback ) ) {
			unset( $wp_registered_widget_controls[ $id ] );
			return;
		}

		if ( isset( $wp_registered_widget_controls[ $id ] ) && ! \did_action( 'widgets_init' ) ) {
			return;
		}

		$defaults          = array(
			'width'  => 250,
			'height' => 200,
		);
		$options           = WP_Functions_Functions::wp_parse_args( $options, $defaults );
		$options['width']  = (int) $options['width'];
		$options['height'] = (int) $options['height'];

		$widget = array(
			'name'     => $name,
			'id'       => $id,
			'callback' => $form_callback,
			'params'   => $params,
		);
		$widget = array_merge( $widget, $options );

		$wp_registered_widget_controls[ $id ] = $widget;
	}

	/** @see wp_get_sidebars_widgets() */
	public static function wp_get_sidebars_widgets( &$_wp_sidebars_widgets, &$sidebars_widgets, $deprecated = true ) {
		if ( true !== $deprecated ) {
			WP_Functions_Functions::_deprecated_argument( 'wp_get_sidebars_widgets', '2.8.1' );
		}

		/*
		 * If loading from front page, consult $_wp_sidebars_widgets rather than options
		 * to see if wp_convert_widget_settings() has made manipulations in memory.
		 */
		if ( ! \is_admin() ) {
			if ( empty( $_wp_sidebars_widgets ) ) {
				$_wp_sidebars_widgets = \get_option( 'sidebars_widgets', array() );
			}

			$sidebars_widgets = $_wp_sidebars_widgets;
		} else {
			$sidebars_widgets = \get_option( 'sidebars_widgets', array() );
		}

		if ( is_array( $sidebars_widgets ) && isset( $sidebars_widgets['array_version'] ) ) {
			unset( $sidebars_widgets['array_version'] );
		}

		/**
		 * Filters the list of sidebars and their widgets.
		 *
		 * @since 2.7.0
		 *
		 * @param array $sidebars_widgets An associative array of sidebars and their widgets.
		 */
		return apply_filters( 'sidebars_widgets', $sidebars_widgets );
	}

	/** @see the_widget() */
	public static function the_widget( &$wp_widget_factory, $widget, $instance = array(), $args = array() ) {
		if ( ! isset( $wp_widget_factory->widgets[ $widget ] ) ) {
			WP_Functions_Functions::_doing_it_wrong(
				'the_widget',
				sprintf(
					/* translators: %s: register_widget() */
					__( 'Widgets need to be registered using %s, before they can be displayed.' ),
					'<code>register_widget()</code>'
				),
				'4.9.0'
			);
			return;
		}

		$widget_obj = $wp_widget_factory->widgets[ $widget ];
		if ( ! ( $widget_obj instanceof WP_Widget ) ) {
			return;
		}

		$default_args          = array(
			'before_widget' => '<div class="widget %s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h2 class="widgettitle">',
			'after_title'   => '</h2>',
		);
		$args                  = WP_Functions_Functions::wp_parse_args( $args, $default_args );
		$args['before_widget'] = sprintf( $args['before_widget'], $widget_obj->widget_options['classname'] );

		$instance = WP_Functions_Functions::wp_parse_args( $instance );

		/** This filter is documented in wp-includes/class-wp-widget.php */
		$instance = apply_filters( 'widget_display_callback', $instance, $widget_obj, $args );

		if ( false === $instance ) {
			return;
		}

		/**
		 * Fires before rendering the requested widget.
		 *
		 * @since 3.0.0
		 *
		 * @param string $widget   The widget's class name.
		 * @param array  $instance The current widget instance's settings.
		 * @param array  $args     An array of the widget's sidebar arguments.
		 */
		do_action( 'the_widget', $widget, $instance, $args );

		$widget_obj->_set( -1 );
		$widget_obj->widget( $args, $instance );
	}

	/** @see wp_widget_rss_form() */
	public static function wp_widget_rss_form( $args, $inputs = null ) {
		$default_inputs = array(
			'url'          => true,
			'title'        => true,
			'items'        => true,
			'show_summary' => true,
			'show_author'  => true,
			'show_date'    => true,
		);
		$inputs         = WP_Functions_Functions::wp_parse_args( $inputs, $default_inputs );

		$args['title'] ??= '';
		$args['url']   ??= '';
		$args['items']   = (int) ( $args['items'] ?? 0 );

		if ( $args['items'] < 1 || 20 < $args['items'] ) {
			$args['items'] = 10;
		}

		$args['show_summary'] = (int) ( $args['show_summary'] ?? $inputs['show_summary'] );
		$args['show_author']  = (int) ( $args['show_author'] ?? $inputs['show_author'] );
		$args['show_date']    = (int) ( $args['show_date'] ?? $inputs['show_date'] );

		if ( ! empty( $args['error'] ) ) {
			echo '<p class="widget-error"><strong>' . __( 'RSS Error:' ) . '</strong> ' . WP_Formatting_Functions::esc_html( $args['error'] ) . '</p>';
		}

		$esc_number = WP_Formatting_Functions::esc_attr( $args['number'] );
		if ( $inputs['url'] ) :
			?>
	<p><label for="rss-url-<?php echo $esc_number; ?>"><?php _e( 'Enter the RSS feed URL here:' ); ?></label>
	<input class="widefat" id="rss-url-<?php echo $esc_number; ?>" name="widget-rss[<?php echo $esc_number; ?>][url]" type="text" value="<?php echo WP_Formatting_Functions::esc_url( $args['url'] ); ?>" /></p>
<?php endif; if ( $inputs['title'] ) : ?>
	<p><label for="rss-title-<?php echo $esc_number; ?>"><?php _e( 'Give the feed a title (optional):' ); ?></label>
	<input class="widefat" id="rss-title-<?php echo $esc_number; ?>" name="widget-rss[<?php echo $esc_number; ?>][title]" type="text" value="<?php echo WP_Formatting_Functions::esc_attr( $args['title'] ); ?>" /></p>
<?php endif; if ( $inputs['items'] ) : ?>
	<p><label for="rss-items-<?php echo $esc_number; ?>"><?php _e( 'How many items would you like to display?' ); ?></label>
	<select id="rss-items-<?php echo $esc_number; ?>" name="widget-rss[<?php echo $esc_number; ?>][items]">
	<?php
		for ( $i = 1; $i <= 20; ++$i ) {
			echo "<option value='$i' " . WP_General_Template_Functions::selected( $args['items'], $i, false ) . ">$i</option>";
		}
		?>
	</select></p>
<?php endif; if ( $inputs['show_summary'] || $inputs['show_author'] || $inputs['show_date'] ) : ?>
	<p>
	<?php if ( $inputs['show_summary'] ) : ?>
		<input id="rss-show-summary-<?php echo $esc_number; ?>" name="widget-rss[<?php echo $esc_number; ?>][show_summary]" type="checkbox" value="1" <?php WP_General_Template_Functions::checked( $args['show_summary'] ); ?> />
		<label for="rss-show-summary-<?php echo $esc_number; ?>"><?php _e( 'Display item content?' ); ?></label><br />
	<?php endif; if ( $inputs['show_author'] ) : ?>
		<input id="rss-show-author-<?php echo $esc_number; ?>" name="widget-rss[<?php echo $esc_number; ?>][show_author]" type="checkbox" value="1" <?php WP_General_Template_Functions::checked( $args['show_author'] ); ?> />
		<label for="rss-show-author-<?php echo $esc_number; ?>"><?php _e( 'Display item author if available?' ); ?></label><br />
	<?php endif; if ( $inputs['show_date'] ) : ?>
		<input id="rss-show-date-<?php echo $esc_number; ?>" name="widget-rss[<?php echo $esc_number; ?>][show_date]" type="checkbox" value="1" <?php WP_General_Template_Functions::checked( $args['show_date'] ); ?> />
		<label for="rss-show-date-<?php echo $esc_number; ?>"><?php _e( 'Display item date?' ); ?></label><br />
	<?php endif; ?>
	</p>
	<?php
		endif; // End of display options.
	foreach ( array_keys( $default_inputs ) as $input ) :
		if ( 'hidden' === $inputs[ $input ] ) :
			$id = str_replace( '_', '-', $input );
			?>
<input type="hidden" id="rss-<?php echo WP_Formatting_Functions::esc_attr( $id ); ?>-<?php echo $esc_number; ?>" name="widget-rss[<?php echo $esc_number; ?>][<?php echo WP_Formatting_Functions::esc_attr( $input ); ?>]" value="<?php echo WP_Formatting_Functions::esc_attr( $args[ $input ] ); ?>" />
		<?php
		endif;
		endforeach;
	}
}
