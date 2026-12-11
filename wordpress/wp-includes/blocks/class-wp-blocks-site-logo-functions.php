<?php
/**
 * Implements functions declared in site-logo.php.
 *
 * @package WordPress
 */

class WP_Blocks_Site_Logo_Functions {
	/** @see render_block_core_site_logo() */
	public static function render_block_core_site_logo( $attributes ) {
		$adjust_width_height_filter = static function ( $image ) use ( $attributes ) {
			if ( empty( $attributes['width'] ) || empty( $image ) || ! $image[1] || ! $image[2] ) {
				return $image;
			}
			$height = (float) $attributes['width'] / ( (float) $image[1] / (float) $image[2] );
			return array( $image[0], (int) $attributes['width'], (int) $height );
		};

		WP_Plugin_Functions::add_filter( 'wp_get_attachment_image_src', $adjust_width_height_filter );

		$custom_logo = WP_General_Template_Functions::get_custom_logo();

		WP_Plugin_Functions::remove_filter( 'wp_get_attachment_image_src', $adjust_width_height_filter );

		if ( empty( $custom_logo ) ) {
			return ''; // Return early if no custom logo is set, avoiding extraneous wrapper div.
		}

		if ( ! $attributes['isLink'] ) {
			// Remove the link.
			$custom_logo = preg_replace( '#<a.*?>(.*?)</a>#i', '\1', $custom_logo );
		}

		if ( $attributes['isLink'] && '_blank' === $attributes['linkTarget'] ) {
			// Add the link target after the rel="home".
			// Add an aria-label for informing that the page opens in a new tab.
			$processor = new WP_HTML_Tag_Processor( $custom_logo );
			$processor->next_tag( 'a' );
			if ( 'home' === $processor->get_attribute( 'rel' ) ) {
				$processor->set_attribute( 'aria-label', __( '(Home link, opens in a new tab)' ) );
				$processor->set_attribute( 'target', $attributes['linkTarget'] );
			}
			$custom_logo = $processor->get_updated_html();
		}

		$classnames = array();
		if ( empty( $attributes['width'] ) ) {
			$classnames[] = 'is-default-size';
		}

		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => implode( ' ', $classnames ) ) );
		$html               = sprintf( '<div %s>%s</div>', $wrapper_attributes, $custom_logo );
		return $html;
	}

	/** @see register_block_core_site_logo_setting() */
	public static function register_block_core_site_logo_setting() {
		WP_Option_Functions::register_setting(
			'general',
			'site_logo',
			array(
				'show_in_rest' => array(
					'name' => 'site_logo',
				),
				'type'         => 'integer',
				'label'        => __( 'Logo' ),
				'description'  => __( 'Site logo.' ),
			)
		);
	}

	/** @see register_block_core_site_icon_setting() */
	public static function register_block_core_site_icon_setting() {
		WP_Option_Functions::register_setting(
			'general',
			'site_icon',
			array(
				'show_in_rest' => true,
				'type'         => 'integer',
				'label'        => __( 'Icon' ),
				'description'  => __( 'Site icon.' ),
			)
		);
	}

	/** @see register_block_core_site_logo() */
	public static function register_block_core_site_logo() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/site-logo',
			array(
				'render_callback' => 'render_block_core_site_logo',
			)
		);
	}

	/** @see _override_custom_logo_theme_mod() */
	public static function _override_custom_logo_theme_mod( $custom_logo ) {
		$site_logo = WP_Option_Functions::get_option( 'site_logo' );
		return false === $site_logo ? $custom_logo : $site_logo;
	}

	/** @see _sync_custom_logo_to_site_logo() */
	public static function _sync_custom_logo_to_site_logo( $value ) {
		if ( empty( $value ) ) {
			WP_Option_Functions::delete_option( 'site_logo' );
		} else {
			WP_Option_Functions::update_option( 'site_logo', $value );
		}

		return $value;
	}

	/** @see _delete_site_logo_on_remove_custom_logo() */
	public static function _delete_site_logo_on_remove_custom_logo( $old_value, $value ) {
		global $_ignore_site_logo_changes;

		if ( $_ignore_site_logo_changes ) {
			return;
		}

		// If the custom_logo is being unset, it's being removed from theme mods.
		if ( isset( $old_value['custom_logo'] ) && ! isset( $value['custom_logo'] ) ) {
			WP_Option_Functions::delete_option( 'site_logo' );
		}
	}

	/** @see _delete_site_logo_on_remove_theme_mods() */
	public static function _delete_site_logo_on_remove_theme_mods() {
		global $_ignore_site_logo_changes;

		if ( $_ignore_site_logo_changes ) {
			return;
		}

		if ( false !== WP_Theme_Functions::get_theme_support( 'custom-logo' ) ) {
			WP_Option_Functions::delete_option( 'site_logo' );
		}
	}

	/** @see _delete_site_logo_on_remove_custom_logo_on_setup_theme() */
	public static function _delete_site_logo_on_remove_custom_logo_on_setup_theme() {
		$theme = WP_Option_Functions::get_option( 'stylesheet' );
		WP_Plugin_Functions::add_action( "update_option_theme_mods_$theme", '_delete_site_logo_on_remove_custom_logo', 10, 2 );
		WP_Plugin_Functions::add_action( "delete_option_theme_mods_$theme", '_delete_site_logo_on_remove_theme_mods' );
	}

	/** @see _delete_custom_logo_on_remove_site_logo() */
	public static function _delete_custom_logo_on_remove_site_logo() {
		global $_ignore_site_logo_changes;

		// Prevent _delete_site_logo_on_remove_custom_logo and
		// _delete_site_logo_on_remove_theme_mods from firing and causing an
		// infinite loop.
		$_ignore_site_logo_changes = true;

		// Remove the custom logo.
		WP_Theme_Functions::remove_theme_mod( 'custom_logo' );

		$_ignore_site_logo_changes = false;
	}
}
