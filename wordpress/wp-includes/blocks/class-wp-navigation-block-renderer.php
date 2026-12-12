<?php
/**
 * WP_Navigation_Block_Renderer definition.
 *
 * @package WordPress
 */

/**
 * Helper functions used to render the navigation block.
 *
 * @since 6.5.0
 */
class WP_Navigation_Block_Renderer {

	/**
	 * Used to determine whether or not a navigation has submenus.
	 *
	 * @since 6.5.0
	 */
	private static $has_submenus = false;

	/**
	 * Used to determine which blocks need an <li> wrapper.
	 *
	 * @since 6.5.0
	 *
	 * @var array
	 */
	private static $needs_list_item_wrapper = array(
		'core/site-title',
		'core/site-logo',
		'core/social-links',
	);

	/**
	 * Keeps track of all the navigation names that have been seen.
	 *
	 * @since 6.5.0
	 *
	 * @var array
	 */
	private static $seen_menu_names = array();


	/**
	 * Returns whether or not this is responsive navigation.
	 *
	 * @since 6.5.0
	 *
	 * @param array $attributes The block attributes.
	 * @return bool Returns whether or not this is responsive navigation.
	 */
	private static function is_responsive( $attributes ) {
		/**
		 * This is for backwards compatibility after the `isResponsive` attribute was been removed.
		 */

		$has_old_responsive_attribute = ! empty( $attributes['isResponsive'] ) && $attributes['isResponsive'];
		return isset( $attributes['overlayMenu'] ) && 'never' !== $attributes['overlayMenu'] || $has_old_responsive_attribute;
	}

	/**
	 * Returns whether or not a navigation has a submenu.
	 *
	 * @since 6.5.0
	 *
	 * @param WP_Block_List $inner_blocks The list of inner blocks.
	 * @return bool Returns whether or not a navigation has a submenu and also sets the member variable.
	 */
	private static function has_submenus( $inner_blocks ) {
		if ( true === static::$has_submenus ) {
			return static::$has_submenus;
		}

		foreach ( $inner_blocks as $inner_block ) {
			// If this is a page list then work out if any of the pages have children.
			if ( 'core/page-list' === $inner_block->name ) {
				$all_pages = WP_Post_Functions::get_pages(
					array(
						'sort_column' => 'menu_order,post_title',
						'order'       => 'asc',
					)
				);
				foreach ( (array) $all_pages as $page ) {
					if ( $page->post_parent ) {
						static::$has_submenus = true;
						break;
					}
				}
			}
			// If this is a navigation submenu then we know we have submenus.
			if ( 'core/navigation-submenu' === $inner_block->name ) {
				static::$has_submenus = true;
				break;
			}
		}

		return static::$has_submenus;
	}

	/**
	 * Determine whether the navigation blocks is interactive.
	 *
	 * @since 6.5.0
	 *
	 * @param array         $attributes   The block attributes.
	 * @param WP_Block_List $inner_blocks The list of inner blocks.
	 * @return bool Returns whether or not to load the view script.
	 */
	private static function is_interactive( $attributes, $inner_blocks ) {
		$has_submenus        = static::has_submenus( $inner_blocks );
		$is_responsive_menu  = static::is_responsive( $attributes );
		$computed_visibility = WP_Blocks_Navigation_Functions::block_core_navigation_get_submenu_visibility( $attributes );
		$open_on_click       = 'click' === $computed_visibility;
		$show_submenu_icon   = ! empty( $attributes['showSubmenuIcon'] );
		return ( $has_submenus && ( $open_on_click || $show_submenu_icon ) ) || $is_responsive_menu;
	}

	/**
	 * Returns whether or not a block needs a list item wrapper.
	 *
	 * @since 6.5.0
	 *
	 * @param WP_Block $block The block.
	 * @return bool Returns whether or not a block needs a list item wrapper.
	 */
	private static function does_block_need_a_list_item_wrapper( $block ) {

		/**
		 * Filter the list of blocks that need a list item wrapper.
		 *
		 * Affords the ability to customize which blocks need a list item wrapper when rendered
		 * within a core/navigation block.
		 * This is useful for blocks that are not list items but should be wrapped in a list
		 * item when used as a child of a navigation block.
		 *
		 * @since 6.5.0
		 *
		 * @param array $needs_list_item_wrapper The list of blocks that need a list item wrapper.
		 */
		$needs_list_item_wrapper = apply_filters( 'block_core_navigation_listable_blocks', static::$needs_list_item_wrapper );

		return in_array( $block->name, $needs_list_item_wrapper, true );
	}

	/**
	 * Returns the markup for a single inner block.
	 *
	 * @since 6.5.0
	 *
	 * @param WP_Block $inner_block The inner block.
	 * @return string Returns the markup for a single inner block.
	 */
	private static function get_markup_for_inner_block( $inner_block ) {
		$inner_block_content = $inner_block->render();
		if ( ! empty( $inner_block_content ) ) {
			if ( static::does_block_need_a_list_item_wrapper( $inner_block ) ) {
				return '<li class="wp-block-navigation-item">' . $inner_block_content . '</li>';
			}
		}

		return $inner_block_content;
	}

