<?php
/**
 * Implements functions declared in deprecated.php.
 *
 * @package WordPress
 */

class WP_Admin_Deprecated_Functions {
	/** @see tinymce_include() */
	public static function tinymce_include() {
		_deprecated_function( 'tinymce_include', '2.1.0', 'wp_editor()' );

		wp_tiny_mce();
	}

	/** @see documentation_link() */
	public static function documentation_link() {
		_deprecated_function( 'documentation_link', '2.5.0' );
	}

	/** @see wp_shrink_dimensions() */
	public static function wp_shrink_dimensions( $width, $height, $wmax = 128, $hmax = 96 ) {
		_deprecated_function( 'wp_shrink_dimensions', '3.0.0', 'wp_constrain_dimensions()' );
		return wp_constrain_dimensions( $width, $height, $wmax, $hmax );
	}

	/** @see get_udims() */
	public static function get_udims( $width, $height ) {
		_deprecated_function( 'get_udims', '3.5.0', 'wp_constrain_dimensions()' );
		return wp_constrain_dimensions( $width, $height, 128, 96 );
	}

	/** @see dropdown_categories() */
	public static function dropdown_categories( $default_category = 0, $category_parent = 0, $popular_ids = array() ) {
		_deprecated_function( 'dropdown_categories', '2.6.0', 'wp_category_checklist()' );
		global $post_ID;
		wp_category_checklist( $post_ID );
	}

	/** @see dropdown_link_categories() */
	public static function dropdown_link_categories( $default_link_category = 0 ) {
		_deprecated_function( 'dropdown_link_categories', '2.6.0', 'wp_link_category_checklist()' );
		global $link_id;
		wp_link_category_checklist( $link_id );
	}

	/** @see get_real_file_to_edit() */
	public static function get_real_file_to_edit( $file ) {
		_deprecated_function( 'get_real_file_to_edit', '2.9.0' );

		return WP_CONTENT_DIR . $file;
	}

	/** @see wp_dropdown_cats() */
	public static function wp_dropdown_cats( $current_cat = 0, $current_parent = 0, $category_parent = 0, $level = 0, $categories = 0 ) {
		_deprecated_function( 'wp_dropdown_cats', '3.0.0', 'wp_dropdown_categories()' );
		if (!$categories )
			$categories = get_categories( array('hide_empty' => 0) );

		if ( $categories ) {
			foreach ( $categories as $category ) {
				if ( $current_cat != $category->term_id && $category_parent == $category->parent) {
					$pad = str_repeat( '&#8211; ', $level );
					$category->name = esc_html( $category->name );
					echo "\n\t<option value='$category->term_id'";
					if ( $current_parent == $category->term_id )
						echo " selected='selected'";
					echo ">$pad$category->name</option>";
					wp_dropdown_cats( $current_cat, $current_parent, $category->term_id, $level +1, $categories );
				}
			}
		} else {
			return false;
		}
	}

	/** @see add_option_update_handler() */
	public static function add_option_update_handler( $option_group, $option_name, $sanitize_callback = '' ) {
		_deprecated_function( 'add_option_update_handler', '3.0.0', 'register_setting()' );
		register_setting( $option_group, $option_name, $sanitize_callback );
	}

	/** @see remove_option_update_handler() */
	public static function remove_option_update_handler( $option_group, $option_name, $sanitize_callback = '' ) {
		_deprecated_function( 'remove_option_update_handler', '3.0.0', 'unregister_setting()' );
		unregister_setting( $option_group, $option_name, $sanitize_callback );
	}

	/** @see codepress_get_lang() */
	public static function codepress_get_lang( $filename ) {
		_deprecated_function( 'codepress_get_lang', '3.0.0' );
	}

	/** @see codepress_footer_js() */
	public static function codepress_footer_js() {
		_deprecated_function( 'codepress_footer_js', '3.0.0' );
	}

	/** @see use_codepress() */
	public static function use_codepress() {
		_deprecated_function( 'use_codepress', '3.0.0' );
	}

