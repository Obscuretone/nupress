<?php
/**
 * Implements functions declared in home-link.php.
 *
 * @package WordPress
 */

class WP_Blocks_Home_Link_Functions {
	/** @see block_core_home_link_build_css_colors() */
	public static function block_core_home_link_build_css_colors( $context ) {
		$colors = array(
			'css_classes'   => array(),
			'inline_styles' => '',
		);

		// Text color.
		$has_named_text_color  = array_key_exists( 'textColor', $context );
		$has_custom_text_color = isset( $context['style']['color']['text'] );

		// If has text color.
		if ( $has_custom_text_color || $has_named_text_color ) {
			// Add has-text-color class.
			$colors['css_classes'][] = 'has-text-color';
		}

		if ( $has_named_text_color ) {
			// Add the color class.
			$colors['css_classes'][] = sprintf( 'has-%s-color', $context['textColor'] );
		} elseif ( $has_custom_text_color ) {
			// Add the custom color inline style.
			$colors['inline_styles'] .= sprintf( 'color: %s;', $context['style']['color']['text'] );
		}

		// Background color.
		$has_named_background_color  = array_key_exists( 'backgroundColor', $context );
		$has_custom_background_color = isset( $context['style']['color']['background'] );

		// If has background color.
		if ( $has_custom_background_color || $has_named_background_color ) {
			// Add has-background class.
			$colors['css_classes'][] = 'has-background';
		}

		if ( $has_named_background_color ) {
			// Add the background-color class.
			$colors['css_classes'][] = sprintf( 'has-%s-background-color', $context['backgroundColor'] );
		} elseif ( $has_custom_background_color ) {
			// Add the custom background-color inline style.
			$colors['inline_styles'] .= sprintf( 'background-color: %s;', $context['style']['color']['background'] );
		}

		return $colors;
	}

	/** @see block_core_home_link_build_li_wrapper_attributes() */
	public static function block_core_home_link_build_li_wrapper_attributes( $context ) {
		$colors  = WP_Blocks_Home_Link_Functions::block_core_home_link_build_css_colors( $context );
		$classes = array_merge(
			$colors['css_classes']
		);

		$style_attribute = $colors['inline_styles'];
		$classes[]       = 'wp-block-navigation-item';

		if ( WP_Query_Functions::is_front_page() ) {
			$classes[] = 'current-menu-item';
		} elseif ( WP_Query_Functions::is_home() && ( (int) WP_Option_Functions::get_option( 'page_for_posts' ) !== WP_Query_Functions::get_queried_object_id() ) ) {
			// Edge case where the Reading settings has a posts page set but not a static homepage.
			$classes[] = 'current-menu-item';
		}

		$wrapper_attributes = get_block_wrapper_attributes(
			array(
				'class' => implode( ' ', $classes ),
				'style' => $style_attribute,
			)
		);

		return $wrapper_attributes;
	}

	/** @see render_block_core_home_link() */
	public static function render_block_core_home_link( $attributes, $content, $block ) {
		if ( empty( $attributes['label'] ) ) {
			$attributes['label'] = __( 'Home' );
		}
		$aria_current = '';

		if ( WP_Query_Functions::is_front_page() ) {
			$aria_current = ' aria-current="page"';
		} elseif ( WP_Query_Functions::is_home() && ( (int) WP_Option_Functions::get_option( 'page_for_posts' ) !== WP_Query_Functions::get_queried_object_id() ) ) {
			// Edge case where the Reading settings has a posts page set but not a static homepage.
			$aria_current = ' aria-current="page"';
		}

		$target = '';
		if ( isset( $attributes['opensInNewTab'] ) && true === $attributes['opensInNewTab'] ) {
			$target = ' target="_blank"';
		}

		$description = '';
		if ( ! empty( $attributes['description'] ) ) {
			$description = '<span class="wp-block-navigation-item__description">' . WP_Kses_Functions::wp_kses_post( $attributes['description'] ) . '</span>';
		}

		return sprintf(
			'<li %1$s><a class="wp-block-home-link__content wp-block-navigation-item__content" href="%2$s" rel="home" %3$s%4$s>%5$s%6$s</a></li>',
			WP_Blocks_Home_Link_Functions::block_core_home_link_build_li_wrapper_attributes( $block->context ),
			WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::home_url() ),
			$target,
			$aria_current,
			WP_Kses_Functions::wp_kses_post( $attributes['label'] ),
			$description
		);
	}

	/** @see register_block_core_home_link() */
	public static function register_block_core_home_link() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/home-link',
			array(
				'render_callback' => 'render_block_core_home_link',
			)
		);
	}
}
