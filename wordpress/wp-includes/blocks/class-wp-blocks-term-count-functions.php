<?php
/**
 * Implements functions declared in term-count.php.
 *
 * @package WordPress
 */

class WP_Blocks_Term_Count_Functions {
	/** @see render_block_core_term_count() */
	public static function render_block_core_term_count( $attributes, $content, $block ) {
		// Reuse the filtered term from Term Template to avoid a separate query for each count.
		if ( isset( $block->context['termData'] ) && $block->context['termData'] instanceof WP_Term ) {
			$term = $block->context['termData'];
		} elseif ( isset( $block->context['termId'] ) && isset( $block->context['taxonomy'] ) ) {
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

		$term_count = $term->count;

		// Format the term count based on bracket type.
		switch ( $attributes['bracketType'] ) {
			case 'none':
				// No formatting needed.
				break;
			case 'round':
				$term_count = "({$term_count})";
				break;
			case 'square':
				$term_count = "[{$term_count}]";
				break;
			case 'curly':
				$term_count = "{{$term_count}}";
				break;
			case 'angle':
				$term_count = "<{$term_count}>";
				break;
			default:
				// Default to no formatting for unknown types.
				break;
		}

		$wrapper_attributes = get_block_wrapper_attributes();

		return sprintf(
			'<div %1$s>%2$s</div>',
			$wrapper_attributes,
			$term_count
		);
	}

	/** @see register_block_core_term_count() */
	public static function register_block_core_term_count() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/term-count',
			array(
				'render_callback' => 'render_block_core_term_count',
			)
		);
	}
}
