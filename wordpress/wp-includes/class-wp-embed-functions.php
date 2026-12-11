<?php
/**
 * Implements functions declared in embed.php.
 *
 * @package WordPress
 */

class WP_Embed_Functions {
	/** @see wp_embed_register_handler() */
	public static function wp_embed_register_handler( $id, $regex, $callback, $priority = 10 ) {
		global $wp_embed;
		$wp_embed->register_handler( $id, $regex, $callback, $priority );
	}

	/** @see wp_embed_unregister_handler() */
	public static function wp_embed_unregister_handler( $id, $priority = 10 ) {
		global $wp_embed;
		$wp_embed->unregister_handler( $id, $priority );
	}

	/** @see wp_embed_defaults() */
	public static function wp_embed_defaults( $url = '' ) {
		if ( ! empty( $GLOBALS['content_width'] ) ) {
			$width = (int) $GLOBALS['content_width'];
		}

		if ( empty( $width ) ) {
			$width = 500;
		}

		$height = min( (int) ceil( $width * 1.5 ), 1000 );

		/**
		 * Filters the default array of embed dimensions.
		 *
		 * @since 2.9.0
		 *
		 * @param int[]  $size {
		 *     Indexed array of the embed width and height in pixels.
		 *
		 *     @type int $0 The embed width.
		 *     @type int $1 The embed height.
		 * }
		 * @param string $url  The URL that should be embedded.
		 */
		return apply_filters( 'embed_defaults', compact( 'width', 'height' ), $url );
	}

	/** @see wp_oembed_get() */
	public static function wp_oembed_get( $url, $args = '' ) {
		$oembed = _wp_oembed_get_object();
		return $oembed->get_html( $url, $args );
	}

	/** @see _wp_oembed_get_object() */
	public static function _wp_oembed_get_object() {
		static $wp_oembed = null;

		if ( is_null( $wp_oembed ) ) {
			$wp_oembed = new WP_oEmbed();
		}
		return $wp_oembed;
	}

	/** @see wp_oembed_add_provider() */
	public static function wp_oembed_add_provider( $format, $provider, $regex = false ) {
		if ( did_action( 'plugins_loaded' ) ) {
			$oembed                       = _wp_oembed_get_object();
			$oembed->providers[ $format ] = array( $provider, $regex );
		} else {
			WP_oEmbed::_add_provider_early( $format, $provider, $regex );
		}
	}

	/** @see wp_oembed_remove_provider() */
	public static function wp_oembed_remove_provider( $format ) {
		if ( did_action( 'plugins_loaded' ) ) {
			$oembed = _wp_oembed_get_object();

			if ( isset( $oembed->providers[ $format ] ) ) {
				unset( $oembed->providers[ $format ] );
				return true;
			}
		} else {
			WP_oEmbed::_remove_provider_early( $format );
		}

		return false;
	}

	/** @see wp_maybe_load_embeds() */
	public static function wp_maybe_load_embeds() {
		/**
		 * Filters whether to load the default embed handlers.
		 *
		 * Returning a falsey value will prevent loading the default embed handlers.
		 *
		 * @since 2.9.0
		 *
		 * @param bool $maybe_load_embeds Whether to load the embeds library. Default true.
		 */
		if ( ! apply_filters( 'load_default_embeds', true ) ) {
			return;
		}

		wp_embed_register_handler( 'youtube_embed_url', '#https?://(www\.)?youtube\.com/(?:v|embed)/([^/]+)#i', 'wp_embed_handler_youtube' );

		/**
		 * Filters the audio embed handler callback.
		 *
		 * @since 3.6.0
		 *
		 * @param callable $handler Audio embed handler callback function.
		 */
		wp_embed_register_handler( 'audio', '#^https?://.+?\.(' . implode( '|', wp_get_audio_extensions() ) . ')$#i', apply_filters( 'wp_audio_embed_handler', 'wp_embed_handler_audio' ), 9999 );

		/**
		 * Filters the video embed handler callback.
		 *
		 * @since 3.6.0
		 *
		 * @param callable $handler Video embed handler callback function.
		 */
		wp_embed_register_handler( 'video', '#^https?://.+?\.(' . implode( '|', wp_get_video_extensions() ) . ')$#i', apply_filters( 'wp_video_embed_handler', 'wp_embed_handler_video' ), 9999 );
	}

