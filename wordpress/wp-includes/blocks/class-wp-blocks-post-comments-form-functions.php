<?php
/**
 * Implements functions declared in post-comments-form.php.
 *
 * @package WordPress
 */

class WP_Blocks_Post_Comments_Form_Functions {
	/** @see render_block_core_post_comments_form() */
	public static function render_block_core_post_comments_form( $attributes, $content, $block ) {
		if ( ! isset( $block->context['postId'] ) ) {
			return '';
		}

		if ( WP_Post_Template_Functions::post_password_required( $block->context['postId'] ) ) {
			return;
		}

		$classes = array( 'comment-respond' ); // See comment further below.
		if ( isset( $attributes['textAlign'] ) ) {
			$classes[] = 'has-text-align-' . $attributes['textAlign'];
		}
		if ( isset( $attributes['style']['elements']['link']['color']['text'] ) ) {
			$classes[] = 'has-link-color';
		}
		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => implode( ' ', $classes ) ) );

		WP_Plugin_Functions::add_filter( 'comment_form_defaults', 'post_comments_form_block_form_defaults' );

		ob_start();
		WP_Comment_Template_Functions::comment_form( array(), $block->context['postId'] );
		$form = ob_get_clean();

		WP_Plugin_Functions::remove_filter( 'comment_form_defaults', 'post_comments_form_block_form_defaults' );

		// We use the outermost wrapping `<div />` returned by `comment_form()`
		// which is identified by its default classname `comment-respond` to inject
		// our wrapper attributes. This way, it is guaranteed that all styling applied
		// to the block is carried along when the comment form is moved to the location
		// of the 'Reply' link that the user clicked by Core's `comment-reply.js` script.
		$form = str_replace( 'class="comment-respond"', $wrapper_attributes, $form );

		// Enqueue the comment-reply script.
		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'comment-reply' );

		return $form;
	}

	/** @see register_block_core_post_comments_form() */
	public static function register_block_core_post_comments_form() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/post-comments-form',
			array(
				'render_callback' => 'render_block_core_post_comments_form',
			)
		);
	}

	/** @see post_comments_form_block_form_defaults() */
	public static function post_comments_form_block_form_defaults( $fields ) {
		if ( WP_Theme_Functions::wp_is_block_theme() ) {
			$fields['submit_button'] = '<input name="%1$s" type="submit" id="%2$s" class="wp-block-button__link ' . WP_Theme_Functions::wp_theme_get_element_class_name( 'button' ) . '" value="%4$s" />';
			$fields['submit_field']  = '<p class="form-submit wp-block-button">%1$s %2$s</p>';
		}

		return $fields;
	}
}
