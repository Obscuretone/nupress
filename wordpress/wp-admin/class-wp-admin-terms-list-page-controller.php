<?php
/**
 * Handles actions from the Terms list screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Terms_List_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	/**
	 * Updates the redirect target and reports whether to redirect directly to a term editor.
	 */
	public function handle(
		&$wp_list_table,
		array &$request,
		array &$post,
		&$tax,
		&$taxonomy,
		&$post_type,
		&$referer,
		&$location
	): bool {
		switch ( $wp_list_table->current_action() ) {

			case 'add-tag':
				($this->check_referer)( 'add-tag', '_wpnonce_add-tag' );

				if ( ! WP_Capabilities_Functions::current_user_can( $tax->cap->edit_terms ) ) {
					\wp_die(
						'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
						'<p>' . __( 'Sorry, you are not allowed to create terms in this taxonomy.' ) . '</p>',
						403
					);
				}

				$ret = \wp_insert_term( $post['tag-name'], $taxonomy, $post );
				if ( $ret && ! WP_Load_Functions::is_wp_error( $ret ) ) {
					$location = \add_query_arg( 'message', 1, $referer );
				} else {
					$location = \add_query_arg(
						array(
							'error'   => true,
							'message' => 4,
						),
						$referer
					);
				}

				break;

			case 'delete':
				if ( ! isset( $request['tag_ID'] ) ) {
					break;
				}

				$tag_ID = (int) $request['tag_ID'];
				($this->check_referer)( 'delete-tag_' . $tag_ID );

				if ( ! WP_Capabilities_Functions::current_user_can( 'delete_term', $tag_ID ) ) {
					\wp_die(
						'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
						'<p>' . __( 'Sorry, you are not allowed to delete this item.' ) . '</p>',
						403
					);
				}

				\wp_delete_term( $tag_ID, $taxonomy );

				$location = \add_query_arg( 'message', 2, $referer );

				// When deleting a term, prevent the action from redirecting back to a term that no longer exists.
				$location = WP_Functions_Functions::remove_query_arg( array( 'tag_ID', 'action' ), $location );

				break;

			case 'bulk-delete':
				($this->check_referer)( 'bulk-tags' );

				if ( ! WP_Capabilities_Functions::current_user_can( $tax->cap->delete_terms ) ) {
					\wp_die(
						'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
						'<p>' . __( 'Sorry, you are not allowed to delete these items.' ) . '</p>',
						403
					);
				}

				$tags = (array) $request['delete_tags'];
				foreach ( $tags as $tag_ID ) {
					\wp_delete_term( $tag_ID, $taxonomy );
				}

				$location = \add_query_arg( 'message', 6, $referer );

				break;

			case 'edit':
				if ( ! isset( $request['tag_ID'] ) ) {
					break;
				}

				$term_id = (int) $request['tag_ID'];
				$term    = WP_Taxonomy_Functions::get_term( $term_id );

				if ( ! $term instanceof WP_Term ) {
					\wp_die( __( 'You attempted to edit an item that does not exist. Perhaps it was deleted?' ) );
				}

				$location = WP_Formatting_Functions::sanitize_url( WP_Link_Template_Functions::get_edit_term_link( $term_id, $taxonomy, $post_type ) );
				return true;

			case 'editedtag':
				$tag_ID = (int) $post['tag_ID'];
				($this->check_referer)( 'update-tag_' . $tag_ID );

				if ( ! WP_Capabilities_Functions::current_user_can( 'edit_term', $tag_ID ) ) {
					\wp_die(
						'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
						'<p>' . __( 'Sorry, you are not allowed to edit this item.' ) . '</p>',
						403
					);
				}

				$tag = WP_Taxonomy_Functions::get_term( $tag_ID, $taxonomy );
				if ( ! $tag ) {
					\wp_die( __( 'You attempted to edit an item that does not exist. Perhaps it was deleted?' ) );
				}

				$ret = \wp_update_term( $tag_ID, $taxonomy, $post );

				if ( $ret && ! WP_Load_Functions::is_wp_error( $ret ) ) {
					$location = \add_query_arg( 'message', 3, $referer );
				} else {
					$location = \add_query_arg(
						array(
							'error'   => true,
							'message' => 5,
						),
						$referer
					);
				}
				break;
			default:
				if ( ! $wp_list_table->current_action() || ! isset( $request['delete_tags'] ) ) {
					break;
				}
				($this->check_referer)( 'bulk-tags' );

				$screen = \get_current_screen()->id;
				$tags   = (array) $request['delete_tags'];

				/** This action is documented in wp-admin/edit.php */
				$location = apply_filters( "handle_bulk_actions-{$screen}", $location, $wp_list_table->current_action(), $tags ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
				break;
		}

		return false;
	}
}
