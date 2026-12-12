<?php
/**
 * Handles WXR download requests from the Export screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Export_Page_Controller {
	public function __construct( private Closure $export ) {}

	public function download( array $query ): bool {
		if ( ! isset( $query['download'] ) ) {
			return false;
		}

		$args = array();

		if ( ! isset( $query['content'] ) || 'all' === $query['content'] ) {
			$args['content'] = 'all';
		} elseif ( 'posts' === $query['content'] ) {
			$args['content'] = 'post';

			if ( $query['cat'] ) {
				$args['category'] = (int) $query['cat'];
			}

			if ( $query['post_author'] ) {
				$args['author'] = (int) $query['post_author'];
			}

			if ( $query['post_start_date'] || $query['post_end_date'] ) {
				$args['start_date'] = $query['post_start_date'];
				$args['end_date']   = $query['post_end_date'];
			}

			if ( $query['post_status'] ) {
				$args['status'] = $query['post_status'];
			}
		} elseif ( 'pages' === $query['content'] ) {
			$args['content'] = 'page';

			if ( $query['page_author'] ) {
				$args['author'] = (int) $query['page_author'];
			}

			if ( $query['page_start_date'] || $query['page_end_date'] ) {
				$args['start_date'] = $query['page_start_date'];
				$args['end_date']   = $query['page_end_date'];
			}

			if ( $query['page_status'] ) {
				$args['status'] = $query['page_status'];
			}
		} elseif ( 'attachment' === $query['content'] ) {
			$args['content'] = 'attachment';

			if ( $query['attachment_start_date'] || $query['attachment_end_date'] ) {
				$args['start_date'] = $query['attachment_start_date'];
				$args['end_date']   = $query['attachment_end_date'];
			}
		} else {
			$args['content'] = $query['content'];
		}

		/**
		 * Filters the export args.
		 *
		 * @since 3.5.0
		 *
		 * @param array $args The arguments to send to the exporter.
		 */
		$args = apply_filters( 'export_args', $args );

		($this->export)( $args );

		return true;
	}
}
