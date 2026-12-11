<?php
/**
 * Implements functions declared in rss.php.
 *
 * @package WordPress
 */

class WP_Blocks_Rss_Functions {
	/** @see render_block_core_rss() */
	public static function render_block_core_rss( $attributes ) {
		$feed_url = $attributes['feedURL'] ?? null;
		if ( ! is_string( $feed_url ) ) {
			return '';
		}

		if ( in_array( WP_Formatting_Functions::untrailingslashit( $feed_url ), array( WP_Link_Template_Functions::site_url(), WP_Link_Template_Functions::home_url() ), true ) ) {
			return '<div class="components-placeholder"><div class="notice notice-error">' . __( 'Adding an RSS feed to this site’s homepage is not supported, as it could lead to a loop that slows down your site. Try using another block, like the <strong>Latest Posts</strong> block, to list posts from the site.' ) . '</div></div>';
		}

		$rss = WP_Feed_Functions::fetch_feed( $feed_url );

		if ( WP_Load_Functions::is_wp_error( $rss ) ) {
			return '<div class="components-placeholder"><div class="notice notice-error"><strong>' . __( 'RSS Error:' ) . '</strong> ' . WP_Formatting_Functions::esc_html( $rss->get_error_message() ) . '</div></div>';
		}

		if ( ! $rss->get_item_quantity() ) {
			return '<div class="components-placeholder"><div class="notice notice-error">' . __( 'An error has occurred, which probably means the feed is down. Try again later.' ) . '</div></div>';
		}

		$rss_items  = $rss->get_items( 0, $attributes['itemsToShow'] );
		$list_items = '';

		$open_in_new_tab = ! empty( $attributes['openInNewTab'] );
		$rel_attr        = $attributes['rel'] ?? null;
		$rel             = is_string( $rel_attr ) && '' !== $rel_attr ? trim( $rel_attr ) : '';

		$link_attributes = '';

		if ( $open_in_new_tab ) {
			$link_attributes .= ' target="_blank"';
		}

		if ( '' !== $rel ) {
			$link_attributes .= ' rel="' . WP_Formatting_Functions::esc_attr( $rel ) . '"';
		}

		foreach ( $rss_items as $item ) {
			$title = WP_Formatting_Functions::esc_html( trim( strip_tags( html_entity_decode( $item->get_title() ) ) ) );

			if ( empty( $title ) ) {
				$title = __( '(no title)' );
			}
			$link = $item->get_link();
			$link = WP_Formatting_Functions::esc_url( $link );

			if ( $link ) {
				$title = "<a href='{$link}'{$link_attributes}>{$title}</a>";
			}
			$title = "<div class='wp-block-rss__item-title'>{$title}</div>";

			$date_markup = '';
			if ( ! empty( $attributes['displayDate'] ) ) {
				$timestamp = $item->get_date( 'U' );

				if ( $timestamp ) {
					$gmt_offset = WP_Option_Functions::get_option( 'gmt_offset' );
					$timestamp += (int) ( (float) $gmt_offset * HOUR_IN_SECONDS );

					$date_markup = sprintf(
						'<time datetime="%1$s" class="wp-block-rss__item-publish-date">%2$s</time> ',
						WP_Formatting_Functions::esc_attr( WP_Functions_Functions::date_i18n( 'c', $timestamp ) ),
						WP_Formatting_Functions::esc_html( WP_Functions_Functions::date_i18n( WP_Option_Functions::get_option( 'date_format' ), $timestamp ) )
					);
				}
			}

			$author = '';
			if ( $attributes['displayAuthor'] ) {
				$author = $item->get_author();
				if ( is_object( $author ) ) {
					$author = $author->get_name();
					if ( ! empty( $author ) ) {
						$author = '<span class="wp-block-rss__item-author">' . sprintf(
							/* translators: byline. %s: author. */
							__( 'by %s' ),
							WP_Formatting_Functions::esc_html( strip_tags( $author ) )
						) . '</span>';
					}
				}
			}

			$excerpt     = '';
			$description = $item->get_description();
			if ( $attributes['displayExcerpt'] && ! empty( $description ) ) {
				$excerpt = html_entity_decode( $description, ENT_QUOTES, WP_Option_Functions::get_option( 'blog_charset' ) );
				$excerpt = WP_Formatting_Functions::esc_attr( WP_Formatting_Functions::wp_trim_words( $excerpt, $attributes['excerptLength'], ' [&hellip;]' ) );

				// Change existing [...] to [&hellip;].
				if ( str_ends_with( $excerpt, '[...]' ) ) {
					$excerpt = substr( $excerpt, 0, -5 ) . '[&hellip;]';
				}

				$excerpt = '<div class="wp-block-rss__item-excerpt">' . WP_Formatting_Functions::esc_html( $excerpt ) . '</div>';
			}

			$list_items .= "<li class='wp-block-rss__item'>{$title}{$date_markup}{$author}{$excerpt}</li>";
		}

		$classnames = array();
		if ( isset( $attributes['blockLayout'] ) && 'grid' === $attributes['blockLayout'] ) {
			$classnames[] = 'is-grid';
		}
		if ( isset( $attributes['columns'] ) && 'grid' === $attributes['blockLayout'] ) {
			$classnames[] = 'columns-' . $attributes['columns'];
		}
		if ( $attributes['displayDate'] ) {
			$classnames[] = 'has-dates';
		}
		if ( $attributes['displayAuthor'] ) {
			$classnames[] = 'has-authors';
		}
		if ( $attributes['displayExcerpt'] ) {
			$classnames[] = 'has-excerpts';
		}

		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => implode( ' ', $classnames ) ) );

		return sprintf( '<ul %s>%s</ul>', $wrapper_attributes, $list_items );
	}

	/** @see register_block_core_rss() */
	public static function register_block_core_rss() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/rss',
			array(
				'render_callback' => 'render_block_core_rss',
			)
		);
	}
}
