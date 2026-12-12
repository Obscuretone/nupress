<?php
/**
 * Constructs block template results and their query objects.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Block_Template_Factory {
	public static function create_template(): WP_Block_Template {
		return new WP_Block_Template();
	}
}
