<?php
/**
 * Implements functions declared in site-editor.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Site_Editor_Functions {
	/** @see _wp_get_site_editor_redirection_url() */
	public static function _wp_get_site_editor_redirection_url( &$pagenow, &$request_parameters, &$request_server ) {
		if ( 'site-editor.php' !== $pagenow || isset( $request_parameters['p'] ) || empty( $request_server['QUERY_STRING'] ) ) {
			return false;
		}

		// The following redirects are for the new permalinks in the site editor.
		if ( isset( $request_parameters['postType'] ) && 'wp_navigation' === $request_parameters['postType'] && ! empty( $request_parameters['postId'] ) ) {
			return \add_query_arg( array( 'p' => '/wp_navigation/' . $request_parameters['postId'] ), WP_Functions_Functions::remove_query_arg( array( 'postType', 'postId' ) ) );
		}

		if ( isset( $request_parameters['postType'] ) && 'wp_navigation' === $request_parameters['postType'] && empty( $request_parameters['postId'] ) ) {
			return \add_query_arg( array( 'p' => '/navigation' ), WP_Functions_Functions::remove_query_arg( 'postType' ) );
		}

		if ( isset( $request_parameters['path'] ) && '/wp_global_styles' === $request_parameters['path'] ) {
			return \add_query_arg( array( 'p' => '/styles' ), WP_Functions_Functions::remove_query_arg( 'path' ) );
		}

		if ( isset( $request_parameters['postType'] ) && 'page' === $request_parameters['postType'] && ( empty( $request_parameters['canvas'] ) || empty( $request_parameters['postId'] ) ) ) {
			return \add_query_arg( array( 'p' => '/page' ), WP_Functions_Functions::remove_query_arg( 'postType' ) );
		}

		if ( isset( $request_parameters['postType'] ) && 'page' === $request_parameters['postType'] && ! empty( $request_parameters['postId'] ) ) {
			return \add_query_arg( array( 'p' => '/page/' . $request_parameters['postId'] ), WP_Functions_Functions::remove_query_arg( array( 'postType', 'postId' ) ) );
		}

		if ( isset( $request_parameters['postType'] ) && 'wp_template' === $request_parameters['postType'] && ( empty( $request_parameters['canvas'] ) || empty( $request_parameters['postId'] ) ) ) {
			return \add_query_arg( array( 'p' => '/template' ), WP_Functions_Functions::remove_query_arg( 'postType' ) );
		}

		if ( isset( $request_parameters['postType'] ) && 'wp_template' === $request_parameters['postType'] && ! empty( $request_parameters['postId'] ) ) {
			return \add_query_arg( array( 'p' => '/wp_template/' . $request_parameters['postId'] ), WP_Functions_Functions::remove_query_arg( array( 'postType', 'postId' ) ) );
		}

		if ( isset( $request_parameters['postType'] ) && 'wp_block' === $request_parameters['postType'] && ( empty( $request_parameters['canvas'] ) || empty( $request_parameters['postId'] ) ) ) {
			return \add_query_arg( array( 'p' => '/pattern' ), WP_Functions_Functions::remove_query_arg( 'postType' ) );
		}

		if ( isset( $request_parameters['postType'] ) && 'wp_block' === $request_parameters['postType'] && ! empty( $request_parameters['postId'] ) ) {
			return \add_query_arg( array( 'p' => '/wp_block/' . $request_parameters['postId'] ), WP_Functions_Functions::remove_query_arg( array( 'postType', 'postId' ) ) );
		}

		if ( isset( $request_parameters['postType'] ) && 'wp_template_part' === $request_parameters['postType'] && ( empty( $request_parameters['canvas'] ) || empty( $request_parameters['postId'] ) ) ) {
			return \add_query_arg( array( 'p' => '/pattern' ) );
		}

		if ( isset( $request_parameters['postType'] ) && 'wp_template_part' === $request_parameters['postType'] && ! empty( $request_parameters['postId'] ) ) {
			return \add_query_arg( array( 'p' => '/wp_template_part/' . $request_parameters['postId'] ), WP_Functions_Functions::remove_query_arg( array( 'postType', 'postId' ) ) );
		}

		// The following redirects are for backward compatibility with the old site editor URLs.
		if ( isset( $request_parameters['path'] ) && '/wp_template_part/all' === $request_parameters['path'] ) {
			return \add_query_arg(
				array(
					'p'        => '/pattern',
					'postType' => 'wp_template_part',
				),
				WP_Functions_Functions::remove_query_arg( 'path' )
			);
		}

		if ( isset( $request_parameters['path'] ) && '/page' === $request_parameters['path'] ) {
			return \add_query_arg( array( 'p' => '/page' ), WP_Functions_Functions::remove_query_arg( 'path' ) );
		}

		if ( isset( $request_parameters['path'] ) && '/wp_template' === $request_parameters['path'] ) {
			return \add_query_arg( array( 'p' => '/template' ), WP_Functions_Functions::remove_query_arg( 'path' ) );
		}

		if ( isset( $request_parameters['path'] ) && '/patterns' === $request_parameters['path'] ) {
			return \add_query_arg( array( 'p' => '/pattern' ), WP_Functions_Functions::remove_query_arg( 'path' ) );
		}

		if ( isset( $request_parameters['path'] ) && '/navigation' === $request_parameters['path'] ) {
			return \add_query_arg( array( 'p' => '/navigation' ), WP_Functions_Functions::remove_query_arg( 'path' ) );
		}

		return \add_query_arg( array( 'p' => '/' ) );
	}
}
