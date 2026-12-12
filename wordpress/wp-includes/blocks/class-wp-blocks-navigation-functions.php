<?php
/**
 * Implements functions declared in navigation.php.
 *
 * @package WordPress
 */

class WP_Blocks_Navigation_Functions {
	/** @see block_core_navigation_get_submenu_visibility() */
	public static function block_core_navigation_get_submenu_visibility( $attributes ) {
		$deprecated_open_submenus_on_click = $attributes['openSubmenusOnClick'] ?? null;

		// For backward compatibility, prioritize the legacy attribute if present.
		// Legacy blocks have openSubmenusOnClick in the database. Since WordPress applies
		// default values, submenuVisibility will also have a value, but we check the legacy
		// attribute first to preserve the original behavior. If the block has been updated
		// and saved in the editor, then the deprecated attribute will be replaced by submenuVisibility.
		if ( null !== $deprecated_open_submenus_on_click ) {
			// Convert boolean to string: true -> 'click', false -> 'hover'.
			return ! empty( $deprecated_open_submenus_on_click ) ? 'click' : 'hover';
		}

		$submenu_visibility = $attributes['submenuVisibility'] ?? null;

		// Use submenuVisibility for migrated/new blocks (where openSubmenusOnClick is null).
		return $submenu_visibility ?? 'hover';
	}

	/** @see block_core_navigation_get_layout_custom_property_declarations() */
	public static function block_core_navigation_get_layout_custom_property_declarations( $layout ) {
		$justification_values = array(
			'left'          => 'flex-start',
			'center'        => 'center',
			'right'         => 'flex-end',
			'space-between' => 'space-between',
		);
		$justify_content      = is_array( $layout ) ? ( $layout['justifyContent'] ?? 'left' ) : 'left';
		if ( ! is_string( $justify_content ) || ! isset( $justification_values[ $justify_content ] ) ) {
			$justify_content = 'left';
		}

		$justification = $justification_values[ $justify_content ];
		$is_vertical   = is_array( $layout ) && 'vertical' === ( $layout['orientation'] ?? null );
		$align         = 'center';
		$justify       = $justification;

		if ( $is_vertical ) {
			$align   = in_array( $justify_content, array( 'center', 'right' ), true ) ? $justification : 'flex-start';
			$justify = 'left' === $justify_content ? 'initial' : $justification;
		}

		return array(
			'--navigation-layout-justification-setting' => $justification,
			'--navigation-layout-direction'             => $is_vertical ? 'column' : 'row',
			'--navigation-layout-wrap'                  => is_array( $layout ) && 'nowrap' === ( $layout['flexWrap'] ?? null ) ? 'nowrap' : 'wrap',
			'--navigation-layout-justify'               => $justify,
			'--navigation-layout-align'                 => $align,
		);
	}

	/** @see block_core_navigation_overlay_html_has_close_block() */
	public static function block_core_navigation_overlay_html_has_close_block( $html, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_HTML_Factory::class, 'create_tag_processor' );

