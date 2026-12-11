<?php
/**
 * Implements functions declared in gallery.php.
 *
 * @package WordPress
 */

class WP_Blocks_Gallery_Functions {
	/** @see block_core_gallery_data_id_backcompatibility() */
	public static function block_core_gallery_data_id_backcompatibility( $parsed_block ) {
		if ( 'core/gallery' === $parsed_block['blockName'] ) {
			foreach ( $parsed_block['innerBlocks'] as $key => $inner_block ) {
				if ( 'core/image' === $inner_block['blockName'] ) {
					if ( ! isset( $parsed_block['innerBlocks'][ $key ]['attrs']['data-id'] ) && isset( $inner_block['attrs']['id'] ) ) {
						$parsed_block['innerBlocks'][ $key ]['attrs']['data-id'] = WP_Formatting_Functions::esc_attr( $inner_block['attrs']['id'] );
					}
				}
			}
		}

		return $parsed_block;
	}

	/** @see block_core_gallery_render_context() */
	public static function block_core_gallery_render_context( $context, $parsed_block ) {
		if ( 'core/gallery' === $parsed_block['blockName'] ) {
			$context['galleryId'] = uniqid();
		}
		return $context;
	}

	/** @see block_core_gallery_get_column_gap_value() */
	public static function block_core_gallery_get_column_gap_value( $gap, $fallback_gap ) {
		if ( is_array( $gap ) ) {
			$gap = $gap['left'] ?? $fallback_gap;
		}

		// Make sure $gap is a string to avoid PHP 8.1 deprecation error in preg_match() when the value is null.
		$gap = is_string( $gap ) ? $gap : '';

		// Skip if gap value contains unsupported characters.
		// Regex for CSS value borrowed from `safecss_filter_attr`, and used here
		// because we only want to match against the value, not the CSS attribute.
		$gap = $gap && preg_match( '%[\\\(&=}]|/\*%', $gap ) ? null : $gap;

		// Get spacing CSS variable from preset value if provided.
		if ( is_string( $gap ) && str_contains( $gap, 'var:preset|spacing|' ) ) {
			$index_to_splice = strrpos( $gap, '|' ) + 1;
			$slug            = WP_Functions_Functions::_wp_to_kebab_case( substr( $gap, $index_to_splice ) );
			$gap             = "var(--wp--preset--spacing--$slug)";
		}

		$gap_column = ( null !== $gap && '' !== $gap ) ? $gap : $fallback_gap;

		// The unstable gallery gap calculation requires a real value (such as `0px`) and not `0`.
		return '0' === $gap_column ? '0px' : $gap_column;
	}

	/** @see block_core_gallery_is_valid_aspect_ratio() */
	public static function block_core_gallery_is_valid_aspect_ratio( $value ) {
		return is_string( $value ) && 1 === preg_match( '#^(auto|\d+(\.\d+)?(\s*/\s*\d+(\.\d+)?)?)$#', trim( $value ) );
	}

	/** @see block_core_gallery_get_responsive_aspect_ratio_style_rules() */
	public static function block_core_gallery_get_responsive_aspect_ratio_style_rules( $selector, $viewport_style, $media_query ) {
		if ( ! is_array( $viewport_style ) || ! is_string( $media_query ) ) {
			return array();
		}

		$aspect_ratio = $viewport_style['aspectRatio'] ?? null;
		if ( ! WP_Blocks_Gallery_Functions::block_core_gallery_is_valid_aspect_ratio( $aspect_ratio ) ) {
			return array();
		}

		$aspect_ratio = trim( $aspect_ratio );

		/*
		 * The base aspect ratio is an inline style on each image, so these
		 * declarations have to be important to win for the viewport.
		 *
		 * Original cancels the base ratio, which means rolling the declaration out
		 * of the cascade rather than giving it a value. `auto` - and `initial`,
		 * `unset` and `revert`, which all compute to it - would override the
		 * `width`/`height` presentational hint that gives a lazy-loaded image its
		 * placeholder ratio, collapsing the image to zero height until it loads:
		 * the Featured Image bug fixed in #80386. `revert-layer` drops the
		 * declaration instead, so the image falls back to that hint while loading,
		 * to its natural ratio once loaded, and to any ratio a theme set in a lower
		 * cascade layer. `object-fit` is left as the base set it, so a cropped
		 * Gallery still crops.
		 */
		$declarations = 'auto' === $aspect_ratio
			? array( 'aspect-ratio' => 'revert-layer !important' )
			: array(
				'aspect-ratio' => "{$aspect_ratio} !important",
				'object-fit'   => 'cover !important',
			);

		return array(
			array(
				'selector'     => "{$selector}.wp-block-gallery.has-nested-images figure.wp-block-image:not(#individual-image) img",
				'declarations' => $declarations,
				'rules_group'  => $media_query,
			),
		);
	}

