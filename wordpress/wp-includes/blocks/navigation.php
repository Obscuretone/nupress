<?php
/**
 * Server-side rendering of the `core/navigation` block.
 *
 * @package WordPress
 */

/**
 * Returns the submenu visibility value with backward compatibility
 * for the deprecated openSubmenusOnClick attribute.
 *
 * This function centralizes the migration logic from the boolean
 * openSubmenusOnClick to the new submenuVisibility enum.
 *
 * Backward compatibility: WordPress applies default attribute values, so submenuVisibility
 * will always have a value even for legacy blocks. We check the legacy openSubmenusOnClick
 * attribute first to preserve original behavior for blocks saved before the migration.
 *
 * @since 7.0.0
 *
 * @param array $attributes Block attributes containing submenuVisibility and/or openSubmenusOnClick.
 * @return string The visibility mode: 'hover', 'click', or 'always'.
 */
function block_core_navigation_get_submenu_visibility( $attributes ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_get_submenu_visibility( $attributes );
}

/**
 * Returns the custom properties used by the Navigation block for a layout.
 *
 * @since 7.1.0
 *
 * @param array $layout Layout configuration.
 * @return array Navigation layout custom property declarations.
 */
function block_core_navigation_get_layout_custom_property_declarations( $layout ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_get_layout_custom_property_declarations( $layout );
}

class_exists( 'WP_Navigation_Block_Renderer' );

