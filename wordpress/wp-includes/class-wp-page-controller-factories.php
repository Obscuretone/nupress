<?php
/**
 * Composes WordPress controllers at their page entry points.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Page_Controller_Factories {
	public static function for_page( string $page, string $id, ?Closure $resolve = null ): Closure {
		return $resolve?->__invoke( $page ) ?? self::get( $id );
	}

	public static function get( string $id ): Closure {
		static $factories = null;
		$factories ??= self::factories();

		return $factories[ $id ] ?? throw new InvalidArgumentException( "Unknown page controller: $id" );
	}

	/** @return array<string, Closure> */
	private static function factories(): array {
		return array(
			'activate'      => static fn ( array $query, array $post, array $cookies, string $cookie_name, string $cookie_path ) =>
				new WP_Activate_Page_Controller( $query, $post, $cookies, $cookie_name, $cookie_path, \wpmu_activate_signup( ... ) ),
			'comments-post' => static fn ( array &$post ) =>
				new WP_Comments_Post_Page_Controller( $post, WP_Comment_Functions::wp_handle_comment_submission( ... ), wp_get_current_user( ... ) ),
			'links-opml'    => static fn ( array $query ) =>
				new WP_Links_Opml_Page_Controller( $query, WP_Category_Functions::get_categories( ... ), get_bookmarks( ... ) ),
			'post-by-email' => static fn ( $interval ) => new WP_Mail_Page_Controller( $interval, WP_Mail_Factory::create_pop3( ... ) ),
			'signup'        => static fn ( array &$post ) => new WP_Signup_Page_Controller( $post ),
			'trackback'     => static fn ( array $query, array $post, string $request_uri ) =>
				new WP_Trackback_Page_Controller( $query, $post, $request_uri, WP_Page_Wp_Trackback_Functions::trackback_response( ... ) ),
			'xmlrpc'        => static fn () => new WP_Xmlrpc_Page_Controller( \get_option( ... ), WP_XMLRPC_Factory::create_server( ... ) ),
		);
	}
}