	/** @see block_core_gallery_get_responsive_flex_style_rules() */
	public static function block_core_gallery_get_responsive_flex_style_rules( $selector, $viewport_style, $media_query ) {
		if ( ! is_array( $viewport_style ) || ! is_string( $media_query ) ) {
			return array();
		}

		$rules            = array();
		$gallery_selector = "{$selector}.wp-block-gallery.has-nested-images:where(.is-layout-flex)";
		$image_selector   = "{$gallery_selector} figure.wp-block-image:not(#individual-image)";
		$columns          = $viewport_style['columns'] ?? null;

		if ( is_int( $columns ) && $columns >= 1 && $columns <= 8 ) {
			$width   = 1 === $columns
				? '100%'
				: sprintf(
					'calc((100%% - (var(--wp--style--unstable-gallery-gap, 16px) * %1$d)) / %2$d)',
					$columns - 1,
					$columns
				);
			$rules[] = array(
				'selector'     => $image_selector,
				'declarations' => array( 'width' => "{$width} !important" ),
				'rules_group'  => $media_query,
			);
		}

		$image_crop = $viewport_style['imageCrop'] ?? null;
		if ( ! is_bool( $image_crop ) ) {
			return $rules;
		}

		$rules[] = array(
			'selector'     => $image_selector,
			'declarations' => $image_crop
				? array(
					'align-self'    => 'inherit !important',
					'margin-bottom' => '0 !important',
				)
				: array(
					'align-self'    => 'auto !important',
					'margin-top'    => '0 !important',
					'margin-bottom' => 'auto !important',
				),
			'rules_group'  => $media_query,
		);
		$rules[] = array(
			'selector'     => "{$image_selector} > div:not(.components-drop-zone)",
			'declarations' => array( 'display' => $image_crop ? 'flex !important' : 'block !important' ),
			'rules_group'  => $media_query,
		);
		$rules[] = array(
			'selector'     => "{$image_selector} > a",
			'declarations' => array( 'display' => $image_crop ? 'flex !important' : 'inline-block !important' ),
			'rules_group'  => $media_query,
		);
		$rules[] = array(
			'selector'     => "{$image_selector} a,{$image_selector} img",
			'declarations' => $image_crop
				? array(
					'width'      => '100% !important',
					'flex'       => '1 0 0% !important',
					'height'     => '100% !important',
					'object-fit' => 'cover !important',
				)
				: array(
					'width'      => 'auto !important',
					'flex'       => '0 1 auto !important',
					'height'     => 'auto !important',
					'object-fit' => 'fill !important',
				),
			'rules_group'  => $media_query,
		);

		return $rules;
	}

