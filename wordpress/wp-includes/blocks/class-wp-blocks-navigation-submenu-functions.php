<?php
/**
 * Implements functions declared in navigation-submenu.php.
 *
 * @package WordPress
 */

class WP_Blocks_Navigation_Submenu_Functions {
	/** @see block_core_navigation_submenu_render_submenu_icon() */
	public static function block_core_navigation_submenu_render_submenu_icon() {
		WP_Functions_Functions::_deprecated_function( 'block_core_navigation_submenu_render_submenu_icon', '7.0.0', 'block_core_shared_navigation_render_submenu_icon()' );
		return WP_Blocks_Navigation_Link_Shared_Render_Submenu_Icon_Functions::block_core_shared_navigation_render_submenu_icon();
	}

	/** @see block_core_navigation_submenu_get_submenu_visibility() */
	public static function block_core_navigation_submenu_get_submenu_visibility( $context ) {
		$deprecated_open_submenus_on_click = $context['openSubmenusOnClick'] ?? null;

		// For backward compatibility, prioritize the legacy attribute if present. If it has been loaded and saved in the editor, then
		// the deprecated attribute will be replaced by submenuVisibility.
		if ( null !== $deprecated_open_submenus_on_click ) {
			// Convert boolean to string: true -> 'click', false -> 'hover'.
			return ! empty( $deprecated_open_submenus_on_click ) ? 'click' : 'hover';
		}

		$submenu_visibility = $context['submenuVisibility'] ?? null;

		// Use submenuVisibility for migrated/new blocks.
		return $submenu_visibility ?? 'hover';
	}

