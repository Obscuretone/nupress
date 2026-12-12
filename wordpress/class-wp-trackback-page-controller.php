<?php
/**
 * Handles the incoming Trackback request.
 *
 * @package WordPress
 * @subpackage Trackbacks
 */

class WP_Trackback_Page_Controller {
	public function __construct(
		private array $query,
		private array $post,
		private string $request_uri,
		private Closure $respond
	) {}

	public function __invoke( &$wpdb, $posts, &$post_id ): void {
		if ( ! isset( $this->query['tb_id'] ) || ! $this->query['tb_id'] ) {
			$post_id = explode( '/', $this->request_uri );
			$post_id = (int) array_last( $post_id );
		}

		$trackback_url = isset( $this->post['url'] ) ? WP_Formatting_Functions::sanitize_url( $this->post['url'] ) : '';
		$charset       = isset( $this->post['charset'] ) ? WP_Formatting_Functions::sanitize_text_field( $this->post['charset'] ) : '';

		// These three are stripslashed here so they can be properly escaped after mb_convert_encoding().
		$title     = isset( $this->post['title'] ) ? WP_Formatting_Functions::sanitize_text_field( WP_Formatting_Functions::wp_unslash( $this->post['title'] ) ) : '';
		$excerpt   = isset( $this->post['excerpt'] ) ? WP_Formatting_Functions::sanitize_textarea_field( WP_Formatting_Functions::wp_unslash( $this->post['excerpt'] ) ) : '';
		$blog_name = isset( $this->post['blog_name'] ) ? WP_Formatting_Functions::sanitize_text_field( WP_Formatting_Functions::wp_unslash( $this->post['blog_name'] ) ) : '';

		if ( $charset ) {
			$charset = str_replace( array( ',', ' ' ), '', strtoupper( trim( $charset ) ) );

			// Validate the specified "sender" charset is available on the receiving site.
			if ( function_exists( 'mb_list_encodings' ) && ! in_array( $charset, mb_list_encodings(), true ) ) {
				$charset = '';
			}
		}

		if ( ! $charset ) {
			$charset = 'ASCII, UTF-8, ISO-8859-1, JIS, EUC-JP, SJIS';
		}

		// No valid uses for UTF-7.
		if ( str_contains( $charset, 'UTF-7' ) ) {
			die;
		}

		// For international trackbacks.
		if ( function_exists( 'mb_convert_encoding' ) ) {
			$title     = mb_convert_encoding( $title, \get_option( 'blog_charset' ), $charset );
			$excerpt   = mb_convert_encoding( $excerpt, \get_option( 'blog_charset' ), $charset );
			$blog_name = mb_convert_encoding( $blog_name, \get_option( 'blog_charset' ), $charset );
		}

		// Escape values to use in the trackback.
		$title     = WP_Formatting_Functions::wp_slash( $title );
		$excerpt   = WP_Formatting_Functions::wp_slash( $excerpt );
		$blog_name = WP_Formatting_Functions::wp_slash( $blog_name );

		if ( \is_single() || \is_page() ) {
			$post_id = $posts[0]->ID;
		}

		if ( ! isset( $post_id ) || ! (int) $post_id ) {
			($this->respond)( 1, __( 'I really need an ID for this to work.' ) );
		}

		if ( empty( $title ) && empty( $trackback_url ) && empty( $blog_name ) ) {
			// If it doesn't look like a trackback at all.
			wp_redirect( WP_Link_Template_Functions::get_permalink( $post_id ) );
			exit;
		}

		if ( ! empty( $trackback_url ) && ! empty( $title ) ) {
			/**
			 * Fires before the trackback is added to a post.
			 *
			 * @since 4.7.0
			 *
			 * @param int    $post_id       Post ID related to the trackback.
			 * @param string $trackback_url Trackback URL.
			 * @param string $charset       Character set.
			 * @param string $title         Trackback title.
			 * @param string $excerpt       Trackback excerpt.
			 * @param string $blog_name     Site name.
			 */
			do_action( 'pre_trackback_post', $post_id, $trackback_url, $charset, $title, $excerpt, $blog_name );

			WP_Page_Response::for_headers( array( 'Content-Type: text/xml; charset=' . \get_option( 'blog_charset' ) ) )->send();

			if ( ! WP_Comment_Template_Functions::pings_open( $post_id ) ) {
				($this->respond)( 1, __( 'Sorry, trackbacks are closed for this item.' ) );
			}

			$title   = WP_Formatting_Functions::wp_html_excerpt( $title, 250, '&#8230;' );
			$excerpt = WP_Formatting_Functions::wp_html_excerpt( $excerpt, 252, '&#8230;' );

			$comment_post_id      = (int) $post_id;
			$comment_author       = $blog_name;
			$comment_author_email = '';
			$comment_author_url   = $trackback_url;
			$comment_content      = "<strong>$title</strong>\n\n$excerpt";
			$comment_type         = 'trackback';

			if ( WP_Comment_Gateway::has_comment_from_url( $wpdb, $comment_post_id, $comment_author_url ) ) {
				($this->respond)( 1, __( 'There is already a ping from that URL for this post.' ) );
			}

			$commentdata = array(
				'comment_post_ID' => $comment_post_id,
			);

			$commentdata += compact(
				'comment_author',
				'comment_author_email',
				'comment_author_url',
				'comment_content',
				'comment_type'
			);

			$result = \wp_new_comment( $commentdata );

			if ( WP_Load_Functions::is_wp_error( $result ) ) {
				($this->respond)( 1, $result->get_error_message() );
			}

			$trackback_id = $wpdb->insert_id;

			/**
			 * Fires after a trackback is added to a post.
			 *
			 * @since 1.2.0
			 *
			 * @param int $trackback_id Trackback ID.
			 */
			do_action( 'trackback_post', $trackback_id );

			($this->respond)( 0 );
		}
	}
}
