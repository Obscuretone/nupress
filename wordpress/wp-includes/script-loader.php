<?php
/**
 * WordPress scripts and styles default loader.
 *
 * This constant is used to manage the loading of scripts and CSS:
 * define('SCRIPT_DEBUG', true); loads the development (non-minified) versions of all scripts and CSS.
 *
 * @package WordPress
 */

/** WordPress Dependency Class */
class_exists( '_WP_Dependency' );

/** WordPress Dependencies Class */
class_exists( 'WP_Dependencies' );

/** WordPress Scripts Class */
class_exists( 'WP_Scripts' );

/** WordPress Scripts Functions */
require ABSPATH . WPINC . '/functions.wp-scripts.php';

/** WordPress Styles Class */
class_exists( 'WP_Styles' );

/** WordPress Styles Functions */
require ABSPATH . WPINC . '/functions.wp-styles.php';

/**
 * Registers TinyMCE scripts.
 *
 * TinyMCE core and the compat3x plugin are registered as separate files. TinyMCE loads its theme
 * and any other plugins itself when an editor is initialized. The `wp-tinymce.js` bundle of all of
 * them is no longer registered, but it can still be registered in their place under the
 * `wp-tinymce` handle.
 *
 * @since 5.0.0
 * @since 7.2.0 The `wp-tinymce.js` bundle is no longer registered, regardless of whether scripts
 *              are concatenated or compressed.
 * @since 7.2.0 The `$force_uncompressed` parameter was deprecated and renamed to `$deprecated`.
 *
 * @global string $tinymce_version
 *
 * @param WP_Scripts $scripts    WP_Scripts object.
 * @param bool       $deprecated Not used.
 *
 * @phpstan-param false $deprecated
 */
function wp_register_tinymce_scripts( $scripts, $deprecated = false ): void {
	WP_Script_Loader_Functions::wp_register_tinymce_scripts( $scripts, $deprecated );
}

/**
 * Registers all the WordPress vendor scripts that are in the standardized
 * `js/dist/vendor/` location.
 *
 * For the order of `$scripts->add` see `wp_default_scripts`.
 *
 * @since 5.0.0
 *
 * @global WP_Locale $wp_locale WordPress date and time locale object.
 *
 * @param WP_Scripts $scripts WP_Scripts object.
 */
function wp_default_packages_vendor( $scripts ) {
	return WP_Script_Loader_Functions::wp_default_packages_vendor( $scripts );
}

/**
 * Registers development scripts that integrate with `@wordpress/scripts`.
 *
 * These scripts enable hot module replacement (HMR) for block development
 * when using `wp-scripts start --hot`.
 *
 * @link https://github.com/WordPress/gutenberg/tree/trunk/packages/scripts#start
 *
 * @since 6.0.0
 *
 * @param WP_Scripts $scripts WP_Scripts object.
 */
function wp_register_development_scripts( $scripts ) {
	return WP_Script_Loader_Functions::wp_register_development_scripts( $scripts );
}

/**
 * Returns contents of an inline script used in appending polyfill scripts for
 * browsers which fail the provided tests. The provided array is a mapping from
 * a condition to verify feature support to its polyfill script handle.
 *
 * @since 5.0.0
 *
 * @param WP_Scripts $scripts WP_Scripts object.
 * @param string[]   $tests   Features to detect.
 * @return string Conditional polyfill inline script.
 */
function wp_get_script_polyfill( $scripts, $tests ) {
	return WP_Script_Loader_Functions::wp_get_script_polyfill( $scripts, $tests );
}

/**
 * Registers all the WordPress packages scripts that are in the standardized
 * `js/dist/` location.
 *
 * For the order of `$scripts->add` see `wp_default_scripts`.
 *
 * @since 5.0.0
 *
 * @param WP_Scripts $scripts WP_Scripts object.
 */
function wp_default_packages_scripts( $scripts ) {
	return WP_Script_Loader_Functions::wp_default_packages_scripts( $scripts );
}

/**
 * Adds inline scripts required for the WordPress JavaScript packages.
 *
 * @since 5.0.0
 * @since 6.4.0 Added relative time strings for the `wp-date` inline script output.
 *
 * @global WP_Locale $wp_locale WordPress date and time locale object.
 * @global wpdb      $wpdb      WordPress database abstraction object.
 *
 * @param WP_Scripts $scripts WP_Scripts object.
 */
function wp_default_packages_inline_scripts( $scripts ) {
	return WP_Script_Loader_Functions::wp_default_packages_inline_scripts( $scripts );
}