	/** @see render_block_core_navigation_submenu() */
	public static function render_block_core_navigation_submenu( $attributes, $content, $block, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		// Check if this navigation item should render based on post status.
		if ( defined( 'IS_GUTENBERG_PLUGIN' ) && IS_GUTENBERG_PLUGIN ) {
			$should_render = gutenberg_block_core_shared_navigation_item_should_render( $attributes, $block );
		} else {
			$should_render = WP_Blocks_Navigation_Link_Shared_Item_Should_Render_Functions::block_core_shared_navigation_item_should_render( $attributes, $block );
		}
		if ( ! $should_render ) {
			return '';
		}

		// Don't render the block's subtree if it has no label.
		if ( empty( $attributes['label'] ) ) {
			return '';
		}

		// Render inner blocks first to check if any menu items will actually display.
		$inner_blocks_html = '';
		foreach ( $block->inner_blocks as $inner_block ) {
			$inner_blocks_html .= $inner_block->render();
		}
		$has_submenu = ! empty( trim( $inner_blocks_html ) );

		$kind      = empty( $attributes['kind'] ) ? 'post_type' : str_replace( '-', '_', $attributes['kind'] );
		$is_active = ! empty( $attributes['id'] ) && \get_queried_object_id() === (int) $attributes['id'] && ! empty( \get_queried_object()->$kind );

		if ( \is_post_type_archive() && ! empty( $attributes['url'] ) ) {
			$queried_archive_link = \get_post_type_archive_link( \get_queried_object()->name );
			if ( $attributes['url'] === $queried_archive_link ) {
				$is_active = true;
			}
		}

		$show_submenu_indicators = isset( $block->context['showSubmenuIcon'] ) && $block->context['showSubmenuIcon'];
		$computed_visibility     = WP_Blocks_Navigation_Submenu_Functions::block_core_navigation_submenu_get_submenu_visibility( $block->context );
		$open_on_click           = 'click' === $computed_visibility;
		$open_on_hover           = 'hover' === $computed_visibility;
		$open_on_hover_and_click = $open_on_hover && $show_submenu_indicators;

		$classes = array(
			'wp-block-navigation-item',
		);

		if ( $has_submenu ) {
			$classes[] = 'has-child';
		}
		if ( $open_on_click ) {
			$classes[] = 'open-on-click';
		}
		if ( $open_on_hover_and_click ) {
			$classes[] = 'open-on-hover-click';
		}
		if ( 'always' === $computed_visibility ) {
			$classes[] = 'open-always';
		}
		if ( $is_active ) {
			$classes[] = 'current-menu-item';
		}

		$wrapper_attributes = get_block_wrapper_attributes(
			array(
				'class' => implode( ' ', $classes ),
			)
		);

		$label = '';

		if ( isset( $attributes['label'] ) ) {
			$label .= WP_Kses_Functions::wp_kses_post( $attributes['label'] );
		}

		$aria_label = sprintf(
			/* translators: Accessibility text. %s: Parent page title. */
			__( '%s submenu' ),
			WP_Formatting_Functions::wp_strip_all_tags( $label )
		);

		$html = '<li ' . $wrapper_attributes . '>';

		// If Submenus open on hover or are always open, we render an anchor tag with attributes.
		// If submenu icons are set to show, we also render a submenu button, so the submenu can be opened on click.
		if ( ! $open_on_click ) {
			$item_url = $attributes['url'] ?? '';
			// Start appending HTML attributes to anchor tag.
			$html .= '<a class="wp-block-navigation-item__content"';

			// The href attribute on a and area elements is not required;
			// when those elements do not have href attributes they do not create hyperlinks.
			// But also The href attribute must have a value that is a valid URL potentially
			// surrounded by spaces.
			// see: https://html.spec.whatwg.org/multipage/links.html#links-created-by-a-and-area-elements.
			if ( ! empty( $item_url ) ) {
				$html .= ' href="' . WP_Formatting_Functions::esc_url( $item_url ) . '"';
			}

			if ( $is_active ) {
				$html .= ' aria-current="page"';
			}

			if ( isset( $attributes['opensInNewTab'] ) && true === $attributes['opensInNewTab'] ) {
				$html .= ' target="_blank"  ';
			}

			if ( isset( $attributes['rel'] ) ) {
				$html .= ' rel="' . WP_Formatting_Functions::esc_attr( $attributes['rel'] ) . '"';
			} elseif ( isset( $attributes['nofollow'] ) && $attributes['nofollow'] ) {
				$html .= ' rel="nofollow"';
			}

			if ( isset( $attributes['title'] ) ) {
				$html .= ' title="' . WP_Formatting_Functions::esc_attr( $attributes['title'] ) . '"';
			}

			$html .= '>';
			// End appending HTML attributes to anchor tag.

			$html .= '<span class="wp-block-navigation-item__label">';
			$html .= $label;
			$html .= '</span>';

			// Add description if available.
			if ( ! empty( $attributes['description'] ) ) {
				$html .= '<span class="wp-block-navigation-item__description">';
				$html .= WP_Kses_Functions::wp_kses_post( $attributes['description'] );
				$html .= '</span>';
			}

			$html .= '</a>';
			// End anchor tag content.

			if ( $show_submenu_indicators && $has_submenu ) {
				// The submenu icon is rendered in a button here
				// so that there's a clickable element to open the submenu.
				$html .= '<button aria-label="' . WP_Formatting_Functions::esc_attr( $aria_label ) . '" class="wp-block-navigation__submenu-icon wp-block-navigation-submenu__toggle" aria-expanded="false">';
				if ( defined( 'IS_GUTENBERG_PLUGIN' ) && IS_GUTENBERG_PLUGIN ) {
					$html .= gutenberg_block_core_shared_navigation_render_submenu_icon();
				} else {
					$html .= WP_Blocks_Navigation_Link_Shared_Render_Submenu_Icon_Functions::block_core_shared_navigation_render_submenu_icon();
				}
				$html .= '</button>';
			}
		} else {
			$html .= '<button aria-label="' . WP_Formatting_Functions::esc_attr( $aria_label ) . '" class="wp-block-navigation-item__content wp-block-navigation-submenu__toggle" aria-expanded="false">';

			// Wrap title with span to isolate it from submenu icon.
			$html .= '<span class="wp-block-navigation-item__label">';

			$html .= $label;

			$html .= '</span>';

			// Add description if available.
			if ( ! empty( $attributes['description'] ) ) {
				$html .= '<span class="wp-block-navigation-item__description">';
				$html .= WP_Kses_Functions::wp_kses_post( $attributes['description'] );
				$html .= '</span>';
			}

			$html .= '</button>';

			if ( $has_submenu ) {
				$html .= '<span class="wp-block-navigation__submenu-icon">';
				if ( defined( 'IS_GUTENBERG_PLUGIN' ) && IS_GUTENBERG_PLUGIN ) {
					$html .= gutenberg_block_core_shared_navigation_render_submenu_icon();
				} else {
					$html .= WP_Blocks_Navigation_Link_Shared_Render_Submenu_Icon_Functions::block_core_shared_navigation_render_submenu_icon();
				}
				$html .= '</span>';
			}
		}

		if ( $has_submenu ) {
			// Copy some attributes from the parent block to this one.
			// Ideally this would happen in the client when the block is created.
			if ( array_key_exists( 'overlayTextColor', $block->context ) ) {
				$attributes['textColor'] = $block->context['overlayTextColor'];
			}
			if ( array_key_exists( 'overlayBackgroundColor', $block->context ) ) {
				$attributes['backgroundColor'] = $block->context['overlayBackgroundColor'];
			}
			if ( array_key_exists( 'customOverlayTextColor', $block->context ) ) {
				$attributes['style']['color']['text'] = $block->context['customOverlayTextColor'];
			}
			if ( array_key_exists( 'customOverlayBackgroundColor', $block->context ) ) {
				$attributes['style']['color']['background'] = $block->context['customOverlayBackgroundColor'];
			}

			// This allows us to be able to get a response from wp_apply_colors_support.
			$block->block_type->supports['color'] = true;
			$colors_supports                      = WP_Block_Supports_Colors_Functions::wp_apply_colors_support( $block->block_type, $attributes );
			$css_classes                          = 'wp-block-navigation__submenu-container';
			if ( array_key_exists( 'class', $colors_supports ) ) {
				$css_classes .= ' ' . $colors_supports['class'];
			}

			$style_attribute = '';
			if ( array_key_exists( 'style', $colors_supports ) ) {
				$style_attribute = $colors_supports['style'];
			}

			/*
			 * Shadow serialization is skipped for this block so the shadow lands on the
			 * dropdown panel, the floating layer it is meant for, and not the menu item.
			 */
			if ( ! empty( $attributes['style']['shadow'] ) ) {
				$shadow_styles = WP_Style_Engine_Functions::wp_style_engine_get_styles( array( 'shadow' => $attributes['style']['shadow'] ) );
				if ( ! empty( $shadow_styles['css'] ) ) {
					$style_attribute .= $shadow_styles['css'];
				}
			}

			if ( strpos( $inner_blocks_html, 'current-menu-item' ) ) {
				$tag_processor = $create_processor( $html );
				while ( $tag_processor->next_tag( array( 'class_name' => 'wp-block-navigation-item' ) ) ) {
					$tag_processor->add_class( 'current-menu-ancestor' );
				}
				$html = $tag_processor->get_updated_html();
			}

			$wrapper_attributes = get_block_wrapper_attributes(
				array(
					'class' => $css_classes,
					'style' => $style_attribute,
				)
			);

			$html .= sprintf(
				'<ul %s>%s</ul>',
				$wrapper_attributes,
				$inner_blocks_html
			);

		}

		$html .= '</li>';

		return $html;
	}

	/** @see register_block_core_navigation_submenu() */
	public static function register_block_core_navigation_submenu() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/navigation-submenu',
			array(
				'render_callback' => 'render_block_core_navigation_submenu',
			)
		);
	}
}
