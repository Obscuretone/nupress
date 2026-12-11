<?php
/**
 * Implements functions declared in avatar.php.
 *
 * @package WordPress
 */

class WP_Blocks_Avatar_Functions {
	/** @see render_block_core_avatar() */
	public static function render_block_core_avatar( $attributes, $content, $block ) {
		$size               = $attributes['size'] ?? 96;
		$wrapper_attributes = get_block_wrapper_attributes();
		$border_attributes  = WP_Blocks_Avatar_Functions::get_block_core_avatar_border_attributes( $attributes );
		$shadow_styles      = WP_Style_Engine_Functions::wp_style_engine_get_styles( array( 'shadow' => $attributes['style']['shadow'] ?? null ) );

		// Class gets passed through `esc_attr` via `get_avatar`.
		$image_classes = ! empty( $border_attributes['class'] )
			? "wp-block-avatar__image {$border_attributes['class']}"
			: 'wp-block-avatar__image';

		// Unlike class, `get_avatar` doesn't filter the styles via `esc_attr`.
		// The style engine does pass the border and shadow styles through
		// `safecss_filter_attr` however.
		$image_css    = ( $border_attributes['style'] ?? '' ) . ( $shadow_styles['css'] ?? '' );
		$image_styles = ! empty( $image_css )
			? sprintf( ' style="%s"', WP_Formatting_Functions::esc_attr( $image_css ) )
			: '';

		if ( ! isset( $block->context['commentId'] ) ) {
			if ( isset( $attributes['userId'] ) ) {
				$author_id = $attributes['userId'];
			} elseif ( isset( $block->context['postId'] ) ) {
				$author_id = WP_Post_Functions::get_post_field( 'post_author', $block->context['postId'] );
			} else {
				$author_id = WP_Query_Functions::get_query_var( 'author' );
			}

			if ( empty( $author_id ) ) {
				return '';
			}

			$author_name = WP_Author_Template_Functions::get_the_author_meta( 'display_name', $author_id );
			// translators: %s: Author name.
			$alt          = sprintf( __( '%s Avatar' ), $author_name );
			$avatar_block = get_avatar(
				$author_id,
				$size,
				'',
				$alt,
				array(
					'extra_attr' => $image_styles,
					'class'      => $image_classes,
				)
			);
			if ( isset( $attributes['isLink'] ) && $attributes['isLink'] ) {
				$label = '';
				if ( '_blank' === $attributes['linkTarget'] ) {
					// translators: %s is the Author name.
					$label = 'aria-label="' . WP_Formatting_Functions::esc_attr( sprintf( __( '(%s author archive, opens in a new tab)' ), $author_name ) ) . '"';
				}
				// translators: 1: Author archive link. 2: Link target. %3$s Aria label. %4$s Avatar image.
				$avatar_block = sprintf( '<a href="%1$s" target="%2$s" %3$s class="wp-block-avatar__link">%4$s</a>', WP_Formatting_Functions::esc_url( WP_Author_Template_Functions::get_author_posts_url( $author_id ) ), WP_Formatting_Functions::esc_attr( $attributes['linkTarget'] ), $label, $avatar_block );
			}
			return sprintf( '<div %1$s>%2$s</div>', $wrapper_attributes, $avatar_block );
		}
		$comment = WP_Comment_Functions::get_comment( $block->context['commentId'] );
		if ( ! $comment ) {
			return '';
		}
		/* translators: %s: Author name. */
		$alt          = sprintf( __( '%s Avatar' ), $comment->comment_author );
		$avatar_block = get_avatar(
			$comment,
			$size,
			'',
			$alt,
			array(
				'extra_attr' => $image_styles,
				'class'      => $image_classes,
			)
		);
		if ( isset( $attributes['isLink'] ) && $attributes['isLink'] && isset( $comment->comment_author_url ) && '' !== $comment->comment_author_url ) {
			$label = '';
			if ( '_blank' === $attributes['linkTarget'] ) {
				// translators: %s: Comment author name.
				$label = 'aria-label="' . WP_Formatting_Functions::esc_attr( sprintf( __( '(%s website link, opens in a new tab)' ), $comment->comment_author ) ) . '"';
			}
			$avatar_block = sprintf( '<a href="%1$s" target="%2$s" %3$s class="wp-block-avatar__link">%4$s</a>', WP_Formatting_Functions::esc_url( $comment->comment_author_url ), WP_Formatting_Functions::esc_attr( $attributes['linkTarget'] ), $label, $avatar_block );
		}
		return sprintf( '<div %1$s>%2$s</div>', $wrapper_attributes, $avatar_block );
	}

	/** @see get_block_core_avatar_border_attributes() */
	public static function get_block_core_avatar_border_attributes( $attributes ) {
		$border_styles = array();
		$sides         = array( 'top', 'right', 'bottom', 'left' );

		// Border radius.
		if ( isset( $attributes['style']['border']['radius'] ) ) {
			$border_styles['radius'] = $attributes['style']['border']['radius'];
		}

		// Border style.
		if ( isset( $attributes['style']['border']['style'] ) ) {
			$border_styles['style'] = $attributes['style']['border']['style'];
		}

		// Border width.
		if ( isset( $attributes['style']['border']['width'] ) ) {
			$border_styles['width'] = $attributes['style']['border']['width'];
		}

		// Border color.
		$preset_color           = array_key_exists( 'borderColor', $attributes ) ? "var:preset|color|{$attributes['borderColor']}" : null;
		$custom_color           = $attributes['style']['border']['color'] ?? null;
		$border_styles['color'] = $preset_color ? $preset_color : $custom_color;

		// Individual border styles e.g. top, left etc.
		foreach ( $sides as $side ) {
			$border                 = $attributes['style']['border'][ $side ] ?? null;
			$border_styles[ $side ] = array(
				'color' => $border['color'] ?? null,
				'style' => $border['style'] ?? null,
				'width' => $border['width'] ?? null,
			);
		}

		$styles     = WP_Style_Engine_Functions::wp_style_engine_get_styles( array( 'border' => $border_styles ) );
		$attributes = array();
		if ( ! empty( $styles['classnames'] ) ) {
			$attributes['class'] = $styles['classnames'];
		}
		if ( ! empty( $styles['css'] ) ) {
			$attributes['style'] = $styles['css'];
		}
		return $attributes;
	}

	/** @see register_block_core_avatar() */
	public static function register_block_core_avatar() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/avatar',
			array(
				'render_callback' => 'render_block_core_avatar',
			)
		);
	}
}