	/** @see get_author_user_ids() */
	public static function get_author_user_ids() {
		_deprecated_function( 'get_author_user_ids', '3.1.0', 'get_users()' );

		global $wpdb;
		if ( !is_multisite() )
			$level_key = $wpdb->get_blog_prefix() . 'user_level';
		else
			$level_key = $wpdb->get_blog_prefix() . 'capabilities'; // WPMU site admins don't have user_levels.

		return $wpdb->get_col( $wpdb->prepare("SELECT user_id FROM $wpdb->usermeta WHERE meta_key = %s AND meta_value != '0'", $level_key) );
	}

	/** @see get_editable_authors() */
	public static function get_editable_authors( $user_id ) {
		_deprecated_function( 'get_editable_authors', '3.1.0', 'get_users()' );

		global $wpdb;

		$editable = get_editable_user_ids( $user_id );

		if ( !$editable ) {
			return false;
		} else {
			$editable = join(',', $editable);
			$authors = $wpdb->get_results( "SELECT * FROM $wpdb->users WHERE ID IN ($editable) ORDER BY display_name" );
		}

		return apply_filters('get_editable_authors', $authors);
	}

	/** @see get_editable_user_ids() */
	public static function get_editable_user_ids( $user_id, $exclude_zeros = true, $post_type = 'post' ) {
		_deprecated_function( 'get_editable_user_ids', '3.1.0', 'get_users()' );

		global $wpdb;

		if ( ! $user = get_userdata( $user_id ) )
			return array();
		$post_type_obj = get_post_type_object($post_type);

		if ( ! $user->has_cap($post_type_obj->cap->edit_others_posts) ) {
			if ( $user->has_cap($post_type_obj->cap->edit_posts) || ! $exclude_zeros )
				return array($user->ID);
			else
				return array();
		}

		if ( !is_multisite() )
			$level_key = $wpdb->get_blog_prefix() . 'user_level';
		else
			$level_key = $wpdb->get_blog_prefix() . 'capabilities'; // WPMU site admins don't have user_levels.

		$query = $wpdb->prepare("SELECT user_id FROM $wpdb->usermeta WHERE meta_key = %s", $level_key);
		if ( $exclude_zeros )
			$query .= " AND meta_value != '0'";

		return $wpdb->get_col( $query );
	}

	/** @see get_nonauthor_user_ids() */
	public static function get_nonauthor_user_ids() {
		_deprecated_function( 'get_nonauthor_user_ids', '3.1.0', 'get_users()' );

		global $wpdb;

		if ( !is_multisite() )
			$level_key = $wpdb->get_blog_prefix() . 'user_level';
		else
			$level_key = $wpdb->get_blog_prefix() . 'capabilities'; // WPMU site admins don't have user_levels.

		return $wpdb->get_col( $wpdb->prepare("SELECT user_id FROM $wpdb->usermeta WHERE meta_key = %s AND meta_value = '0'", $level_key) );
	}

	/** @see get_others_unpublished_posts() */
	public static function get_others_unpublished_posts( $user_id, $type = 'any' ) {
		_deprecated_function( 'get_others_unpublished_posts', '3.1.0' );

		global $wpdb;

		$editable = get_editable_user_ids( $user_id );

		if ( in_array($type, array('draft', 'pending')) )
			$type_sql = " post_status = '$type' ";
		else
			$type_sql = " ( post_status = 'draft' OR post_status = 'pending' ) ";

		$dir = ( 'pending' == $type ) ? 'ASC' : 'DESC';

		if ( !$editable ) {
			$other_unpubs = '';
		} else {
			$editable = join(',', $editable);
			$other_unpubs = $wpdb->get_results( $wpdb->prepare("SELECT ID, post_title, post_author FROM $wpdb->posts WHERE post_type = 'post' AND $type_sql AND post_author IN ($editable) AND post_author != %d ORDER BY post_modified $dir", $user_id) );
		}

		return apply_filters('get_others_drafts', $other_unpubs);
	}