/**
 * Adds inline scripts required for the TinyMCE in the block editor.
 *
 * These TinyMCE init settings are used to extend and override the default settings
 * from `_WP_Editors::default_settings()` for the Classic block.
 *
 * @since 5.0.0
 *
 * @global WP_Scripts $wp_scripts
 */
function wp_tinymce_inline_scripts() {
	return WP_Script_Loader_Functions::wp_tinymce_inline_scripts();
}

/**
 * Registers all the WordPress packages scripts.
 *
 * @since 5.0.0
 *
 * @param WP_Scripts $scripts WP_Scripts object.
 */
function wp_default_packages( $scripts ) {
	return WP_Script_Loader_Functions::wp_default_packages( $scripts );
}

/**
 * Returns the suffix that can be used for the scripts.
 *
 * There are two suffix types, the normal one and the dev suffix.
 *
 * @since 5.0.0
 *
 * @param string $type The type of suffix to retrieve.
 * @return string The script suffix.
 */
function wp_scripts_get_suffix( $type = '' ) {
	return WP_Script_Loader_Functions::wp_scripts_get_suffix( $type );
}

/**
 * Registers all WordPress scripts.
 *
 * Localizes some of them.
 * args order: `$scripts->add( 'handle', 'url', 'dependencies', 'query-string', 1 );`
 * when last arg === 1 queues the script for the footer
 *
 * @since 2.6.0
 *
 * @param WP_Scripts $scripts WP_Scripts object.
 */
function wp_default_scripts( $scripts ) {
	return WP_Script_Loader_Functions::wp_default_scripts( $scripts );
}

/**
 * Assigns default styles to $styles object.
 *
 * Nothing is returned, because the $styles parameter is passed by reference.
 * Meaning that whatever object is passed will be updated without having to
 * reassign the variable that was passed back to the same value. This saves
 * memory.
 *
 * Adding default styles is not the only task, it also assigns the base_url
 * property, the default version, and text direction for the object.
 *
 * @since 2.6.0
 *
 * @global array $editor_styles
 *
 * @param WP_Styles $styles
 */
function wp_default_styles( $styles ) {
	return WP_Script_Loader_Functions::wp_default_styles( $styles );
}

/**
 * Reorders JavaScript scripts array to place prototype before jQuery.
 *
 * @since 2.3.1
 *
 * @param string[] $js_array JavaScript scripts array
 * @return string[] Reordered array, if needed.
 */
function wp_prototype_before_jquery( $js_array ) {
	return WP_Script_Loader_Functions::wp_prototype_before_jquery( $js_array );
}

/**
 * Loads localized data on print rather than initialization.
 *
 * These localizations require information that may not be loaded even by init.
 *
 * @since 2.5.0
 *
 * @global array $shortcode_tags
 */
function wp_just_in_time_script_localization() {
	return WP_Script_Loader_Functions::wp_just_in_time_script_localization();
}

/**
 * Localizes the jQuery UI datepicker.
 *
 * @since 4.6.0
 *
 * @link https://api.jqueryui.com/datepicker/#options
 *
 * @global WP_Locale $wp_locale WordPress date and time locale object.
 */
function wp_localize_jquery_ui_datepicker() {
	return WP_Script_Loader_Functions::wp_localize_jquery_ui_datepicker();
}

/**
 * Localizes community events data that needs to be passed to dashboard.js.
 *
 * @since 4.8.0
 */
function wp_localize_community_events() {
	return WP_Script_Loader_Functions::wp_localize_community_events();
}

/**
 * Administration Screen CSS for changing the styles.
 *
 * If installing the 'wp-admin/' directory will be replaced with './'.
 *
 * The $_wp_admin_css_colors global manages the Administration Screens CSS
 * stylesheet that is loaded. The option that is set is 'admin_color' and is the
 * color and key for the array. The value for the color key is an object with
 * a 'url' parameter that has the URL path to the CSS file.
 *
 * The query from $src parameter will be appended to the URL that is given from
 * the $_wp_admin_css_colors array value URL.
 *
 * @since 2.6.0
 *
 * @global array $_wp_admin_css_colors
 *
 * @param string $src    Source URL.
 * @param string $handle Either 'colors' or 'colors-rtl'.
 * @return string|false URL path to CSS stylesheet for Administration Screens.
 */
function wp_style_loader_src( $src, $handle ) {
	return WP_Script_Loader_Functions::wp_style_loader_src( $src, $handle );
}