	/** @see wp_embed_handler_youtube() */
	public static function wp_embed_handler_youtube( $matches, $attr, $url, $rawattr ) {
		global $wp_embed;
		$embed = $wp_embed->autoembed( sprintf( 'https://youtube.com/watch?v=%s', urlencode( $matches[2] ) ) );

		/**
		 * Filters the YouTube embed output.
		 *
		 * @since 4.0.0
		 *
		 * @see wp_embed_handler_youtube()
		 *
		 * @param string $embed   YouTube embed output.
		 * @param array  $attr    An array of embed attributes.
		 * @param string $url     The original URL that was matched by the regex.
		 * @param array  $rawattr The original unmodified attributes.
		 */
		return apply_filters( 'wp_embed_handler_youtube', $embed, $attr, $url, $rawattr );
	}

	/** @see wp_embed_handler_audio() */
	public static function wp_embed_handler_audio( $matches, $attr, $url, $rawattr ) {
		$audio = sprintf( '[audio src="%s" /]', esc_url( $url ) );

		/**
		 * Filters the audio embed output.
		 *
		 * @since 3.6.0
		 *
		 * @param string $audio   Audio embed output.
		 * @param array  $attr    An array of embed attributes.
		 * @param string $url     The original URL that was matched by the regex.
		 * @param array  $rawattr The original unmodified attributes.
		 */
		return apply_filters( 'wp_embed_handler_audio', $audio, $attr, $url, $rawattr );
	}

	/** @see wp_embed_handler_video() */
	public static function wp_embed_handler_video( $matches, $attr, $url, $rawattr ) {
		$dimensions = '';
		if ( ! empty( $rawattr['width'] ) && ! empty( $rawattr['height'] ) ) {
			$dimensions .= sprintf( 'width="%d" ', (int) $rawattr['width'] );
			$dimensions .= sprintf( 'height="%d" ', (int) $rawattr['height'] );
		}
		$video = sprintf( '[video %s src="%s" /]', $dimensions, esc_url( $url ) );

		/**
		 * Filters the video embed output.
		 *
		 * @since 3.6.0
		 *
		 * @param string $video   Video embed output.
		 * @param array  $attr    An array of embed attributes.
		 * @param string $url     The original URL that was matched by the regex.
		 * @param array  $rawattr The original unmodified attributes.
		 */
		return apply_filters( 'wp_embed_handler_video', $video, $attr, $url, $rawattr );
	}

	/** @see wp_oembed_register_route() */
	public static function wp_oembed_register_route() {
		$controller = new WP_oEmbed_Controller();
		$controller->register_routes();
	}

	/** @see wp_oembed_add_discovery_links() */
	public static function wp_oembed_add_discovery_links() {
		if ( doing_action( 'wp_head' ) ) {
			// For back-compat, short-circuit if a plugin has removed the action at the original priority.
			if ( ! has_action( 'wp_head', 'wp_oembed_add_discovery_links', 10 ) ) {
				return;
			}

			// Prevent running again at the original priority.
			remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		}

		$output = '';

		if ( is_singular() && is_post_embeddable() ) {
			$output .= '<link rel="alternate" title="' . _x( 'oEmbed (JSON)', 'oEmbed resource link name' ) . '" type="application/json+oembed" href="' . esc_url( get_oembed_endpoint_url( get_permalink() ) ) . '" />' . "\n";

			if ( class_exists( 'SimpleXMLElement' ) ) {
				$output .= '<link rel="alternate" title="' . _x( 'oEmbed (XML)', 'oEmbed resource link name' ) . '" type="text/xml+oembed" href="' . esc_url( get_oembed_endpoint_url( get_permalink(), 'xml' ) ) . '" />' . "\n";
			}
		}

		/**
		 * Filters the oEmbed discovery links HTML.
		 *
		 * @since 4.4.0
		 *
		 * @param string $output HTML of the discovery links.
		 */
		echo apply_filters( 'oembed_discovery_links', $output );
	}

