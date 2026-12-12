<?php
/**
 * Handles bulk actions from the Links list screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Links_List_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function bulk_action( &$doaction, array &$request ) {
		($this->check_referer)( 'bulk-bookmarks' );

		$redirect_to = WP_Link_Template_Functions::admin_url( 'link-manager.php' );
		$bulklinks   = (array) $request['linkcheck'];

		if ( 'delete' === $doaction ) {
			WP_Bookmark_Transaction::delete_selected( $bulklinks );

			$redirect_to = \add_query_arg( 'deleted', count( $bulklinks ), $redirect_to );
		} else {
			$screen = \get_current_screen()->id;

			/** This action is documented in wp-admin/edit.php */
			$redirect_to = apply_filters( "handle_bulk_actions-{$screen}", $redirect_to, $doaction, $bulklinks ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
		}

		return $redirect_to;
	}
}