/**
 * Prints the script queue in the HTML head on admin pages.
 *
 * Postpones the scripts that were queued for the footer.
 * print_footer_scripts() is called in the footer to print these scripts.
 *
 * @since 2.8.0
 *
 * @see wp_print_scripts()
 *
 * @return string[] Handles of the scripts that were printed.
 */
function print_head_scripts() {
	return WP_Script_Loader_Functions::print_head_scripts();
}

/**
 * Prints the scripts that were queued for the footer or too late for the HTML head.
 *
 * @since 2.8.0
 *
 * @global WP_Scripts $wp_scripts
 *
 * @return string[] Handles of the scripts that were printed.
 */
function print_footer_scripts() {
	return WP_Script_Loader_Functions::print_footer_scripts();
}

/**
 * Prints the script queue in the HTML head on the front end.
 *
 * Postpones the scripts that were queued for the footer.
 * wp_print_footer_scripts() is called in the footer to print these scripts.
 *
 * @since 2.8.0
 *
 * @global WP_Scripts $wp_scripts
 *
 * @return string[] Handles of the scripts that were printed.
 */
function wp_print_head_scripts() {
	return WP_Script_Loader_Functions::wp_print_head_scripts();
}

/**
 * Private, for use in *_footer_scripts hooks
 *
 * In classic themes, when block styles are loaded on demand via wp_load_classic_theme_block_styles_on_demand(),
 * this function is replaced by a closure in wp_hoist_late_printed_styles() which will capture the printing of
 * two sets of "late" styles to be hoisted to the HEAD by means of the template enhancement output buffer:
 *
 * 1. Styles related to blocks are inserted right after the wp-block-library stylesheet.
 * 2. All other styles are appended to the end of the HEAD.
 *
 * The closure calls print_footer_scripts() to print scripts in the footer as usual.
 *
 * @since 3.3.0
 */
function _wp_footer_scripts() {
	return WP_Script_Loader_Functions::_wp_footer_scripts();
}

/**
 * Hooks to print the scripts and styles in the footer.
 *
 * @since 2.8.0
 */
function wp_print_footer_scripts() {
	return WP_Script_Loader_Functions::wp_print_footer_scripts();
}

/**
 * Wrapper for do_action( 'wp_enqueue_scripts' ).
 *
 * Allows plugins to queue scripts for the front end using wp_enqueue_script().
 * Runs first in wp_head() where all is_home(), is_page(), etc. functions are available.
 *
 * @since 2.8.0
 */
function wp_enqueue_scripts() {
	return WP_Script_Loader_Functions::wp_enqueue_scripts();
}

/**
 * Prints the styles queue in the HTML head on admin pages.
 *
 * @since 2.8.0
 *
 * @return string[] Handles of the styles that were printed.
 */
function print_admin_styles() {
	return WP_Script_Loader_Functions::print_admin_styles();
}

/**
 * Prints the styles that were queued too late for the HTML head.
 *
 * @since 3.3.0
 *
 * @global WP_Styles $wp_styles
 *
 * @return string[]|null
 */
function print_late_styles() {
	return WP_Script_Loader_Functions::print_late_styles();
}

/**
 * Prints prefetch links for the assets of the screen the user is most likely to open next.
 *
 * Runs wherever the next screen can be predicted with confidence, and prefetches only what that
 * screen is certain to need. Two cases qualify today:
 *
 * - The login screen, which is followed by an admin screen. That screen downloads each core script
 *   and stylesheet separately, which is what makes an uncached admin load slow. Requesting the
 *   ones that block its first paint while the login form is on screen puts them in the HTTP cache
 *   during the time the user spends typing credentials, so the redirect that follows finds them
 *   already there.
 * - The Dashboard and the post list tables, from which the editor is the usual next stop. Only the
 *   editor's stylesheets are prefetched, not its scripts: the scripts run to well over a megabyte
 *   compressed, which is far too much to spend on a screen the user may never open, whereas the
 *   stylesheets are render-blocking and in the same size class as the login screen's own prefetch.
 *
 * Handles the current screen has printed or queued are skipped, along with their dependencies, so
 * each context only fetches what it is actually adding. On the login screen this runs in the
 * footer, since some of what the login form loads, such as `user-profile` and the `jquery` it
 * depends on, is only enqueued after its header has printed. On admin screens it runs in the head,
 * where the screen's assets have been enqueued already.
 *
 * These are resources for the *next* navigation rather than for the screen printing them, which is
 * what `rel="prefetch"` describes. `rel="preload"` would fetch them at the current document's
 * priority, and browsers warn about preloaded resources the document never uses. A prefetch is
 * already dispatched at the browser's lowest priority, so it stays out of the way of that screen's
 * own render-blocking assets without needing `fetchpriority`.
 *
 * A prefetched response is reused only for as long as the HTTP cache considers it fresh, the same as
 * any other cached response. Core does not send caching headers for its static files, so how long
 * that is depends on the server: an explicit `max-age` or `Expires`, or else a heuristic lifetime
 * derived from `Last-Modified`. Once the response is stale the next screen still revalidates it,
 * which saves the download but not the round trip.
 *
 * The `as` attribute is still worth setting: it gives the request the same destination the admin
 * screen will later ask for, which is what lets the prefetched response be reused.
 *
 * The admin-wide handles cover every admin screen rather than only the Dashboard, so that part of
 * the list does not vary with where the login lands. They are printed on every screen of the login
 * page, such as the password reset form, since those mostly lead to the admin as well. Nothing is
 * printed at all when `redirect_to` points outside this site's admin.
 *
 * @since 7.2.0
 *
 * @see wp_preload_resources()
 *
 * @global WP_Screen|null $current_screen The current admin screen, if any.
 */
