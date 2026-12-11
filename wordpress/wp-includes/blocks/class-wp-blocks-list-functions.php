<?php
/**
 * Implements functions declared in list.php.
 *
 * @package WordPress
 */

class WP_Blocks_List_Functions {
	/** @see block_core_list_render() */
	public static function block_core_list_render( $attributes, $content, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		if ( ! $content ) {
			return $content;
		}

		$processor = $create_processor( $content );

		$list_tags = array( 'OL', 'UL' );
		while ( $processor->next_tag() ) {
			if ( in_array( $processor->get_tag(), $list_tags, true ) ) {
				$processor->add_class( 'wp-block-list' );
				break;
			}
		}

		return $processor->get_updated_html();
	}

	/** @see register_block_core_list() */
	public static function register_block_core_list() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/list',
			array(
				'render_callback' => 'block_core_list_render',
			)
		);
	}
}