	/** @see block_core_gallery_resolve_dynamic_source() */
	public static function block_core_gallery_resolve_dynamic_source( $source, $block, ?callable $create_query = null ) {
		$create_query ??= array( WP_Query_Factory::class, 'create_post_query' );

		if ( ! is_array( $source ) ) {
			return array();
		}

		$source_name = $source['source'] ?? null;
		$args        = isset( $source['args'] ) && is_array( $source['args'] ) ? $source['args'] : array();

		switch ( $source_name ) {
			case 'core/attached-media':
				// Prefer the post supplied via block context, falling back to the post
				// being rendered. The fallback is what lets a post-bound template (e.g.
				// `single`/`page`) resolve against the actual post at render time even
				// though the editor has no concrete post to preview — the editor gates
				// the dynamic-mode UI on that same context (see `use-dynamic-gallery.js`).
				$post_id = $block->context['postId'] ?? WP_Post_Template_Functions::get_the_ID();
				if ( ! $post_id ) {
					return array();
				}

				// Map the camelCase `args` (block-attribute convention) to WP_Query
				// names, defaulting to the same order as the editor preview (see
				// `dynamic-source.js`). Only REST-supported orderby values are
				// allowed; `menu_order` is intentionally unsupported (it isn't a
				// valid media REST `orderby`).
				$orderby = $args['orderBy'] ?? 'date';
				if ( ! in_array( $orderby, array( 'date', 'title' ), true ) ) {
					$orderby = 'date';
				}
				$order = strtoupper( $args['order'] ?? 'desc' ) === 'ASC' ? 'ASC' : 'DESC';

				// Bound the number of resolved images until the gallery supports
				// pagination. Kept in sync with the editor query's `per_page` cap; a
				// case-insensitive grep for `max_images` finds both this and
				// `MAX_IMAGES` in `dynamic-source.js`.
				$max_images = 100;

				$query = $create_query(
					array(
						'post_parent'    => $post_id,
						'post_type'      => 'attachment',
						'post_status'    => 'inherit',
						'post_mime_type' => 'image',
						'orderby'        => $orderby,
						'order'          => $order,
						'posts_per_page' => $max_images,
						'fields'         => 'ids',
						'no_found_rows'  => true,
					)
				);

				return array_map( 'intval', $query->posts );
		}

		// Unknown or not-yet-implemented source type.
		return array();
	}

	/** @see block_core_gallery_dynamic_image_link_attributes() */
	public static function block_core_gallery_dynamic_image_link_attributes( $attachment_id, $attributes ) {
		$link_to = $attributes['linkTo'] ?? 'none';
		$attrs   = array();

		switch ( $link_to ) {
			// Gutenberg uses 'media'/'attachment'; WP Core uses 'file'/'post'.
			case 'media':
			case 'file':
				$attrs['href']            = \wp_get_attachment_url( $attachment_id );
				$attrs['linkDestination'] = 'media';
				break;
			case 'attachment':
			case 'post':
				$attrs['href']            = \get_attachment_link( $attachment_id );
				$attrs['linkDestination'] = 'attachment';
				break;
			case 'lightbox':
				$attrs['linkDestination'] = 'none';
				$attrs['lightbox']        = array( 'enabled' => true );
				break;
		}

		if ( ! empty( $attrs['href'] ) && '_blank' === ( $attributes['linkTarget'] ?? '' ) ) {
			$attrs['linkTarget'] = '_blank';
			$attrs['rel']        = 'noopener';
		}

		return $attrs;
	}

