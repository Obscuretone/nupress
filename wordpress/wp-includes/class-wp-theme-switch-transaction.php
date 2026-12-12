<?php
/**
 * Theme switching and its follow-up work on the next request.
 *
 * @package WordPress
 */

class WP_Theme_Switch_Transaction {
	public static function switch_theme( &$wp_theme_directories, &$wp_customize, &$sidebars_widgets, &$wp_registered_sidebars, $stylesheet ) {
		$requirements = WP_Theme_Functions::validate_theme_requirements( $stylesheet );
		if ( WP_Load_Functions::is_wp_error( $requirements ) ) {
			\wp_die( $requirements );
		}

		$_sidebars_widgets = null;
		if ( 'wp_ajax_customize_save' === WP_Plugin_Functions::current_action() ) {
			$old_sidebars_widgets_data_setting = $wp_customize->get_setting( 'old_sidebars_widgets_data' );
			if ( $old_sidebars_widgets_data_setting ) {
				$_sidebars_widgets = $wp_customize->post_value( $old_sidebars_widgets_data_setting );
			}
		} elseif ( is_array( $sidebars_widgets ) ) {
			$_sidebars_widgets = $sidebars_widgets;
		}

		if ( is_array( $_sidebars_widgets ) ) {
			WP_Theme_Functions::set_theme_mod(
				'sidebars_widgets',
				array(
					'time' => time(),
					'data' => $_sidebars_widgets,
				)
			);
		}

		$nav_menu_locations = WP_Theme_Functions::get_theme_mod( 'nav_menu_locations' );
		\update_option( 'theme_switch_menu_locations', $nav_menu_locations, true );

		$old_theme = WP_Theme_Functions::wp_get_theme( $wp_theme_directories );
		$new_theme = WP_Theme_Functions::wp_get_theme( $wp_theme_directories, $stylesheet );
		$template  = $new_theme->get_template();

		if ( WP_Load_Functions::wp_is_recovery_mode() ) {
			$paused_themes = WP_Error_Protection_Functions::wp_paused_themes();
			$paused_themes->delete( $old_theme->get_stylesheet() );
			$paused_themes->delete( $old_theme->get_template() );
		}

		\update_option( 'template', $template );
		\update_option( 'stylesheet', $stylesheet );

		if ( count( $wp_theme_directories ) > 1 ) {
			\update_option( 'template_root', WP_Theme_Functions::get_raw_theme_root( $wp_theme_directories, $template, true ) );
			\update_option( 'stylesheet_root', WP_Theme_Functions::get_raw_theme_root( $wp_theme_directories, $stylesheet, true ) );
		} else {
			\delete_option( 'template_root' );
			\delete_option( 'stylesheet_root' );
		}

		$new_name = $new_theme->get( 'Name' );

		\update_option( 'current_theme', $new_name );

		// Migrate from the old mods_{name} option to theme_mods_{slug}.
		if ( \is_admin() && false === \get_option( 'theme_mods_' . $stylesheet ) ) {
			$default_theme_mods = (array) \get_option( 'mods_' . $new_name );
			if ( ! empty( $nav_menu_locations ) && empty( $default_theme_mods['nav_menu_locations'] ) ) {
				$default_theme_mods['nav_menu_locations'] = $nav_menu_locations;
			}
			\add_option( "theme_mods_$stylesheet", $default_theme_mods );
		} else {
			/*
			 * Since retrieve_widgets() is called when initializing a theme in the Customizer,
			 * we need to remove the theme mods to avoid overwriting changes made via
			 * the Customizer when accessing wp-admin/widgets.php.
			 */
			if ( 'wp_ajax_customize_save' === WP_Plugin_Functions::current_action() ) {
				WP_Theme_Functions::remove_theme_mod( 'sidebars_widgets' );
			}
		}

		// Stores classic sidebars for later use by block themes.
		if ( $new_theme->is_block_theme() ) {
			WP_Theme_Functions::set_theme_mod( 'wp_classic_sidebars', $wp_registered_sidebars );
		}

		\update_option( 'theme_switched', $old_theme->get_stylesheet() );

		/*
		 * Reset template globals when switching themes outside of a switched blog
		 * context to ensure templates will be loaded from the new theme.
		 */
		if ( ! WP_Load_Functions::is_multisite() || ! \ms_is_switched() ) {
			\wp_set_template_globals();
		}

		// Clear pattern caches.
		if ( ! WP_Load_Functions::is_multisite() ) {
			$new_theme->delete_pattern_cache();
			$old_theme->delete_pattern_cache();
		}

		// Set autoload=no for the old theme, autoload=yes for the switched theme.
		$theme_mods_options = array(
			'theme_mods_' . $stylesheet                  => 'yes',
			'theme_mods_' . $old_theme->get_stylesheet() => 'no',
		);
		\wp_set_option_autoload_values( $theme_mods_options );

		/**
		 * Fires after the theme is switched.
		 *
		 * See {@see 'after_switch_theme'}.
		 *
		 * @since 1.5.0
		 * @since 4.5.0 Introduced the `$old_theme` parameter.
		 *
		 * @param string   $new_name  Name of the new theme.
		 * @param WP_Theme $new_theme WP_Theme instance of the new theme.
		 * @param WP_Theme $old_theme WP_Theme instance of the old theme.
		 */
		do_action( 'switch_theme', $new_name, $new_theme, $old_theme );
	}

	public static function complete_switch() {
		$stylesheet = \get_option( 'theme_switched' );

		if ( $stylesheet ) {
			$old_theme = \wp_get_theme( $stylesheet );

			// Prevent widget & menu mapping from running since Customizer already called it up front.
			if ( \get_option( 'theme_switched_via_customizer' ) ) {
				WP_Plugin_Functions::remove_action( 'after_switch_theme', '_wp_menus_changed' );
				WP_Plugin_Functions::remove_action( 'after_switch_theme', '_wp_sidebars_changed' );
				\update_option( 'theme_switched_via_customizer', false );
			}

			if ( $old_theme->exists() ) {
				/**
				 * Fires on the next WP load after the theme has been switched.
				 *
				 * The parameters differ according to whether the old theme exists or not.
				 * If the old theme is missing, the old name will instead be the slug
				 * of the old theme.
				 *
				 * See {@see 'switch_theme'}.
				 *
				 * @since 3.3.0
				 *
				 * @param string   $old_name  Old theme name.
				 * @param WP_Theme $old_theme WP_Theme instance of the old theme.
				 */
				do_action( 'after_switch_theme', $old_theme->get( 'Name' ), $old_theme );
			} else {
				/** This action is documented in wp-includes/theme.php */
				do_action( 'after_switch_theme', $stylesheet, $old_theme );
			}

			\flush_rewrite_rules();

			\update_option( 'theme_switched', false );
		}
	}
}