	/** @see get_others_drafts() */
	public static function get_others_drafts($user_id) {
		_deprecated_function( 'get_others_drafts', '3.1.0' );

		return get_others_unpublished_posts($user_id, 'draft');
	}

	/** @see get_others_pending() */
	public static function get_others_pending($user_id) {
		_deprecated_function( 'get_others_pending', '3.1.0' );

		return get_others_unpublished_posts($user_id, 'pending');
	}

	/** @see wp_dashboard_quick_press_output() */
	public static function wp_dashboard_quick_press_output() {
		_deprecated_function( 'wp_dashboard_quick_press_output', '3.2.0', 'wp_dashboard_quick_press()' );
		wp_dashboard_quick_press();
	}

	/** @see wp_tiny_mce() */
	public static function wp_tiny_mce( $teeny = false, $settings = false ) {
		_deprecated_function( 'wp_tiny_mce', '3.3.0', 'wp_editor()' );

		static $num = 1;

		if ( ! class_exists( '_WP_Editors', false ) )
			class_exists( '_WP_Editors' );

		$editor_id = 'content' . $num++;

		$set = array(
			'teeny' => $teeny,
			'tinymce' => $settings ? $settings : true,
			'quicktags' => false
		);

		$set = _WP_Editors::parse_settings($editor_id, $set);
		_WP_Editors::editor_settings($editor_id, $set);
	}

	/** @see wp_preload_dialogs() */
	public static function wp_preload_dialogs() {
		_deprecated_function( 'wp_preload_dialogs', '3.3.0', 'wp_editor()' );
	}

	/** @see wp_print_editor_js() */
	public static function wp_print_editor_js() {
		_deprecated_function( 'wp_print_editor_js', '3.3.0', 'wp_editor()' );
	}

	/** @see wp_quicktags() */
	public static function wp_quicktags() {
		_deprecated_function( 'wp_quicktags', '3.3.0', 'wp_editor()' );
	}

	/** @see screen_layout() */
	public static function screen_layout( $screen ) {
		_deprecated_function( 'screen_layout', '3.3.0', '$current_screen->render_screen_layout()' );

		$current_screen = get_current_screen();

		if ( ! $current_screen )
			return '';

		ob_start();
		$current_screen->render_screen_layout();
		return ob_get_clean();
	}

	/** @see screen_options() */
	public static function screen_options( $screen ) {
		_deprecated_function( 'screen_options', '3.3.0', '$current_screen->render_per_page_options()' );

		$current_screen = get_current_screen();

		if ( ! $current_screen )
			return '';

		ob_start();
		$current_screen->render_per_page_options();
		return ob_get_clean();
	}

	/** @see screen_meta() */
	public static function screen_meta( $screen ) {
		$current_screen = get_current_screen();
		$current_screen->render_screen_meta();
	}

	/** @see favorite_actions() */
	public static function favorite_actions() {
		_deprecated_function( 'favorite_actions', '3.2.0', 'WP_Admin_Bar' );
	}

	/** @see media_upload_image() */
	public static function media_upload_image() {
		_deprecated_function( 'media_upload_image', '3.3.0', 'wp_media_upload_handler()' );
		return wp_media_upload_handler();
	}

	/** @see media_upload_audio() */
	public static function media_upload_audio() {
		_deprecated_function( 'media_upload_audio', '3.3.0', 'wp_media_upload_handler()' );
		return wp_media_upload_handler();
	}

	/** @see media_upload_video() */
	public static function media_upload_video() {
		_deprecated_function( 'media_upload_video', '3.3.0', 'wp_media_upload_handler()' );
		return wp_media_upload_handler();
	}

	/** @see media_upload_file() */
	public static function media_upload_file() {
		_deprecated_function( 'media_upload_file', '3.3.0', 'wp_media_upload_handler()' );
		return wp_media_upload_handler();
	}

	/** @see type_url_form_image() */
	public static function type_url_form_image() {
		_deprecated_function( 'type_url_form_image', '3.3.0', "wp_media_insert_url_form('image')" );
		return wp_media_insert_url_form( 'image' );
	}

