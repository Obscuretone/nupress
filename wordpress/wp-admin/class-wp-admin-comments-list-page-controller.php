<?php
/**
 * Handles bulk actions from the Comments list screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Comments_List_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function bulk_action( &$doaction, array &$request, &$comment_ids, &$pagenum ) {
		($this->check_referer)( 'bulk-comments' );

		if ( 'delete_all' === $doaction && ! empty( $request['pagegen_timestamp'] ) ) {
			/**
			 * @global wpdb $wpdb WordPress database abstraction object.
			 */
			global $wpdb;

			$comment_status = WP_Formatting_Functions::wp_unslash( $request['comment_status'] );
			$delete_time    = WP_Formatting_Functions::wp_unslash( $request['pagegen_timestamp'] );
			$comment_ids    = WP_Comment_Moderation_Transaction::find_bulk_delete_ids( $wpdb, $comment_status, $delete_time );
			$doaction       = 'delete';
		} elseif ( isset( $request['delete_comments'] ) ) {
			$comment_ids = $request['delete_comments'];
			$doaction    = $request['action'];
		} elseif ( isset( $request['ids'] ) ) {
			$comment_ids = array_map( 'absint', explode( ',', $request['ids'] ) );
		} elseif ( \wp_get_referer() ) {
			return \wp_get_referer();
		}

		$redirect_to = WP_Functions_Functions::remove_query_arg(
			array(
				'trashed',
				'untrashed',
				'deleted',
				'spammed',
				'unspammed',
				'approved',
				'unapproved',
				'ids',
			),
			\wp_get_referer()
		);
		$redirect_to = \add_query_arg( 'paged', $pagenum, $redirect_to );

		WP_Comment_Functions::wp_defer_comment_counting( true );

		$counts = WP_Comment_Moderation_Transaction::apply( $doaction, $comment_ids );

		if ( ! in_array( $doaction, array( 'approve', 'unapprove', 'spam', 'unspam', 'trash', 'delete' ), true ) ) {
			$screen = \get_current_screen()->id;

			/** This action is documented in wp-admin/edit.php */
			$redirect_to = apply_filters( "handle_bulk_actions-{$screen}", $redirect_to, $doaction, $comment_ids ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
		}

		WP_Comment_Functions::wp_defer_comment_counting( false );

		foreach ( $counts as $status => $count ) {
			if ( $count ) {
				$redirect_to = \add_query_arg( $status, $count, $redirect_to );
			}
		}
		if ( $counts['trashed'] || $counts['spammed'] ) {
			$redirect_to = \add_query_arg( 'ids', implode( ',', $comment_ids ), $redirect_to );
		}

		return $redirect_to;
	}
}
