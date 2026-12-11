<?php
/**
 * Implements functions declared in site-title.php.
 *
 * @package WordPress
 */

class WP_Blocks_Site_Title_Functions {
	/** @see render_block_core_site_title() */
	public static function render_block_core_site_title( $attributes ) {
		$site_title = WP_General_Template_Functions::get_bloginfo( 'name' );
		if ( ! trim( $site_title ) ) {
			return '';
		}

		$tag_name = 'h1';
		$classes  = empty( $attributes['textAlign'] ) ? '' : "has-text-align-{$attributes['textAlign']}";
		if ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) {
			$classes .= ' has-link-color';
		}

		if ( isset( $attributes['level'] ) ) {
			$tag_name = 0 === $attributes['level'] ? 'p' : 'h' . (int) $attributes['level'];
		}

		if ( $attributes['isLink'] ) {
			$aria_current = ! WP_Query_Functions::is_paged() && ( WP_Query_Functions::is_front_page() || WP_Query_Functions::is_home() && ( (int) WP_Option_Functions::get_option( 'page_for_posts' ) !== WP_Query_Functions::get_queried_object_id() ) ) ? ' aria-current="page"' : '';
			$link_target  = ! empty( $attributes['linkTarget'] ) ? $attributes['linkTarget'] : '_self';

			$site_title = sprintf(
				'<a href="%1$s" target="%2$s" rel="home"%3$s>%4$s</a>',
				WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::home_url() ),
				WP_Formatting_Functions::esc_attr( $link_target ),
				$aria_current,
				WP_Formatting_Functions::esc_html( $site_title )
			);
		}
		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => trim( $classes ) ) );

		return sprintf(
			'<%1$s %2$s>%3$s</%1$s>',
			$tag_name,
			$wrapper_attributes,
			// already pre-escaped if it is a link.
			$attributes['isLink'] ? $site_title : WP_Formatting_Functions::esc_html( $site_title )
		);
	}

	/** @see register_block_core_site_title() */
	public static function register_block_core_site_title() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/site-title',
			array(
				'render_callback' => 'render_block_core_site_title',
			)
		);
	}
}