	/** @see type_url_form_audio() */
	public static function type_url_form_audio() {
		_deprecated_function( 'type_url_form_audio', '3.3.0', "wp_media_insert_url_form('audio')" );
		return wp_media_insert_url_form( 'audio' );
	}

	/** @see type_url_form_video() */
	public static function type_url_form_video() {
		_deprecated_function( 'type_url_form_video', '3.3.0', "wp_media_insert_url_form('video')" );
		return wp_media_insert_url_form( 'video' );
	}

	/** @see type_url_form_file() */
	public static function type_url_form_file() {
		_deprecated_function( 'type_url_form_file', '3.3.0', "wp_media_insert_url_form('file')" );
		return wp_media_insert_url_form( 'file' );
	}

	/** @see add_contextual_help() */
	public static function add_contextual_help( $screen, $help ) {
		_deprecated_function( 'add_contextual_help', '3.3.0', 'get_current_screen()->add_help_tab()' );

		if ( is_string( $screen ) )
			$screen = convert_to_screen( $screen );

		WP_Screen::add_old_compat_help( $screen, $help );
	}

	/** @see get_allowed_themes() */
	public static function get_allowed_themes() {
		_deprecated_function( 'get_allowed_themes', '3.4.0', "wp_get_themes( array( 'allowed' => true ) )" );

		$themes = wp_get_themes( array( 'allowed' => true ) );

		$wp_themes = array();
		foreach ( $themes as $theme ) {
			$wp_themes[ $theme->get('Name') ] = $theme;
		}

		return $wp_themes;
	}

	/** @see get_broken_themes() */
	public static function get_broken_themes() {
		_deprecated_function( 'get_broken_themes', '3.4.0', "wp_get_themes( array( 'errors' => true )" );

		$themes = wp_get_themes( array( 'errors' => true ) );
		$broken = array();
		foreach ( $themes as $theme ) {
			$name = $theme->get('Name');
			$broken[ $name ] = array(
				'Name' => $name,
				'Title' => $name,
				'Description' => $theme->errors()->get_error_message(),
			);
		}
		return $broken;
	}

	/** @see current_theme_info() */
	public static function current_theme_info() {
		_deprecated_function( 'current_theme_info', '3.4.0', 'wp_get_theme()' );

		return wp_get_theme();
	}

	/** @see _insert_into_post_button() */
	public static function _insert_into_post_button( $type ) {
		_deprecated_function( '_insert_into_post_button', '3.5.0' );
	}

	/** @see _media_button() */
	public static function _media_button($title, $icon, $type, $id) {
		_deprecated_function( '_media_button', '3.5.0' );
	}

	/** @see get_post_to_edit() */
	public static function get_post_to_edit( $id ) {
		_deprecated_function( 'get_post_to_edit', '3.5.0', 'get_post()' );

		return get_post( $id, OBJECT, 'edit' );
	}

	/** @see get_default_page_to_edit() */
	public static function get_default_page_to_edit() {
		_deprecated_function( 'get_default_page_to_edit', '3.5.0', "get_default_post_to_edit( 'page' )" );

		$page = get_default_post_to_edit();
		$page->post_type = 'page';
		return $page;
	}

	/** @see wp_create_thumbnail() */
	public static function wp_create_thumbnail( $file, $max_side, $deprecated = '' ) {
		_deprecated_function( 'wp_create_thumbnail', '3.5.0', 'image_resize()' );
		return apply_filters( 'wp_create_thumbnail', image_resize( $file, $max_side, $max_side ) );
	}

	/** @see wp_nav_menu_locations_meta_box() */
	public static function wp_nav_menu_locations_meta_box() {
		_deprecated_function( 'wp_nav_menu_locations_meta_box', '3.6.0' );
	}

	/** @see the_attachment_links() */
	public static function the_attachment_links( $id = false ) {
		_deprecated_function( 'the_attachment_links', '3.7.0' );
	}

	/** @see screen_icon() */
	public static function screen_icon() {
		_deprecated_function( 'screen_icon', '3.8.0' );
		echo get_screen_icon();
	}

