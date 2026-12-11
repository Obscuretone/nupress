<?php
/**
 * Implements functions declared in file.php.
 *
 * @package WordPress
 */

class WP_Blocks_File_Functions {
	/** @see render_block_core_file() */
	public static function render_block_core_file( $attributes, $content, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		if ( empty( $attributes['displayPreview'] ) ) {
			return $content;
		}

		// If it's interactive, enqueue the script module and add the directives.
		WP_Script_Modules_Functions::wp_enqueue_script_module( '@wordpress/block-library/file/view' );

		$processor = $create_processor( $content );
		if ( $processor->next_tag() ) {
			$processor->set_attribute( 'data-wp-interactive', 'core/file' );
		}

		// If there are no OBJECT elements, something might have already modified the block.
		if ( ! $processor->next_tag( 'OBJECT' ) ) {
			return $content;
		}

		$processor->set_attribute( 'data-wp-bind--hidden', '!state.hasPdfPreview' );
		$processor->set_attribute( 'hidden', true );

		$filename     = $processor->get_attribute( 'aria-label' );
		$has_filename = is_string( $filename ) && ! empty( $filename ) && 'PDF embed' !== $filename;
		$label        = $has_filename ? sprintf(
			/* translators: %s: filename. */
			__( 'Embed of %s.' ),
			$filename
		) : __( 'PDF embed' );

		// Update object's aria-label attribute if present in block HTML.
		// Match an aria-label attribute from an object tag.
		$processor->set_attribute( 'aria-label', $label );

		return $processor->get_updated_html();
	}

	/** @see register_block_core_file() */
	public static function register_block_core_file() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/file',
			array(
				'render_callback' => 'render_block_core_file',
			)
		);
	}
}
