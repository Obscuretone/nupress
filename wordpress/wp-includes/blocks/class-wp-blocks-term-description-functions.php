<?php
/**
 * Implements functions declared in term-description.php.
 *
 * @package WordPress
 */

class WP_Blocks_Term_Description_Functions {
	/** @see render_block_core_term_description() */
	public static function render_block_core_term_description( $attributes, $content, $block ) {
		$term_description = '';

		// Get term from context or from the current query.
		if ( isset( $block->context['termId'] ) && isset( $block->context['taxonomy'] ) ) {
			$term = WP_Taxonomy_Functions::get_term( $block->context['termId'], $block->context['taxonomy'] );
			if ( $term && ! WP_Load_Functions::is_wp_error( $term ) ) {
				$term_description = WP_Taxonomy_Functions::get_term_field( 'description', $term );
			}
		} elseif ( WP_Query_Functions::is_category() || WP_Query_Functions::is_tag() || WP_Query_Functions::is_tax() ) {
			$term_description = WP_Category_Template_Functions::term_description();
		}

		if ( empty( $term_description ) ) {
			return '';
		}

		$classes = array();
		if ( isset( $attributes['textAlign'] ) ) {
			$classes[] = 'has-text-align-' . $attributes['textAlign'];
		}
		if ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) {
			$classes[] = 'has-link-color';
		}
		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => implode( ' ', $classes ) ) );

		return '<div ' . $wrapper_attributes . '>' . $term_description . '</div>';
	}

	/** @see register_block_core_term_description() */
	public static function register_block_core_term_description() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/term-description',
			array(
				'render_callback' => 'render_block_core_term_description',
			)
		);
	}
}