	/** @see get_screen_icon() */
	public static function get_screen_icon() {
		_deprecated_function( 'get_screen_icon', '3.8.0' );
		return '<!-- Screen icons are no longer used as of WordPress 3.8. -->';
	}

	/** @see wp_dashboard_incoming_links_output() */
	public static function wp_dashboard_incoming_links_output() {}

	/** @see wp_dashboard_secondary_output() */
	public static function wp_dashboard_secondary_output() {}

	/** @see wp_dashboard_incoming_links() */
	public static function wp_dashboard_incoming_links() {}

	/** @see wp_dashboard_incoming_links_control() */
	public static function wp_dashboard_incoming_links_control() {}

	/** @see wp_dashboard_plugins() */
	public static function wp_dashboard_plugins() {}

	/** @see wp_dashboard_primary_control() */
	public static function wp_dashboard_primary_control() {}

	/** @see wp_dashboard_recent_comments_control() */
	public static function wp_dashboard_recent_comments_control() {}

	/** @see wp_dashboard_secondary() */
	public static function wp_dashboard_secondary() {}

	/** @see wp_dashboard_secondary_control() */
	public static function wp_dashboard_secondary_control() {}

	/** @see wp_dashboard_plugins_output() */
	public static function wp_dashboard_plugins_output( $rss, $args = array() ) {
		_deprecated_function( 'wp_dashboard_plugins_output', '4.8.0' );

		// Plugin feeds plus link to install them.
		$popular = fetch_feed( $args['url']['popular'] );

		if ( false === $plugin_slugs = get_transient( 'plugin_slugs' ) ) {
			$plugin_slugs = array_keys( get_plugins() );
			set_transient( 'plugin_slugs', $plugin_slugs, DAY_IN_SECONDS );
		}

		echo '<ul>';

		foreach ( array( $popular ) as $feed ) {
			if ( is_wp_error( $feed ) || ! $feed->get_item_quantity() )
				continue;

			$items = $feed->get_items(0, 5);

			// Pick a random, non-installed plugin.
			while ( true ) {
				// Abort this foreach loop iteration if there's no plugins left of this type.
				if ( 0 === count($items) )
					continue 2;

				$item_key = array_rand($items);
				$item = $items[$item_key];

				list($link, $frag) = explode( '#', $item->get_link() );

				$link = esc_url($link);
				if ( preg_match( '|/([^/]+?)/?$|', $link, $matches ) )
					$slug = $matches[1];
				else {
					unset( $items[$item_key] );
					continue;
				}

				// Is this random plugin's slug already installed? If so, try again.
				reset( $plugin_slugs );
				foreach ( $plugin_slugs as $plugin_slug ) {
					if ( str_starts_with( $plugin_slug, $slug ) ) {
						unset( $items[$item_key] );
						continue 2;
					}
				}

				// If we get to this point, then the random plugin isn't installed and we can stop the while().
				break;
			}

			// Eliminate some common badly formed plugin descriptions.
			while ( ( null !== $item_key = array_rand($items) ) && str_contains( $items[$item_key]->get_description(), 'Plugin Name:' ) )
				unset($items[$item_key]);

			if ( !isset($items[$item_key]) )
				continue;

			$raw_title = $item->get_title();

			$ilink = wp_nonce_url('plugin-install.php?tab=plugin-information&plugin=' . $slug, 'install-plugin_' . $slug) . '&amp;TB_iframe=true&amp;width=600&amp;height=800';
			echo '<li class="dashboard-news-plugin"><span>' . __( 'Popular Plugin' ) . ':</span> ' . esc_html( $raw_title ) .
				'&nbsp;<a href="' . $ilink . '" class="thickbox open-plugin-details-modal" aria-label="' .
				/* translators: %s: Plugin name. */
				esc_attr( sprintf( _x( 'Install %s', 'plugin' ), $raw_title ) ) . '">(' . __( 'Install' ) . ')</a></li>';

			$feed->__destruct();
			unset( $feed );
		}

		echo '</ul>';
	}

