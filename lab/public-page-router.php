<?php
/** Resolves lab URLs to the private WordPress page scripts exposed to HTTP. */

final class WP_Lab_Page_Router {
	/** @return array{page: string, setup: string, service: string, path_info: string}|null */
	public static function resolve( string $request_uri, array $public_pages ): ?array {
		$pages = array();
		foreach ( $public_pages as $route ) {
			[ $url, $page, $setup, $service ] = array_pad( explode( ' ', $route, 4 ), 4, '' );
			$pages[ $url ] = array( 'page' => $page, 'setup' => '-' === $setup ? '' : $setup, 'service' => $service, 'path_info' => '' );
		}

		$path = explode( '?', $request_uri, 2 )[0];
		if ( preg_match( '~^/[_0-9A-Za-z-]+(/wp-(?:admin|includes|content)/.*|/wp-[a-z-]+\.php)$~D', $path, $child ) ) {
			$path = $child[1];
		}

		if ( str_ends_with( $path, '/' ) && isset( $pages[ $path . 'index.php' ] ) ) {
			$path .= 'index.php';
		}

		if ( isset( $pages[ $path ] ) ) {
			return $pages[ $path ];
		}

		if ( preg_match( '~^(/[^?]+?\.php)(/.*)?$~Di', $path, $parts ) ) {
			if ( ! isset( $pages[ $parts[1] ] ) ) {
				return null;
			}
			$page = $pages[ $parts[1] ];
			$page['path_info'] = $parts[2] ?? '';
			return $page;
		}

		return $pages['/index.php'];
	}
}