// These functions are used for the __unstableLocation feature and only active
// when the gutenberg plugin is active.
if ( defined( 'IS_GUTENBERG_PLUGIN' ) && IS_GUTENBERG_PLUGIN ) {
	/**
	 * Returns the menu items for a WordPress menu location.
	 *
	 * @since 5.9.0
	 *
	 * @param string $location The menu location.
	 * @return array Menu items for the location.
	 */
	function block_core_navigation_get_menu_items_at_location( $location ) {
		if ( empty( $location ) ) {
			return;
		}

		// Build menu data. The following approximates the code in
		// `wp_nav_menu()` and `gutenberg_output_block_nav_menu`.

		// Find the location in the list of locations, returning early if the
		// location can't be found.
		$locations = get_nav_menu_locations();
		if ( ! isset( $locations[ $location ] ) ) {
			return;
		}

		// Get the menu from the location, returning early if there is no
		// menu or there was an error.
		$menu = wp_get_nav_menu_object( $locations[ $location ] );
		if ( ! $menu || is_wp_error( $menu ) ) {
			return;
		}

		$menu_items = wp_get_nav_menu_items( $menu->term_id, array( 'update_post_term_cache' => false ) );
		_wp_menu_item_classes_by_context( $menu_items );

		return $menu_items;
	}


	/**
	 * Sorts a standard array of menu items into a nested structure keyed by the
	 * id of the parent menu.
	 *
	 * @since 5.9.0
	 *
	 * @param array $menu_items Menu items to sort.
	 * @return array An array keyed by the id of the parent menu where each element
	 *               is an array of menu items that belong to that parent.
	 */
	function block_core_navigation_sort_menu_items_by_parent_id( $menu_items ) {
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

	/**
	 * Gets the inner blocks for the navigation block from the unstable location attribute.
	 *
	 * @since 6.5.0
	 *
	 * @param array $attributes The block attributes.
	 * @return WP_Block_List Returns the inner blocks for the navigation block.
	 */
	function block_core_navigation_get_inner_blocks_from_unstable_location( $attributes ) {
		$menu_items = block_core_navigation_get_menu_items_at_location( $attributes['__unstableLocation'] );
		if ( empty( $menu_items ) ) {
			return new WP_Block_List( array(), $attributes );
		}

		$menu_items_by_parent_id = block_core_navigation_sort_menu_items_by_parent_id( $menu_items );
		$parsed_blocks           = block_core_navigation_parse_blocks_from_menu_items( $menu_items_by_parent_id[0], $menu_items_by_parent_id );
		return new WP_Block_List( $parsed_blocks, $attributes );
	}
}

/**
 * Checks if the overlay HTML contains a navigation-overlay-close block.
 *
 * Uses WP_HTML_Tag_Processor to detect the close button in rendered output,
 * so it works when the overlay uses patterns (pattern content is rendered at
 * output time, not in the block tree).
 *
 * @since 7.0.0
 *
 * @param string $html The rendered overlay HTML.
 * @return bool True if a close button element is found.
 */
function block_core_navigation_overlay_html_has_close_block( $html ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_overlay_html_has_close_block( $html );
}

/**
 * Add Interactivity API directives to the navigation-overlay-close block
 * markup using the Tag Processor.
 *
 * @since 6.5.0
 *
 * @param WP_HTML_Tag_Processor $tags Markup of the navigation block.
 * @return string Overlay close markup with the directives injected.
 */
function block_core_navigation_add_directives_to_overlay_close( $tags ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_add_directives_to_overlay_close( $tags );
}

/**
 * Sets fetchpriority="low" on all IMG tags within the navigation overlay.
 *
 * Images in the overlay are hidden until the menu is opened, so they should
 * not compete with any actual LCP element image on the page.
 *
 * @since 7.0.0
 *
 * @param string $overlay_blocks_html The rendered HTML of the overlay blocks.
 * @return string Modified HTML with fetchpriority="low" on all IMG tags.
 */
function block_core_navigation_set_overlay_image_fetch_priority( string $overlay_blocks_html ): string {
	return WP_Blocks_Navigation_Functions::block_core_navigation_set_overlay_image_fetch_priority( $overlay_blocks_html );
}

/**
 * Add Interactivity API directives to the navigation-submenu and page-list
 * blocks markup using the Tag Processor.
 *
 * @since 6.3.0
 *
 * @param WP_HTML_Tag_Processor $tags             Markup of the navigation block.
 * @param array                 $block_attributes Block attributes.
 *
 * @return string Submenu markup with the directives injected.
 */
function block_core_navigation_add_directives_to_submenu( $tags, $block_attributes ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_add_directives_to_submenu( $tags, $block_attributes );
}

/**
 * Build an array with CSS classes and inline styles defining the colors
 * which will be applied to the navigation markup in the front-end.
 *
 * @since 5.9.0
 *
 * @param array $attributes Navigation block attributes.
 *
 * @return array Colors CSS classes and inline styles.
 */
function block_core_navigation_build_css_colors( $attributes ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_build_css_colors( $attributes );
}

/**
 * Build an array with CSS classes and inline styles defining the font sizes
 * which will be applied to the navigation markup in the front-end.
 *
 * @since 5.9.0
 *
 * @param array $attributes Navigation block attributes.
 *
 * @return array Font size CSS classes and inline styles.
 */
function block_core_navigation_build_css_font_sizes( $attributes ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_build_css_font_sizes( $attributes );
}

/**
 * Filter out empty "null" blocks from the block list.
 * 'parse_blocks' includes a null block with '\n\n' as the content when
 * it encounters whitespace. This is not a bug but rather how the parser
 * is designed.
 *
 * @since 5.9.0
 *
 * @param array $parsed_blocks the parsed blocks to be normalized.
 * @return array the normalized parsed blocks.
 */
function block_core_navigation_filter_out_empty_blocks( $parsed_blocks ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_filter_out_empty_blocks( $parsed_blocks );
}

/**
 * Recursively checks if blocks contain a specific block type.
 *
 * @since 7.0.0
 *
 * @param WP_Block_List $blocks           The list of blocks to check.
 * @param string        $block_type       The block type to search for (e.g., 'core/navigation').
 * @param array         $skip_block_types Optional. Block types to skip when recursing. Default empty array.
 * @return bool Returns true if the specified block type is found.
 */
function block_core_navigation_block_tree_has_block_type( $blocks, $block_type, $skip_block_types = array() ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_block_tree_has_block_type( $blocks, $block_type, $skip_block_types );
}

/**
 * Returns true if the navigation block contains a nested navigation block.
 *
 * @since 6.2.0
 * @deprecated 7.0.0 Use block_core_navigation_block_tree_has_block_type() instead.
 *
 * @param WP_Block_List $inner_blocks Inner block instance to be normalized.
 * @return bool true if the navigation block contains a nested navigation block.
 */
function block_core_navigation_block_contains_core_navigation( $inner_blocks ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_block_contains_core_navigation( $inner_blocks );
}

/**
 * Retrieves the appropriate fallback to be used on the front of the
 * site when there is no menu assigned to the Nav block.
 *
 * This aims to mirror how the fallback mechanic for wp_nav_menu works.
 * See https://developer.wordpress.org/reference/functions/wp_nav_menu/#more-information.
 *
 * @since 5.9.0
 *
 * @return array the array of blocks to be used as a fallback.
 */
function block_core_navigation_get_fallback_blocks() {
	return WP_Blocks_Navigation_Functions::block_core_navigation_get_fallback_blocks();
}

/**
 * Iterate through all inner blocks recursively and get navigation link block's post IDs.
 *
 * @since 6.0.0
 *
 * @param WP_Block_List $inner_blocks Block list class instance.
 *
 * @return array Array of post IDs.
 */
function block_core_navigation_get_post_ids( $inner_blocks ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_get_post_ids( $inner_blocks );
}

/**
 * Get post IDs from a navigation link block instance.
 *
 * @since 6.0.0
 *
 * @param WP_Block $block Instance of a block.
 *
 * @return array Array of post IDs.
 */
function block_core_navigation_from_block_get_post_ids( $block ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_from_block_get_post_ids( $block );
}

/**
 * Renders the `core/navigation` block on server.
 *
 * @since 5.9.0
 *
 * @param array    $attributes The block attributes.
 * @param string   $content    The saved content.
 * @param WP_Block $block      The parsed block.
 *
 * @return string Returns the navigation block markup.
 */
function render_block_core_navigation( $attributes, $content, $block ) {
	return WP_Blocks_Navigation_Functions::render_block_core_navigation( $attributes, $content, $block );
}

/**
 * Register the navigation block.
 *
 * @since 5.9.0
 *
 * @uses render_block_core_navigation()
 * @throws WP_Error An WP_Error exception parsing the block definition.
 */
function register_block_core_navigation() {
	return WP_Blocks_Navigation_Functions::register_block_core_navigation();
}

add_action( 'init', 'register_block_core_navigation' );

/**
 * Adds Navigation block support classes to inner list containers.
 *
 * State block support adds the generated `wp-states-*` class to the outer
 * block wrapper. The Navigation block renders its menu items inside an inner
 * `wp-block-navigation__container` list, so the same state class is also needed
 * there for state styles to apply directly to the menu list.
 *
 * Navigation also uses layout classes on its outer wrapper to define custom
 * properties consumed by its inner containers. Viewport layout styles cannot
 * change those classes, so equivalent custom properties and a scoping class
 * are generated for each configured viewport layout.
 *
 * The inner lists are built with `get_block_wrapper_attributes()`, so they also
 * receive the generated `wp-custom-css-*` class. Remove it from those lists so
 * custom CSS only targets the wrapper.
 *
 * Currently this is required as a workaround because of how difficult it is for nav
 * child blocks to inherit styles through the complex responsive nav block html. The
 * bug in https://github.com/WordPress/gutenberg/issues/62690 also prevents inheritance.
 *
 * @since 7.1.0
 *
 * @param string $block_content The block content.
 * @param array  $block         The full block, including name and attributes.
 * @return string The updated block content.
 */
function block_core_navigation_add_support_classes_to_container( $block_content, $block ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_add_support_classes_to_container( $block_content, $block );
}

add_filter( 'render_block', 'block_core_navigation_add_support_classes_to_container', 11, 2 );

/**
 * Filter that changes the parsed attribute values of navigation blocks contain typographic presets to contain the values directly.
 *
 * @since 5.9.0
 *
 * @param array $parsed_block The block being rendered.
 *
 * @return array The block being rendered without typographic presets.
 */
function block_core_navigation_typographic_presets_backcompatibility( $parsed_block ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_typographic_presets_backcompatibility( $parsed_block );
}

add_filter( 'render_block_data', 'block_core_navigation_typographic_presets_backcompatibility' );

/**
 * Turns menu item data into a nested array of parsed blocks
 *
 * @since 5.9.0
 *
 * @deprecated 6.3.0 Use WP_Navigation_Fallback::parse_blocks_from_menu_items() instead.
 *
 * @param array $menu_items              An array of menu items that represent
 *                                       an individual level of a menu.
 * @param array $menu_items_by_parent_id An array keyed by the id of the
 *                                       parent menu where each element is an
 *                                       array of menu items that belong to
 *                                       that parent.
 * @return array An array of parsed block data.
 */
function block_core_navigation_parse_blocks_from_menu_items( $menu_items, $menu_items_by_parent_id ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_parse_blocks_from_menu_items( $menu_items, $menu_items_by_parent_id );
}

/**
 * Get the classic navigation menu to use as a fallback.
 *
 * @since 6.2.0
 *
 * @deprecated 6.3.0 Use WP_Navigation_Fallback::get_classic_menu_fallback() instead.
 *
 * @return object WP_Term The classic navigation.
 */
function block_core_navigation_get_classic_menu_fallback() {
	return WP_Blocks_Navigation_Functions::block_core_navigation_get_classic_menu_fallback();
}

/**
 * Converts a classic navigation to blocks.
 *
 * @since 6.2.0
 *
 * @deprecated 6.3.0 Use WP_Navigation_Fallback::get_classic_menu_fallback_blocks() instead.
 *
 * @param object $classic_nav_menu WP_Term The classic navigation object to convert.
 * @return array the normalized parsed blocks.
 */
function block_core_navigation_get_classic_menu_fallback_blocks( $classic_nav_menu ) {
	return WP_Blocks_Navigation_Functions::block_core_navigation_get_classic_menu_fallback_blocks( $classic_nav_menu );
}

/**
 * If there's a classic menu then use it as a fallback.
 *
 * @since 6.2.0
 *
 * @deprecated 6.3.0 Use WP_Navigation_Fallback::create_classic_menu_fallback() instead.
 *
 * @return array the normalized parsed blocks.
 */
function block_core_navigation_maybe_use_classic_menu_fallback() {
	return WP_Blocks_Navigation_Functions::block_core_navigation_maybe_use_classic_menu_fallback();
}

/**
 * Finds the most recently published `wp_navigation` Post.
 *
 * @since 6.1.0
 *
 * @deprecated 6.3.0 Use WP_Navigation_Fallback::get_most_recently_published_navigation() instead.
 *
 * @return WP_Post|null the first non-empty Navigation or null.
 */
function block_core_navigation_get_most_recently_published_navigation() {
	return WP_Blocks_Navigation_Functions::block_core_navigation_get_most_recently_published_navigation();
}
