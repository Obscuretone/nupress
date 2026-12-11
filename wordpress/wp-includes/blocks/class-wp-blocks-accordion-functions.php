<?php
/**
 * Implements functions declared in accordion.php.
 *
 * @package WordPress
 */

class WP_Blocks_Accordion_Functions {
	/** @see render_block_core_accordion() */
	public static function render_block_core_accordion( $attributes, $content, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		if ( ! $content ) {
			return $content;
		}

		$p         = $create_processor( $content );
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
