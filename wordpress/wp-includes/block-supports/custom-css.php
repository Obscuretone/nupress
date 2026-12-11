<?php
/**
 * Custom CSS block support.
 *
 * @package WordPress
 */

/**
 * Checks whether a style node has a non-empty custom CSS string.
 *
 * @since 7.2.0
 * @access private
 *
 * @param mixed $style_node A style node, possibly containing a `css` key.
 * @return bool Whether the node has a non-empty custom CSS string.
 */
function wp_custom_css_has_value( $style_node ) {
	return WP_Block_Supports_Custom_Css_Functions::wp_custom_css_has_value( $style_node );
}

/**
 * Collects custom CSS defined for a block instance across its default,
 * pseudo-selector, and viewport states.
 *
 * @since 7.2.0
 * @access private
 *
 * @param array  $style                    The block's `style` attribute.
 * @param string $block_name               Block name.
 * @param array  $responsive_media_queries Media queries keyed by viewport state name.
 * @return array[] Custom CSS entries with `css`, `pseudo`, and `media_query` keys.
 */
function wp_get_custom_css_state_entries( $style, $block_name, $responsive_media_queries ) {
	return WP_Block_Supports_Custom_Css_Functions::wp_get_custom_css_state_entries( $style, $block_name, $responsive_media_queries );
}

/**
 * Validates and processes custom CSS for each block style state.
 *
 * @since 7.2.0
 * @access private
 *
 * @param array[] $state_entries Custom CSS entries.
 * @param string  $selector      Selector scoping the block instance.
 * @return string Processed CSS.
 */
function wp_process_custom_css_state_entries( $state_entries, $selector ) {
	return WP_Block_Supports_Custom_Css_Functions::wp_process_custom_css_state_entries( $state_entries, $selector );
}

/**
 * Generates the custom CSS class name for a block and registers its stylesheet.
 *
 * @since 7.2.0
 * @access private
 *
 * @param array $parsed_block The parsed block.
 * @return string|null The generated class name, or null if the block has no custom CSS to render.
 *
 * @phpstan-param array{
 *     blockName: string|null,
 *     attrs: array{
 *         className?: string,
 *         style?: array{
 *             css?: string,
 *             ...
 *         },
 *         ...
 *     },
 *     ...
 * } $parsed_block
 */
function wp_generate_custom_css_class_name( $parsed_block ) {
	return WP_Block_Supports_Custom_Css_Functions::wp_generate_custom_css_class_name( $parsed_block );
}

/**
 * Render the custom CSS stylesheet and add class name to block as required.
 *
 * @since 7.0.0
 *
 * @param array $parsed_block The parsed block.
 * @return array The same parsed block with custom CSS class name added if appropriate.
 *
 * @phpstan-param array{
 *     blockName: string|null,
 *     attrs: array{
 *         className?: string,
 *         style?: array{
 *             css?: string,
 *             ...
 *         },
 *         ...
 *     },
 *     ...
 * } $parsed_block
 * @phpstan-return array{
 *     blockName: string|null,
 *     attrs: array{
 *         className?: string,
 *         style?: array{
 *             css?: string,
 *             ...
 *         },
 *         ...
 *     },
 *     ...
 * }
 */
function wp_render_custom_css_support_styles( $parsed_block ) {
	return WP_Block_Supports_Custom_Css_Functions::wp_render_custom_css_support_styles( $parsed_block );
}

/**
 * Enqueues the block custom CSS styles.
 *
 * @since 7.0.0
 */
function wp_enqueue_block_custom_css() {
	return WP_Block_Supports_Custom_Css_Functions::wp_enqueue_block_custom_css();
}

/**
 * Applies the custom CSS class name to the block's rendered HTML.
 *
 * Uses the class name that {@see wp_render_custom_css_support_styles()}
 * stored in the block attributes. Blocks that a parent parsed and rendered
 * itself never reach that filter, so the class name is generated here instead
 * via {@see wp_generate_custom_css_class_name()}.
 *
 * @since 7.0.0
 * @since 7.2.0 Generates the class name when the block attributes lack one.
 *
 * @param string $block_content Rendered block content.
 * @param array  $block         Block object.
 * @return string Filtered block content.
 *
 * @phpstan-param array{
 *     blockName: string|null,
 *     attrs: array{
 *         className?: string,
 *         style?: array{
 *             css?: string,
 *             ...
 *         },
 *         ...
 *     },
 *     ...
 * } $block
 */
