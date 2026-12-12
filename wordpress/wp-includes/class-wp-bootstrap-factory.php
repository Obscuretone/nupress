<?php
/**
 * Constructs shared request and core services during WordPress bootstrap.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Bootstrap_Factory {
	public static function create_request_environment( array $providers ): WP_Request_Environment {
		return new WP_Request_Environment( $providers );
	}

	public static function create_list_table_state( WP_Request_Environment $request, callable $get, callable $has, callable $unset ): WP_List_Table_State {
		return new WP_List_Table_State( $request, $get, $has, $unset );
	}

	public static function create_embed(): WP_Embed {
		return new WP_Embed( _wp_compose_instance_dependencies( array( '@request', 'shortcode_tags' ) ) );
	}

	public static function create_rewrite(): WP_Rewrite {
		return new WP_Rewrite( _wp_compose_instance_dependencies( array( 'wp', 'wpdb' ) ) );
	}

	public static function create_application(): WP {
		return new WP( _wp_compose_instance_dependencies( array( '@bind', '@request', '@set', 'wp_query', 'wp_rewrite', 'wp_the_query' ) ) );
	}

	public static function create_widget_factory(): WP_Widget_Factory {
		return new WP_Widget_Factory( _wp_compose_instance_dependencies( array( 'wp_registered_widgets' ) ) );
	}

	public static function create_scripts(): WP_Scripts {
		return new WP_Scripts();
	}

	public static function create_locale(): WP_Locale {
		return new WP_Locale( _wp_compose_instance_dependencies( array( '@has', '@read', '@set' ) ) );
	}

	public static function create_textdomain_registry(): WP_Textdomain_Registry {
		return new WP_Textdomain_Registry();
	}

	public static function create_locale_switcher(): WP_Locale_Switcher {
		return new WP_Locale_Switcher( _wp_compose_instance_dependencies( array( 'l10n', 'phpmailer', 'wp_locale' ) ) );
	}

	public static function create_styles(): WP_Styles {
		return new WP_Styles();
	}

	public static function create_hook(): WP_Hook {
		return new WP_Hook();
	}
}
