<?php
/**
 * Implements functions declared in footnotes.php.
 *
 * @package WordPress
 */

class WP_Blocks_Footnotes_Functions {
	/** @see render_block_core_footnotes() */
	public static function render_block_core_footnotes( $attributes, $content, $block ) {
		// Bail out early if the post ID is not set for some reason.
		if ( empty( $block->context['postId'] ) ) {
			return '';
		}

		if ( WP_Post_Template_Functions::post_password_required( $block->context['postId'] ) ) {
			return '';
		}

		$footnotes = WP_Post_Functions::get_post_meta( $block->context['postId'], 'footnotes', true );

		if ( ! $footnotes ) {
			return '';
		}

		$footnotes = json_decode( $footnotes, true );

		if ( ! is_array( $footnotes ) || count( $footnotes ) === 0 ) {
			return '';
		}

		$wrapper_attributes = get_block_wrapper_attributes();
		$footnote_index     = 1;

		$block_content = '';

		foreach ( $footnotes as $footnote ) {
			// Translators: %d: Integer representing the number of return links on the page.
			$aria_label     = sprintf( __( 'Jump to footnote reference %1$d' ), $footnote_index );
			$block_content .= sprintf(
				'<li id="%1$s">%2$s <a href="#%1$s-link" aria-label="%3$s">↩︎</a></li>',
				WP_Formatting_Functions::esc_attr( $footnote['id'] ),
				WP_Kses_Functions::wp_kses_post( $footnote['content'] ),
				WP_Formatting_Functions::esc_attr( $aria_label )
			);
			++$footnote_index;
		}

		return sprintf(
			'<ol %1$s>%2$s</ol>',
			$wrapper_attributes,
			$block_content
		);
	}

	/** @see register_block_core_footnotes() */
	public static function register_block_core_footnotes() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/footnotes',
			array(
				'render_callback' => 'render_block_core_footnotes',
			)
		);
	}

	/** @see register_block_core_footnotes_post_meta() */
	public static function register_block_core_footnotes_post_meta() {
		$post_types = WP_Post_Functions::get_post_types( array( 'show_in_rest' => true ) );
		foreach ( $post_types as $post_type ) {
			// Only register the meta field if the post type supports the editor, custom fields, and revisions.
			if (
				WP_Post_Functions::post_type_supports( $post_type, 'editor' ) &&
				WP_Post_Functions::post_type_supports( $post_type, 'custom-fields' ) &&
				WP_Post_Functions::post_type_supports( $post_type, 'revisions' )
			) {
				WP_Post_Functions::register_post_meta(
					$post_type,
					'footnotes',
					array(
						'show_in_rest'      => true,
						'single'            => true,
						'type'              => 'string',
						'revisions_enabled' => true,
					)
				);
			}
		}
	}

	/** @see wp_add_footnotes_to_revision() */
	public static function wp_add_footnotes_to_revision( $fields ) {
		$fields['footnotes'] = __( 'Footnotes' );
		return $fields;
	}

	/** @see wp_get_footnotes_from_revision() */
	public static function wp_get_footnotes_from_revision( $revision_field, $field, $revision ) {
		return WP_Meta_Functions::get_metadata( 'post', $revision->ID, $field, true );
	}
}