	/** @see wp_maybe_enqueue_oembed_host_js() */
	public static function wp_maybe_enqueue_oembed_host_js( $html ) {
		if (
			has_action( 'wp_head', 'wp_oembed_add_host_js' )
			&&
			preg_match( '/<blockquote\s[^>]*?wp-embedded-content/', $html )
		) {
			wp_enqueue_script( 'wp-embed' );
		}
		return $html;
	}

	/** @see get_post_embed_url() */
	public static function get_post_embed_url( $post = null ) {
		$post = get_post( $post );

		if ( ! $post ) {
			return false;
		}

		$embed_url     = trailingslashit( get_permalink( $post ) ) . user_trailingslashit( 'embed' );
		$path_conflict = get_page_by_path( str_replace( home_url(), '', $embed_url ), OBJECT, get_post_types( array( 'public' => true ) ) );

		if ( ! get_option( 'permalink_structure' ) || $path_conflict ) {
			$embed_url = add_query_arg( array( 'embed' => 'true' ), get_permalink( $post ) );
		}

		/**
		 * Filters the URL to embed a specific post.
		 *
		 * @since 4.4.0
		 *
		 * @param string  $embed_url The post embed URL.
		 * @param WP_Post $post      The corresponding post object.
		 */
		return sanitize_url( apply_filters( 'post_embed_url', $embed_url, $post ) );
	}

	/** @see get_oembed_endpoint_url() */
	public static function get_oembed_endpoint_url( $permalink = '', $format = 'json' ) {
		$url = rest_url( 'oembed/1.0/embed' );

		if ( '' !== $permalink ) {
			$url = add_query_arg(
				array(
					'url'    => urlencode( $permalink ),
					'format' => ( 'json' !== $format ) ? $format : false,
				),
				$url
			);
		}

		/**
		 * Filters the oEmbed endpoint URL.
		 *
		 * @since 4.4.0
		 *
		 * @param string $url       The URL to the oEmbed endpoint.
		 * @param string $permalink The permalink used for the `url` query arg.
		 * @param string $format    The requested response format.
		 */
		return apply_filters( 'oembed_endpoint_url', $url, $permalink, $format );
	}

	/** @see get_post_embed_html() */
	public static function get_post_embed_html( $width, $height, $post = null ) {
		$post = get_post( $post );

		if ( ! $post ) {
			return false;
		}

		$embed_url = get_post_embed_url( $post );

		$secret     = wp_generate_password( 10, false );
		$embed_url .= "#?secret={$secret}";

		$output = sprintf(
			'<blockquote class="wp-embedded-content" data-secret="%1$s"><a href="%2$s">%3$s</a></blockquote>',
			esc_attr( $secret ),
			esc_url( get_permalink( $post ) ),
			get_the_title( $post )
		);

		$output .= sprintf(
			'<iframe sandbox="allow-scripts" security="restricted" src="%1$s" width="%2$d" height="%3$d" title="%4$s" data-secret="%5$s" frameborder="0" marginwidth="0" marginheight="0" scrolling="no" class="wp-embedded-content"></iframe>',
			esc_url( $embed_url ),
			absint( $width ),
			absint( $height ),
			esc_attr(
				sprintf(
					/* translators: 1: Post title, 2: Site title. */
					__( '&#8220;%1$s&#8221; &#8212; %2$s' ),
					get_the_title( $post ),
					get_bloginfo( 'name' )
				)
			),
			esc_attr( $secret )
		);

		/*
		 * Note that the script must be placed after the <blockquote> and <iframe> due to a regexp parsing issue in
		 * `wp_filter_oembed_result()`. Because of the regex pattern starts with `|(<blockquote>.*?</blockquote>)?.*|`
		 * wherein the <blockquote> is marked as being optional, if it is not at the beginning of the string then the group
		 * will fail to match and everything will be matched by `.*` and not included in the group. This regex issue goes
		 * back to WordPress 4.4, so in order to not break older installs this script must come at the end.
		 */
		$js_path = '/js/wp-embed' . wp_scripts_get_suffix() . '.js';
		$output .= wp_get_inline_script_tag(
			trim( file_get_contents( ABSPATH . WPINC . $js_path ) ) . "\n//# sourceURL=" . esc_url_raw( includes_url( $js_path ) )
		);

		/**
		 * Filters the embed HTML output for a given post.
		 *
		 * @since 4.4.0
		 *
		 * @param string  $output The default iframe tag to display embedded content.
		 * @param WP_Post $post   Current post object.
		 * @param int     $width  Width of the response.
		 * @param int     $height Height of the response.
		 */
		return apply_filters( 'embed_html', $output, $post, $width, $height );
	}

