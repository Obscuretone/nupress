<?php
/**
 * Implements functions declared in widget-group.php.
 *
 * @package WordPress
 */

class WP_Blocks_Widget_Group_Functions {
	/** @see render_block_core_widget_group() */
	public static function render_block_core_widget_group( $attributes, $content, $block ) {
		global $wp_registered_sidebars, $_sidebar_being_rendered;

		if ( isset( $wp_registered_sidebars[ $_sidebar_being_rendered ] ) ) {
			$before_title = $wp_registered_sidebars[ $_sidebar_being_rendered ]['before_title'];
			$after_title  = $wp_registered_sidebars[ $_sidebar_being_rendered ]['after_title'];
		} else {
			$before_title = '<h2 class="widget-title">';
			$after_title  = '</h2>';
		}

		$html = '';

		if ( ! empty( $attributes['title'] ) ) {
			$html .= $before_title . WP_Formatting_Functions::esc_html( $attributes['title'] ) . $after_title;
		}

		$html .= '<div class="wp-widget-group__inner-blocks">';
		foreach ( $block->inner_blocks as $inner_block ) {
			$html .= $inner_block->render();
		}
		$html .= '</div>';

		return $html;
	}

	/** @see register_block_core_widget_group() */
	public static function register_block_core_widget_group() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/widget-group',
			array(
				'render_callback' => 'render_block_core_widget_group',
			)
		);
	}

	/** @see note_sidebar_being_rendered() */
	public static function note_sidebar_being_rendered( $index ) {
		global $_sidebar_being_rendered;
		$_sidebar_being_rendered = $index;
	}

	/** @see discard_sidebar_being_rendered() */
	public static function discard_sidebar_being_rendered() {
		global $_sidebar_being_rendered;
		unset( $_sidebar_being_rendered );
	}
}