function wp_prefetch_admin_assets(): void {
	WP_Script_Loader_Functions::wp_prefetch_admin_assets();
}

/**
 * Handles the enqueueing of block scripts and styles that are common to both
 * the editor and the front-end.
 *
 * @since 5.0.0
 */
function wp_common_block_scripts_and_styles() {
	return WP_Script_Loader_Functions::wp_common_block_scripts_and_styles();
}

/**
 * Applies a filter to the list of style nodes that comes from WP_Theme_JSON::get_style_nodes().
 *
 * This particular filter removes all of the blocks from the array.
 *
 * We want WP_Theme_JSON to be ignorant of the implementation details of how the CSS is being used.
 * This filter allows us to modify the output of WP_Theme_JSON depending on whether or not we are
 * loading separate assets, without making the class aware of that detail.
 *
 * @since 6.1.0
 *
 * @param array<array<string, mixed>> $nodes The nodes to filter.
 * @return array<array<string, mixed>> A filtered array of style nodes.
 */
function wp_filter_out_block_nodes( $nodes ) {
	return WP_Script_Loader_Functions::wp_filter_out_block_nodes( $nodes );
}

/**
 * Enqueues the global styles defined via theme.json.
 *
 * @since 5.8.0
 */
function wp_enqueue_global_styles() {
	return WP_Script_Loader_Functions::wp_enqueue_global_styles();
}

/**
 * Checks if the editor scripts and styles for all registered block types
 * should be enqueued on the current screen.
 *
 * @since 5.6.0
 *
 * @global WP_Screen $current_screen WordPress current screen object.
 *
 * @return bool Whether scripts and styles should be enqueued.
 */
function wp_should_load_block_editor_scripts_and_styles() {
	return WP_Script_Loader_Functions::wp_should_load_block_editor_scripts_and_styles();
}

/**
 * Checks whether separate styles should be loaded for core blocks.
 *
 * When this function returns true, other functions ensure that core blocks use their own separate stylesheets.
 * When this function returns false, all core blocks will use the single combined 'wp-block-library' stylesheet.
 *
 * As a side effect, the return value will by default result in block assets to be loaded on demand, via the
 * {@see wp_should_load_block_assets_on_demand()} function. This behavior can be separately altered via that function.
 *
 * This only affects front end and not the block editor screens.
 *
 * @since 5.8.0
 * @see wp_should_load_block_assets_on_demand()
 * @see wp_enqueue_registered_block_scripts_and_styles()
 * @see register_block_style_handle()
 *
 * @return bool Whether separate core block assets will be loaded.
 */
function wp_should_load_separate_core_block_assets() {
	return WP_Script_Loader_Functions::wp_should_load_separate_core_block_assets();
}

/**
 * Checks whether block styles should be loaded only on-render.
 *
 * When this function returns true, other functions ensure that blocks only load their assets on-render.
 * When this function returns false, all block assets are loaded regardless of whether they are rendered in a page.
 *
 * The default return value depends on the result of {@see wp_should_load_separate_core_block_assets()}, which controls
 * whether Core block stylesheets should be loaded separately or via a combined 'wp-block-library' stylesheet.
 *
 * This only affects front end and not the block editor screens.
 *
 * @since 6.8.0
 * @see wp_should_load_separate_core_block_assets()
 *
 * @return bool Whether to load block assets only when they are rendered.
 */
function wp_should_load_block_assets_on_demand() {
	return WP_Script_Loader_Functions::wp_should_load_block_assets_on_demand();
}

