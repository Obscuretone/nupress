<?php
/**
 * Implements functions declared in post-featured-image.php.
 *
 * @package WordPress
 */

class WP_Blocks_Post_Featured_Image_Functions {
	/** @see render_block_core_post_featured_image() */
	public static function render_block_core_post_featured_image( $attributes, $content, $block, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		if ( ! isset( $block->context['postId'] ) ) {
			return '';
		}
		$post_ID = $block->context['postId'];

		$is_link        = isset( $attributes['isLink'] ) && $attributes['isLink'];
		$size_slug      = $attributes['sizeSlug'] ?? 'post-thumbnail';
		$attr           = WP_Blocks_Post_Featured_Image_Functions::get_block_core_post_featured_image_border_attributes( $attributes );
		$overlay_markup = WP_Blocks_Post_Featured_Image_Functions::get_block_core_post_featured_image_overlay_element_markup( $attributes );

		if ( $is_link ) {
			$title = WP_Post_Template_Functions::get_the_title( $post_ID );
			if ( $title ) {
				$attr['alt'] = trim( strip_tags( $title ) );
			} else {
				$attr['alt'] = sprintf(
					// translators: %d is the post ID.
					__( 'Untitled post %d' ),
					$post_ID
				);
			}
		}

		$extra_styles = '';
		$has_width    = array_key_exists( 'width', $attributes ) && null !== $attributes['width'] && '' !== $attributes['width'];
		$has_height   = array_key_exists( 'height', $attributes ) && null !== $attributes['height'] && '' !== $attributes['height'];

		if ( ! empty( $attributes['aspectRatio'] ) ) {
			// If there's no non-default value set, let the image's width and height attributes determine its intrinsic aspect ratio.
			if ( 'auto' !== $attributes['aspectRatio'] ) {
				$extra_styles .= WP_Formatting_Functions::esc_attr( WP_Kses_Functions::safecss_filter_attr( 'aspect-ratio:' . $attributes['aspectRatio'] ) ) . ';';
			}
			$extra_styles .= 'width:100%;';
		}

		if ( $has_height ) {
			$extra_styles .= WP_Formatting_Functions::esc_attr( WP_Kses_Functions::safecss_filter_attr( 'height:' . $attributes['height'] ) ) . ';';
		} elseif ( $has_width ) {
			$extra_styles .= 'height:auto;';
		}

		if ( $has_width ) {
			$extra_styles .= WP_Formatting_Functions::esc_attr( WP_Kses_Functions::safecss_filter_attr( 'width:' . $attributes['width'] ) ) . ';';
		}

		if ( ! empty( $attributes['scale'] ) ) {
			$extra_styles .= WP_Formatting_Functions::esc_attr( WP_Kses_Functions::safecss_filter_attr( 'object-fit:' . $attributes['scale'] ) ) . ';';
		}
		if ( ! empty( $attributes['style']['shadow'] ) ) {
			$shadow_styles = WP_Style_Engine_Functions::wp_style_engine_get_styles( array( 'shadow' => $attributes['style']['shadow'] ) );

			if ( ! empty( $shadow_styles['css'] ) ) {
				$extra_styles .= $shadow_styles['css'];
			}
		}

		if ( ! empty( $extra_styles ) ) {
			$attr['style'] = empty( $attr['style'] ) ? $extra_styles : $attr['style'] . $extra_styles;
		}

		$featured_image = WP_Post_Thumbnail_Template_Functions::get_the_post_thumbnail( $post_ID, $size_slug, $attr );

		// Get the first image from the post.
		if ( $attributes['useFirstImageFromPost'] && ! $featured_image ) {
			$content_post = \get_post( $post_ID );
			$content      = $content_post->post_content;
			$processor    = $create_processor( $content );

			/*
			 * Transfer the image tag from the post into a new text snippet.
			 * Because the HTML API doesn't currently expose a way to extract
			 * HTML substrings this is necessary as a workaround. Of note, this
			 * is different than directly extracting the IMG tag:
			 * - If there are duplicate attributes in the source there will only be one in the output.
			 * - If there are single-quoted or unquoted attributes they will be double-quoted in the output.
			 * - If there are named character references in the attribute values they may be replaced with their direct code points. E.g. `&hellip;` becomes `…`.
			 * In the future there will likely be a mechanism to copy snippets of HTML from
			 * one document into another, via the HTML Processor's `get_outer_html()` or
			 * equivalent. When that happens it would be appropriate to replace this custom
			 * code with that canonical code.
			 */
			if ( $processor->next_tag( 'img' ) ) {
				$tag_html = $create_processor( '<img>' );
				$tag_html->next_tag();
				foreach ( $processor->get_attribute_names_with_prefix( '' ) as $name ) {
					$tag_html->set_attribute( $name, $processor->get_attribute( $name ) );
				}
				if ( ! empty( $attr['style'] ) ) {
					$existing_style = $tag_html->get_attribute( 'style' );
					$style          = is_string( $existing_style ) && '' !== $existing_style
						? rtrim( $existing_style, ';' ) . ';' . $attr['style']
						: $attr['style'];
					$tag_html->set_attribute( 'style', $style );
				}
				$featured_image = $tag_html->get_updated_html();
			}
		}

		if ( ! $featured_image ) {
			return '';
		}

		if ( $is_link ) {
			$link_target    = $attributes['linkTarget'];
			$rel            = ! empty( $attributes['rel'] ) ? 'rel="' . WP_Formatting_Functions::esc_attr( $attributes['rel'] ) . '"' : '';
			$featured_image = sprintf(
				'<a href="%1$s" target="%2$s" %3$s>%4$s%5$s</a>',
				WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_the_permalink( $post_ID ) ),
				WP_Formatting_Functions::esc_attr( $link_target ),
				$rel,
				$featured_image,
				$overlay_markup
			);
		} else {
			$featured_image = $featured_image . $overlay_markup;
		}

