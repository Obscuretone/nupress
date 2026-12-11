<?php
/**
 * Constructs blocks and their lazy child lists.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Block_Factory {
	public static function create_block( $block, $context = array(), ?WP_Block_Type_Registry $registry = null ): WP_Block {
		return new WP_Block(
			$block,
			$context,
			$registry,
			_wp_compose_instance_dependencies( array( 'post' ) )
		);
	}

	public static function create_list( $blocks, $context, WP_Block_Type_Registry $registry ): WP_Block_List {
		return new WP_Block_List( $blocks, $context, $registry );
	}
}