/**
 * Enqueues registered block scripts and styles, depending on current rendered
 * context (only enqueuing editor scripts while in context of the editor).
 *
 * @since 5.0.0
 */
function wp_enqueue_registered_block_scripts_and_styles() {
	return WP_Script_Loader_Functions::wp_enqueue_registered_block_scripts_and_styles();
}

/**
 * Function responsible for enqueuing the styles required for block styles functionality on the editor and on the frontend.
 *
 * @since 5.3.0
 *
 * @global WP_Styles $wp_styles
 */
function enqueue_block_styles_assets() {
	return WP_Script_Loader_Functions::enqueue_block_styles_assets();
}

/**
 * Function responsible for enqueuing the assets required for block styles functionality on the editor.
 *
 * @since 5.3.0
 */
function enqueue_editor_block_styles_assets() {
	return WP_Script_Loader_Functions::enqueue_editor_block_styles_assets();
}

/**
 * Enqueues the assets required for the block directory within the block editor.
 *
 * @since 5.5.0
 */
function wp_enqueue_editor_block_directory_assets() {
	return WP_Script_Loader_Functions::wp_enqueue_editor_block_directory_assets();
}

/**
 * Enqueues the assets required for the format library within the block editor.
 *
 * @since 5.8.0
 */
function wp_enqueue_editor_format_library_assets() {
	return WP_Script_Loader_Functions::wp_enqueue_editor_format_library_assets();
}

/**
 * Formats `<script>` loader tags.
 *
 * It is possible to inject attributes in the `<script>` tag via the {@see 'wp_script_attributes'} filter.
 * Automatically injects type attribute if needed.
 *
 * @since 5.7.0
 *
 * @param array<string, string|bool> $attributes Key-value pairs representing `<script>` tag attributes.
 * @return string String containing `<script>` opening and closing tags.
 *
 * @phpstan-return non-falsy-string
 */
function wp_get_script_tag( $attributes ) {
	return WP_Script_Loader_Functions::wp_get_script_tag( $attributes );
}

/**
 * Prints formatted `<script>` loader tag.
 *
 * It is possible to inject attributes in the `<script>` tag via the {@see 'wp_script_attributes'} filter.
 * Automatically injects type attribute if needed.
 *
 * @since 5.7.0
 *
 * @param array<string, string|bool> $attributes Key-value pairs representing `<script>` tag attributes.
 */
function wp_print_script_tag( $attributes ) {
	return WP_Script_Loader_Functions::wp_print_script_tag( $attributes );
}

/**
 * Constructs an inline script tag.
 *
 * It is possible to inject attributes in the `<script>` tag via the {@see 'wp_inline_script_attributes'} filter.
 *
 * If the `$data` is unsafe to embed in a `<script>` tag, an empty script tag with the provided
 * attributes will be returned. JavaScript and JSON contents can be escaped, so this is only likely
 * to be a problem with unusual content types.
 *
 * Example:
 *
 *     // The dangerous JavaScript in this example will be safely escaped.
 *     // A string with the script tag and the desired contents will be returned.
 *     wp_get_inline_script_tag( 'console.log( "</script>" );' );
 *
 *     // This data is unsafe and `text/plain` cannot be escaped.
 *     // The following will return `""` to indicate failure:
 *     wp_get_inline_script_tag( '</script>', array( 'type' => 'text/plain' ) );
 *
 * @since 5.7.0
 * @since 7.0.0 Returns an empty string if the data cannot be safely embedded in a script tag.
 *
 * @param string                     $data       Data for script tag: JavaScript, importmap, speculationrules, etc.
 * @param array<string, string|bool> $attributes Optional. Key-value pairs representing `<script>` tag attributes.
 * @return string HTML script tag containing the provided $data or the empty string `""` if the data cannot be safely embedded in a script tag.
 */
function wp_get_inline_script_tag( $data, $attributes = array() ) {
	return WP_Script_Loader_Functions::wp_get_inline_script_tag( $data, $attributes );
}

/**
 * Prints an inline script tag.
 *
 * It is possible to inject attributes in the `<script>` tag via the {@see 'wp_inline_script_attributes'} filter.
 * Automatically injects type attribute if needed.
 *
 * @since 5.7.0
 *
 * @param string                     $data       Data for script tag: JavaScript, importmap, speculationrules, etc.
 * @param array<string, string|bool> $attributes Optional. Key-value pairs representing `<script>` tag attributes.
 */
function wp_print_inline_script_tag( $data, $attributes = array() ) {
	return WP_Script_Loader_Functions::wp_print_inline_script_tag( $data, $attributes );
}

