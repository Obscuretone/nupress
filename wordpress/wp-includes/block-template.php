<?php
/**
 * Block template loader functions.
 *
 * @package WordPress
 */

/**
 * Adds necessary hooks to resolve '_wp-find-template' requests.
 *
 * @access private
 * @since 5.9.0
 */
function _add_template_loader_filters() {
	return WP_Block_Template_Functions::_add_template_loader_filters();
}

/**
 * Renders a warning screen for empty block templates.
 *
 * @since 6.8.0
 *
 * @param WP_Block_Template $block_template The block template object.
 * @return string The warning screen HTML.
 */
function wp_render_empty_block_template_warning( $block_template ) {
	return WP_Block_Template_Functions::wp_render_empty_block_template_warning( $block_template );
}

/**
 * Finds a block template with equal or higher specificity than a given PHP template file.
 *
 * Internally, this communicates the block content that needs to be used by the template canvas through a global variable.
 *
 * @since 5.8.0
 * @since 6.3.0 Added `$_wp_current_template_id` global for editing of current template directly from the admin bar.
 *
 * @global string $_wp_current_template_content
 * @global string $_wp_current_template_id
 *
 * @param string   $template  Path to the template. See locate_template().
 * @param string   $type      Sanitized filename without extension.
 * @param string[] $templates A list of template candidates, in descending order of priority.
 * @return string The path to the Site Editor template canvas file, or the fallback PHP template.
 */
function locate_block_template( $template, $type, array $templates ) {
	return WP_Block_Template_Functions::locate_block_template( $template, $type, $templates );
}

/**
 * Returns the correct 'wp_template' to render for the request template type.
 *
 * @access private
 * @since 5.8.0
 * @since 5.9.0 Added the `$fallback_template` parameter.
 *
 * @param string   $template_type      The current template type.
 * @param string[] $template_hierarchy The current template hierarchy, ordered by priority.
 * @param string   $fallback_template  A PHP fallback template to use if no matching block template is found.
 * @return WP_Block_Template|null template A template object, or null if none could be found.
 */
function resolve_block_template( $template_type, $template_hierarchy, $fallback_template ) {
	return WP_Block_Template_Functions::resolve_block_template( $template_type, $template_hierarchy, $fallback_template );
}

/**
 * Displays title tag with content, regardless of whether theme has title-tag support.
 *
 * @access private
 * @since 5.8.0
 *
 * @see _wp_render_title_tag()
 */
function _block_template_render_title_tag() {
	return WP_Block_Template_Functions::_block_template_render_title_tag();
}

/**
 * Returns the markup for the current template.
 *
 * @access private
 * @since 5.8.0
 *
 * @global string   $_wp_current_template_id
 * @global string   $_wp_current_template_content
 * @global WP_Embed $wp_embed                     WordPress Embed object.
 * @global WP_Query $wp_query                     WordPress Query object.
 *
 * @return string Block template markup.
 */
function get_the_block_template_html() {
	return WP_Block_Template_Functions::get_the_block_template_html();
}

/**
 * Inserts the block template skip-link into the template HTML.
 *
 * When a `MAIN` element exists in the template, this function will ensure
 * that the element contains an `id` attribute, and it will insert a link to
 * that `MAIN` element before the first `DIV.wp-site-blocks` element, which
 * is the wrapper for all blocks in a block template as constructed by
 * {@see get_the_block_template_html()}.
 *
 * Example:
 *
 *     // Input.
 *     <div class="wp-site-blocks">
 *         <nav>...</nav>
 *         <main>
 *             <h2>...
 *
 *     // Output.
 *     <a href="#wp--skip-link--target" id="wp-skip-link" class="...">
 *     <div class="wp-site-blocks">
 *         <nav>...</nav>
 *         <main id="wp--skip-link--target">
 *             <h2>...
 *
 * When the `MAIN` element already contains a non-empty `id` value it will be
 * used instead of the default skip-link id.
 *
 * @access private
 * @since 7.0.0
 *
 * @param string $template_html Block template markup.
 * @return string Modified markup with skip link when applicable.
 */
function _block_template_add_skip_link( string $template_html ): string {
	return WP_Block_Template_Functions::_block_template_add_skip_link( $template_html );
}

/**
 * Renders a 'viewport' meta tag.
 *
 * This is hooked into {@see 'wp_head'} to decouple its output from the default template canvas.
 *
 * @access private
 * @since 5.8.0
 */
function _block_template_viewport_meta_tag() {
	return WP_Block_Template_Functions::_block_template_viewport_meta_tag();
}

/**
 * Strips .php or .html suffix from template file names.
 *
 * @access private
 * @since 5.8.0
 *
 * @param string $template_file Template file name.
 * @return string Template file name without extension.
 */
function _strip_template_file_suffix( $template_file ) {
	return WP_Block_Template_Functions::_strip_template_file_suffix( $template_file );
}

/**
 * Removes post details from block context when rendering a block template.
 *
 * @access private
 * @since 5.8.0
 *
 * @param array $context Default context.
 * @return array Filtered context.
 */
function _block_template_render_without_post_block_context( $context ) {
	return WP_Block_Template_Functions::_block_template_render_without_post_block_context( $context );
}

/**
 * Sets the current WP_Query to return auto-draft posts.
 *
 * The auto-draft status indicates a new post, so allow the WP_Query instance to
 * return an auto-draft post for template resolution when editing a new post.
 *
 * @access private
 * @since 5.9.0
 *
 * @param WP_Query $wp_query Current WP_Query instance, passed by reference.
 */
function _resolve_template_for_new_post( $wp_query ) {
	return WP_Block_Template_Functions::_resolve_template_for_new_post( $wp_query );
}

/**
 * Register a block template.
 *
 * @since 6.7.0
 *
 * @param string       $template_name  Template name in the form of `plugin_uri//template_name`.
 * @param array|string $args           {
 *     @type string        $title                 Optional. Title of the template as it will be shown in the Site Editor
 *                                                and other UI elements.
 *     @type string        $description           Optional. Description of the template as it will be shown in the Site
 *                                                Editor.
 *     @type string        $content               Optional. Default content of the template that will be used when the
 *                                                template is rendered or edited in the editor.
 *     @type string[]      $post_types            Optional. Array of post types to which the template should be available.
 *     @type string        $plugin                Optional. Slug of the plugin that registers the template.
 * }
 * @return WP_Block_Template|WP_Error The registered template object on success, WP_Error object on failure.
 *
 * @phpstan-param lowercase-string&non-falsy-string $template_name
 */
function register_block_template( $template_name, $args = array() ) {
	return WP_Block_Template_Functions::register_block_template( $template_name, $args );
}

/**
 * Unregister a block template.
 *
 * @since 6.7.0
 *
 * @param string $template_name Template name in the form of `plugin_uri//template_name`.
 * @return WP_Block_Template|WP_Error The unregistered template object on success, WP_Error object on failure or if the
 *                                    template doesn't exist.
 */
function unregister_block_template( $template_name ) {
	return WP_Block_Template_Functions::unregister_block_template( $template_name );
}
