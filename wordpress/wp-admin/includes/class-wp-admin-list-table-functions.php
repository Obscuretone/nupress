<?php
/**
 * Implements functions declared in list-table.php.
 *
 * @package WordPress
 */

class WP_Admin_List_Table_Functions {
	/** @see register_column_headers() */
	public static function register_column_headers( $screen, $columns, ?callable $create_component = null ) {
		$create_component ??= array( WP_Admin_Factory::class, 'create' );

		$create_component( _WP_List_Table_Compat::class, $screen, $columns, _wp_list_table_state() );
	}

	/** @see print_column_headers() */
	public static function print_column_headers( $screen, $with_id = true, ?callable $create_component = null ) {
		$create_component ??= array( WP_Admin_Factory::class, 'create' );

		$wp_list_table = $create_component( _WP_List_Table_Compat::class, $screen, array(), _wp_list_table_state() );

		$wp_list_table->print_column_headers( $with_id );
	}

	/** @see _get_list_table() */
	public static function _get_list_table( &$wp_dependency_hook_suffix, WP_List_Table_State $list_table_state, $class_name, $args = array(), ?callable $create_component = null ) {
		$create_component ??= array( WP_Admin_Factory::class, 'create' );

		$core_classes = array(
			// Site Admin.
			'WP_Posts_List_Table'                         => 'posts',
			'WP_Media_List_Table'                         => 'media',
			'WP_Terms_List_Table'                         => 'terms',
			'WP_Users_List_Table'                         => 'users',
			'WP_Comments_List_Table'                      => 'comments',
			'WP_Post_Comments_List_Table'                 => array( 'comments', 'post-comments' ),
			'WP_Links_List_Table'                         => 'links',
			'WP_Plugin_Install_List_Table'                => 'plugin-install',
			'WP_Themes_List_Table'                        => 'themes',
			'WP_Theme_Install_List_Table'                 => array( 'themes', 'theme-install' ),
			'WP_Plugins_List_Table'                       => 'plugins',
			'WP_Application_Passwords_List_Table'         => 'application-passwords',

			// Network Admin.
			'WP_MS_Sites_List_Table'                      => 'ms-sites',
			'WP_MS_Users_List_Table'                      => 'ms-users',
			'WP_MS_Themes_List_Table'                     => 'ms-themes',

			// Privacy requests tables.
			'WP_Privacy_Data_Export_Requests_List_Table'  => 'privacy-data-export-requests',
			'WP_Privacy_Data_Removal_Requests_List_Table' => 'privacy-data-removal-requests',
		);

		if ( isset( $core_classes[ $class_name ] ) ) {
			foreach ( (array) $core_classes[ $class_name ] as $required ) {
				require_once ABSPATH . 'wp-admin/includes/class-wp-' . $required . '-list-table.php';
			}

			if ( isset( $args['screen'] ) ) {
				$args['screen'] = WP_Admin_Template_Functions::convert_to_screen( $args['screen'] );
			} elseif ( isset( $wp_dependency_hook_suffix ) ) {
				$args['screen'] = \get_current_screen();
			} else {
				$args['screen'] = null;
			}

			/**
			 * Filters the list table class to instantiate.
			 *
			 * @since 6.1.0
			 *
			 * @param string $class_name The list table class to use.
			 * @param array  $args       An array containing _get_list_table() arguments.
			 *
			 * @phpstan-template T of WP_List_Table
			 * @phpstan-param class-string<T> $class_name
			 */
			$custom_class_name = apply_filters( 'wp_list_table_class_name', $class_name, $args );

			if ( is_string( $custom_class_name ) && class_exists( $custom_class_name ) ) {
				$class_name = $custom_class_name;
			}

			if ( isset( $core_classes[ $class_name ] ) ) {
				return $create_component( $class_name, $args, $list_table_state );
			}

			return $create_component( $class_name, $args );
		}

		return false;
	}

	/** Registers the public functions declared by list-table.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Fetches an instance of a WP_List_Table class.
		 *
		 * @since 3.1.0
		 *
		 * @global string $hook_suffix
		 *
		 * @param string $class_name The type of the list table, which is the class name.
		 * @param array  $args       {
		 *     Optional. Arguments to pass to the class.
		 *
		 *     @type string                $plural   Plural value used for labels and the objects being listed.
		 *                                           This affects things such as CSS class-names and nonces used
		 *                                           in the list table, e.g. 'posts'. Default empty.
		 *     @type string                $singular Singular label for an object being listed, e.g. 'post'.
		 *                                           Default empty.
		 *     @type bool                  $ajax     Whether the list table supports Ajax. This includes loading
		 *                                           and sorting data, for example. If true, the class will call
		 *                                           the _js_vars() method in the footer to provide variables
		 *                                           to any scripts handling Ajax events. Default false.
		 *     @type string|WP_Screen|null $screen   String containing the hook name used to determine the current
		 *                                           screen, or a `WP_Screen` instance. If left null, the current
		 *                                           screen will be automatically set. Default null.
		 * }
		 * @return WP_List_Table|false List table object of the type given in `$class_name`
		 *                             on success, false if the class does not exist.
		 *
		 * @phpstan-template T of WP_List_Table
		 * @phpstan-param class-string<T> $class_name
		 * @phpstan-return T|false
		 */
		function _get_list_table( $class_name, $args = array() ) {
			global $hook_suffix;

			return WP_Admin_List_Table_Functions::_get_list_table( $hook_suffix, _wp_list_table_state(), $class_name, $args );
		}

		/**
		 * Register column headers for a particular screen.
		 *
		 * @see get_column_headers(), print_column_headers(), get_hidden_columns()
		 *
		 * @since 2.7.0
		 *
		 * @param string   $screen  The handle for the screen to register column headers for. This is
		 *                          usually the hook name returned by the `add_*_page()` functions.
		 * @param string[] $columns An array of columns with column IDs as the keys and translated
		 *                          column names as the values.
		 */
		function register_column_headers( $screen, $columns ) {
			return WP_Admin_List_Table_Functions::register_column_headers( $screen, $columns );
		}

		/**
		 * Prints column headers for a particular screen.
		 *
		 * @since 2.7.0
		 *
		 * @param string|WP_Screen $screen  The screen hook name or screen object.
		 * @param bool             $with_id Whether to set the ID attribute or not.
		 */
		function print_column_headers( $screen, $with_id = true ) {
			return WP_Admin_List_Table_Functions::print_column_headers( $screen, $with_id );
		}
	}
}