	/** @see get_oembed_response_data() */
	public static function get_oembed_response_data( $post, $width ) {
		$post  = get_post( $post );
		$width = absint( $width );

		if ( ! $post ) {
			return false;
		}

		if ( ! is_post_publicly_viewable( $post ) ) {
			return false;
		}

		if ( ! is_post_embeddable( $post ) ) {
			return false;
		}

		/**
		 * Filters the allowed minimum and maximum widths for the oEmbed response.
		 *
		 * @since 4.4.0
		 *
		 * @param array $min_max_width {
		 *     Minimum and maximum widths for the oEmbed response.
		 *
		 *     @type int $min Minimum width. Default 200. Required.
		 *     @type int $max Maximum width. Default 600. Required.
		 * }
		 *
		 * @phpstan-param array{ min: positive-int, max: positive-int } $min_max_width
		 */
		$min_max_width = apply_filters(
			'oembed_min_max_width',
			array(
				'min' => 200,
				'max' => 600,
			)
		);

		$width  = clamp( $width, $min_max_width['min'], $min_max_width['max'] );
		$height = max( (int) ceil( $width / 16 * 9 ), 200 );

		$data = array(
			'version'       => '1.0',
			'provider_name' => get_bloginfo( 'name' ),
			'provider_url'  => get_home_url(),
			'author_name'   => get_bloginfo( 'name' ),
			'author_url'    => get_home_url(),
			'title'         => get_the_title( $post ),
			'type'          => 'link',
		);

		$author = get_userdata( $post->post_author );

		if ( $author ) {
			$data['author_name'] = $author->display_name;
			$data['author_url']  = get_author_posts_url( $author->ID );
		}

		/**
		 * Filters the oEmbed response data.
		 *
		 * @since 4.4.0
		 *
		 * @param array   $data   The response data.
		 * @param WP_Post $post   The post object.
		 * @param int     $width  The requested width.
		 * @param int     $height The calculated height.
		 */
		return apply_filters( 'oembed_response_data', $data, $post, $width, $height );
	}

	/** @see get_oembed_response_data_for_url() */
	public static function get_oembed_response_data_for_url( $url, $args ) {
		$switched_blog = false;

		if ( is_multisite() ) {
			$url_parts = wp_parse_args(
				wp_parse_url( $url ),
				array(
					'host' => '',
					'port' => null,
					'path' => '/',
				)
			);

			$qv = array(
				'domain'                 => $url_parts['host'] . ( $url_parts['port'] ? ':' . $url_parts['port'] : '' ),
				'path'                   => '/',
				'update_site_meta_cache' => false,
			);

			// In case of subdirectory configs, set the path.
			if ( ! is_subdomain_install() ) {
				$path = explode( '/', ltrim( $url_parts['path'], '/' ) );
				$path = reset( $path );

				if ( $path ) {
					$qv['path'] = get_network()->path . $path . '/';
				}
			}

			$sites = get_sites( $qv );
			$site  = reset( $sites );

			// Do not allow embeds for deleted/archived/spam sites.
			if ( ! empty( $site->deleted ) || ! empty( $site->spam ) || ! empty( $site->archived ) ) {
				return false;
			}

			if ( $site && get_current_blog_id() !== (int) $site->blog_id ) {
				switch_to_blog( (int) $site->blog_id );
				$switched_blog = true;
			}
		}

		$post_id = url_to_postid( $url );

		/** This filter is documented in wp-includes/class-wp-oembed-controller.php */
		$post_id = apply_filters( 'oembed_request_post_id', $post_id, $url );

		if ( ! $post_id ) {
			if ( $switched_blog ) {
				restore_current_blog();
			}

			return false;
		}

		$width = $args['width'] ?? 0;

		$data = get_oembed_response_data( $post_id, $width );

		if ( $switched_blog ) {
			restore_current_blog();
		}

		return $data ? (object) $data : false;
	}

