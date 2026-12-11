<?php
/**
 * Implements functions declared in accordion.php.
 *
 * @package WordPress
 */

class WP_Blocks_Accordion_Functions {
	/** @see render_block_core_accordion() */
	public static function render_block_core_accordion( $attributes, $content ) {
		if ( ! $content ) {
			return $content;
		}

		$p         = new WP_HTML_Tag_Processor( $content );
		$autoclose = $attributes['autoclose'] ? 'true' : 'false';

		if ( $p->next_tag( array( 'class_name' => 'wp-block-accordion' ) ) ) {
			$p->set_attribute( 'data-wp-interactive', 'core/accordion' );
			$p->set_attribute( 'data-wp-context', '{ "autoclose": ' . $autoclose . ', "accordionItems": [] }' );

			// Only modify content if directives have been set.
			$content = $p->get_updated_html();
		}

		return $content;
	}

	/** @see register_block_core_accordion() */
	public static function register_block_core_accordion() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/accordion',
			array(
				'render_callback' => 'render_block_core_accordion',
			)
		);
	}
}
