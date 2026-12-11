<?php
/**
 * Implements functions declared in heading.php.
 *
 * @package WordPress
 */

class WP_Blocks_Heading_Functions {
	/** @see block_core_heading_render() */
	public static function block_core_heading_render( $attributes, $content, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		if ( ! $content ) {
			return $content;
		}

		$p = $create_processor( $content );

		$header_tags = array( 'H1', 'H2', 'H3', 'H4', 'H5', 'H6' );
		while ( $p->next_tag() ) {
			if ( in_array( $p->get_tag(), $header_tags, true ) ) {
				$p->add_class( 'wp-block-heading' );
				break;
			}
		}

		return $p->get_updated_html();
	}

	/** @see register_block_core_heading() */
	public static function register_block_core_heading() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/heading',
			array(
				'render_callback' => 'block_core_heading_render',
			)
		);
	}
}