	/** @see get_oembed_response_data_rich() */
	public static function get_oembed_response_data_rich( $data, $post, $width, $height ) {
		$data['width']  = absint( $width );
		$data['height'] = absint( $height );
		$data['type']   = 'rich';
		$data['html']   = get_post_embed_html( $width, $height, $post );

		// Add post thumbnail to response if available.
		$thumbnail_id = false;

		if ( has_post_thumbnail( $post->ID ) ) {
			$thumbnail_id = get_post_thumbnail_id( $post->ID );
		}

		if ( 'attachment' === get_post_type( $post ) ) {
			if ( wp_attachment_is_image( $post ) ) {
				$thumbnail_id = $post->ID;
			} elseif ( wp_attachment_is( 'video', $post ) ) {
				$thumbnail_id = get_post_thumbnail_id( $post );
				$data['type'] = 'video';
			}
		}

		if ( $thumbnail_id ) {
			$thumbnail_src = wp_get_attachment_image_src( $thumbnail_id, array( $width, 0 ) );

			if ( is_array( $thumbnail_src ) ) {
				$data['thumbnail_url']    = $thumbnail_src[0];
				$data['thumbnail_width']  = $thumbnail_src[1];
				$data['thumbnail_height'] = $thumbnail_src[2];
			}
		}

		return $data;
	}

	/** @see wp_oembed_ensure_format() */
	public static function wp_oembed_ensure_format( $format ) {
		if ( ! in_array( $format, array( 'json', 'xml' ), true ) ) {
			return 'json';
		}

		return $format;
	}

	/** @see _oembed_rest_pre_serve_request() */
	public static function _oembed_rest_pre_serve_request( $served, $result, $request, $server ) {
		$params = $request->get_params();

		if ( '/oembed/1.0/embed' !== $request->get_route() || 'GET' !== $request->get_method() ) {
			return $served;
		}

		if ( ! isset( $params['format'] ) || 'xml' !== $params['format'] ) {
			return $served;
		}

		// Embed links inside the request.
		$data = $server->response_to_data( $result, false );

		if ( ! class_exists( 'SimpleXMLElement' ) ) {
			status_header( 501 );
			die( get_status_header_desc( 501 ) );
		}

		$result = _oembed_create_xml( $data );

		// Bail if there's no XML.
		if ( ! $result ) {
			status_header( 501 );
			die( get_status_header_desc( 501 ) );
		}

		if ( ! headers_sent() ) {
			$server->send_header( 'Content-Type', 'text/xml; charset=' . get_option( 'blog_charset' ) );
		}

		echo $result;

		return true;
	}

	/** @see _oembed_create_xml() */
	public static function _oembed_create_xml( $data, $node = null ) {
		if ( ! is_array( $data ) || empty( $data ) ) {
			return false;
		}

		if ( null === $node ) {
			$node = new SimpleXMLElement( '<oembed></oembed>' );
		}

		foreach ( $data as $key => $value ) {
			if ( is_numeric( $key ) ) {
				$key = 'oembed';
			}

			if ( is_array( $value ) ) {
				$item = $node->addChild( $key );
				_oembed_create_xml( $value, $item );
			} else {
				$node->addChild( $key, esc_html( $value ) );
			}
		}

		return $node->asXML();
	}

