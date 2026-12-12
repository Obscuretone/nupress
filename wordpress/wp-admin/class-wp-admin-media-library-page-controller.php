<?php
/**
 * Handles Media Library preferences and bulk actions.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Media_Library_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function select_mode( array &$query, &$mode ): void {
		$modes = array( 'grid', 'list' );

		if ( isset( $query['mode'] ) && in_array( $query['mode'], $modes, true ) ) {
			$mode = $query['mode'];
			\update_user_option( WP_User_Functions::get_current_user_id(), 'media_library_mode', $mode );
		} else {
			$mode = \get_user_option( 'media_library_mode', WP_User_Functions::get_current_user_id() ) ? \get_user_option( 'media_library_mode', WP_User_Functions::get_current_user_id() ) : 'grid';
		}
	}

	public function bulk_action( &$doaction, array &$request ) {
		($this->check_referer)( 'bulk-media' );

		$post_ids = array();

		if ( 'delete_all' === $doaction ) {
			/**
			 * @global wpdb $wpdb WordPress database abstraction object.
			 */
			global $wpdb;

			$post_ids = WP_Bulk_Post_Transaction::find_delete_ids( $wpdb, 'attachment', 'trash' );
			$doaction = 'delete';
		} elseif ( isset( $request['media'] ) ) {
			$post_ids = $request['media'];
		} elseif ( isset( $request['ids'] ) ) {
			$post_ids = explode( ',', $request['ids'] );
		}
		$post_ids = array_map( 'intval', (array) $post_ids );

		$location = 'upload.php';
		$referer  = \wp_get_referer();
		if ( $referer ) {
			if ( str_contains( $referer, 'upload.php' ) ) {
				$location = WP_Functions_Functions::remove_query_arg( array( 'trashed', 'untrashed', 'deleted', 'message', 'ids', 'posted' ), $referer );
			}
		}

		switch ( $doaction ) {
			case 'detach':
				\wp_media_attach_action( $request['parent_post_id'], 'detach' );
				break;

			case 'attach':
				\wp_media_attach_action( $request['found_post_id'] );
				break;

			case 'trash':
			case 'untrash':
			case 'delete':
				if ( empty( $post_ids ) ) {
					break;
				}

				$result = match ( $doaction ) {
					'trash'   => WP_Bulk_Post_Transaction::trash( $post_ids, false ),
					'untrash' => WP_Bulk_Post_Transaction::untrash( $post_ids ),
					'delete'  => WP_Bulk_Post_Transaction::delete( $post_ids, true ),
				};
				if ( WP_Load_Functions::is_wp_error( $result ) ) {
					\wp_die( $result->get_error_message() );
				}
				$location = \add_query_arg( $result, $location );
				break;
			default:
				$screen = \get_current_screen()->id;

				/** This action is documented in wp-admin/edit.php */
				$location = apply_filters( "handle_bulk_actions-{$screen}", $location, $doaction, $post_ids ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
		}

		return $location;
	}
}
