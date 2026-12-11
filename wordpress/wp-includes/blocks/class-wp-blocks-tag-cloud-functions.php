<?php
/**
 * Implements functions declared in tag-cloud.php.
 *
 * @package WordPress
 */

class WP_Blocks_Tag_Cloud_Functions {
	/** @see render_block_core_tag_cloud() */
	public static function render_block_core_tag_cloud( $attributes ) {
		$smallest_font_size_attr = $attributes['smallestFontSize'] ?? null;
		$smallest_font_size      = is_string( $smallest_font_size_attr ) ? $smallest_font_size_attr : '';
		$unit                    = preg_match( '/^[0-9.]+(?P<unit>[a-z%]+)$/i', $smallest_font_size, $m ) ? $m['unit'] : 'pt';

		$args      = array(
			'echo'       => false,
			'unit'       => $unit,
			'taxonomy'   => $attributes['taxonomy'],
			'show_count' => $attributes['showTagCounts'],
			'number'     => $attributes['numberOfTags'],
			'smallest'   => floatVal( $attributes['smallestFontSize'] ),
			'largest'    => floatVal( $attributes['largestFontSize'] ),
		);
		$tag_cloud = WP_Category_Template_Functions::wp_tag_cloud( $args );

		if ( empty( $tag_cloud ) ) {
			// Display placeholder content when there are no tags only in editor.
			if ( WP_Functions_Functions::wp_is_serving_rest_request() ) {
				$tag_cloud = __( 'There&#8217;s no content to show here yet.' );
			} else {
				return '';
			}
		}

		$wrapper_attributes = get_block_wrapper_attributes();

		return sprintf(
			'<p %1$s>%2$s</p>',
			$wrapper_attributes,
			$tag_cloud
		);
	}

	/** @see register_block_core_tag_cloud() */
	public static function register_block_core_tag_cloud() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/tag-cloud',
			array(
				'render_callback' => 'render_block_core_tag_cloud',
			)
		);
	}
}