	/** @see wp_filter_oembed_iframe_title_attribute() */
	public static function wp_filter_oembed_iframe_title_attribute( $result, $data, $url ) {
		if ( false === $result || ! in_array( $data->type, array( 'rich', 'video' ), true ) ) {
			return $result;
		}

		$title = ! empty( $data->title ) ? $data->title : '';

		$pattern = '`<iframe([^>]*)>`i';
		if ( preg_match( $pattern, $result, $matches ) ) {
			$attrs = wp_kses_hair( $matches[1], wp_allowed_protocols() );

			foreach ( $attrs as $attr => $item ) {
				$lower_attr = strtolower( $attr );
				if ( $lower_attr === $attr ) {
					continue;
				}
				if ( ! isset( $attrs[ $lower_attr ] ) ) {
					$attrs[ $lower_attr ] = $item;
					unset( $attrs[ $attr ] );
				}
			}
		}

		if ( ! empty( $attrs['title']['value'] ) ) {
			$title = $attrs['title']['value'];
		}

		/**
		 * Filters the title attribute of the given oEmbed HTML iframe.
		 *
		 * @since 5.2.0
		 *
		 * @param string $title  The title attribute.
		 * @param string $result The oEmbed HTML result.
		 * @param object $data   A data object result from an oEmbed provider.
		 * @param string $url    The URL of the content to be embedded.
		 */
		$title = apply_filters( 'oembed_iframe_title_attribute', $title, $result, $data, $url );

		if ( '' === $title ) {
			return $result;
		}

		if ( isset( $attrs['title'] ) ) {
			unset( $attrs['title'] );
			$attr_string = implode( ' ', wp_list_pluck( $attrs, 'whole' ) );
			$result      = str_replace( $matches[0], '<iframe ' . trim( $attr_string ) . '>', $result );
		}
		return str_ireplace( '<iframe ', sprintf( '<iframe title="%s" ', esc_attr( $title ) ), $result );
	}

	/** @see wp_filter_oembed_result() */
	public static function wp_filter_oembed_result( $result, $data, $url ) {
		if ( false === $result || ! in_array( $data->type, array( 'rich', 'video' ), true ) ) {
			return $result;
		}

		$wp_oembed = _wp_oembed_get_object();

		// Don't modify the HTML for trusted providers.
		if ( false !== $wp_oembed->get_provider( $url, array( 'discover' => false ) ) ) {
			return $result;
		}

		$allowed_html = array(
			'a'          => array(
				'href' => true,
			),
			'blockquote' => array(),
			'iframe'     => array(
				'src'          => true,
				'width'        => true,
				'height'       => true,
				'frameborder'  => true,
				'marginwidth'  => true,
				'marginheight' => true,
				'scrolling'    => true,
				'title'        => true,
			),
		);

		$html = wp_kses( $result, $allowed_html );

		preg_match( '|(<blockquote>.*?</blockquote>)?.*(<iframe.*?></iframe>)|ms', $html, $content );
		// We require at least the iframe to exist.
		if ( empty( $content[2] ) ) {
			return false;
		}
		$html = $content[1] . $content[2];

		preg_match( '/ src=([\'"])(.*?)\1/', $html, $results );

		if ( ! empty( $results ) ) {
			$secret = wp_generate_password( 10, false );

			$url = esc_url( "{$results[2]}#?secret=$secret" );
			$q   = $results[1];

			$html = str_replace( $results[0], ' src=' . $q . $url . $q . ' data-secret=' . $q . $secret . $q, $html );
			$html = str_replace( '<blockquote', "<blockquote data-secret=\"$secret\"", $html );
		}

		$allowed_html['blockquote']['data-secret'] = true;
		$allowed_html['iframe']['data-secret']     = true;

		$html = wp_kses( $html, $allowed_html );

		if ( ! empty( $content[1] ) ) {
			// We have a blockquote to fall back on. Hide the iframe by default.
			$html = str_replace( '<iframe', '<iframe style="position: absolute; visibility: hidden;"', $html );
			$html = str_replace( '<blockquote', '<blockquote class="wp-embedded-content"', $html );
		}

		$html = str_ireplace( '<iframe', '<iframe class="wp-embedded-content" sandbox="allow-scripts" security="restricted"', $html );

		return $html;
	}

	/** @see wp_embed_excerpt_more() */
	public static function wp_embed_excerpt_more( $more_string ) {
		if ( ! is_embed() ) {
			return $more_string;
		}

		$link = sprintf(
			'<a href="%1$s" class="wp-embed-more" target="_top">%2$s</a>',
			esc_url( get_permalink() ),
			/* translators: %s: Post title. */
			sprintf( __( 'Continue reading %s' ), '<span class="screen-reader-text">' . get_the_title() . '</span>' )
		);
		return ' &hellip; ' . $link;
	}