/**
 * Allows small styles to be inlined.
 *
 * This improves performance and sustainability, and is opt-in. Stylesheets can opt in
 * by adding `path` data using `wp_style_add_data`, and defining the file's absolute path:
 *
 *     wp_style_add_data( $style_handle, 'path', $file_path );
 *
 * @since 5.8.0
 *
 * @global WP_Styles $wp_styles
 */
function wp_maybe_inline_styles() {
	global $wp_styles;

	$total_inline_limit = 40000;
	/**
	 * The maximum size of inlined styles in bytes.
	 *
	 * @since 5.8.0
	 * @since 6.9.0 The default limit increased from 20K to 40K.
	 *
	 * @param int $total_inline_limit The file-size threshold, in bytes. Default 40000.
	 */
	$total_inline_limit = apply_filters( 'styles_inline_size_limit', $total_inline_limit );

	$styles = array();

	// Build an array of styles that have a path defined.
	foreach ( $wp_styles->queue as $handle ) {
		if ( ! isset( $wp_styles->registered[ $handle ] ) ) {
			continue;
		}
		$src  = $wp_styles->registered[ $handle ]->src;
		$path = $wp_styles->get_data( $handle, 'path' );
		if ( $path && $src ) {
			$size = wp_filesize( $path );
			if ( 0 === $size && ! file_exists( $path ) ) {
				_doing_it_wrong(
					__FUNCTION__,
					sprintf(
						/* translators: 1: 'path', 2: filesystem path, 3: style handle */
						__( 'Unable to read the "%1$s" key with value "%2$s" for stylesheet "%3$s".' ),
						'path',
						esc_html( $path ),
						esc_html( $handle )
					),
					'7.0.0'
				);
				continue;
			}
			$styles[] = array(
				'handle' => $handle,
				'src'    => $src,
				'path'   => $path,
				'size'   => $size,
			);
		}
	}

	if ( ! empty( $styles ) ) {
		// Reorder styles array based on size.
		usort(
			$styles,
			static function ( $a, $b ) {
				return $a['size'] <=> $b['size'];
			}
		);

		/*
		 * The total inlined size.
		 *
		 * On each iteration of the loop, if a style gets added inline the value of this var increases
		 * to reflect the total size of inlined styles.
		 */
		$total_inline_size = 0;

		// Loop styles.
		foreach ( $styles as $style ) {

			// Size check. Since styles are ordered by size, we can break the loop.
			if ( $total_inline_size + $style['size'] > $total_inline_limit ) {
				break;
			}

			// Get the styles if we don't already have them.
			if ( ! is_readable( $style['path'] ) ) {
				_doing_it_wrong(
					__FUNCTION__,
					sprintf(
						/* translators: 1: 'path', 2: filesystem path, 3: style handle */
						__( 'Unable to read the "%1$s" key with value "%2$s" for stylesheet "%3$s".' ),
						'path',
						esc_html( $style['path'] ),
						esc_html( $style['handle'] )
					),
					'7.0.0'
				);
				continue;
			}
			$style['css'] = file_get_contents( $style['path'] );

			/*
			 * Check if the style contains relative URLs that need to be modified.
			 * URLs relative to the stylesheet's path should be converted to relative to the site's root.
			 */
			$style['css'] = _wp_normalize_relative_css_links( $style['css'], $style['src'] );

			// Keep track of the original `src` for the style that was inlined so that the `sourceURL` comment can be added.
			$wp_styles->add_data( $style['handle'], 'inlined_src', $style['src'] );

			// Set `src` to `false` and add styles inline.
			$wp_styles->registered[ $style['handle'] ]->src = false;
			if ( empty( $wp_styles->registered[ $style['handle'] ]->extra['after'] ) ) {
				$wp_styles->registered[ $style['handle'] ]->extra['after'] = array();
			}
			array_unshift( $wp_styles->registered[ $style['handle'] ]->extra['after'], $style['css'] );

			// Add the styles size to the $total_inline_size var.
			$total_inline_size += (int) $style['size'];
		}
	}
}

/**
 * Makes URLs relative to the WordPress installation.
 *
 * @since 5.9.0
 * @access private
 *
 * @param string $css            The CSS to make URLs relative to the WordPress installation.
 * @param string $stylesheet_url The URL to the stylesheet.
 * @return string The CSS with URLs made relative to the WordPress installation.
 */
function _wp_normalize_relative_css_links( $css, $stylesheet_url ) {
	return WP_Script_Loader_Functions::_wp_normalize_relative_css_links( $css, $stylesheet_url );
}