function wp_render_custom_css_class_name( $block_content, $block ) {
	return WP_Block_Supports_Custom_Css_Functions::wp_render_custom_css_class_name( $block_content, $block );
}

WP_Plugin_Functions::add_filter( 'render_block', 'wp_render_custom_css_class_name', 10, 2 );
WP_Plugin_Functions::add_filter( 'render_block_data', 'wp_render_custom_css_support_styles', 10, 1 );
WP_Plugin_Functions::add_action( 'wp_enqueue_scripts', 'wp_enqueue_block_custom_css', 1 );

/**
 * Registers the style block attribute for block types that support it.
 *
 * @since 7.0.0
 *
 * @param WP_Block_Type $block_type Block Type.
 */
function wp_register_custom_css_support( $block_type ) {
	return WP_Block_Supports_Custom_Css_Functions::wp_register_custom_css_support( $block_type );
}

/**
 * Removes custom CSS from a style attribute and any nested style states.
 *
 * @since 7.2.0
 * @access private
 *
 * @param array $style The block's `style` attribute.
 * @return array The style attribute with all `css` keys removed.
 */
function wp_strip_custom_css_from_style_array( $style ) {
	return WP_Block_Supports_Custom_Css_Functions::wp_strip_custom_css_from_style_array( $style );
}

/**
 * Strips custom CSS (`style.css` in attributes) from all blocks in post content.
 *
 * Uses {@see WP_Block_Parser::next_token()} to scan block tokens and surgically
 * replace only the attribute JSON that changed — no parse_blocks() +
 * serialize_blocks() round-trip needed.
 *
 * @since 7.0.0
 * @access private
 *
 * @param string $content Post content to filter, expected to be escaped with slashes.
 * @return string Filtered post content with block custom CSS removed.
 */
function wp_strip_custom_css_from_blocks( $content ) {
	return WP_Block_Supports_Custom_Css_Functions::wp_strip_custom_css_from_blocks( $content );
}

/**
 * Adds the filters to strip custom CSS from block content on save.
 * Priority of 8 to run before wp_filter_global_styles_post (priority 9) and wp_filter_post_kses (priority 10).
 *
 * @since 7.0.0
 * @access private
 */
function wp_custom_css_kses_init_filters() {
	return WP_Block_Supports_Custom_Css_Functions::wp_custom_css_kses_init_filters();
}

/**
 * Removes the filters that strip custom CSS from block content on save.
 * Priority of 8 to run before wp_filter_global_styles_post (priority 9) and wp_filter_post_kses (priority 10).
 *
 * @since 7.0.0
 * @access private
 */
function wp_custom_css_remove_filters() {
	return WP_Block_Supports_Custom_Css_Functions::wp_custom_css_remove_filters();
}

/**
 * Registers the custom CSS content filters if the user does not have the edit_css capability.
 *
 * @since 7.0.0
 * @access private
 */
function wp_custom_css_kses_init() {
	return WP_Block_Supports_Custom_Css_Functions::wp_custom_css_kses_init();
}

/**
 * Initializes custom CSS content filters when imported data should be filtered.
 *
 * Runs at priority 999 on {@see 'force_filtered_html_on_import'} to ensure it
 * fires after general KSES initialization, independently of user capabilities.
 * If the input of the filter is true it means we are in an import situation and should
 * enable the custom CSS filters, independently of the user capabilities.
 *
 * @since 7.0.0
 * @access private
 *
 * @param mixed $arg Input argument of the filter.
 * @return mixed Input argument of the filter.
 */
function wp_custom_css_force_filtered_html_on_import_filter( $arg ) {
	return WP_Block_Supports_Custom_Css_Functions::wp_custom_css_force_filtered_html_on_import_filter( $arg );
}

// Run before wp_filter_global_styles_post (priority 9) and wp_filter_post_kses (priority 10).
WP_Plugin_Functions::add_action( 'init', 'wp_custom_css_kses_init', 20 );
WP_Plugin_Functions::add_action( 'set_current_user', 'wp_custom_css_kses_init' );
WP_Plugin_Functions::add_filter( 'force_filtered_html_on_import', 'wp_custom_css_force_filtered_html_on_import_filter', 999 );

// Register the block support.
WP_Block_Supports::get_instance()->register(
	'custom-css',
	array(
		'register_attribute' => 'wp_register_custom_css_support',
	)
);
