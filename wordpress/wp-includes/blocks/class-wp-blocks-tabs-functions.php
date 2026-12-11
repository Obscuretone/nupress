<?php
/**
 * Implements functions declared in tabs.php.
 *
 * @package WordPress
 */

class WP_Blocks_Tabs_Functions {
	/** @see block_core_tabs_generate_tabs_list() */
	public static function block_core_tabs_generate_tabs_list( array $innerblocks = array(), string $tabs_id = '' ): array {
		$tabs_list = array();

		// Find tab-panel block
		foreach ( $innerblocks as $inner_block ) {
			if ( 'core/tab-panels' === ( $inner_block['blockName'] ?? '' ) ) {
				$tab_number = 1;
				foreach ( $inner_block['innerBlocks'] ?? array() as $tab_block ) {
					if ( 'core/tab-panel' === ( $tab_block['blockName'] ?? '' ) ) {
						$attrs = $tab_block['attrs'] ?? array();

						$tab_id = ! empty( $attrs['anchor'] )
							? $attrs['anchor']
							: ( ! empty( $tabs_id )
								? $tabs_id . '-tab-' . $tab_number
								: 'tab-' . $tab_number );

						$tabs_list[] = WP_Formatting_Functions::esc_attr( $tab_id );
						++$tab_number;
					}
				}
				break;
			}
		}

		return $tabs_list;
	}

	/** @see block_core_tabs_provide_context() */
	public static function block_core_tabs_provide_context( array $context, array $parsed_block ): array {
		if ( 'core/tabs' === $parsed_block['blockName'] ) {
			// Generate a unique ID for the tabs instance first, so it can be used
			// to derive stable tab IDs.
			$tabs_id                   = $parsed_block['attrs']['anchor'] ?? WP_Functions_Functions::wp_unique_prefixed_id( 'tabs_' );
			$tabs_list                 = WP_Blocks_Tabs_Functions::block_core_tabs_generate_tabs_list( $parsed_block['innerBlocks'] ?? array(), $tabs_id );
			$context['core/tabs-list'] = $tabs_list;
			$context['core/tabs-id']   = $tabs_id;
		}

		return $context;
	}

	/** @see block_core_tabs_render_block_callback() */
	public static function block_core_tabs_render_block_callback( array $attributes, string $content, \WP_Block $block, ?callable $create_processor = null ): string {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		$active_tab_index = $attributes['activeTabIndex'] ?? 0;
		$tabs_list        = $block->context['core/tabs-list'] ?? array();
		$tabs_id          = $block->context['core/tabs-id'] ?? null;

		if ( empty( $tabs_id ) ) {
			// If malformed tabs, return early to avoid errors.
			return '';
		}

		$tag_processor = $create_processor( $content );

		$tag_processor->next_tag( array( 'class_name' => 'wp-block-tabs' ) );
		$tag_processor->set_attribute( 'data-wp-interactive', 'core/tabs' );

		$tag_processor->set_attribute(
			'data-wp-context',
			WP_Functions_Functions::wp_json_encode(
				array(
					'tabsId'         => $tabs_id,
					'activeTabIndex' => $active_tab_index,
				)
			)
		);
		$tag_processor->set_attribute( 'data-wp-init', 'callbacks.activateTabByHash' );
		$tag_processor->set_attribute( 'data-wp-on-window--hashchange', 'callbacks.activateTabByHash' );
		$tag_processor->set_attribute( 'data-wp-on--keydown', 'actions.handleTabKeyDown' );

		$output = $tag_processor->get_updated_html();

		/**
		 * Builds a client side state for just this tabs instance, so each
		 * core/tabs block manages its own state, like context.
		 */
		WP_Interactivity_Api_Interactivity_Api_Functions::wp_interactivity_state(
			'core/tabs',
			array(
				$tabs_id => $tabs_list,
			)
		);

		return $output;
	}

	/** @see register_block_core_tabs() */
	public static function register_block_core_tabs() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/tabs',
			array(
				'render_callback' => 'block_core_tabs_render_block_callback',
			)
		);
	}
}