	/** @see _relocate_children() */
	public static function _relocate_children( $old_ID, $new_ID ) {
		_deprecated_function( '_relocate_children', '3.9.0' );
	}

	/** @see add_object_page() */
	public static function add_object_page( $page_title, $menu_title, $capability, $menu_slug, $callback = '', $icon_url = '') {
		_deprecated_function( 'add_object_page', '4.5.0', 'add_menu_page()' );

		global $_wp_last_object_menu;

		$_wp_last_object_menu++;

		return add_menu_page($page_title, $menu_title, $capability, $menu_slug, $callback, $icon_url, $_wp_last_object_menu);
	}

	/** @see add_utility_page() */
	public static function add_utility_page( $page_title, $menu_title, $capability, $menu_slug, $callback = '', $icon_url = '') {
		_deprecated_function( 'add_utility_page', '4.5.0', 'add_menu_page()' );

		global $_wp_last_utility_menu;

		$_wp_last_utility_menu++;

		return add_menu_page($page_title, $menu_title, $capability, $menu_slug, $callback, $icon_url, $_wp_last_utility_menu);
	}

	/** @see post_form_autocomplete_off() */
	public static function post_form_autocomplete_off() {
		global $is_safari, $is_chrome;

		_deprecated_function( 'post_form_autocomplete_off', '4.6.0' );

		if ( $is_safari || $is_chrome ) {
			echo ' autocomplete="off"';
		}
	}

	/** @see _wp_privacy_requests_screen_options() */
	public static function _wp_privacy_requests_screen_options() {
		_deprecated_function( '_wp_privacy_requests_screen_options', '5.3.0' );
	}

	/** @see image_attachment_fields_to_save() */
	public static function image_attachment_fields_to_save( $post, $attachment ) {
		_deprecated_function( 'image_attachment_fields_to_save', '6.0.0' );

		return $post;
	}

	/** @see delete_users_add_js() */
	public static function delete_users_add_js() {
		_deprecated_function( 'delete_users_add_js', '7.1.0' );
	}

	/** @see compression_test() */
	public static function compression_test() {
		_deprecated_function( 'compression_test', '7.2.0' );
	}

	/** @see wp_ajax_wp_compression_test() */
	public static function wp_ajax_wp_compression_test() {
		_deprecated_function( 'wp_ajax_wp_compression_test', '7.2.0' );
		wp_die( 0 );
	}

	/** @see options_permalink_add_js() */
	public static function options_permalink_add_js() {
		?>
	<script>
		jQuery( function() {
			jQuery('.permalink-structure input:radio').change(function() {
				if ( 'custom' == this.value )
					return;
				jQuery('#permalink_structure').val( this.value );
			});
			jQuery( '#permalink_structure' ).on( 'click input', function() {
				jQuery( '#custom_selection' ).prop( 'checked', true );
			});
		} );
	</script>
	<?php
	}

	/** @see wp_update_core() */
	public static function wp_update_core($current, $feedback = '') {
		_deprecated_function( 'wp_update_core', '3.7.0', 'new Core_Upgrader();' );

		if ( !empty($feedback) )
			add_filter('update_feedback', $feedback);

		require ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$upgrader = new Core_Upgrader();
		return $upgrader->upgrade($current);

	}

	/** @see wp_update_plugin() */
	public static function wp_update_plugin($plugin, $feedback = '') {
		_deprecated_function( 'wp_update_plugin', '3.7.0', 'new Plugin_Upgrader();' );

		if ( !empty($feedback) )
			add_filter('update_feedback', $feedback);

		require ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$upgrader = new Plugin_Upgrader();
		return $upgrader->upgrade($plugin);
	}

	/** @see wp_update_theme() */
	public static function wp_update_theme($theme, $feedback = '') {
		_deprecated_function( 'wp_update_theme', '3.7.0', 'new Theme_Upgrader();' );

		if ( !empty($feedback) )
			add_filter('update_feedback', $feedback);

		require ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$upgrader = new Theme_Upgrader();
		return $upgrader->upgrade($theme);
	}
}