	/** @see block_core_gallery_render_dynamic_image() */
	public static function block_core_gallery_render_dynamic_image( $attachment_id, $attributes, $context ) {
		$size_slug    = $attributes['sizeSlug'] ?? 'large';
		$aspect_ratio = $attributes['aspectRatio'] ?? 'auto';

		$img_attr = array( 'class' => 'wp-image-' . $attachment_id );
		if ( $aspect_ratio && 'auto' !== $aspect_ratio ) {
			// Run the aspect ratio through the same sanitization used for every other
			// block inline style, so an unsafe value can't break out of the style
			// attribute or inject additional markup.
			$img_attr['style'] = WP_Kses_Functions::safecss_filter_attr(
				sprintf( 'aspect-ratio:%s;object-fit:cover;', $aspect_ratio )
			);
		}

		$image_markup = WP_Media_Functions::wp_get_attachment_image( $attachment_id, $size_slug, false, $img_attr );
		if ( ! $image_markup ) {
			return '';
		}

		$image_attributes = array_merge(
			array(
				'id'       => $attachment_id,
				'data-id'  => (string) $attachment_id,
				'sizeSlug' => $size_slug,
			),
			WP_Blocks_Gallery_Functions::block_core_gallery_dynamic_image_link_attributes( $attachment_id, $attributes )
		);

		if ( $aspect_ratio && 'auto' !== $aspect_ratio ) {
			$image_attributes['aspectRatio'] = $aspect_ratio;
			$image_attributes['scale']       = 'cover';
		}

		// Wrap in a link when the gallery links images somewhere.
		if ( ! empty( $image_attributes['href'] ) ) {
			$image_markup = sprintf(
				'<a href="%1$s"%2$s%3$s>%4$s</a>',
				WP_Formatting_Functions::esc_url( $image_attributes['href'] ),
				isset( $image_attributes['linkTarget'] ) ? ' target="' . WP_Formatting_Functions::esc_attr( $image_attributes['linkTarget'] ) . '"' : '',
				isset( $image_attributes['rel'] ) ? ' rel="' . WP_Formatting_Functions::esc_attr( $image_attributes['rel'] ) . '"' : '',
				$image_markup
			);
		}

		// Use the raw caption (`post_excerpt`) so the frontend mirrors the editor
		// preview, which builds the caption from the REST `caption.raw` value. Gap:
		// the REST API exposes no caption run through `wp_get_attachment_caption`, so
		// that filter isn't applied here either.
		$attachment = \get_post( $attachment_id );
		$caption    = $attachment ? $attachment->post_excerpt : '';
		if ( '' !== $caption ) {
			$image_markup .= sprintf(
				'<figcaption class="wp-element-caption">%s</figcaption>',
				WP_Kses_Functions::wp_kses_post( $caption )
			);
		}

		$figure = sprintf(
			'<figure class="wp-block-image size-%1$s">%2$s</figure>',
			WP_Formatting_Functions::esc_attr( $size_slug ),
			$image_markup
		);

		$image_block = array(
			'blockName'    => 'core/image',
			'attrs'        => $image_attributes,
			'innerBlocks'  => array(),
			'innerHTML'    => $figure,
			'innerContent' => array( $figure ),
		);

		return ( new WP_Block( $image_block, $context, null, _wp_compose_instance_dependencies( array( 'post' ) ) ) )->render();
	}

	/** @see block_core_gallery_render() */
	public static function block_core_gallery_render( $attributes, $content, $block, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_HTML_Factory::class, 'create_tag_processor' );

		/*
		 * Reads global styles once per request. wp_get_global_styles() has no cache
		 * of its own, so without this static each gallery would merge the theme.json
		 * data again wherever the resolver does not cache the merged result.
		 */
		static $global_styles = null;

		// Gallery blocks created before layout variations existed do not have an
		// explicit layout attribute. Missing and malformed layout data therefore
		// falls back to Flex so existing galleries retain their current appearance.
		$layout         = is_array( $attributes['layout'] ?? null ) ? $attributes['layout'] : array();
		$layout_type    = $layout['type'] ?? null;
		$is_flex_layout = ! is_string( $layout_type ) || '' === $layout_type || 'flex' === $layout_type;

