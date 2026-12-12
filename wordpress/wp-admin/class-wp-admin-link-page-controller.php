<?php
/**
 * Handles link administration actions.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Link_Page_Controller {
	public function __construct(
		private string $action,
		private string $list_url,
		private array $query,
		private array $post,
		private Closure $check_referer,
		private Closure $add_link
	) {}

	/**
	 * Returns the redirect for a submission, or null for an edit form or unknown action.
	 */
	public function __invoke( &$link_id, $linkcheck ): ?array {
		switch ( $this->action ) {
			case 'deletebookmarks':
				($this->check_referer)( 'bulk-bookmarks' );

				if ( count( $linkcheck ) === 0 ) {
					return array( 'redirect' => $this->list_url );
				}

				$deleted = WP_Bookmark_Transaction::delete_selected( $linkcheck );

				return array( 'redirect' => "{$this->list_url}?deleted=$deleted" );

			case 'move':
				($this->check_referer)( 'bulk-bookmarks' );

				return array( 'redirect' => $this->list_url );

			case 'add':
				($this->check_referer)( 'add-bookmark' );

				$redir = \wp_get_referer();
				if ( ($this->add_link)() ) {
					$redir = \add_query_arg( 'added', 'true', $redir );
				}

				return array( 'redirect' => $redir );

			case 'save':
				$link_id = (int) $this->post['link_id'];
				($this->check_referer)( 'update-bookmark_' . $link_id );

				\edit_link( $link_id );

				return array( 'redirect' => $this->list_url );

			case 'delete':
				$link_id = (int) $this->query['link_id'];
				($this->check_referer)( 'delete-bookmark_' . $link_id );

				\wp_delete_link( $link_id );

				return array( 'redirect' => $this->list_url );
		}

		return null;
	}

	public function get_edit_link( int $link_id ): object {
		$link = get_link_to_edit( $link_id );
		if ( ! $link ) {
			\wp_die( __( 'Link not found.' ) );
		}

		return $link;
	}
}
