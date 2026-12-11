<?php
/**
 * Implements functions declared in block-template.php.
 *
 * @package WordPress
 */

class WP_Block_Template_Functions {
	/** @see _add_template_loader_filters() */
	public static function _add_template_loader_filters() {
		if ( isset( $_GET['_wp-find-template'] ) && current_theme_supports( 'block-templates' ) ) {
			add_action( 'pre_get_posts', '_resolve_template_for_new_post' );
		}
	}

	/** @see wp_render_empty_block_template_warning() */
	public static function wp_render_empty_block_template_warning( $block_template ) {
		wp_enqueue_style( 'wp-empty-template-alert' );
		return sprintf(
			/* translators: %1$s: Block template title. %2$s: Empty template warning message. %3$s: Edit template link. %4$s: Edit template button label. */
			'<div id="wp-empty-template-alert">
			<h2>%1$s</h2>
			<p>%2$s</p>
			<a href="%3$s" class="wp-element-button">
				%4$s
			</a>
		</div>',
			esc_html( $block_template->title ),
			__( 'This page is blank because the template is empty. You can reset or customize it in the Site Editor.' ),
			get_edit_post_link( $block_template->wp_id, 'site-editor' ),
			__( 'Edit template' )
		);
	}

	/** @see locate_block_template() */
	public static function locate_block_template( $template, $type, array $templates ) {
		global $_wp_current_template_content, $_wp_current_template_id;

		if ( ! current_theme_supports( 'block-templates' ) ) {
			return $template;
		}

		if ( $template ) {
			/*
			 * locate_template() has found a PHP template at the path specified by $template.
			 * That means that we have a fallback candidate if we cannot find a block template
			 * with higher specificity.
			 *
			 * Thus, before looking for matching block themes, we shorten our list of candidate
			 * templates accordingly.
			 */

			// Locate the index of $template (without the theme directory path) in $templates.
			$relative_template_path = str_replace(
				array( get_stylesheet_directory() . '/', get_template_directory() . '/' ),
				'',
				$template
			);
			$index                  = array_search( $relative_template_path, $templates, true );

			// If the template hierarchy algorithm has successfully located a PHP template file,
			// we will only consider block templates with higher or equal specificity.
			$templates = array_slice( $templates, 0, $index + 1 );
		}

		$block_template = resolve_block_template( $type, $templates, $template );

		if ( $block_template ) {
			$_wp_current_template_id = $block_template->id;

			if ( empty( $block_template->content ) ) {
				if ( is_user_logged_in() ) {
					$_wp_current_template_content = wp_render_empty_block_template_warning( $block_template );
				} else {
					if ( $block_template->has_theme_file ) {
						// Show contents from theme template if user is not logged in.
						$theme_template               = _get_block_template_file( 'wp_template', $block_template->slug );
						$_wp_current_template_content = file_get_contents( $theme_template['path'] );
					} else {
						$_wp_current_template_content = $block_template->content;
					}
				}
			} elseif ( ! empty( $block_template->content ) ) {
				$_wp_current_template_content = $block_template->content;
			}
			if ( isset( $_GET['_wp-find-template'] ) ) {
				wp_send_json_success( $block_template );
			}
		} else {
			if ( $template ) {
				return $template;
			}

			if ( 'index' === $type ) {
				if ( isset( $_GET['_wp-find-template'] ) ) {
					wp_send_json_error( array( 'message' => __( 'No matching template found.' ) ) );
				}
			} else {
				return ''; // So that the template loader keeps looking for templates.
			}
		}

		// Add hooks for template canvas.
		// Add viewport meta tag.
		add_action( 'wp_head', '_block_template_viewport_meta_tag', 0 );

		// Render title tag with content, regardless of whether theme has title-tag support.
		remove_action( 'wp_head', '_wp_render_title_tag', 1 );    // Remove conditional title tag rendering...
		add_action( 'wp_head', '_block_template_render_title_tag', 1 ); // ...and make it unconditional.

		// This file will be included instead of the theme's template file.
		return ABSPATH . WPINC . '/template-canvas.php';
	}

	/** @see _block_template_render_title_tag() */
	public static function _block_template_render_title_tag() {
		echo '<title>' . wp_get_document_title() . '</title>' . "\n";
	}

