<?php
/**
 * Implements functions declared in background.php.
 *
 * @package WordPress
 */

class WP_Block_Supports_Background_Functions {
	/** @see wp_register_background_support() */
	public static function wp_register_background_support( $block_type ) {
		// Setup attributes and styles within that if needed.
		if ( ! $block_type->attributes ) {
			$block_type->attributes = array();
		}

		// Check for existing style attribute definition e.g. from block.json.
		if ( array_key_exists( 'style', $block_type->attributes ) ) {
			return;
		}

		$has_background_support = WP_Blocks_Functions::block_has_support( $block_type, array( 'background' ), false );

		if ( $has_background_support ) {
			$block_type->attributes['style'] = array(
				'type' => 'object',
			);
		}
	}

	/** @see wp_render_background_support() */
	public static function wp_render_background_support( $block_content, $block, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		$block_type = WP_Block_Type_Registry::get_instance()->get_registered( $block['blockName'] );
		if ( ! $block_type ) {
			return $block_content;
		}

		$block_attributes                = ( isset( $block['attrs'] ) && is_array( $block['attrs'] ) ) ? $block['attrs'] : array();
		$has_background_image_support    = WP_Blocks_Functions::block_has_support( $block_type, array( 'background', 'backgroundImage' ), false );
		$has_background_gradient_support = WP_Blocks_Functions::block_has_support( $block_type, array( 'background', 'gradient' ), false );
		$has_background_clip_support     = WP_Blocks_Functions::block_has_support( $block_type, array( 'background', 'backgroundClip' ), false );

		if (
			( ! $has_background_image_support && ! $has_background_gradient_support && ! $has_background_clip_support ) ||
			! isset( $block_attributes['style']['background'] )
		) {
			return $block_content;
		}

		// Check serialization skip for each feature individually.
		$skip_background_image    = ! $has_background_image_support || WP_Block_Supports_Utils_Functions::wp_should_skip_block_supports_serialization( $block_type, 'background', 'backgroundImage' );
		$skip_background_gradient = ! $has_background_gradient_support || WP_Block_Supports_Utils_Functions::wp_should_skip_block_supports_serialization( $block_type, 'background', 'gradient' );
		$skip_background_clip     = ! $has_background_clip_support || WP_Block_Supports_Utils_Functions::wp_should_skip_block_supports_serialization( $block_type, 'background', 'backgroundClip' );

		if ( $skip_background_image && $skip_background_gradient && $skip_background_clip ) {
			return $block_content;
		}

		$background_styles = array();

		if ( ! $skip_background_image ) {
			$background_styles['backgroundImage']      = $block_attributes['style']['background']['backgroundImage'] ?? null;
			$background_styles['backgroundSize']       = $block_attributes['style']['background']['backgroundSize'] ?? null;
			$background_styles['backgroundPosition']   = $block_attributes['style']['background']['backgroundPosition'] ?? null;
			$background_styles['backgroundRepeat']     = $block_attributes['style']['background']['backgroundRepeat'] ?? null;
			$background_styles['backgroundAttachment'] = $block_attributes['style']['background']['backgroundAttachment'] ?? null;

			if ( ! empty( $background_styles['backgroundImage'] ) ) {
				$background_styles['backgroundSize'] ??= 'cover';

				// If the background size is set to `contain` and no position is set, set the position to `center`.
				if ( 'contain' === $background_styles['backgroundSize'] && ! $background_styles['backgroundPosition'] ) {
					$background_styles['backgroundPosition'] = '50% 50%';
				}
			}
		}

		if ( ! $skip_background_gradient ) {
			$background_styles['gradient'] = $block_attributes['style']['background']['gradient'] ?? null;
		}

		if ( ! $skip_background_clip ) {
			$background_styles['backgroundClip'] = $block_attributes['style']['background']['backgroundClip'] ?? null;
		}

		$styles = WP_Style_Engine_Functions::wp_style_engine_get_styles( array( 'background' => $background_styles ) );

		if ( ! empty( $styles['css'] ) ) {
			// Inject background styles to the first element, presuming it's the wrapper, if it exists.
			$tags = $create_processor( $block_content );

			if ( $tags->next_tag() ) {
				$existing_style = $tags->get_attribute( 'style' );
				if ( is_string( $existing_style ) && '' !== $existing_style ) {
					$separator     = str_ends_with( $existing_style, ';' ) ? '' : ';';
					$updated_style = "{$existing_style}{$separator}{$styles['css']}";
				} else {
					$updated_style = $styles['css'];
				}

				$tags->set_attribute( 'style', $updated_style );

				/*
				 * A background clipped to the text paints the glyphs rather than the
				 * block's box, so there is no block background to announce. Read the
				 * clip from the serialized styles so an unsupported or skipped value
				 * left in the block's attributes cannot suppress the class.
				 */
				$background_clip = $background_styles['backgroundClip'] ?? null;
				$has_background  = ! empty( $background_styles['backgroundImage'] ) || ! empty( $background_styles['gradient'] );

				if ( $has_background && 'text' !== $background_clip ) {
					$tags->add_class( 'has-background' );
				}
			}

			return $tags->get_updated_html();
		}

		return $block_content;
	}
}
