<?php
/** Resolves lab URLs to the private WordPress page scripts exposed to HTTP. */

final class WP_Lab_Page_Router {
	/** @return array{page: string, path_info: string}|null */
	public static function resolve( string $request_uri, array $public_pages ): ?array {
		$pages = array();
		foreach ( $public_pages as $route ) {
			[ $url, $page ] = explode( ' ', $route, 2 );
			$pages[ $url ] = $page;
		}

		$path = explode( '?', $request_uri, 2 )[0];
		if ( preg_match( '~^/[_0-9A-Za-z-]+(/wp-(?:admin|includes|content)/.*|/wp-[a-z-]+\.php)$~D', $path, $child ) ) {
			$path = $child[1];
		}

		if ( str_ends_with( $path, '/' ) && isset( $pages[ $path . 'index.php' ] ) ) {
			$path .= 'index.php';
		}

		if ( isset( $pages[ $path ] ) ) {
			return array( 'page' => $pages[ $path ], 'path_info' => '' );
		}

		if ( preg_match( '~^(/[^?]+?\.php)(/.*)?$~Di', $path, $parts ) ) {
			if ( ! isset( $pages[ $parts[1] ] ) ) {
				return null;
			}
			return array( 'page' => $pages[ $parts[1] ], 'path_info' => $parts[2] ?? '' );
		}

		return array( 'page' => 'index.php', 'path_info' => '' );
	}
}