		// In dynamic mode the gallery's images are resolved at render time instead of
		// being authored as inner blocks, so `save.jsx` persists at most the
		// gallery-level caption — a bare `<figcaption>`, or nothing when there is no
		// caption. Resolve the configured source to a list of attachments, render an
		// image block for each, and build the gallery `<figure>` wrapper from scratch.
		// The gap/randomOrder/lightbox post-processing below then runs over the
		// constructed markup unchanged.
		if ( ! empty( $attributes['dynamicContent'] ) ) {
			$attachment_ids = WP_Blocks_Gallery_Functions::block_core_gallery_resolve_dynamic_source( $attributes['dynamicContent'], $block );

			// Nothing resolved — no attachments, or an unrecognized source. Render
			// nothing rather than an empty gallery wrapper; a saved caption is
			// meaningless without images, so it is intentionally dropped too.
			if ( empty( $attachment_ids ) ) {
				return '';
			}

			// The source query only fetched IDs (`fields => ids`), which skips
			// WP_Query's cache priming. Each image rendered below reads the
			// attachment post and its meta (via `wp_get_attachment_image()`,
			// `get_post()`, etc.), so warm the post and meta caches in a single pair
			// of queries up front instead of paying ~two queries per attachment.
			// Term cache is left cold: the render path doesn't read attachment terms.
			if ( count( $attachment_ids ) > 1 ) {
				\_prime_post_caches( $attachment_ids, false, true );
			}

			// Expose the gallery's provided context (plus galleryId/postId/postType)
			// to each image block, since these images are rendered outside the
			// gallery's real inner-block tree.
			$image_context = array_merge(
				is_array( $block->context ) ? $block->context : array(),
				array(
					'allowResize'          => $attributes['allowResize'] ?? false,
					'imageCrop'            => $attributes['imageCrop'] ?? true,
					'fixedHeight'          => $attributes['fixedHeight'] ?? true,
					'navigationButtonType' => $attributes['navigationButtonType'] ?? 'icon',
				)
			);

			$images_markup = '';
			foreach ( $attachment_ids as $attachment_id ) {
				$images_markup .= WP_Blocks_Gallery_Functions::block_core_gallery_render_dynamic_image( $attachment_id, $attributes, $image_context );
			}

			// Build the wrapper rather than parsing/splicing saved markup.
			// `get_block_wrapper_attributes()` supplies the block-support
			// classes/styles (align, color, border, spacing, anchor id); the layout
			// render filter adds the active layout classes downstream — the same way a
			// static gallery's wrapper is composed (`useBlockProps.save()` plus that
			// filter). Only the gallery-specific classes are added explicitly, and
			// they mirror `save.jsx` (kept in sync deliberately — see that file).
			$gallery_classes = 'wp-block-gallery has-nested-images';
			if ( $is_flex_layout ) {
				$gallery_classes .= isset( $attributes['columns'] )
					? ' columns-' . (int) $attributes['columns']
					: ' columns-default';
				if ( $attributes['imageCrop'] ?? true ) {
					$gallery_classes .= ' is-cropped';
				}
			}
			$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => $gallery_classes ) );

			// In dynamic mode `save.jsx` persists only the gallery-level caption, so
			// `$content` is the saved `<figcaption>` (or empty). Append it after the
			// resolved images — matching the static gallery's `{images}{caption}`
			// order — without parsing it.
			$content = sprintf( '<figure %s>%s%s</figure>', $wrapper_attributes, $images_markup, $content );
		}

		$processed_content = $create_processor( $content );
		$processed_content->next_tag();

		$style_attr = is_array( $attributes['style'] ?? null )
			? $attributes['style']
			: array();

		$global_settings          = WP_Global_Styles_And_Settings_Functions::wp_get_global_settings();
		$viewport_settings        = $global_settings['viewport'] ?? null;
		$responsive_media_queries = array();
		foreach ( array( 'WP_Theme_JSON_Gutenberg', 'WP_Theme_JSON' ) as $theme_json_class_name ) {
			if ( method_exists( $theme_json_class_name, 'get_viewport_media_queries' ) ) {
				$responsive_media_queries = $theme_json_class_name::get_viewport_media_queries( $viewport_settings );
				break;
			}
		}

		// Columns and cropping are Flex-only, but the aspect ratio applies in every
		// layout, so a Gallery with a viewport aspect ratio needs the per-instance
		// stylesheet (and the class scoping it) even when it isn't a Flex Gallery.
		$has_viewport_aspect_ratio = false;
		foreach ( $responsive_media_queries as $breakpoint => $media_query ) {
			$viewport_style = $style_attr[ $breakpoint ] ?? null;
			if (
				is_array( $viewport_style ) &&
				WP_Blocks_Gallery_Functions::block_core_gallery_is_valid_aspect_ratio( $viewport_style['aspectRatio'] ?? null )
			) {
				$has_viewport_aspect_ratio = true;
				break;
			}
		}

		/*
		 * Only generate the gap styles — and, when nothing else needs it, the unique
		 * classname that exists solely to scope them — if the theme has not opted out
		 * of layout styles. The responsive aspect ratio rules are not layout styles,
		 * so they keep rendering either way.
		 */
		$should_generate_gap_styles = $is_flex_layout && ! \current_theme_supports( 'disable-layout-styles' );

		if ( $should_generate_gap_styles || $has_viewport_aspect_ratio ) {
			$unique_gallery_classname = WP_Functions_Functions::wp_unique_id( 'wp-block-gallery-' );
			$processed_content->add_class( $unique_gallery_classname );
			$gallery_styles = array();

			if ( $should_generate_gap_styles ) {
				// Add a style tag for the --wp--style--unstable-gallery-gap var. The
				// Gallery's custom Flex layout recalculates Image block widths based on
				// the current gap so it can maintain the selected number of columns.

				// --gallery-block--gutter-size is deprecated. --wp--style--gallery-gap-default should be used by themes that want to set a default
				// gap on the gallery.
				$fallback_gap = 'var( --wp--style--gallery-gap-default, var( --gallery-block--gutter-size, var( --wp--style--block-gap, 0.5em ) ) )';

				if ( null === $global_styles ) {
					$global_styles = function_exists( 'wp_get_global_styles' ) ? WP_Global_Styles_And_Settings_Functions::wp_get_global_styles() : array();
				}

				$global_gallery_styles = $global_styles['blocks']['core/gallery'] ?? array();
				$global_gallery_gap    = $global_gallery_styles['spacing']['blockGap'] ?? $fallback_gap;
				$has_block_gap         = is_array( $style_attr['spacing'] ?? null ) && array_key_exists( 'blockGap', $style_attr['spacing'] );
				// Prefer the block's own gap value, then Gallery global styles. Missing
				// values fall back to the Gallery blockGap default.
				$block_gap  = $has_block_gap
					? $style_attr['spacing']['blockGap']
					: $global_gallery_gap;
				$gap_column = WP_Blocks_Gallery_Functions::block_core_gallery_get_column_gap_value( $block_gap, $fallback_gap );

				// Set the CSS variable to the column value for Gallery's flex width calculations.
				$gallery_styles[] = array(
					'selector'     => ".wp-block-gallery.{$unique_gallery_classname}",
					'declarations' => array(
						'--wp--style--unstable-gallery-gap' => $gap_column,
					),
				);
			}

			foreach ( $responsive_media_queries as $breakpoint => $media_query ) {
				$viewport_style = $style_attr[ $breakpoint ] ?? null;

				if ( $should_generate_gap_styles ) {
					$has_viewport_block_gap        = is_array( $viewport_style ) &&
						is_array( $viewport_style['spacing'] ?? null ) &&
						array_key_exists( 'blockGap', $viewport_style['spacing'] );
					$has_global_viewport_block_gap = is_array( $global_gallery_styles[ $breakpoint ]['spacing'] ?? null ) &&
						array_key_exists( 'blockGap', $global_gallery_styles[ $breakpoint ]['spacing'] );

					// Viewport-specific block values win. Gallery global viewport values
					// only apply when the block has no base gap, so they do not override an instance value.
					if ( $has_viewport_block_gap ) {
						$viewport_gap = $viewport_style['spacing']['blockGap'];
					} elseif ( ! $has_block_gap && $has_global_viewport_block_gap ) {
						$viewport_gap = $global_gallery_styles[ $breakpoint ]['spacing']['blockGap'];
					} else {
						$viewport_gap = null;
					}

					if ( null !== $viewport_gap ) {
						$gallery_styles[] = array(
							'selector'     => ".wp-block-gallery.{$unique_gallery_classname}",
							'declarations' => array(
								'--wp--style--unstable-gallery-gap' => WP_Blocks_Gallery_Functions::block_core_gallery_get_column_gap_value(
									$viewport_gap,
									$fallback_gap
								),
							),
							'rules_group'  => $media_query,
						);
					}

					$gallery_styles = array_merge(
						$gallery_styles,
						WP_Blocks_Gallery_Functions::block_core_gallery_get_responsive_flex_style_rules(
							".{$unique_gallery_classname}",
							$viewport_style,
							$media_query
						)
					);
				}

				$gallery_styles = array_merge(
					$gallery_styles,
					WP_Blocks_Gallery_Functions::block_core_gallery_get_responsive_aspect_ratio_style_rules(
						".{$unique_gallery_classname}",
						$viewport_style,
						$media_query
					)
				);
			}

			WP_Style_Engine_Functions::wp_style_engine_get_stylesheet_from_css_rules(
				$gallery_styles,
				array( 'context' => 'block-supports' )
			);
		}

		// The WP_HTML_Tag_Processor class calls get_updated_html() internally
		// when the instance is treated as a string, but here we explicitly
		// convert it to a string.
		$updated_content = $processed_content->get_updated_html();

		/*
		 * Randomize the order of image blocks. Ideally we should shuffle
		 * the `$parsed_block['innerBlocks']` via the `render_block_data` hook.
		 * However, this hook doesn't apply inner block updates when blocks are
		 * nested.
		 * @todo In the future, if this hook supports updating innerBlocks in
		 * nested blocks, it should be refactored.
		 *
		 * @see: https://github.com/WordPress/gutenberg/pull/58733
		 */
		if ( ! empty( $attributes['randomOrder'] ) ) {
			// This pattern matches figure elements with the `wp-block-image`
			// class to avoid the gallery's wrapping `figure` element and
			// extract images only.
			$pattern = '/<figure[^>]*\bwp-block-image\b[^>]*>.*?<\/figure>/s';

			preg_match_all( $pattern, $updated_content, $matches );
			if ( $matches ) {
				$image_blocks = $matches[0];
				shuffle( $image_blocks );

				$i               = 0;
				$updated_content = preg_replace_callback(
					$pattern,
					static function () use ( $image_blocks, &$i ) {
						return $image_blocks[ $i++ ];
					},
					$updated_content
				);
			}
		}

		// Gets all image IDs from the state that match this gallery's ID.
		$state      = WP_Interactivity_Api_Interactivity_Api_Functions::wp_interactivity_state( 'core/image' );
		$gallery_id = $block->context['galleryId'] ?? null;
		$image_ids  = array();

		// Extracts image IDs from state metadata that match the current gallery ID.
		if ( isset( $gallery_id ) && isset( $state['metadata'] ) ) {
			foreach ( $state['metadata'] as $image_id => $metadata ) {
				if ( isset( $metadata['galleryId'] ) && $metadata['galleryId'] === $gallery_id ) {
					$image_ids[] = $image_id;
				}
			}
		}

		// If there are image IDs associated with this gallery, set interactivity
		// attributes and order metadata for lightbox navigation.
		if ( ! empty( $image_ids ) ) {
			$total          = count( $image_ids );
			$lightbox_index = 0;
			$processor      = $create_processor( $updated_content );
			$processor->next_tag();
			$processor->set_attribute( 'data-wp-interactive', 'core/gallery' );
			$processor->set_attribute(
				'data-wp-context',
				WP_Functions_Functions::wp_json_encode(
					array( 'galleryId' => $gallery_id ),
					JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
				)
			);
			while ( $processor->next_tag( 'figure' ) ) {
				$wp_key = $processor->get_attribute( 'data-wp-key' );
				if ( $wp_key && isset( $state['metadata'][ $wp_key ] ) ) {
					$alt = $state['metadata'][ $wp_key ]['alt'];
					WP_Interactivity_Api_Interactivity_Api_Functions::wp_interactivity_state(
						'core/image',
						array(
							'metadata' => array(
								$wp_key => array(
									'customAriaLabel'        => empty( $alt )
										/* translators: %1$s: current image index, %2$s: total number of images */
										? sprintf( __( 'Enlarged image %1$s of %2$s' ), $lightbox_index + 1, $total )
										/* translators: %1$s: current image index, %2$s: total number of images, %3$s: Image alt text */
										: sprintf( __( 'Enlarged image %1$s of %2$s: %3$s' ), $lightbox_index + 1, $total, $alt ),
									/* translators: %1$s: current image index, %2$s: total number of images */
									'triggerButtonAriaLabel' => sprintf( __( 'Enlarge %1$s of %2$s' ), $lightbox_index + 1, $total ),
									'order'                  => $lightbox_index,
								),
							),
						)
					);
					++$lightbox_index;
				}
			}
			return $processor->get_updated_html();
		}

		return $updated_content;
	}

	/** @see register_block_core_gallery() */
	public static function register_block_core_gallery() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/gallery',
			array(
				'render_callback' => 'block_core_gallery_render',
			)
		);
	}
}