	/** @see get_the_block_template_html() */
	public static function get_the_block_template_html() {
		global $_wp_current_template_id, $_wp_current_template_content, $wp_embed, $wp_query;

		if ( ! $_wp_current_template_content ) {
			if ( is_user_logged_in() ) {
				return '<h1>' . esc_html__( 'No matching template found' ) . '</h1>';
			}
			return '';
		}

		$content = $wp_embed->run_shortcode( $_wp_current_template_content );
		$content = $wp_embed->autoembed( $content );
		$content = shortcode_unautop( $content );
		$content = do_shortcode( $content );

		/*
		 * Most block themes omit the `core/query` and `core/post-template` blocks in their singular content templates.
		 * While this technically still works since singular content templates are always for only one post, it results in
		 * the main query loop never being entered which causes bugs in core and the plugin ecosystem.
		 *
		 * The workaround below ensures that the loop is started even for those singular templates. The while loop will by
		 * definition only go through a single iteration, i.e. `do_blocks()` is only called once. Additional safeguard
		 * checks are included to ensure the main query loop has not been tampered with and really only encompasses a
		 * single post.
		 *
		 * Even if the block template contained a `core/query` and `core/post-template` block referencing the main query
		 * loop, it would not cause errors since it would use a cloned instance and go through the same loop of a single
		 * post, within the actual main query loop.
		 *
		 * This special logic should be skipped if the current template does not come from the current theme, in which case
		 * it has been injected by a plugin by hijacking the block template loader mechanism. In that case, entirely custom
		 * logic may be applied which is unpredictable and therefore safer to omit this special handling on.
		 */
		if (
			$_wp_current_template_id &&
			str_starts_with( $_wp_current_template_id, get_stylesheet() . '//' ) &&
			is_singular() &&
			1 === $wp_query->post_count &&
			have_posts()
		) {
			while ( have_posts() ) {
				the_post();
				$content = do_blocks( $content );
			}
		} else {
			$content = do_blocks( $content );
		}

		$content = wptexturize( $content );
		$content = convert_smilies( $content );
		$content = wp_filter_content_tags( $content, 'template' );
		$content = str_replace( ']]>', ']]&gt;', $content );

		// Wrap block template in .wp-site-blocks to allow for specific descendant styles
		// (e.g. `.wp-site-blocks > *`).
		$template_html = '<div class="wp-site-blocks">' . $content . '</div>';

		// Back-compat for plugins that disable functionality by unhooking one of these actions.
		if (
			! has_action( 'wp_footer', 'the_block_template_skip_link' ) ||
			! has_action( 'wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link' )
		) {
			return $template_html;
		}

		return _block_template_add_skip_link( $template_html );
	}

	/** @see _block_template_viewport_meta_tag() */
	public static function _block_template_viewport_meta_tag() {
		echo '<meta name="viewport" content="width=device-width, initial-scale=1" />' . "\n";
	}

	/** @see _strip_template_file_suffix() */
	public static function _strip_template_file_suffix( $template_file ) {
		return preg_replace( '/\.(php|html)$/', '', $template_file );
	}

	/** @see _block_template_render_without_post_block_context() */
	public static function _block_template_render_without_post_block_context( $context ) {
		/*
		 * When loading a template directly and not through a page that resolves it,
		 * the top-level post ID and type context get set to that of the template.
		 * Templates are just the structure of a site, and they should not be available
		 * as post context because blocks like Post Content would recurse infinitely.
		 */
		if ( isset( $context['postType'] ) && 'wp_template' === $context['postType'] ) {
			unset( $context['postId'] );
			unset( $context['postType'] );
		}

		return $context;
	}

	/** @see _resolve_template_for_new_post() */
	public static function _resolve_template_for_new_post( $wp_query ) {
		if ( ! $wp_query->is_main_query() ) {
			return;
		}

		remove_filter( 'pre_get_posts', '_resolve_template_for_new_post' );

		// Pages.
		$page_id = $wp_query->query['page_id'] ?? null;

		// Posts, including custom post types.
		$p = $wp_query->query['p'] ?? null;

		$post_id = $page_id ? $page_id : $p;
		$post    = get_post( $post_id );

		if (
			$post &&
			'auto-draft' === $post->post_status &&
			current_user_can( 'edit_post', $post->ID )
		) {
			$wp_query->set( 'post_status', 'auto-draft' );
		}
	}

	/** @see register_block_template() */
	public static function register_block_template( $template_name, $args = array() ) {
		return WP_Block_Templates_Registry::get_instance()->register( $template_name, $args );
	}

	/** @see unregister_block_template() */
	public static function unregister_block_template( $template_name ) {
		return WP_Block_Templates_Registry::get_instance()->unregister( $template_name );
	}
}