	/**
	 * Returns the html for blocks from a template part (without navigation container wrapper).
	 *
	 * @since 6.5.0
	 *
	 * @param WP_Block_List $blocks The list of blocks to render.
	 * @return string Returns the html for the template part blocks.
	 */
	private static function get_template_part_blocks_html( $blocks ) {
		$html = '';
		foreach ( $blocks as $block ) {
			$html .= $block->render();
		}
		return $html;
	}

	/**
	 * Returns the html for the inner blocks of the navigation block.
	 *
	 * @since 6.5.0
	 *
	 * @param array         $attributes   The block attributes.
	 * @param WP_Block_List $inner_blocks The list of inner blocks.
	 * @return string Returns the html for the inner blocks of the navigation block.
	 */
	private static function get_inner_blocks_html( $attributes, $inner_blocks, callable $create_processor ) {
		$has_submenus   = static::has_submenus( $inner_blocks );
		$is_interactive = static::is_interactive( $attributes, $inner_blocks );

		$style                = static::get_styles( $attributes );
		$class                = static::get_classes( $attributes );
		$container_attributes = get_block_wrapper_attributes(
			array(
				'class' => 'wp-block-navigation__container ' . $class,
				'style' => $style,
			)
		);

		$inner_blocks_html = '';
		$is_list_open      = false;

		foreach ( $inner_blocks as $inner_block ) {
			$inner_block_markup = static::get_markup_for_inner_block( $inner_block );
			// Skip hidden blocks (e.g. hidden via block visibility) that render
			// as an empty string. Without this check, empty markup is mistaken
			// for a non-list-item and incorrectly closes the open <ul>.
			if ( '' === $inner_block_markup ) {
				continue;
			}
			$p            = $create_processor( $inner_block_markup );
			$is_list_item = $p->next_tag( 'LI' );

			if ( $is_list_item && ! $is_list_open ) {
				$is_list_open       = true;
				$inner_blocks_html .= sprintf(
					'<ul %1$s>',
					$container_attributes
				);
			}

			if ( ! $is_list_item && $is_list_open ) {
				$is_list_open       = false;
				$inner_blocks_html .= '</ul>';
			}

			$inner_blocks_html .= $inner_block_markup;
		}

		if ( $is_list_open ) {
			$inner_blocks_html .= '</ul>';
		}

		// Add directives to the submenu if needed.
		if ( $has_submenus && $is_interactive ) {
			$tags              = $create_processor( $inner_blocks_html );
			$inner_blocks_html = WP_Blocks_Navigation_Functions::block_core_navigation_add_directives_to_submenu( $tags, $attributes );
		}

		return $inner_blocks_html;
	}

	/**
	 * Gets the inner blocks for the navigation block from the navigation post.
	 *
	 * @since 6.5.0
	 *
	 * @param array $attributes The block attributes.
	 * @return WP_Block_List Returns the inner blocks for the navigation block.
	 */
	private static function get_inner_blocks_from_navigation_post( $attributes, callable $create_list ) {
		$navigation_post = \get_post( $attributes['ref'] );
		if ( ! isset( $navigation_post ) ) {
			return $create_list( array(), $attributes );
		}

		// Only published posts are valid. If this is changed then a corresponding change
		// must also be implemented in `use-navigation-menu.js`.
		if ( 'publish' === $navigation_post->post_status ) {
			$parsed_blocks = WP_Blocks_Functions::parse_blocks( $navigation_post->post_content );

			// 'parse_blocks' includes a null block with '\n\n' as the content when
			// it encounters whitespace. This code strips it.
			$blocks = WP_Blocks_Navigation_Functions::block_core_navigation_filter_out_empty_blocks( $parsed_blocks );

			// Re-serialize, and run Block Hooks algorithm to inject hooked blocks.
			// TODO: See if we can move the apply_block_hooks_to_content_from_post_object() call
			// before the parse_blocks() call further above, to avoid the extra serialization/parsing.
			$markup = WP_Blocks_Functions::serialize_blocks( $blocks );
			$markup = WP_Blocks_Functions::apply_block_hooks_to_content_from_post_object( $markup, $navigation_post );
			$blocks = WP_Blocks_Functions::parse_blocks( $markup );

			// TODO - this uses the full navigation block attributes for the
			// context which could be refined.
			return $create_list( $blocks, $attributes );
		}
	}

	/**
	 * Gets the inner blocks for the navigation block from the fallback.
	 *
	 * @since 6.5.0
	 *
	 * @param array $attributes The block attributes.
	 * @return WP_Block_List Returns the inner blocks for the navigation block.
	 */
	private static function get_inner_blocks_from_fallback( $attributes, callable $create_list ) {
		$fallback_blocks = WP_Blocks_Navigation_Functions::block_core_navigation_get_fallback_blocks();

		// Fallback my have been filtered so do basic test for validity.
		if ( empty( $fallback_blocks ) || ! is_array( $fallback_blocks ) ) {
			return $create_list( array(), $attributes );
		}

		return $create_list( $fallback_blocks, $attributes );
	}