	/** @see the_excerpt_embed() */
	public static function the_excerpt_embed() {
		$output = get_the_excerpt();

		/**
		 * Filters the post excerpt for the embed template.
		 *
		 * @since 4.4.0
		 *
		 * @param string $output The current post excerpt.
		 */
		echo apply_filters( 'the_excerpt_embed', $output );
	}

	/** @see wp_embed_excerpt_attachment() */
	public static function wp_embed_excerpt_attachment( $content ) {
		if ( is_attachment() ) {
			return prepend_attachment( '' );
		}

		return $content;
	}

	/** @see enqueue_embed_scripts() */
	public static function enqueue_embed_scripts() {

		/**
		 * Fires when scripts and styles are enqueued for the embed iframe.
		 *
		 * @since 4.4.0
		 */
		do_action( 'enqueue_embed_scripts' );
	}

	/** @see wp_enqueue_embed_styles() */
	public static function wp_enqueue_embed_styles() {
		// Back-compat for plugins that disable functionality by unhooking this action.
		if ( ! has_action( 'embed_head', 'print_embed_styles' ) ) {
			return;
		}
		remove_action( 'embed_head', 'print_embed_styles' );

		$suffix = wp_scripts_get_suffix();
		$handle = 'wp-embed-template';
		wp_register_style( $handle, false );
		wp_add_inline_style( $handle, file_get_contents( ABSPATH . WPINC . "/css/wp-embed-template$suffix.css" ) );
		wp_enqueue_style( $handle );
	}

	/** @see print_embed_scripts() */
	public static function print_embed_scripts() {
		$js_path = '/js/wp-embed-template' . wp_scripts_get_suffix() . '.js';
		wp_print_inline_script_tag(
			trim( file_get_contents( ABSPATH . WPINC . $js_path ) ) . "\n//# sourceURL=" . esc_url_raw( includes_url( $js_path ) )
		);
	}

	/** @see _oembed_filter_feed_content() */
	public static function _oembed_filter_feed_content( $content ) {
		$p = new WP_HTML_Tag_Processor( $content );
		while ( $p->next_tag( array( 'tag_name' => 'iframe' ) ) ) {
			if ( $p->has_class( 'wp-embedded-content' ) ) {
				$p->remove_attribute( 'style' );
			}
		}
		return $p->get_updated_html();
	}

	/** @see wp_filter_pre_oembed_result() */
	public static function wp_filter_pre_oembed_result( $result, $url, $args ) {
		$data = get_oembed_response_data_for_url( $url, $args );

		if ( $data ) {
			return _wp_oembed_get_object()->data2html( $data, $url );
		}

		return $result;
	}

	/** @see wp_oembed_add_host_js() */
	public static function wp_oembed_add_host_js() {}

	/** @see the_embed_site_title() */
	public static function the_embed_site_title(): void {
		$fallback_icon_url = includes_url( 'images/w-logo-gray-white-bg.svg' );
		$site_icon_url     = get_site_icon_url( 32, $fallback_icon_url );

		$icon_img = '';
		if ( $site_icon_url ) {
			$site_icon_url_2x = get_site_icon_url( 64, $fallback_icon_url );
			$srcset           = ( $site_icon_url_2x && $site_icon_url !== $site_icon_url_2x ) ? sprintf( ' srcset="%s 2x"', esc_url( $site_icon_url_2x ) ) : '';
			$icon_img         = sprintf(
				'<img src="%s"%s width="32" height="32" alt="" class="wp-embed-site-icon" />',
				esc_url( $site_icon_url ),
				$srcset
			);
		}

		$site_title = sprintf(
			'<a href="%s" target="_top">%s<span>%s</span></a>',
			esc_url( home_url() ),
			$icon_img,
			esc_html( get_bloginfo( 'name' ) )
		);

		$site_title = '<div class="wp-embed-site-title">' . $site_title . '</div>';

		/**
		 * Filters the site title HTML in the embed footer.
		 *
		 * @since 4.4.0
		 *
		 * @param string $site_title The site title HTML.
		 */
		echo apply_filters( 'embed_site_title_html', $site_title );
	}

