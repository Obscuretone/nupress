<?php

/**
 * Sets a custom slug when creating auto-draft template parts.
 *
 * This is only needed for auto-drafts created by the regular WP editor.
 * If this page is to be removed, this will not be necessary.
 *
 * @since 5.9.0
 *
 * @param int $post_id Post ID.
 */
function wp_set_unique_slug_on_create_template_part( $post_id ) {
	return WP_Theme_Templates_Functions::wp_set_unique_slug_on_create_template_part( $post_id );
}

/**
 * Generates a unique slug for templates.
 *
 * @access private
 * @since 5.8.0
 *
 * @param string $override_slug The filtered value of the slug (starts as `null` from apply_filter).
 * @param string $slug          The original/un-filtered slug (post_name).
 * @param int    $post_id       Post ID.
 * @param string $post_status   No uniqueness checks are made if the post is still draft or pending.
 * @param string $post_type     Post type.
 * @return string The original, desired slug.
 */
function wp_filter_wp_template_unique_post_slug( $override_slug, $slug, $post_id, $post_status, $post_type ) {
	return WP_Theme_Templates_Functions::wp_filter_wp_template_unique_post_slug( $override_slug, $slug, $post_id, $post_status, $post_type );
}

/**
 * Enqueues the skip-link styles.
 *
 * @access private
 * @since 6.4.0
 * @since 7.0.0 A script is no longer printed in favor of being added via {@see _block_template_add_skip_link()}.
 *
 * @global string $_wp_current_template_content
 */
function wp_enqueue_block_template_skip_link() {
	return WP_Theme_Templates_Functions::wp_enqueue_block_template_skip_link();
}

/**
 * Enables the block templates (editor mode) for themes with theme.json by default.
 *
 * @access private
 * @since 5.8.0
 */
function wp_enable_block_templates() {
	return WP_Theme_Templates_Functions::wp_enable_block_templates();
}
