<?php
/**
 * Implements functions declared in term-name.php.
 *
 * @package WordPress
 */

class WP_Blocks_Term_Name_Functions {
	/** @see render_block_core_term_name() */
	public static function render_block_core_term_name( $attributes, $content, $block ) {
		$term_name = '';

		// Get term from context or from the current query.
		if ( isset( $block->context['termId'] ) && isset( $block->context['taxonomy'] ) ) {
			$term = WP_Taxonomy_Functions::get_term( $block->context['termId'], $block->context['taxonomy'] );
		} else {
			$term = WP_Query_Functions::get_queried_object();
			if ( ! $term instanceof WP_Term ) {
				$term = null;
			}
		}

		if ( ! $term || WP_Load_Functions::is_wp_error( $term ) ) {
			return '';
		}

		$term_name = WP_Taxonomy_Functions::get_term_field( 'name', $term );
		$level     = $attributes['level'] ?? 0;
		$tag_name  = 0 === $level ? 'p' : 'h' . (int) $level;

		if ( isset( $attributes['isLink'] ) && $attributes['isLink'] ) {
			$term_link = WP_Taxonomy_Functions::get_term_link( $term );
			if ( ! WP_Load_Functions::is_wp_error( $term_link ) ) {
				$term_name = sprintf(
					'<a href="%1$s">%2$s</a>',
					WP_Formatting_Functions::esc_url( $term_link ),
					$term_name
				);
			}
		}

		$classes = array();
		if ( isset( $attributes['textAlign'] ) ) {
			$classes[] = 'has-text-align-' . $attributes['textAlign'];
		}
		if ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) {
			$classes[] = 'has-link-color';
		}
		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => implode( ' ', $classes ) ) );

		return sprintf(
			'<%1$s %2$s>%3$s</%1$s>',
			$tag_name,
			$wrapper_attributes,
			$term_name
		);
	}

	/** @see register_block_core_term_name() */
	public static function register_block_core_term_name() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/term-name',
			array(
				'render_callback' => 'render_block_core_term_name',
			)
		);
	}
}
