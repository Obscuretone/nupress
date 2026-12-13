<?php
/**
 * Builds the Links OPML response.
 *
 * @package WordPress
 */

class WP_Links_Opml_Page_Controller {
	public function __construct(
		private array $request,
		private Closure $get_categories,
		private Closure $get_bookmarks
	) {}

	public function __invoke(): WP_Page_Response {
		$link_cat = '';
		if ( ! empty( $this->request['link_cat'] ) ) {
			$link_cat = $this->request['link_cat'];
			if ( ! in_array( $link_cat, array( 'all', '0' ), true ) ) {
				$link_cat = WP_Load_Functions::absint( urldecode( $link_cat ) );
			}
		}

		$site_name = WP_Formatting_Functions::esc_attr( \get_bloginfo( 'name', 'display' ) );
		/* translators: %s: Site title. */
		$feed_title = sprintf( __( 'Links for %s' ), $site_name );
		$created    = gmdate( 'D, d M Y H:i:s' );

		ob_start();
		/**
		 * Fires in the OPML header.
		 *
		 * @since 3.0.0
		 */
		do_action( 'opml_head' );
		$head = ob_get_clean();

		if ( empty( $link_cat ) ) {
			$cats = ($this->get_categories)(
				array(
					'taxonomy'     => 'link_category',
					'hierarchical' => 0,
				)
			);
		} else {
			$cats = ($this->get_categories)(
				array(
					'taxonomy'     => 'link_category',
					'hierarchical' => 0,
					'include'      => $link_cat,
				)
			);
		}

		$categories = array();
		foreach ( (array) $cats as $cat ) {
			/** This filter is documented in wp-includes/bookmark-template.php */
			$catname   = apply_filters( 'link_category', $cat->name );
			$bookmarks = ($this->get_bookmarks)( array( 'category' => $cat->term_id ) );
			$links     = array();

			foreach ( (array) $bookmarks as $bookmark ) {
				/**
				 * Filters the OPML outline link title text.
				 *
				 * @since 2.2.0
				 *
				 * @param string $title The OPML outline title text.
				 */
				$title = apply_filters( 'link_title', $bookmark->link_name );
				$links[] = array(
					'title'    => $title,
					'bookmark' => $bookmark,
				);
			}

			$categories[] = array(
				'name'  => $catname,
				'links' => $links,
			);
		}

		return WP_Page_Response::for_view(
			ABSPATH . 'views/wp-links-opml.php',
			array(
				'feed_title' => $feed_title,
				'created'    => $created,
				'head'       => $head,
				'categories' => $categories,
			)
		);
	}
}
