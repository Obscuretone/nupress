<?php
/**
 * Implements functions declared in settings.php.
 *
 * @package WordPress
 */

class WP_Block_Supports_Settings_Functions {
	/** @see _wp_get_presets_class_name() */
	public static function _wp_get_presets_class_name( $block ) {
		return 'wp-settings-' . md5( serialize( $block ) );
	}

	/** @see _wp_add_block_level_presets_class() */
	public static function _wp_add_block_level_presets_class( $block_content, $block, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		if ( ! $block_content ) {
			return $block_content;
		}

		// return early if the block doesn't have support for settings.
		$block_type = WP_Block_Type_Registry::get_instance()->get_registered( $block['blockName'] );
		if ( ! WP_Blocks_Functions::block_has_support( $block_type, '__experimentalSettings', false ) ) {
			return $block_content;
		}

		// return early if no settings are found on the block attributes.
		$block_settings = $block['attrs']['settings'] ?? null;
		if ( empty( $block_settings ) ) {
			return $block_content;
		}

		// Like the layout hook this assumes the hook only applies to blocks with a single wrapper.
		// Add the class name to the first element, presuming it's the wrapper, if it exists.
		$tags = $create_processor( $block_content );
		if ( $tags->next_tag() ) {
			$tags->add_class( WP_Block_Supports_Settings_Functions::_wp_get_presets_class_name( $block ) );
		}

		return $tags->get_updated_html();
	}

	/** @see _wp_add_block_level_preset_styles() */
	public static function _wp_add_block_level_preset_styles( $pre_render, $block, ?callable $create_theme_json = null ) {
		// Return early if the block does not support descendent block styles.
		$block_type = WP_Block_Type_Registry::get_instance()->get_registered( $block['blockName'] );
		if ( ! WP_Blocks_Functions::block_has_support( $block_type, '__experimentalSettings', false ) ) {
			return null;
		}

		// return early if no settings are found on the block attributes.
		$block_settings = $block['attrs']['settings'] ?? null;
		if ( empty( $block_settings ) ) {
			return null;
		}

		$class_name = '.' . WP_Block_Supports_Settings_Functions::_wp_get_presets_class_name( $block );

		// the root selector for preset variables needs to target every possible block selector
		// in order for the general setting to override any bock specific setting of a parent block or
		// the site root.
		$variables_root_selector = '*,[class*="wp-block"]';
		$registry                = WP_Block_Type_Registry::get_instance();
		$blocks                  = $registry->get_all_registered();
		foreach ( $blocks as $block_type ) {
			/*
			 * We only want to append selectors for blocks using custom selectors
			 * i.e. not `wp-block-<name>`.
			 */
			$has_custom_selector =
				( isset( $block_type->supports['__experimentalSelector'] ) && is_string( $block_type->supports['__experimentalSelector'] ) ) ||
				( isset( $block_type->selectors['root'] ) && is_string( $block_type->selectors['root'] ) );

			if ( $has_custom_selector ) {
				$variables_root_selector .= ',' . WP_Global_Styles_And_Settings_Functions::wp_get_block_css_selector( $block_type );
			}
		}
		$variables_root_selector = WP_Theme_JSON::scope_selector( $class_name, $variables_root_selector );

		// Remove any potentially unsafe styles.
		$theme_json_shape  = WP_Theme_JSON::remove_insecure_properties(
			array(
				'version'  => WP_Theme_JSON::LATEST_SCHEMA,
				'settings' => $block_settings,
			)
		);
		$create_theme_json ??= array( WP_Block_Factory::class, 'create_theme_json' );
		$theme_json_object = $create_theme_json( $theme_json_shape );

		$styles = '';

		// include preset css variables declaration on the stylesheet.
		$styles .= $theme_json_object->get_stylesheet(
			array( 'variables' ),
			null,
			array(
				'root_selector' => $variables_root_selector,
				'scope'         => $class_name,
			)
		);

		// include preset css classes on the stylesheet.
		$styles .= $theme_json_object->get_stylesheet(
			array( 'presets' ),
			null,
			array(
				'root_selector' => $class_name . ',' . $class_name . ' *',
				'scope'         => $class_name,
			)
		);

		if ( ! empty( $styles ) ) {
			WP_Script_Loader_Functions::wp_enqueue_block_support_styles( $styles );
		}

		return null;
	}
}