	/** @see print_embed_comments_button() */
	public static function print_embed_comments_button() {
		if ( is_404() || ! ( get_comments_number() || comments_open() ) ) {
			return;
		}
		?>
	<div class="wp-embed-comments">
		<a href="<?php comments_link(); ?>" target="_top">
			<span class="dashicons dashicons-admin-comments"></span>
			<?php
				printf(
					/* translators: %s: Number of comments. */
					_n(
						'%s <span class="screen-reader-text">Comment</span>',
						'%s <span class="screen-reader-text">Comments</span>',
						get_comments_number()
					),
					number_format_i18n( get_comments_number() )
				);
				?>
		</a>
	</div>
	<?php
	}

	/** @see print_embed_sharing_button() */
	public static function print_embed_sharing_button() {
		if ( is_404() ) {
			return;
		}
		?>
	<div class="wp-embed-share">
		<button type="button" class="wp-embed-share-dialog-open" aria-label="<?php esc_attr_e( 'Open sharing dialog' ); ?>">
			<span class="dashicons dashicons-share"></span>
		</button>
	</div>
	<?php
	}

	/** @see print_embed_sharing_dialog() */
	public static function print_embed_sharing_dialog() {
		if ( is_404() ) {
			return;
		}

		$unique_suffix            = get_the_ID() . '-' . wp_rand();
		$share_tab_wordpress_id   = 'wp-embed-share-tab-wordpress-' . $unique_suffix;
		$share_tab_html_id        = 'wp-embed-share-tab-html-' . $unique_suffix;
		$description_wordpress_id = 'wp-embed-share-description-wordpress-' . $unique_suffix;
		$description_html_id      = 'wp-embed-share-description-html-' . $unique_suffix;
		?>
	<div class="wp-embed-share-dialog hidden" role="dialog" aria-label="<?php esc_attr_e( 'Sharing options' ); ?>">
		<div class="wp-embed-share-dialog-content">
			<div class="wp-embed-share-dialog-text">
				<ul class="wp-embed-share-tabs" role="tablist">
					<li class="wp-embed-share-tab-button wp-embed-share-tab-button-wordpress" role="presentation">
						<button type="button" role="tab" aria-controls="<?php echo $share_tab_wordpress_id; ?>" aria-selected="true" tabindex="0"><?php esc_html_e( 'WordPress Embed' ); ?></button>
					</li>
					<li class="wp-embed-share-tab-button wp-embed-share-tab-button-html" role="presentation">
						<button type="button" role="tab" aria-controls="<?php echo $share_tab_html_id; ?>" aria-selected="false" tabindex="-1"><?php esc_html_e( 'HTML Embed' ); ?></button>
					</li>
				</ul>
				<div id="<?php echo $share_tab_wordpress_id; ?>" class="wp-embed-share-tab" role="tabpanel" aria-hidden="false">
					<input type="text" value="<?php the_permalink(); ?>" class="wp-embed-share-input" aria-label="<?php esc_attr_e( 'URL' ); ?>" aria-describedby="<?php echo $description_wordpress_id; ?>" tabindex="0" readonly/>

					<p class="wp-embed-share-description" id="<?php echo $description_wordpress_id; ?>">
						<?php _e( 'Copy and paste this URL into your WordPress site to embed' ); ?>
					</p>
				</div>
				<div id="<?php echo $share_tab_html_id; ?>" class="wp-embed-share-tab" role="tabpanel" aria-hidden="true">
					<textarea class="wp-embed-share-input" aria-label="<?php esc_attr_e( 'HTML' ); ?>" aria-describedby="<?php echo $description_html_id; ?>" tabindex="0" readonly><?php echo esc_textarea( get_post_embed_html( 600, 400 ) ); ?></textarea>

					<p class="wp-embed-share-description" id="<?php echo $description_html_id; ?>">
						<?php _e( 'Copy and paste this code into your site to embed' ); ?>
					</p>
				</div>
			</div>

			<button type="button" class="wp-embed-share-dialog-close" aria-label="<?php esc_attr_e( 'Close sharing dialog' ); ?>">
				<span class="dashicons dashicons-no"></span>
			</button>
		</div>
	</div>
	<?php
	}
}