	/**
	 * Recursively disables overlay menu for navigation blocks within overlay blocks.
	 * Prevents nested overlays (inception).
	 *
	 * @since 6.5.0
	 *
	 * @param array $blocks Array of parsed block arrays.
	 * @return array Modified blocks with overlayMenu set to 'never' for navigation blocks.
	 */
	private static function disable_overlay_menu_for_nested_navigation_blocks( $blocks ) {
		if ( empty( $blocks ) || ! is_array( $blocks ) ) {
			return $blocks;
		}

		foreach ( $blocks as &$block ) {
			if ( ! isset( $block['blockName'] ) ) {
				continue;
			}

			// If this is a navigation block, disable its overlay menu.
			if ( 'core/navigation' === $block['blockName'] ) {
				if ( ! isset( $block['attrs'] ) ) {
					$block['attrs'] = array();
				}
				$block['attrs']['overlayMenu'] = 'never';
				// Mark this as a nested navigation within an overlay template part
				// so we can handle its rendering differently.
				$block['attrs']['_isWithinOverlayTemplatePart'] = true;
			}

			// Recursively process inner blocks.
			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$block['innerBlocks'] = static::disable_overlay_menu_for_nested_navigation_blocks( $block['innerBlocks'] );
			}
		}

		return $blocks;
	}

	/**
	 * Gets the inner blocks for the navigation block from an overlay template part.
	 *
	 * @since 6.5.0
	 *
	 * @param string $overlay_template_part_id The overlay template part ID in format "theme//slug".
	 * @param array  $attributes               The block attributes.
	 * @return WP_Block_List Returns the inner blocks for the overlay template part.
	 */
	private static function get_overlay_blocks_from_template_part( $overlay_template_part_id, $attributes, callable $create_query, callable $create_list ) {
		if ( empty( $overlay_template_part_id ) || ! is_string( $overlay_template_part_id ) ) {
			return $create_list( array(), $attributes );
		}

		// Parse the template part ID (format: "theme//slug").
		// If it's just a slug, construct the full ID using the current theme.
		$parts = explode( '//', $overlay_template_part_id, 2 );
		if ( count( $parts ) === 2 ) {
			// Already in "theme//slug" format (backward compatibility).
			$theme = $parts[0];
			$slug  = $parts[1];
		} else {
			// Just a slug, use current theme.
			$theme = WP_Theme_Functions::get_stylesheet();
			$slug  = $overlay_template_part_id;
		}

		// Only query for template parts from the active theme.
		if ( WP_Theme_Functions::get_stylesheet() !== $theme ) {
			return $create_list( array(), $attributes );
		}

		// Query for the template part post.
		$template_part_query = $create_query(
			array(
				'post_type'           => 'wp_template_part',
				'post_status'         => 'publish',
				'post_name__in'       => array( $slug ),
				'tax_query'           => array(
					array(
						'taxonomy' => 'wp_theme',
						'field'    => 'name',
						'terms'    => $theme,
					),
				),
				'posts_per_page'      => 1,
				'no_found_rows'       => true,
				'lazy_load_term_meta' => false, // Do not lazy load term meta, as template parts only have one term.
			)
		);

		$template_part_post = $template_part_query->have_posts() ? $template_part_query->next_post() : null;

		if ( ! $template_part_post ) {
			// Try to get from theme file if not in database.
			// Construct the full template part ID for get_block_file_template.
			$full_template_part_id = $theme . '//' . $slug;
			$block_template        = WP_Block_Template_Utils_Functions::get_block_file_template( $full_template_part_id, 'wp_template_part' );
			if ( isset( $block_template->content ) ) {
				// Expand shortcodes before parsing blocks, matching the order in
				// `render_block_core_template_part()`.
				$content       = \shortcode_unautop( $block_template->content );
				$content       = \do_shortcode( $content );
				$parsed_blocks = WP_Blocks_Functions::parse_blocks( $content );
				$blocks        = WP_Blocks_Navigation_Functions::block_core_navigation_filter_out_empty_blocks( $parsed_blocks );
				// Disable overlay menu for any navigation blocks within the overlay to prevent nested overlays.
				$blocks = static::disable_overlay_menu_for_nested_navigation_blocks( $blocks );
				return $create_list( $blocks, $attributes );
			}
			return $create_list( array(), $attributes );
		}

		// Get the template part content.
		$block_template = WP_Block_Template_Utils_Functions::_build_block_template_result_from_post( $template_part_post );
		if ( ! isset( $block_template->content ) ) {
			return $create_list( array(), $attributes );
		}

		$parsed_blocks = WP_Blocks_Functions::parse_blocks( $block_template->content );

		// 'parse_blocks' includes a null block with '\n\n' as the content when
		// it encounters whitespace. This code strips it.
		$blocks = WP_Blocks_Navigation_Functions::block_core_navigation_filter_out_empty_blocks( $parsed_blocks );

		// Re-serialize, and run Block Hooks algorithm to inject hooked blocks.
		$markup = WP_Blocks_Functions::serialize_blocks( $blocks );
		$markup = WP_Blocks_Functions::apply_block_hooks_to_content_from_post_object( $markup, $template_part_post );

		// Expand shortcodes before parsing blocks, matching the order in
		// `render_block_core_template_part()`.
		$markup = \shortcode_unautop( $markup );
		$markup = \do_shortcode( $markup );

		$blocks = WP_Blocks_Functions::parse_blocks( $markup );

		// Disable overlay menu for any navigation blocks within the overlay to prevent nested overlays.
		$blocks = static::disable_overlay_menu_for_nested_navigation_blocks( $blocks );

		return $create_list( $blocks, $attributes );
	}

	/**
	 * Gets the inner blocks for the navigation block.
	 *
	 * @since 6.5.0
	 *
	 * @param array    $attributes The block attributes.
	 * @param WP_Block $block      The parsed block.
	 * @return WP_Block_List Returns the inner blocks for the navigation block.
	 */
	private static function get_inner_blocks( $attributes, $block, callable $create_list ) {
		$inner_blocks = $block->inner_blocks;

		// Ensure that blocks saved with the legacy ref attribute name (navigationMenuId) continue to render.
		if ( array_key_exists( 'navigationMenuId', $attributes ) ) {
			$attributes['ref'] = $attributes['navigationMenuId'];
		}

		// If:
		// - the gutenberg plugin is active
		// - `__unstableLocation` is defined
		// - we have menu items at the defined location
		// - we don't have a relationship to a `wp_navigation` Post (via `ref`).
		// ...then create inner blocks from the classic menu assigned to that location.
		if (
			defined( 'IS_GUTENBERG_PLUGIN' ) && IS_GUTENBERG_PLUGIN &&
			array_key_exists( '__unstableLocation', $attributes ) &&
			! array_key_exists( 'ref', $attributes ) &&
			! empty( WP_Blocks_Navigation_Functions::block_core_navigation_get_menu_items_at_location( $attributes['__unstableLocation'] ) )
		) {
			$inner_blocks = WP_Blocks_Navigation_Functions::block_core_navigation_get_inner_blocks_from_unstable_location( $attributes, $create_list );
		}

		// Load inner blocks from the navigation post.
		if ( array_key_exists( 'ref', $attributes ) ) {
			$inner_blocks = static::get_inner_blocks_from_navigation_post( $attributes, $create_list );
		}

		// If there are no inner blocks then fallback to rendering an appropriate fallback.
		if ( empty( $inner_blocks ) ) {
			$inner_blocks = static::get_inner_blocks_from_fallback( $attributes, $create_list );
		}

		/**
		 * Filter navigation block $inner_blocks.
		 * Allows modification of a navigation block menu items.
		 *
		 * @since 6.1.0
		 *
		 * @param \WP_Block_List $inner_blocks
		 */
		$inner_blocks = apply_filters( 'block_core_navigation_render_inner_blocks', $inner_blocks );

		$post_ids = WP_Blocks_Navigation_Functions::block_core_navigation_get_post_ids( $inner_blocks );
		if ( $post_ids ) {
			\_prime_post_caches( $post_ids, false, false );
		}

		return $inner_blocks;
	}

	/**
	 * Gets the name of the current navigation, if it has one.
	 *
	 * @since 6.5.0
	 *
	 * @param array $attributes The block attributes.
	 * @return string Returns the name of the navigation.
	 */
	private static function get_navigation_name( $attributes ) {

		$navigation_name = $attributes['ariaLabel'] ?? '';

		if ( ! empty( $navigation_name ) ) {
			return $navigation_name;
		}

		// Load the navigation post.
		if ( array_key_exists( 'ref', $attributes ) ) {
			$navigation_post = \get_post( $attributes['ref'] );
			if ( ! isset( $navigation_post ) ) {
				return $navigation_name;
			}

			// Only published posts are valid. If this is changed then a corresponding change
			// must also be implemented in `use-navigation-menu.js`.
			if ( 'publish' === $navigation_post->post_status ) {
				return $navigation_post->post_title;
			}
		}

		return $navigation_name;
	}

	/**
	 * Returns the layout class for the navigation block.
	 *
	 * @since 6.5.0
	 *
	 * @param array $attributes The block attributes.
	 * @return string Returns the layout class for the navigation block.
	 */
	private static function get_layout_class( $attributes ) {
		$layout_justification = array(
			'left'          => 'items-justified-left',
			'right'         => 'items-justified-right',
			'center'        => 'items-justified-center',
			'space-between' => 'items-justified-space-between',
		);

		$layout_class        = '';
		$nav_justify_content = $attributes['layout']['justifyContent'] ?? null;
		if (
			is_string( $nav_justify_content ) &&
			isset( $layout_justification[ $nav_justify_content ] )
		) {
			$layout_class .= $layout_justification[ $nav_justify_content ];
		}
		if ( isset( $attributes['layout']['orientation'] ) && 'vertical' === $attributes['layout']['orientation'] ) {
			$layout_class .= ' is-vertical';
		}

		if ( isset( $attributes['layout']['flexWrap'] ) && 'nowrap' === $attributes['layout']['flexWrap'] ) {
			$layout_class .= ' no-wrap';
		}
		return $layout_class;
	}

	/**
	 * Return classes for the navigation block.
	 *
	 * @since 6.5.0
	 *
	 * @param array $attributes The block attributes.
	 * @return string Returns the classes for the navigation block.
	 */
	private static function get_classes( $attributes ) {
		// Restore legacy classnames for submenu positioning.
		$layout_class       = static::get_layout_class( $attributes );
		$colors             = WP_Blocks_Navigation_Functions::block_core_navigation_build_css_colors( $attributes );
		$font_sizes         = WP_Blocks_Navigation_Functions::block_core_navigation_build_css_font_sizes( $attributes );
		$is_responsive_menu = static::is_responsive( $attributes );

		// Manually add block support text decoration as CSS class.
		$text_decoration       = $attributes['style']['typography']['textDecoration'] ?? null;
		$text_decoration_class = sprintf( 'has-text-decoration-%s', $text_decoration );

		$classes = array_merge(
			$colors['css_classes'],
			$font_sizes['css_classes'],
			$is_responsive_menu ? array( 'is-responsive' ) : array(),
			$layout_class ? array( $layout_class ) : array(),
			$text_decoration ? array( $text_decoration_class ) : array()
		);
		return implode( ' ', $classes );
	}

	/**
	 * Get styles for the navigation block.
	 *
	 * @since 6.5.0
	 *
	 * @param array $attributes The block attributes.
	 * @return string Returns the styles for the navigation block.
	 */
	private static function get_styles( $attributes ) {
		$colors       = WP_Blocks_Navigation_Functions::block_core_navigation_build_css_colors( $attributes );
		$font_sizes   = WP_Blocks_Navigation_Functions::block_core_navigation_build_css_font_sizes( $attributes );
		$block_styles = $attributes['styles'] ?? '';
		return $block_styles . $colors['inline_styles'] . $font_sizes['inline_styles'];
	}

	/**
	 * Get responsive container classes for the navigation block.
	 *
	 * @since 7.0.0
	 *
	 * @param bool  $is_hidden_by_default Whether the responsive menu is hidden by default.
	 * @param bool  $has_custom_overlay   Whether a custom overlay is used.
	 * @param array $colors               The colors array.
	 * @return array Returns the responsive container classes.
	 *
	 * @phpstan-param array{
	 *     overlay_css_classes: list<string>,
	 *     ...
	 * } $colors
	 */
	private static function get_responsive_container_classes( $is_hidden_by_default, $has_custom_overlay, $colors ) {
		$responsive_container_classes = array( 'wp-block-navigation__responsive-container' );

		if ( $is_hidden_by_default ) {
			$responsive_container_classes[] = 'hidden-by-default';
		}

		if ( $has_custom_overlay ) {
			$responsive_container_classes[] = 'disable-default-overlay';
		} else {
			// Don't apply overlay color classes if using a custom overlay template part.
			// The custom overlay is responsible for its own styling.
			$responsive_container_classes[] = implode( ' ', $colors['overlay_css_classes'] );
		}

		return $responsive_container_classes;
	}

	/**
	 * Get overlay inline styles for the navigation block.
	 *
	 * @since 7.0.0
	 *
	 * @param bool  $has_custom_overlay Whether a custom overlay is used.
	 * @param array $colors             The colors array.
	 * @return string Returns the overlay inline styles.
	 *
	 * @phpstan-param array{
	 *     overlay_inline_styles: string,
	 *     ...
	 * } $colors
	 */
	private static function get_overlay_inline_styles( $has_custom_overlay, $colors ) {
		$overlay_inline_styles = $has_custom_overlay ? '' : WP_Formatting_Functions::esc_attr( WP_Kses_Functions::safecss_filter_attr( $colors['overlay_inline_styles'] ) );
		return ( ! empty( $overlay_inline_styles ) ) ? "style=\"$overlay_inline_styles\"" : '';
	}

	/**
	 * Get the responsive container markup
	 *
	 * @since 6.5.0
	 *
	 * @param array         $attributes        The block attributes.
	 * @param WP_Block_List $inner_blocks      The list of inner blocks.
	 * @param string        $inner_blocks_html The markup for the inner blocks.
	 * @return string Returns the container markup.
	 */
	private static function get_responsive_container_markup( $attributes, $inner_blocks, $inner_blocks_html, callable $create_processor, callable $create_query, callable $create_list ) {
		$is_interactive  = static::is_interactive( $attributes, $inner_blocks );
		$colors          = WP_Blocks_Navigation_Functions::block_core_navigation_build_css_colors( $attributes );
		$modal_unique_id = WP_Functions_Functions::wp_unique_id( 'modal-' );

		$is_hidden_by_default = isset( $attributes['overlayMenu'] ) && 'always' === $attributes['overlayMenu'];

		// Set-up variables for custom overlays.
		$has_custom_overlay             = false;
		$close_button_markup            = '';
		$has_custom_overlay_close_block = false;
		$overlay_blocks_html            = '';
		$custom_overlay_markup          = '';

		// Check if an overlay template part is selected and render it.
		// This needs to happen before building classes so we know if overlay blocks actually exist.
		if ( ! empty( $attributes['overlay'] ) ) {
			// Get blocks from the overlay template part.
			$overlay_blocks = static::get_overlay_blocks_from_template_part( $attributes['overlay'], $attributes, $create_query, $create_list );
			// Render template part blocks directly without navigation container wrapper.
			$overlay_blocks_html = static::get_template_part_blocks_html( $overlay_blocks );
			// Check if overlay contains a navigation-overlay-close block (detect in rendered HTML so it works with patterns).
			$has_custom_overlay_close_block = WP_Blocks_Navigation_Functions::block_core_navigation_overlay_html_has_close_block( $overlay_blocks_html );
			// Add Interactivity API directives to the overlay close block if present.
			if ( $has_custom_overlay_close_block && $is_interactive ) {
				$tags                = $create_processor( $overlay_blocks_html );
				$overlay_blocks_html = WP_Blocks_Navigation_Functions::block_core_navigation_add_directives_to_overlay_close( $tags );
			}
			// Images in the overlay are hidden until the menu is opened. Pre-set
			// fetchpriority="low" so that when wp_filter_content_tags() processes the
			// parent template part, it sees the attribute already present and calls
			// wp_get_loading_optimization_attributes() with fetchpriority="low", which both prevents
			// fetchpriority="high" from being added and stops the LCP counter from being incremented.
			$overlay_blocks_html = WP_Blocks_Navigation_Functions::block_core_navigation_set_overlay_image_fetch_priority( $overlay_blocks_html );
		}

		$has_custom_overlay = ! empty( $overlay_blocks_html );

		$responsive_container_classes = static::get_responsive_container_classes( $is_hidden_by_default, $has_custom_overlay, $colors );

		$open_button_classes = array(
			'wp-block-navigation__responsive-container-open',
			$is_hidden_by_default ? 'always-shown' : '',
		);

		$should_display_icon_label = isset( $attributes['hasIcon'] ) && true === $attributes['hasIcon'];
		$toggle_button_icon        = '<svg width="24" height="24" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7.5h16v1.5H4z"></path><path d="M4 15h16v1.5H4z"></path></svg>';
		if ( isset( $attributes['icon'] ) ) {
			if ( 'menu' === $attributes['icon'] ) {
				$toggle_button_icon = '<svg width="24" height="24" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M5 5v1.5h14V5H5z"></path><path d="M5 12.8h14v-1.5H5v1.5z"></path><path d="M5 19h14v-1.5H5V19z"></path></svg>';
			}
		}
		$toggle_button_content       = $should_display_icon_label ? $toggle_button_icon : __( 'Menu' );
		$toggle_close_button_icon    = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="m13.06 12 6.47-6.47-1.06-1.06L12 10.94 5.53 4.47 4.47 5.53 10.94 12l-6.47 6.47 1.06 1.06L12 13.06l6.47 6.47 1.06-1.06L13.06 12Z"></path></svg>';
		$toggle_close_button_content = $should_display_icon_label ? $toggle_close_button_icon : __( 'Close' );
		$toggle_aria_label_open      = $should_display_icon_label ? 'aria-label="' . __( 'Open menu' ) . '"' : ''; // Open button label.
		$toggle_aria_label_close     = $should_display_icon_label ? 'aria-label="' . __( 'Close menu' ) . '"' : ''; // Close button label.

		// Add Interactivity API directives to the markup if needed.
		$open_button_directives          = '';
		$responsive_container_directives = '';
		$responsive_dialog_directives    = '';
		$close_button_directives         = '';
		if ( $is_interactive ) {
			$open_button_directives                  = '
				data-wp-on--click="actions.openMenuOnClick"
				data-wp-on--keydown="actions.handleMenuKeydown"
			';
			$responsive_container_directives         = '
				data-wp-class--has-modal-open="state.isMenuOpen"
				data-wp-class--is-menu-open="state.isMenuOpen"
				data-wp-watch="callbacks.initMenu"
				data-wp-on--keydown="actions.handleMenuKeydown"
				data-wp-on--focusout="actions.handleMenuFocusout"
				tabindex="-1"
			';
			$responsive_dialog_directives            = '
				data-wp-bind--aria-modal="state.ariaModal"
				data-wp-bind--aria-label="state.ariaLabel"
				data-wp-bind--role="state.roleAttribute"
			';
			$close_button_directives                 = '
				data-wp-on--click="actions.closeMenuOnClick"
			';
			$responsive_container_content_directives = '
				data-wp-watch="callbacks.focusFirstElement"
			';

			// The default overlay displays every submenu it contains; a custom overlay
			// opts out through the `disable-default-overlay` class on this container.
			// Submenus inherit this flag to tell the two apart, derived from the same
			// value as that class so the markup and the styles cannot disagree.
			if ( $has_custom_overlay ) {
				$responsive_container_directives .= ' ' . WP_Interactivity_Api_Interactivity_Api_Functions::wp_interactivity_data_wp_context( array( 'hasCustomOverlay' => true ) );
			}
		}

		// Don't apply overlay inline styles if using a custom overlay template part.
		// The custom overlay is responsible for its own styling.
		$overlay_inline_styles = static::get_overlay_inline_styles( $has_custom_overlay, $colors );

		if ( $has_custom_overlay ) {
			$custom_overlay_markup = sprintf(
				'<div class="wp-block-navigation__overlay-container">%s</div>',
				$overlay_blocks_html
			);
		}

		// Show default close button for all responsive navigation,
		// unless custom overlay has its own close block.
		if ( ! $has_custom_overlay_close_block ) {
			$close_button_markup = sprintf(
				'<button %1$s class="wp-block-navigation__responsive-container-close" %2$s>%3$s</button>',
				$toggle_aria_label_close,
				$close_button_directives,
				$toggle_close_button_content
			);
		}

		return sprintf(
			'<button aria-haspopup="dialog" %3$s class="%6$s" %10$s>%8$s</button>
				<div class="%5$s" %7$s id="%1$s" %11$s>
					<div class="wp-block-navigation__responsive-close" tabindex="-1">
						<div class="wp-block-navigation__responsive-dialog" %12$s>
							%13$s
							<div class="wp-block-navigation__responsive-container-content" %14$s id="%1$s-content">
								%2$s
								%15$s
							</div>
						</div>
					</div>
				</div>',
			WP_Formatting_Functions::esc_attr( $modal_unique_id ),
			$inner_blocks_html,
			$toggle_aria_label_open,
			$toggle_aria_label_close,
			WP_Formatting_Functions::esc_attr( trim( implode( ' ', $responsive_container_classes ) ) ),
			WP_Formatting_Functions::esc_attr( trim( implode( ' ', $open_button_classes ) ) ),
			$overlay_inline_styles,
			$toggle_button_content,
			$toggle_close_button_content,
			$open_button_directives,
			$responsive_container_directives,
			$responsive_dialog_directives,
			$close_button_markup,
			$responsive_container_content_directives,
			$has_custom_overlay ? $custom_overlay_markup : ''
		);
	}

	/**
	 * Get the wrapper attributes
	 *
	 * @since 6.5.0
	 *
	 * @param array         $attributes   The block attributes.
	 * @param WP_Block_List $inner_blocks A list of inner blocks.
	 * @return string Returns the navigation block markup.
	 */
	private static function get_nav_attributes( $attributes, $inner_blocks ) {
		$is_interactive     = static::is_interactive( $attributes, $inner_blocks );
		$is_responsive_menu = static::is_responsive( $attributes );
		$style              = static::get_styles( $attributes );
		$class              = static::get_classes( $attributes );
		$extra_attributes   = array(
			'class' => $class,
			'style' => $style,
		);
		// Only add aria-label for top-level navigation blocks.
		// Skip navigation blocks marked as being within overlay template parts.
		$is_within_overlay = $attributes['_isWithinOverlayTemplatePart'] ?? false;
		if ( $is_within_overlay ) {
			$nav_menu_name = static::get_navigation_name( $attributes );
		} else {
			$nav_menu_name = static::get_unique_navigation_name( $attributes );
		}

		if ( ! empty( $nav_menu_name ) ) {
			$extra_attributes['aria-label'] = $nav_menu_name;
		}
		$wrapper_attributes = get_block_wrapper_attributes( $extra_attributes );

		if ( $is_responsive_menu ) {
			$nav_element_directives = static::get_nav_element_directives( $is_interactive );
			$wrapper_attributes    .= ' ' . $nav_element_directives;
		}

		return $wrapper_attributes;
	}

	/**
	 * Gets the nav element directives.
	 *
	 * @since 6.5.0
	 *
	 * @param bool $is_interactive Whether the block is interactive.
	 * @return string the directives for the navigation element.
	 */
	private static function get_nav_element_directives( $is_interactive ) {
		if ( ! $is_interactive ) {
			return '';
		}
		// When adding to this array be mindful of security concerns.
		$nav_element_context    = WP_Interactivity_Api_Interactivity_Api_Functions::wp_interactivity_data_wp_context(
			array(
				'overlayOpenedBy' => array(
					'click' => false,
					'hover' => false,
					'focus' => false,
				),
				'type'            => 'overlay',
				'roleAttribute'   => '',
				'ariaLabel'       => __( 'Menu' ),
			)
		);
		$nav_element_directives = '
		 data-wp-interactive="core/navigation" '
		. $nav_element_context;

		return $nav_element_directives;
	}

	/**
	 * Handle view script module loading.
	 *
	 * @since 6.5.0
	 *
	 * @param array         $attributes   The block attributes.
	 * @param WP_Block      $block        The parsed block.
	 * @param WP_Block_List $inner_blocks The list of inner blocks.
	 */
	private static function handle_view_script_module_loading( $attributes, $block, $inner_blocks ) {
		if ( static::is_interactive( $attributes, $inner_blocks ) ) {
			WP_Script_Modules_Functions::wp_enqueue_script_module( '@wordpress/block-library/navigation/view' );
		}
	}

	/**
	 * Returns the markup for the navigation block.
	 *
	 * @since 6.5.0
	 *
	 * @param array         $attributes   The block attributes.
	 * @param WP_Block_List $inner_blocks The list of inner blocks.
	 * @return string Returns the navigation wrapper markup.
	 */
	private static function get_inner_block_markup( $attributes, $inner_blocks, callable $create_processor, callable $create_query, callable $create_list ) {
		$inner_blocks_html = static::get_inner_blocks_html( $attributes, $inner_blocks, $create_processor );
		if ( static::is_responsive( $attributes ) ) {
			return static::get_responsive_container_markup( $attributes, $inner_blocks, $inner_blocks_html, $create_processor, $create_query, $create_list );
		}
		return $inner_blocks_html;
	}

	/**
	 * Returns a unique name for the navigation.
	 *
	 * @since 6.5.0
	 *
	 * @param array $attributes The block attributes.
	 * @return string Returns a unique name for the navigation.
	 */
	private static function get_unique_navigation_name( $attributes ) {
		$nav_menu_name = static::get_navigation_name( $attributes );

		// This is used to count the number of times a navigation name has been seen,
		// so that we can ensure every navigation has a unique id.
		if ( isset( static::$seen_menu_names[ $nav_menu_name ] ) ) {
			++static::$seen_menu_names[ $nav_menu_name ];
		} else {
			static::$seen_menu_names[ $nav_menu_name ] = 1;
		}

		// If the menu name has been used previously then append an ID
		// to the name to ensure uniqueness across a given post.
		if ( isset( static::$seen_menu_names[ $nav_menu_name ] ) && static::$seen_menu_names[ $nav_menu_name ] > 1 ) {
			$count         = static::$seen_menu_names[ $nav_menu_name ];
			$nav_menu_name = $nav_menu_name . ' ' . ( $count );
		}

		return $nav_menu_name;
	}

	/**
	 * Renders the navigation block.
	 *
	 * @since 6.5.0
	 *
	 * @param array    $attributes The block attributes.
	 * @param string   $content    The saved content.
	 * @param WP_Block $block      The parsed block.
	 * @return string Returns the navigation block markup.
	 */
	public static function render( $attributes, $content, $block, ?callable $create_processor = null, ?callable $create_query = null, ?callable $create_list = null ) {
		$create_list ??= array( WP_Block_Factory::class, 'create_list' );
		$create_query ??= array( WP_Query_Factory::class, 'create_post_query' );
		$create_processor ??= array( WP_HTML_Factory::class, 'create_tag_processor' );

		/**
		 * Deprecated:
		 * The rgbTextColor and rgbBackgroundColor attributes
		 * have been deprecated in favor of
		 * customTextColor and customBackgroundColor ones.
		 * Move the values from old attrs to the new ones.
		 */
		if ( isset( $attributes['rgbTextColor'] ) && empty( $attributes['textColor'] ) ) {
			$attributes['customTextColor'] = $attributes['rgbTextColor'];
		}

		if ( isset( $attributes['rgbBackgroundColor'] ) && empty( $attributes['backgroundColor'] ) ) {
			$attributes['customBackgroundColor'] = $attributes['rgbBackgroundColor'];
		}

		unset( $attributes['rgbTextColor'], $attributes['rgbBackgroundColor'] );

		// Submenu detection is memoized while a navigation block renders. Reset it so
		// the result of a previously rendered navigation block is not reused for this one.
		static::$has_submenus = false;

		$inner_blocks = static::get_inner_blocks( $attributes, $block, $create_list );
		// Prevent navigation blocks referencing themselves from rendering.
		if ( WP_Blocks_Navigation_Functions::block_core_navigation_block_tree_has_block_type(
			$inner_blocks,
			'core/navigation'
		) ) {
			return '';
		}

		static::handle_view_script_module_loading( $attributes, $block, $inner_blocks );

		// Use div wrapper if this navigation block is within an overlay template part.
		$is_within_overlay = $attributes['_isWithinOverlayTemplatePart'] ?? false;
		$tag_name          = $is_within_overlay ? 'div' : 'nav';

		return sprintf(
			'<%1$s %2$s>%3$s</%1$s>',
			$tag_name,
			static::get_nav_attributes( $attributes, $inner_blocks ),
			static::get_inner_block_markup( $attributes, $inner_blocks, $create_processor, $create_query, $create_list )
		);
	}
}