		$tags = $create_processor( $html );
		return $tags->next_tag(
			array(
				'tag_name'   => 'BUTTON',
				'class_name' => 'wp-block-navigation-overlay-close',
			)
		);
	}

	/** @see block_core_navigation_add_directives_to_overlay_close() */
	public static function block_core_navigation_add_directives_to_overlay_close( $tags ) {
		// Find all navigation-overlay-close buttons.
		while ( $tags->next_tag(
			array(
				'tag_name'   => 'BUTTON',
				'class_name' => 'wp-block-navigation-overlay-close',
			)
		) ) {
			// Add the same close directive as the default close button.
			$tags->set_attribute( 'data-wp-on--click', 'actions.closeMenuOnClick' );
		}
		return $tags->get_updated_html();
	}

	/** @see block_core_navigation_set_overlay_image_fetch_priority() */
	public static function block_core_navigation_set_overlay_image_fetch_priority( string $overlay_blocks_html, ?callable $create_processor = null ): string {
		$create_processor ??= array( WP_HTML_Factory::class, 'create_tag_processor' );

		$tags = $create_processor( $overlay_blocks_html );
		while ( $tags->next_tag( 'IMG' ) ) {
			$tags->set_attribute( 'fetchpriority', 'low' );
		}
		return $tags->get_updated_html();
	}

	/** @see block_core_navigation_add_directives_to_submenu() */
	public static function block_core_navigation_add_directives_to_submenu( $tags, $block_attributes ) {
		while ( $tags->next_tag(
			array(
				'tag_name'   => 'LI',
				'class_name' => 'has-child',
			)
		) ) {
			// Add directives to the parent `<li>`.
			$tags->set_attribute( 'data-wp-interactive', 'core/navigation' );
			$tags->set_attribute( 'data-wp-context', '{ "submenuOpenedBy": { "click": false, "hover": false, "focus": false }, "type": "submenu", "modal": null, "previousFocus": null }' );
			$tags->set_attribute( 'data-wp-watch', 'callbacks.initMenu' );
			$tags->set_attribute( 'data-wp-on--focusout', 'actions.handleMenuFocusout' );
			$tags->set_attribute( 'data-wp-on--keydown', 'actions.handleMenuKeydown' );

			// This is a fix for Safari. Without it, Safari doesn't change the active
			// element when the user clicks on a button. It can be removed once we add
			// an overlay to capture the clicks, instead of relying on the focusout
			// event.
			$tags->set_attribute( 'tabindex', '-1' );

			$computed_visibility = WP_Blocks_Navigation_Functions::block_core_navigation_get_submenu_visibility( $block_attributes );
			$open_on_hover       = 'hover' === $computed_visibility;

			if ( $open_on_hover ) {
				$tags->set_attribute( 'data-wp-on--pointerenter', 'actions.openMenuOnHover' );
				$tags->set_attribute( 'data-wp-on--pointerleave', 'actions.closeMenuOnHover' );
			}

			// Add directives to the toggle submenu button.
			if ( $tags->next_tag(
				array(
					'tag_name'   => 'BUTTON',
					'class_name' => 'wp-block-navigation-submenu__toggle',
				)
			) ) {
				$tags->set_attribute( 'data-wp-on--click', 'actions.toggleMenuOnClick' );
				$tags->set_attribute( 'data-wp-bind--aria-expanded', 'state.isSubmenuOpen' );
				// The `aria-expanded` attribute for SSR is already added in the submenu block.
			}
			// Add directives to the submenu.
			if ( $tags->next_tag(
				array(
					'tag_name'   => 'UL',
					'class_name' => 'wp-block-navigation__submenu-container',
				)
			) ) {
				$tags->set_attribute( 'data-wp-on--focus', 'actions.openMenuOnFocus' );
			}

			// Iterate through subitems if exist.
			WP_Blocks_Navigation_Functions::block_core_navigation_add_directives_to_submenu( $tags, $block_attributes );
		}
		return $tags->get_updated_html();
	}

	/** @see block_core_navigation_build_css_colors() */
	public static function block_core_navigation_build_css_colors( $attributes ) {
		$colors = array(
			'css_classes'           => array(),
			'inline_styles'         => '',
			'overlay_css_classes'   => array(),
			'overlay_inline_styles' => '',
		);

		// Text color.
		$has_named_text_color  = array_key_exists( 'textColor', $attributes );
		$has_custom_text_color = array_key_exists( 'customTextColor', $attributes );

		// If has text color.
		if ( $has_custom_text_color || $has_named_text_color ) {
			// Add has-text-color class.
			$colors['css_classes'][] = 'has-text-color';
		}

		if ( $has_named_text_color ) {
			// Add the color class.
			$colors['css_classes'][] = sprintf( 'has-%s-color', $attributes['textColor'] );
		} elseif ( $has_custom_text_color ) {
			// Add the custom color inline style.
			$colors['inline_styles'] .= sprintf( 'color: %s;', $attributes['customTextColor'] );
		}

		// Background color.
		$has_named_background_color  = array_key_exists( 'backgroundColor', $attributes );
		$has_custom_background_color = array_key_exists( 'customBackgroundColor', $attributes );

		// If has background color.
		if ( $has_custom_background_color || $has_named_background_color ) {
			// Add has-background class.
			$colors['css_classes'][] = 'has-background';
		}

		if ( $has_named_background_color ) {
			// Add the background-color class.
			$colors['css_classes'][] = sprintf( 'has-%s-background-color', $attributes['backgroundColor'] );
		} elseif ( $has_custom_background_color ) {
			// Add the custom background-color inline style.
			$colors['inline_styles'] .= sprintf( 'background-color: %s;', $attributes['customBackgroundColor'] );
		}

		// Overlay text color.
		$has_named_overlay_text_color  = array_key_exists( 'overlayTextColor', $attributes );
		$has_custom_overlay_text_color = array_key_exists( 'customOverlayTextColor', $attributes );

		// If has overlay text color.
		if ( $has_custom_overlay_text_color || $has_named_overlay_text_color ) {
			// Add has-text-color class.
			$colors['overlay_css_classes'][] = 'has-text-color';
		}

		if ( $has_named_overlay_text_color ) {
			// Add the overlay color class.
			$colors['overlay_css_classes'][] = sprintf( 'has-%s-color', $attributes['overlayTextColor'] );
		} elseif ( $has_custom_overlay_text_color ) {
			// Add the custom overlay color inline style.
			$colors['overlay_inline_styles'] .= sprintf( 'color: %s;', $attributes['customOverlayTextColor'] );
		}

		// Overlay background color.
		$has_named_overlay_background_color  = array_key_exists( 'overlayBackgroundColor', $attributes );
		$has_custom_overlay_background_color = array_key_exists( 'customOverlayBackgroundColor', $attributes );

		// If has overlay background color.
		if ( $has_custom_overlay_background_color || $has_named_overlay_background_color ) {
			// Add has-background class.
			$colors['overlay_css_classes'][] = 'has-background';
		}

		if ( $has_named_overlay_background_color ) {
			// Add the overlay background-color class.
			$colors['overlay_css_classes'][] = sprintf( 'has-%s-background-color', $attributes['overlayBackgroundColor'] );
		} elseif ( $has_custom_overlay_background_color ) {
			// Add the custom overlay background-color inline style.
			$colors['overlay_inline_styles'] .= sprintf( 'background-color: %s;', $attributes['customOverlayBackgroundColor'] );
		}

		return $colors;
	}

	/** @see block_core_navigation_build_css_font_sizes() */
	public static function block_core_navigation_build_css_font_sizes( $attributes ) {
		// CSS classes.
		$font_sizes = array(
			'css_classes'   => array(),
			'inline_styles' => '',
		);

		$has_named_font_size  = array_key_exists( 'fontSize', $attributes );
		$has_custom_font_size = array_key_exists( 'customFontSize', $attributes );

		if ( $has_named_font_size ) {
			// Add the font size class.
			$font_sizes['css_classes'][] = sprintf( 'has-%s-font-size', $attributes['fontSize'] );
		} elseif ( $has_custom_font_size ) {
			// Add the custom font size inline style.
			$font_sizes['inline_styles'] = sprintf( 'font-size: %spx;', $attributes['customFontSize'] );
		}

		return $font_sizes;
	}

	/** @see block_core_navigation_filter_out_empty_blocks() */
	public static function block_core_navigation_filter_out_empty_blocks( $parsed_blocks ) {
		$filtered = array_filter(
			$parsed_blocks,
			static function ( $block ) {
				return isset( $block['blockName'] );
			}
		);

		// Reset keys.
		return array_values( $filtered );
	}

	/** @see block_core_navigation_block_tree_has_block_type() */
	public static function block_core_navigation_block_tree_has_block_type( $blocks, $block_type, $skip_block_types = array() ) {
		if ( empty( $blocks ) ) {
			return false;
		}

		foreach ( $blocks as $block ) {
			if ( $block_type === $block->name ) {
				return true;
			}

			// Recursively check inner blocks, skipping specified block types.
			if ( ! in_array( $block->name, $skip_block_types, true ) && ! empty( $block->inner_blocks ) ) {
				if ( WP_Blocks_Navigation_Functions::block_core_navigation_block_tree_has_block_type( $block->inner_blocks, $block_type, $skip_block_types ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/** @see block_core_navigation_block_contains_core_navigation() */
	public static function block_core_navigation_block_contains_core_navigation( $inner_blocks ) {
		WP_Functions_Functions::_deprecated_function( 'block_core_navigation_block_contains_core_navigation', '7.0.0', 'block_core_navigation_block_tree_has_block_type()' );

		return WP_Blocks_Navigation_Functions::block_core_navigation_block_tree_has_block_type(
			$inner_blocks,
			'core/navigation'
		);
	}

	/** @see block_core_navigation_get_fallback_blocks() */
	public static function block_core_navigation_get_fallback_blocks() {
		$page_list_fallback = array(
			array(
				'blockName'    => 'core/page-list',
				'innerContent' => array(),
				'attrs'        => array(),
			),
		);

		$registry = WP_Block_Type_Registry::get_instance();

		// If `core/page-list` is not registered then return empty blocks.
		$fallback_blocks = $registry->is_registered( 'core/page-list' ) ? $page_list_fallback : array();
		$navigation_post = WP_Navigation_Fallback::get_fallback();

		// Use the first non-empty Navigation as fallback if available.
		if ( $navigation_post ) {
			$parsed_blocks  = WP_Blocks_Functions::parse_blocks( $navigation_post->post_content );
			$maybe_fallback = WP_Blocks_Navigation_Functions::block_core_navigation_filter_out_empty_blocks( $parsed_blocks );

			// Normalizing blocks may result in an empty array of blocks if they were all `null` blocks.
			// In this case default to the (Page List) fallback.
			$fallback_blocks = ! empty( $maybe_fallback ) ? $maybe_fallback : $fallback_blocks;

			// Run Block Hooks algorithm to inject hooked blocks.
			// We have to run it here because we need the post ID of the Navigation block to track ignored hooked blocks.
			// TODO: See if we can move the apply_block_hooks_to_content_from_post_object() call
			// before the parse_blocks() call further above, to avoid the extra serialization/parsing.
			$markup          = WP_Blocks_Functions::serialize_blocks( $fallback_blocks );
			$markup          = WP_Blocks_Functions::apply_block_hooks_to_content_from_post_object( $markup, $navigation_post );
			$fallback_blocks = WP_Blocks_Functions::parse_blocks( $markup );
		}

		/**
		 * Filters the fallback experience for the Navigation block.
		 *
		 * Returning a falsey value will opt out of the fallback and cause the block not to render.
		 * To customise the blocks provided return an array of blocks - these should be valid
		 * children of the `core/navigation` block.
		 *
		 * @since 5.9.0
		 *
		 * @param array[] $fallback_blocks default fallback blocks provided by the default block mechanic.
		 */
		return apply_filters( 'block_core_navigation_render_fallback', $fallback_blocks );
	}

	/** @see block_core_navigation_get_post_ids() */
	public static function block_core_navigation_get_post_ids( $inner_blocks ) {
		$post_ids = array_map( 'block_core_navigation_from_block_get_post_ids', iterator_to_array( $inner_blocks ) );
		return array_unique( array_merge( ...$post_ids ) );
	}

	/** @see block_core_navigation_from_block_get_post_ids() */
	public static function block_core_navigation_from_block_get_post_ids( $block ) {
		$post_ids = array();

		if ( $block->inner_blocks ) {
			$post_ids = WP_Blocks_Navigation_Functions::block_core_navigation_get_post_ids( $block->inner_blocks );
		}

		if ( 'core/navigation-link' === $block->name || 'core/navigation-submenu' === $block->name ) {
			if ( $block->attributes && isset( $block->attributes['kind'] ) && 'post-type' === $block->attributes['kind'] && isset( $block->attributes['id'] ) ) {
				$post_ids[] = $block->attributes['id'];
			}
		}

		return $post_ids;
	}

	/** @see render_block_core_navigation() */
	public static function render_block_core_navigation( $attributes, $content, $block ) {
		return WP_Navigation_Block_Renderer::render( $attributes, $content, $block );
	}

	/** @see register_block_core_navigation() */
	public static function register_block_core_navigation() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/navigation',
			array(
				'render_callback' => 'render_block_core_navigation',
			)
		);
	}

	/** @see block_core_navigation_add_support_classes_to_container() */
	public static function block_core_navigation_add_support_classes_to_container( $block_content, $block, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_HTML_Factory::class, 'create_tag_processor' );

		if ( 'core/navigation' !== ( $block['blockName'] ?? null ) || empty( $block_content ) ) {
			return $block_content;
		}

		$attributes = is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array();
		$style      = is_array( $attributes['style'] ?? null ) ? $attributes['style'] : array();

		$global_settings          = WP_Global_Styles_And_Settings_Functions::wp_get_global_settings();
		$viewport_settings        = $global_settings['viewport'] ?? null;
		$responsive_media_queries = array();
		if ( method_exists( 'WP_Theme_JSON_Gutenberg', 'get_viewport_media_queries' ) ) {
			$responsive_media_queries = WP_Theme_JSON_Gutenberg::get_viewport_media_queries( $viewport_settings );
		} elseif ( method_exists( 'WP_Theme_JSON', 'get_viewport_media_queries' ) ) {
			$responsive_media_queries = WP_Theme_JSON::get_viewport_media_queries( $viewport_settings );
		}

		$styles      = array();
		$base_layout = is_array( $attributes['layout'] ?? null ) ? $attributes['layout'] : array();
		foreach ( $responsive_media_queries as $breakpoint => $media_query ) {
			$viewport_style  = is_array( $style[ $breakpoint ] ?? null ) ? $style[ $breakpoint ] : array();
			$viewport_layout = is_array( $viewport_style['layout'] ?? null ) ? $viewport_style['layout'] : array();
			if ( empty( $viewport_layout ) ) {
				continue;
			}

			$styles[] = array(
				'declarations' => WP_Blocks_Navigation_Functions::block_core_navigation_get_layout_custom_property_declarations(
					array_replace( $base_layout, $viewport_layout )
				),
				'rules_group'  => $media_query,
			);
		}

		$processor = $create_processor( $block_content );
		if ( ! $processor->next_tag() ) {
			return $block_content;
		}

		$class_attribute = $processor->get_attribute( 'class' );
		$state_class     = null;
		if ( is_string( $class_attribute ) && preg_match( '/\bwp-states-[a-f0-9]{8}\b/', $class_attribute, $matches ) ) {
			$state_class = $matches[0];
		}

		$custom_css_class = null;
		foreach ( $processor->class_list() as $class_name ) {
			if ( str_starts_with( $class_name, 'wp-custom-css-' ) ) {
				$custom_css_class = $class_name;
				break;
			}
		}

		$layout_class = null;
		if ( ! empty( $styles ) ) {
			$layout_class = WP_Functions_Functions::wp_unique_id( 'wp-block-navigation-' );
			// The inner selector includes both Navigation classes so it overrides the
			// default layout custom properties set by `.wp-block-navigation.items-*`.
			$selector = ".wp-block-navigation.{$layout_class},.wp-block-navigation.wp-block-navigation__container.{$layout_class}";
			foreach ( $styles as &$style_rule ) {
				$style_rule['selector'] = $selector;
			}
			unset( $style_rule );

			$processor->add_class( $layout_class );
			WP_Style_Engine_Functions::wp_style_engine_get_stylesheet_from_css_rules(
				$styles,
				array( 'context' => 'block-supports' )
			);
		}

		if ( null === $state_class && null === $layout_class && null === $custom_css_class ) {
			return $block_content;
		}

		while ( $processor->next_tag() ) {
			// Custom overlay content can include nested Navigation blocks.
			// Avoid applying the outer Navigation classes to an inner nav block.
			if ( $processor->has_class( 'wp-block-navigation' ) && ! $processor->has_class( 'wp-block-navigation__container' ) ) {
				break;
			}

			if ( ! $processor->has_class( 'wp-block-navigation__container' ) ) {
				continue;
			}

			if ( null !== $custom_css_class ) {
				$processor->remove_class( $custom_css_class );
			}

			if ( null !== $layout_class ) {
				$processor->add_class( $layout_class );
			}

			if ( null === $state_class ) {
				continue;
			}

			$class_attribute = $processor->get_attribute( 'class' );
			if ( is_string( $class_attribute ) && preg_match( '/\bwp-states-[a-f0-9]{8}\b/', $class_attribute ) ) {
				continue;
			}

			$processor->add_class( $state_class );
		}

		return $processor->get_updated_html();
	}

	/** @see block_core_navigation_typographic_presets_backcompatibility() */
	public static function block_core_navigation_typographic_presets_backcompatibility( $parsed_block ) {
		if ( 'core/navigation' === $parsed_block['blockName'] ) {
			$attribute_to_prefix_map = array(
				'fontStyle'      => 'var:preset|font-style|',
				'fontWeight'     => 'var:preset|font-weight|',
				'textDecoration' => 'var:preset|text-decoration|',
				'textTransform'  => 'var:preset|text-transform|',
			);
			foreach ( $attribute_to_prefix_map as $style_attribute => $prefix ) {
				if ( ! empty( $parsed_block['attrs']['style']['typography'][ $style_attribute ] ) ) {
					$prefix_len      = strlen( $prefix );
					$attribute_value = &$parsed_block['attrs']['style']['typography'][ $style_attribute ];
					if ( 0 === strncmp( $attribute_value, $prefix, $prefix_len ) ) {
						$attribute_value = substr( $attribute_value, $prefix_len );
					}
					if ( 'textDecoration' === $style_attribute && 'strikethrough' === $attribute_value ) {
						$attribute_value = 'line-through';
					}
				}
			}
		}

		return $parsed_block;
	}

	/** @see block_core_navigation_parse_blocks_from_menu_items() */
	public static function block_core_navigation_parse_blocks_from_menu_items( $menu_items, $menu_items_by_parent_id ) {

		WP_Functions_Functions::_deprecated_function( 'block_core_navigation_parse_blocks_from_menu_items', '6.3.0', 'WP_Navigation_Fallback::parse_blocks_from_menu_items' );

		if ( empty( $menu_items ) ) {
			return array();
		}

		$blocks = array();

		foreach ( $menu_items as $menu_item ) {
			$class_name       = ! empty( $menu_item->classes ) ? implode( ' ', (array) $menu_item->classes ) : null;
			$id               = ( null !== $menu_item->object_id && 'custom' !== $menu_item->object ) ? $menu_item->object_id : null;
			$opens_in_new_tab = null !== $menu_item->target && '_blank' === $menu_item->target;
			$rel              = ( null !== $menu_item->xfn && '' !== $menu_item->xfn ) ? $menu_item->xfn : null;
			$kind             = null !== $menu_item->type ? str_replace( '_', '-', $menu_item->type ) : 'custom';

			$block = array(
				'blockName' => isset( $menu_items_by_parent_id[ $menu_item->ID ] ) ? 'core/navigation-submenu' : 'core/navigation-link',
				'attrs'     => array(
					'className'     => $class_name,
					'description'   => $menu_item->description,
					'id'            => $id,
					'kind'          => $kind,
					'label'         => $menu_item->title,
					'opensInNewTab' => $opens_in_new_tab,
					'rel'           => $rel,
					'title'         => $menu_item->attr_title,
					'type'          => $menu_item->object,
					'url'           => $menu_item->url,
				),
			);

			$block['innerBlocks']  = isset( $menu_items_by_parent_id[ $menu_item->ID ] )
				? WP_Blocks_Navigation_Functions::block_core_navigation_parse_blocks_from_menu_items( $menu_items_by_parent_id[ $menu_item->ID ], $menu_items_by_parent_id )
				: array();
			$block['innerContent'] = array_map( 'serialize_block', $block['innerBlocks'] );

			$blocks[] = $block;
		}

		return $blocks;
	}

	/** @see block_core_navigation_get_classic_menu_fallback_blocks() */
	public static function block_core_navigation_get_classic_menu_fallback_blocks( $classic_nav_menu ) {

		WP_Functions_Functions::_deprecated_function( 'block_core_navigation_get_classic_menu_fallback_blocks', '6.3.0', 'WP_Navigation_Fallback::get_classic_menu_fallback_blocks' );

		// BEGIN: Code that already exists in wp_nav_menu().
		$menu_items = WP_Nav_Menu_Functions::wp_get_nav_menu_items( $classic_nav_menu->term_id, array( 'update_post_term_cache' => false ) );

		// Set up the $menu_item variables.
		\_wp_menu_item_classes_by_context( $menu_items );

		$sorted_menu_items = array();
		foreach ( (array) $menu_items as $menu_item ) {
			$sorted_menu_items[ $menu_item->menu_order ] = $menu_item;
		}

		unset( $menu_items, $menu_item );

		// END: Code that already exists in wp_nav_menu().

		$menu_items_by_parent_id = array();
		foreach ( $sorted_menu_items as $menu_item ) {
			$menu_items_by_parent_id[ $menu_item->menu_item_parent ][] = $menu_item;
		}

		$inner_blocks = WP_Blocks_Navigation_Functions::block_core_navigation_parse_blocks_from_menu_items(
			$menu_items_by_parent_id[0] ?? array(),
			$menu_items_by_parent_id
		);

		return WP_Blocks_Functions::serialize_blocks( $inner_blocks );
	}

	/** @see block_core_navigation_maybe_use_classic_menu_fallback() */
	public static function block_core_navigation_maybe_use_classic_menu_fallback() {

		WP_Functions_Functions::_deprecated_function( 'block_core_navigation_maybe_use_classic_menu_fallback', '6.3.0', 'WP_Navigation_Fallback::create_classic_menu_fallback' );

		// See if we have a classic menu.
		$classic_nav_menu = WP_Blocks_Navigation_Functions::block_core_navigation_get_classic_menu_fallback();

		if ( ! $classic_nav_menu ) {
			return;
		}

		// If we have a classic menu then convert it to blocks.
		$classic_nav_menu_blocks = WP_Blocks_Navigation_Functions::block_core_navigation_get_classic_menu_fallback_blocks( $classic_nav_menu );

		if ( empty( $classic_nav_menu_blocks ) ) {
			return;
		}

		// Create a new navigation menu from the classic menu.
		$wp_insert_post_result = \wp_insert_post(
			array(
				'post_content' => $classic_nav_menu_blocks,
				'post_title'   => $classic_nav_menu->name,
				'post_name'    => $classic_nav_menu->slug,
				'post_status'  => 'publish',
				'post_type'    => 'wp_navigation',
			),
			true // So that we can check whether the result is an error.
		);

		if ( WP_Load_Functions::is_wp_error( $wp_insert_post_result ) ) {
			return;
		}

		// Fetch the most recently published navigation which will be the classic one created above.
		return WP_Blocks_Navigation_Functions::block_core_navigation_get_most_recently_published_navigation();
	}

	/** @see block_core_navigation_get_most_recently_published_navigation() */
	public static function block_core_navigation_get_most_recently_published_navigation( ?callable $create_query = null ) {
		$create_query ??= array( WP_Query_Factory::class, 'create_post_query' );

		WP_Functions_Functions::_deprecated_function( 'block_core_navigation_get_most_recently_published_navigation', '6.3.0', 'WP_Navigation_Fallback::get_most_recently_published_navigation' );

		// Default to the most recently created menu.
		$parsed_args = array(
			'post_type'              => 'wp_navigation',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'order'                  => 'DESC',
			'orderby'                => 'date',
			'post_status'            => 'publish',
			'posts_per_page'         => 1, // get only the most recent.
		);

		$navigation_post = $create_query( $parsed_args );
		if ( count( $navigation_post->posts ) > 0 ) {
			return $navigation_post->posts[0];
		}

		return null;
	}

	/** @see block_core_navigation_get_classic_menu_fallback() */
	public static function block_core_navigation_get_classic_menu_fallback() {

		WP_Functions_Functions::_deprecated_function( 'block_core_navigation_get_classic_menu_fallback', '6.3.0', 'WP_Navigation_Fallback::get_classic_menu_fallback' );

		$classic_nav_menus = WP_Nav_Menu_Functions::wp_get_nav_menus();

		// If menus exist.
		if ( $classic_nav_menus && ! WP_Load_Functions::is_wp_error( $classic_nav_menus ) ) {
			// Handles simple use case where user has a classic menu and switches to a block theme.

			// Returns the menu assigned to location `primary`.
			$locations = WP_Nav_Menu_Functions::get_nav_menu_locations();
			if ( isset( $locations['primary'] ) ) {
				$primary_menu = WP_Nav_Menu_Functions::wp_get_nav_menu_object( $locations['primary'] );
				if ( $primary_menu ) {
					return $primary_menu;
				}
			}

			// Returns a menu if `primary` is its slug.
			foreach ( $classic_nav_menus as $classic_nav_menu ) {
				if ( 'primary' === $classic_nav_menu->slug ) {
					return $classic_nav_menu;
				}
			}

			// Otherwise return the most recently created classic menu.
			usort(
				$classic_nav_menus,
				static function ( $a, $b ) {
					return $b->term_id - $a->term_id;
				}
			);
			return $classic_nav_menus[0];
		}
	}

	/** @see block_core_navigation_get_menu_items_at_location() */
	public static function block_core_navigation_get_menu_items_at_location( $location ) {
		if ( empty( $location ) ) {
			return;
		}

		// Build menu data. The following approximates the code in
		// `wp_nav_menu()` and `gutenberg_output_block_nav_menu`.

		// Find the location in the list of locations, returning early if the
		// location can't be found.
		$locations = WP_Nav_Menu_Functions::get_nav_menu_locations();
		if ( ! isset( $locations[ $location ] ) ) {
			return;
		}

		// Get the menu from the location, returning early if there is no
		// menu or there was an error.
		$menu = WP_Nav_Menu_Functions::wp_get_nav_menu_object( $locations[ $location ] );
		if ( ! $menu || WP_Load_Functions::is_wp_error( $menu ) ) {
			return;
		}

		$menu_items = WP_Nav_Menu_Functions::wp_get_nav_menu_items( $menu->term_id, array( 'update_post_term_cache' => false ) );
		\_wp_menu_item_classes_by_context( $menu_items );

		return $menu_items;
	}

	/** @see block_core_navigation_sort_menu_items_by_parent_id() */
	public static function block_core_navigation_sort_menu_items_by_parent_id( $menu_items ) {
		$sorted_menu_items = array();
		foreach ( (array) $menu_items as $menu_item ) {
			$sorted_menu_items[ $menu_item->menu_order ] = $menu_item;
		}
		unset( $menu_items, $menu_item );

		$menu_items_by_parent_id = array();
		foreach ( $sorted_menu_items as $menu_item ) {
			$menu_items_by_parent_id[ $menu_item->menu_item_parent ][] = $menu_item;
		}

		return $menu_items_by_parent_id;
	}

	/** @see block_core_navigation_get_inner_blocks_from_unstable_location() */
	public static function block_core_navigation_get_inner_blocks_from_unstable_location( $attributes, ?callable $create_list = null ) {
		$create_list ??= array( WP_Block_Factory::class, 'create_list' );

		$menu_items = WP_Blocks_Navigation_Functions::block_core_navigation_get_menu_items_at_location( $attributes['__unstableLocation'] );
		if ( empty( $menu_items ) ) {
			return $create_list( array(), $attributes );
		}

		$menu_items_by_parent_id = WP_Blocks_Navigation_Functions::block_core_navigation_sort_menu_items_by_parent_id( $menu_items );
		$parsed_blocks           = WP_Blocks_Navigation_Functions::block_core_navigation_parse_blocks_from_menu_items( $menu_items_by_parent_id[0], $menu_items_by_parent_id );
		return $create_list( $parsed_blocks, $attributes );
	}
}