/**
 * Function that enqueues the CSS Custom Properties coming from theme.json.
 *
 * @since 5.9.0
 */
function wp_enqueue_global_styles_css_custom_properties() {
	return WP_Script_Loader_Functions::wp_enqueue_global_styles_css_custom_properties();
}

/**
 * Hooks inline styles in the proper place, depending on the active theme.
 *
 * @since 5.9.1
 * @since 6.1.0 Added the `$priority` parameter.
 *
 * For block themes, styles are loaded in the head.
 * For classic ones, styles are loaded in the body because the wp_head action happens before render_block.
 *
 * @link https://core.trac.wordpress.org/ticket/53494.
 *
 * @param string $style    String containing the CSS styles to be added.
 * @param int    $priority To set the priority for the add_action.
 */
function wp_enqueue_block_support_styles( $style, $priority = 10 ) {
	return WP_Script_Loader_Functions::wp_enqueue_block_support_styles( $style, $priority );
}

/**
 * Fetches, processes and compiles stored core styles, then combines and renders them to the page.
 * Styles are stored via the style engine API.
 *
 * @link https://developer.wordpress.org/block-editor/reference-guides/packages/packages-style-engine/
 *
 * @since 6.1.0
 *
 * @param array<string, bool> $options {
 *     Optional. An array of options to pass to wp_style_engine_get_stylesheet_from_context().
 *     Default empty array.
 *
 *     @type bool $optimize Whether to optimize the CSS output, e.g., combine rules.
 *                          Default false.
 *     @type bool $prettify Whether to add new lines and indents to output.
 *                          Default to whether the `SCRIPT_DEBUG` constant is defined.
 * }
 */
function wp_enqueue_stored_styles( $options = array() ) {
	return WP_Script_Loader_Functions::wp_enqueue_stored_styles( $options );
}

/**
 * Enqueues a stylesheet for a specific block.
 *
 * If the theme has opted-in to load block styles on demand,
 * then the stylesheet will be enqueued on-render,
 * otherwise when the block inits.
 *
 * @since 5.9.0
 *
 * @param string                                   $block_name The block-name, including namespace.
 * @param array<string, string|string[]|bool|null> $args       {
 *     An array of arguments. See wp_register_style() for full information about each argument.
 *
 *     @type string           $handle The handle for the stylesheet.
 *     @type string|false     $src    The source URL of the stylesheet.
 *     @type string[]         $deps   Array of registered stylesheet handles this stylesheet depends on.
 *     @type string|bool|null $ver    Stylesheet version number.
 *     @type string           $media  The media for which this stylesheet has been defined.
 *     @type string|null      $path   Absolute path to the stylesheet, so that it can potentially be inlined.
 * }
 */
function wp_enqueue_block_style( $block_name, $args ) {
	return WP_Script_Loader_Functions::wp_enqueue_block_style( $block_name, $args );
}

/**
 * Loads classic theme styles when the current theme lacks a theme.json file.
 *
 * This is used for backwards compatibility for Button and File blocks specifically.
 *
 * @since 6.1.0
 * @since 6.2.0 Added File block styles.
 * @since 6.8.0 Moved stylesheet registration outside of this function.
 */
function wp_enqueue_classic_theme_styles() {
	return WP_Script_Loader_Functions::wp_enqueue_classic_theme_styles();
}

/**
 * Enqueues the assets required for the Command Palette.
 *
 * @since 6.9.0
 *
 * @global array  $menu
 * @global array  $submenu
 */
function wp_enqueue_command_palette_assets() {
	return WP_Script_Loader_Functions::wp_enqueue_command_palette_assets();
}

/**
 * Removes leading and trailing _empty_ script tags.
 *
 * This is a helper meant to be used for literal script tag construction
 * within `wp_get_inline_script_tag()` or `wp_print_inline_script_tag()`.
 * It removes the literal values of "<script>" and "</script>" from
 * around an inline script after trimming whitespace. Typically this
 * is used in conjunction with output buffering, where `ob_get_clean()`
 * is passed as the `$contents` argument.
 *
 * Example:
 *
 *     // Strips exact literal empty SCRIPT tags.
 *     $js = '<script>sayHello();</script>;
 *     'sayHello();' === wp_remove_surrounding_empty_script_tags( $js );
 *
 *     // Otherwise if anything is different it warns in the JS console.
 *     $js = '<script type="module">console.log( "hi" );</script>';
 *     'console.error( ... )' === wp_remove_surrounding_empty_script_tags( $js );
 *
 * @since 6.4.0
 * @access private
 *
 * @see wp_print_inline_script_tag()
 * @see wp_get_inline_script_tag()
 *
 * @param string $contents Script body with manually created SCRIPT tag literals.
 * @return string Script body without surrounding script tag literals, or
 *                original contents if both exact literals aren't present.
 */
