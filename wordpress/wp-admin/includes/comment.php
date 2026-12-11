<?php
/**
 * WordPress Comment Administration API.
 *
 * @package WordPress
 * @subpackage Administration
 * @since 2.3.0
 */

/**
 * Determines if a comment exists based on author and date.
 *
 * For best performance, use `$timezone = 'gmt'`, which queries a field that is properly indexed. The default value
 * for `$timezone` is 'blog' for legacy reasons.
 *
 * @since 2.0.0
 * @since 4.4.0 Added the `$timezone` parameter.
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 *
 * @param string $comment_author Author of the comment.
 * @param string $comment_date   Date of the comment.
 * @param string $timezone       Timezone. Accepts 'blog' or 'gmt'. Default 'blog'.
 * @return string|null Comment post ID on success.
 */
function comment_exists( $comment_author, $comment_date, $timezone = 'blog' ) {
	return WP_Admin_Comment_Functions::comment_exists( $comment_author, $comment_date, $timezone );
}

/**
 * Updates a comment with values provided in $_POST.
 *
 * @since 2.0.0
 * @since 5.5.0 A return value was added.
 * @since 7.1.0 The comment parent can be updated via `$_POST['comment_parent']`.
 * @since 7.1.5 Moving a comment to another post is checked against the user's capabilities,
 *              and the comment type can no longer be changed.
 *
 * @return int|WP_Error The value 1 if the comment was updated, 0 if not updated.
 *                      A WP_Error object on failure.
 */
function edit_comment() {
	return WP_Admin_Comment_Functions::edit_comment();
}

/**
 * Checks that the current user may move a comment to another post.
 *
 * Mirrors the checks applied by the REST API comments controller when the
 * parent post of a comment or note is changed.
 *
 * @since 7.1.5
 * @access private
 *
 * @param WP_Comment $comment The comment being moved.
 * @param int        $post_id ID of the post the comment is being moved to.
 * @return true|WP_Error True if the comment may be moved to the post, WP_Error otherwise.
 */
function _wp_check_comment_target_post( WP_Comment $comment, int $post_id ) {
	return WP_Admin_Comment_Functions::_wp_check_comment_target_post( $comment, $post_id );
}

/**
 * Returns a WP_Comment object based on comment ID.
 *
 * @since 2.0.0
 *
 * @param int $id ID of comment to retrieve.
 * @return WP_Comment|false Comment if found. False on failure.
 */
function get_comment_to_edit( $id ) {
	return WP_Admin_Comment_Functions::get_comment_to_edit( $id );
}

/**
 * Gets the number of pending comments on a post or posts.
 *
 * @since 2.3.0
 * @since 6.9.0 Exclude the 'note' comment type from the count.
 * @since 7.2.0 Exclude the 'reaction' comment type from the count.
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 *
 * @param int|int[] $post_id Either a single Post ID or an array of Post IDs
 * @return int|int[] Either a single Posts pending comments as an int or an array of ints keyed on the Post IDs
 */
function get_pending_comments_num( $post_id ) {
	return WP_Admin_Comment_Functions::get_pending_comments_num( $post_id );
}

/**
 * Adds avatars to relevant places in admin.
 *
 * @since 2.5.0
 *
 * @param string $name User name.
 * @return string Avatar with the user name.
 */
function floated_admin_avatar( $name ) {
	return WP_Admin_Comment_Functions::floated_admin_avatar( $name );
}

/**
 * Enqueues comment shortcuts jQuery script.
 *
 * @since 2.7.0
 */
function enqueue_comment_hotkeys_js() {
	return WP_Admin_Comment_Functions::enqueue_comment_hotkeys_js();
}

/**
 * Displays error message at bottom of comments.
 *
 * @since 2.5.0
 *
 * @param string $msg Error Message. Assumed to contain HTML and be sanitized.
 * @return never
 */
function comment_footer_die( $msg ) {
	echo "<div class='wrap'><p>$msg</p></div>";
	require_once ABSPATH . 'wp-admin/admin-footer.php';
	die;
}
