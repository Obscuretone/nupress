<?php
/**
 * Implements functions declared in icons.php.
 *
 * @package WordPress
 */

class WP_Icons_Functions {
	/** @see wp_register_icon_collection() */
	public static function wp_register_icon_collection( $slug, $args ) {
		return WP_Icon_Collections_Registry::get_instance()->register( $slug, $args );
	}

	/** @see wp_unregister_icon_collection() */
	public static function wp_unregister_icon_collection( $slug ) {
		return WP_Icon_Collections_Registry::get_instance()->unregister( $slug );
	}

	/** @see wp_register_icon() */
	public static function wp_register_icon( $icon_name, $args ) {
		return WP_Icons_Registry::get_instance()->register( $icon_name, $args );
	}

	/** @see wp_unregister_icon() */
	public static function wp_unregister_icon( $icon_name ) {
		return WP_Icons_Registry::get_instance()->unregister( $icon_name );
	}

	/** @see _wp_register_default_icon_collections() */
	public static function _wp_register_default_icon_collections() {
		wp_register_icon_collection(
			'core',
			array(
				'label'       => __( 'WordPress' ),
				'description' => __( 'Default icon collection.' ),
			)
		);
		wp_register_icon_collection(
			'core-admin',
			array(
				'label'       => __( 'WordPress Admin' ),
				'description' => __( 'Icon collection used by the WordPress admin interface.' ),
				'public'      => false,
			)
		);
	}

	/** @see wp_is_valid_icon_name() */
	public static function wp_is_valid_icon_name( $icon_name ) {
		return is_string( $icon_name )
			&& preg_match( '#^[a-z0-9](?:[a-z0-9_-]*[a-z0-9])?/[a-z0-9](?:[a-z0-9_-]*[a-z0-9])?$#D', $icon_name );
	}

	/** @see wp_get_icon() */
	public static function wp_get_icon( $name, $args = array() ) {
		$icon = WP_Icons_Registry::get_instance()->get_registered_icon( $name );
		if ( is_null( $icon ) ) {
			return '';
		}

		$svg = $icon['content'];
		if ( empty( $svg ) ) {
			return '';
		}

		$args = wp_parse_args(
			$args,
			array(
				'size'  => 24,
				'class' => '',
				'label' => '',
			)
		);

		$processor = new WP_HTML_Tag_Processor( $svg );
		if ( ! $processor->next_tag( 'svg' ) ) {
			return '';
		}

		if ( is_numeric( $args['size'] ) ) {
			$size = absint( $args['size'] );
			$processor->set_attribute( 'width', (string) $size );
			$processor->set_attribute( 'height', (string) $size );
		}

		if ( ! empty( $args['class'] ) ) {
			foreach ( preg_split( '/\s+/', $args['class'], -1, PREG_SPLIT_NO_EMPTY ) as $class_name ) {
				$processor->add_class( $class_name );
			}
		}

		if ( ! empty( $args['label'] ) ) {
			$processor->set_attribute( 'role', 'img' );
			$processor->set_attribute( 'aria-label', $args['label'] );
			$processor->remove_attribute( 'aria-hidden' );
			$processor->remove_attribute( 'focusable' );
		} else {
			$processor->set_attribute( 'aria-hidden', 'true' );
			$processor->set_attribute( 'focusable', 'false' );
			$processor->remove_attribute( 'role' );
			$processor->remove_attribute( 'aria-label' );
		}

		return $processor->get_updated_html();
	}
}