function wp_remove_surrounding_empty_script_tags( $contents ) {
	return WP_Script_Loader_Functions::wp_remove_surrounding_empty_script_tags( $contents );
}

/**
 * Adds hooks to load block styles on demand in classic themes.
 *
 * This function must be called before {@see wp_default_styles()} and {@see register_core_block_style_handles()} so that
 * the filters are added to cause {@see wp_should_load_separate_core_block_assets()} to return true.
 *
 * @since 6.9.0
 * @since 7.0.0 This is now invoked at the `wp_default_styles` action with priority 0 instead of at `init` with priority 8.
 *
 * @see _add_default_theme_supports()
 */
function wp_load_classic_theme_block_styles_on_demand(): void {
	WP_Script_Loader_Functions::wp_load_classic_theme_block_styles_on_demand();
}

/**
 * Adds the hooks needed for CSS output to be delayed until after the content of the page has been established.
 *
 * @since 6.9.0
 *
 * @see wp_load_classic_theme_block_styles_on_demand()
 * @see _wp_footer_scripts()
 */
function wp_hoist_late_printed_styles(): void {
	WP_Script_Loader_Functions::wp_hoist_late_printed_styles();
}

/**
 * Return the corresponding JavaScript `dataset` name for an attribute
 * if it represents a custom data attribute, or `null` if not.
 *
 * Custom data attributes appear in an element's `dataset` property in a
 * browser, but there's a specific way the names are translated from HTML
 * into JavaScript. This function indicates how the name would appear in
 * JavaScript if a browser would recognize it as a custom data attribute.
 *
 * Example:
 *
 *     // Dash-letter pairs turn into capital letters.
 *     'postId'       === wp_js_dataset_name( 'data-post-id' );
 *     'Before'       === wp_js_dataset_name( 'data--before' );
 *     '-One--Two---' === wp_js_dataset_name( 'data---one---two---' );
 *
 *     // Not every attribute name will be interpreted as a custom data attribute.
 *     null === wp_js_dataset_name( 'post-id' );
 *     null === wp_js_dataset_name( 'data' );
 *
 *     // Some very surprising names will; for example, a property whose name is the empty string.
 *     '' === wp_js_dataset_name( 'data-' );
 *     0  === strlen( wp_js_dataset_name( 'data-' ) );
 *
 * @since 6.9.0
 *
 * @see \wp_html_custom_data_attribute_name()
 * @link https://html.spec.whatwg.org/#concept-domstringmap-pairs
 *
 * @param string $html_attribute_name Raw attribute name as found in the source HTML.
 * @return string|null Transformed `dataset` name, if interpretable as a custom data attribute, else `null`.
 */
function wp_js_dataset_name( string $html_attribute_name ): ?string {
	return WP_Script_Loader_Functions::wp_js_dataset_name( $html_attribute_name );
}

/**
 * Returns a corresponding HTML attribute name for the given name,
 * if that name were found in a JS element’s `dataset` property.
 *
 * Example:
 *
 *     'data-post-id'        === wp_html_custom_data_attribute_name( 'postId' );
 *     'data--before'        === wp_html_custom_data_attribute_name( 'Before' );
 *     'data---one---two---' === wp_html_custom_data_attribute_name( '-One--Two---' );
 *
 *     // Not every attribute name will be interpreted as a custom data attribute.
 *     null === wp_html_custom_data_attribute_name( '/not-an-attribute/' );
 *     null === wp_html_custom_data_attribute_name( 'no spaces' );
 *
 *     // Some very surprising names will; for example, a property whose name is the empty string.
 *     'data-' === wp_html_custom_data_attribute_name( '' );
 *
 * @since 6.9.0
 *
 * @see \wp_js_dataset_name()
 * @link https://html.spec.whatwg.org/#concept-domstringmap-pairs
 *
 * @param string $js_dataset_name Name of JS `dataset` property to transform.
 * @return string|null Corresponding name of an HTML custom data attribute for the given dataset name,
 *                     if possible to represent in HTML, otherwise `null`.
 */
function wp_html_custom_data_attribute_name( string $js_dataset_name ): ?string {
	return WP_Script_Loader_Functions::wp_html_custom_data_attribute_name( $js_dataset_name );
}