		$wrapper_attributes = get_block_wrapper_attributes();
		return "<figure {$wrapper_attributes}>{$featured_image}</figure>";
	}

	/** @see get_block_core_post_featured_image_overlay_element_markup() */
	public static function get_block_core_post_featured_image_overlay_element_markup( $attributes ) {
		$has_dim_background  = isset( $attributes['dimRatio'] ) && $attributes['dimRatio'];
		$has_gradient        = isset( $attributes['gradient'] ) && $attributes['gradient'];
		$has_custom_gradient = isset( $attributes['customGradient'] ) && $attributes['customGradient'];
		$has_solid_overlay   = isset( $attributes['overlayColor'] ) && $attributes['overlayColor'];
		$has_custom_overlay  = isset( $attributes['customOverlayColor'] ) && $attributes['customOverlayColor'];
		$class_names         = array( 'wp-block-post-featured-image__overlay' );
		$styles              = array();

		if ( ! $has_dim_background ) {
			return '';
		}

		// Apply border classes and styles.
		$border_attributes = WP_Blocks_Post_Featured_Image_Functions::get_block_core_post_featured_image_border_attributes( $attributes );

		if ( ! empty( $border_attributes['class'] ) ) {
			$class_names[] = $border_attributes['class'];
		}

		if ( ! empty( $border_attributes['style'] ) ) {
			$styles[] = $border_attributes['style'];
		}

		// Apply overlay and gradient classes.
		$class_names[] = 'has-background-dim';
		$class_names[] = "has-background-dim-{$attributes['dimRatio']}";

		if ( $has_solid_overlay ) {
			$class_names[] = "has-{$attributes['overlayColor']}-background-color";
		}

		if ( $has_gradient || $has_custom_gradient ) {
			$class_names[] = 'has-background-gradient';
		}

		if ( $has_gradient ) {
			$class_names[] = "has-{$attributes['gradient']}-gradient-background";
		}

		// Apply background styles.
		if ( $has_custom_gradient ) {
			$styles[] = sprintf( 'background-image: %s;', $attributes['customGradient'] );
		}

		if ( $has_custom_overlay ) {
			$styles[] = sprintf( 'background-color: %s;', $attributes['customOverlayColor'] );
		}

		return sprintf(
			'<span class="%s" style="%s" aria-hidden="true"></span>',
			WP_Formatting_Functions::esc_attr( implode( ' ', $class_names ) ),
			WP_Formatting_Functions::esc_attr( WP_Kses_Functions::safecss_filter_attr( implode( ' ', $styles ) ) )
		);
	}

	/** @see get_block_core_post_featured_image_border_attributes() */
	public static function get_block_core_post_featured_image_border_attributes( $attributes ) {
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

	/** @see register_block_core_post_featured_image() */
	public static function register_block_core_post_featured_image() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/post-featured-image',
			array(
				'render_callback' => 'render_block_core_post_featured_image',
			)
		);
	}
}
