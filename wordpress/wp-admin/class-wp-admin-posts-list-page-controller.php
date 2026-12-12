<?php
/**
 * Handles bulk actions from the Posts list screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Posts_List_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function bulk_action(
		&$doaction,
		array &$request,
		array &$query,
		&$parent_file,
		&$pagenum,
		&$post_new_file,
		&$post_type
	) {
		($this->check_referer)( 'bulk-posts' );

		$sendback = WP_Functions_Functions::remove_query_arg( array( 'trashed', 'untrashed', 'deleted', 'locked', 'ids' ), \wp_get_referer() );
		if ( ! $sendback ) {
			$sendback = WP_Link_Template_Functions::admin_url( $parent_file );
		}
		$sendback = \add_query_arg( 'paged', $pagenum, $sendback );
		if ( str_contains( $sendback, 'post.php' ) ) {
			$sendback = WP_Link_Template_Functions::admin_url( $post_new_file );
		}

		$post_ids = array();

		if ( 'delete_all' === $doaction ) {
			/** @global wpdb $wpdb WordPress database abstraction object. */
			global $wpdb;

			$post_ids = WP_Bulk_Post_Transaction::find_delete_ids( $wpdb, $post_type, $request['post_status'] );
			$doaction = 'delete';
		} elseif ( isset( $request['media'] ) ) {
			$post_ids = $request['media'];
		} elseif ( isset( $request['ids'] ) ) {
			$post_ids = explode( ',', $request['ids'] );
		} elseif ( ! empty( $request['post'] ) ) {
			$post_ids = array_map( 'intval', $request['post'] );
		}

		if ( empty( $post_ids ) ) {
			return $sendback;
		}

		switch ( $doaction ) {
			case 'trash':
				$result = WP_Bulk_Post_Transaction::trash( $post_ids );
				if ( WP_Load_Functions::is_wp_error( $result ) ) {
					\wp_die( $result->get_error_message() );
				}
				$sendback = \add_query_arg( $result, $sendback );
				break;
			case 'untrash':
				if ( isset( $query['doaction'] ) && ( 'undo' === $query['doaction'] ) ) {
					\add_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3 );
				}

				$result = WP_Bulk_Post_Transaction::untrash( $post_ids );
				if ( WP_Load_Functions::is_wp_error( $result ) ) {
					\wp_die( $result->get_error_message() );
				}
				$sendback = \add_query_arg( $result, $sendback );

				\remove_filter( 'wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10 );

				break;
			case 'delete':
				$result = WP_Bulk_Post_Transaction::delete( $post_ids );
				if ( WP_Load_Functions::is_wp_error( $result ) ) {
					\wp_die( $result->get_error_message() );
				}
				$sendback = \add_query_arg( $result, $sendback );
				break;
			case 'edit':
				if ( isset( $request['bulk_edit'] ) ) {
					$done = \bulk_edit_posts( $request );

					if ( is_array( $done ) ) {
						$done['updated'] = count( $done['updated'] );
						$done['skipped'] = count( $done['skipped'] );
						$done['locked']  = count( $done['locked'] );
						$sendback        = \add_query_arg( $done, $sendback );
					}
				}
				break;
			default:
				$screen = \get_current_screen()->id;

				/**
				 * Fires when a custom bulk action should be handled.
				 *
				 * The redirect link should be modified with success or failure feedback
				 * from the action to be used to display feedback to the user.
				 *
				 * The dynamic portion of the hook name, `$screen`, refers to the current screen ID.
				 *
				 * @since 4.7.0
				 *
				 * @param string $sendback The redirect URL.
				 * @param string $doaction The action being taken.
				 * @param array  $items    The items to take the action on. Accepts an array of IDs of posts,
				 *                         comments, terms, links, plugins, attachments, or users.
				 */
				$sendback = apply_filters( "handle_bulk_actions-{$screen}", $sendback, $doaction, $post_ids ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
				break;
		}

		$sendback = WP_Functions_Functions::remove_query_arg( array( 'action', 'action2', 'tags_input', 'post_author', 'comment_status', 'ping_status', '_status', 'post', 'bulk_edit', 'post_view' ), $sendback );

		return $sendback;
	}
}
