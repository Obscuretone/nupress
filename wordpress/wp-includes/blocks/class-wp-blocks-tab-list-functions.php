<?php
/**
 * Implements functions declared in tab-list.php.
 *
 * @package WordPress
 */

class WP_Blocks_Tab_List_Functions {
	/** @see block_core_tab_list_render_callback() */
	public static function block_core_tab_list_render_callback( array $attributes, string $content, \WP_Block $block, ?callable $create_processor = null ): string {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		$tabs_list  = $block->context['core/tabs-list'] ?? array();
		$aria_label = empty( $attributes['ariaLabel'] ) ? __( 'Tabbed content' ) : WP_Formatting_Functions::wp_strip_all_tags( $attributes['ariaLabel'] );

		$tag_processor = $create_processor( $content );
		if ( $tag_processor->next_tag( array( 'class_name' => 'wp-block-tab-list' ) ) ) {
			$tag_processor->set_attribute( 'aria-label', $aria_label );
		}

		if ( empty( $tabs_list ) ) {
			return $tag_processor->get_updated_html();
		}

		$tab_index = 0;

		while ( $tag_processor->next_tag( 'button' ) ) {
			$tab_id = $tabs_list[ $tab_index ] ?? null;

			if ( null === $tab_id ) {
				break;
			}

			$tag_processor->set_attribute( 'id', 'tab__' . $tab_id );
			$tag_processor->set_attribute( 'aria-controls', $tab_id );
			$tag_processor->set_attribute( 'data-wp-on--click', 'actions.handleTabClick' );
			$tag_processor->set_attribute( 'data-wp-on--keydown', 'actions.handleTabKeyDown' );
			$tag_processor->set_attribute( 'data-wp-bind--aria-selected', 'state.isActiveTab' );
			$tag_processor->set_attribute( 'data-wp-bind--tabindex', 'state.tabIndexAttribute' );
			$tag_processor->set_attribute(
				'data-wp-context',
				WP_Functions_Functions::wp_json_encode( array( 'tabIndex' => $tab_index ) )
			);

			++$tab_index;
		}

		return $tag_processor->get_updated_html();
	}

	/** @see register_block_core_tab_list() */
	public static function register_block_core_tab_list() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/tab-list',
			array(
				'render_callback' => 'block_core_tab_list_render_callback',
			)
		);
	}
}
