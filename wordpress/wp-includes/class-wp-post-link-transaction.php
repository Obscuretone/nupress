<?php
/**
 * Post enclosure and trackback operations.
 *
 * @package WordPress
 */

class WP_Post_Link_Transaction {
	public static function update_enclosures( $wpdb, $content, $post ) {
		// @todo Tidy this code and make the debug code optional.
		require_once ABSPATH . WPINC . '/class-IXR.php';

		$post = \get_post( $post );
		if ( ! $post ) {
			return false;
		}

		if ( null === $content ) {
			$content = $post->post_content;
		}

		$post_links = array();

		$pung = WP_Post_Functions::get_enclosed( $post->ID );

		$post_links_temp = WP_Functions_Functions::wp_extract_urls( $content );

		foreach ( $pung as $link_test ) {
			// Link is no longer in post.
			if ( ! in_array( $link_test, $post_links_temp, true ) ) {
				$mids = WP_Metadata_Gateway::find_enclosure_ids( $wpdb, $post->ID, $link_test );
				foreach ( $mids as $mid ) {
					\delete_metadata_by_mid( 'post', $mid );
				}
			}
		}

		foreach ( (array) $post_links_temp as $link_test ) {
			// If we haven't pung it already.
			if ( ! in_array( $link_test, $pung, true ) ) {
				$test = parse_url( $link_test );
				if ( false === $test ) {
					continue;
				}
				if ( isset( $test['query'] ) ) {
					$post_links[] = $link_test;
				} elseif ( isset( $test['path'] ) && ( '/' !== $test['path'] ) && ( '' !== $test['path'] ) ) {
					$post_links[] = $link_test;
				}
			}
		}

		/**
		 * Filters the list of enclosure links before querying the database.
		 *
		 * Allows for the addition and/or removal of potential enclosures to save
		 * to postmeta before checking the database for existing enclosures.
		 *
		 * @since 4.4.0
		 *
		 * @param string[] $post_links An array of enclosure links.
		 * @param int      $post_id    Post ID.
		 */
		$post_links = apply_filters( 'enclosure_links', $post_links, $post->ID );

		foreach ( (array) $post_links as $url ) {
			$url = WP_Canonical_Functions::strip_fragment_from_url( $url );

			if ( '' !== $url && ! WP_Metadata_Gateway::has_enclosure( $wpdb, $post->ID, $url ) ) {

				$headers = WP_Functions_Functions::wp_get_http_headers( $url );
				if ( $headers ) {
					$len           = (int) ( $headers['Content-Length'] ?? 0 );
					$type          = $headers['Content-Type'] ?? '';
					$allowed_types = array( 'video', 'audio' );

					// Check to see if we can figure out the mime type from the extension.
					$url_parts = parse_url( $url );
					if ( false !== $url_parts && ! empty( $url_parts['path'] ) ) {
						$extension = pathinfo( $url_parts['path'], PATHINFO_EXTENSION );
						if ( ! empty( $extension ) ) {
							foreach ( WP_Functions_Functions::wp_get_mime_types() as $exts => $mime ) {
								if ( preg_match( '!^(' . $exts . ')$!i', $extension ) ) {
									$type = $mime;
									break;
								}
							}
						}
					}

					if ( in_array( substr( $type, 0, strpos( $type, '/' ) ), $allowed_types, true ) ) {
						WP_Post_Functions::add_post_meta( $post->ID, 'enclosure', "$url\n$len\n$mime\n" );
					}
				}
			}
		}
	}

	public static function process_trackbacks( $wpdb, $post ) {
		$post = \get_post( $post );

		if ( ! $post ) {
			return false;
		}

		$to_ping = WP_Post_Functions::get_to_ping( $post );
		$pinged  = WP_Post_Functions::get_pung( $post );

		if ( empty( $to_ping ) ) {
			WP_Post_Gateway::clear_pending_pings( $wpdb, $post->ID );
			return;
		}

		if ( empty( $post->post_excerpt ) ) {
			/** This filter is documented in wp-includes/post-template.php */
			$excerpt = apply_filters( 'the_content', $post->post_content );
		} else {
			/** This filter is documented in wp-includes/post-template.php */
			$excerpt = apply_filters( 'the_excerpt', $post->post_excerpt );
		}

		$excerpt = str_replace( ']]>', ']]&gt;', $excerpt );
		$excerpt = WP_Formatting_Functions::wp_html_excerpt( $excerpt, 252, '&#8230;' );

		/** This filter is documented in wp-includes/post-template.php */
		$post_title = apply_filters( 'the_title', $post->post_title, $post->ID );
		$post_title = strip_tags( $post_title );

		foreach ( (array) $to_ping as $tb_ping ) {
			$tb_ping = trim( $tb_ping );
			if ( ! in_array( $tb_ping, $pinged, true ) ) {
				self::send_trackback( $wpdb, $tb_ping, $post_title, $excerpt, $post->ID );
				$pinged[] = $tb_ping;
			} else {
				WP_Post_Gateway::remove_pending_ping( $wpdb, $post->ID, $tb_ping );
			}
		}
	}

	public static function send_trackback( $wpdb, $trackback_url, $title, $excerpt, $post_id ) {
		if ( empty( $trackback_url ) ) {
			return null;
		}

		$options            = array();
		$options['timeout'] = 10;
		$options['body']    = array(
			'title'     => $title,
			'url'       => WP_Link_Template_Functions::get_permalink( $post_id ),
			'blog_name' => \get_option( 'blogname' ),
			'excerpt'   => $excerpt,
		);

		$response = WP_HTTP_Functions::wp_safe_remote_post( $trackback_url, $options );

		if ( WP_Load_Functions::is_wp_error( $response ) ) {
			return null;
		}

		WP_Post_Gateway::append_sent_ping( $wpdb, $post_id, $trackback_url );
		return WP_Post_Gateway::remove_pending_ping( $wpdb, $post_id, $trackback_url );
	}

	public static function add_ping( &$wpdb, &$wp_dependency_post, &$_wp_suspend_cache_invalidation, $post, $uri ) {
		$post = WP_Post_Functions::get_post( $wp_dependency_post, $post );

		if ( ! $post ) {
			return false;
		}

		$pung = trim( $post->pinged );
		$pung = preg_split( '/\s/', $pung );

		if ( is_array( $uri ) ) {
			$pung = array_merge( $pung, $uri );
		} else {
			$pung[] = $uri;
		}
		$new = implode( "\n", $pung );

		/**
		 * Filters the new ping URL to add for the given post.
		 *
		 * @since 2.0.0
		 *
		 * @param string $new New ping URL to add.
		 */
		$new = apply_filters( 'add_ping', $new );

		$return = WP_Post_Gateway::update( $wpdb, $post->ID, array( 'pinged' => $new ) );
		WP_Post_Functions::clean_post_cache( $_wp_suspend_cache_invalidation, $wp_dependency_post, $post->ID );
		return $return;
	}
}
