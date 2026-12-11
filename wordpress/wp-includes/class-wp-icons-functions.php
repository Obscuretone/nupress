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

	/** @see _wp_register_default_icons() */
	public static function _wp_register_default_icons() {
		$icons_directory = ABSPATH . WPINC . '/images/icon-library/';
		$manifest_path   = ABSPATH . WPINC . '/assets/icon-library-manifest.php';

		if ( ! is_readable( $manifest_path ) ) {
			wp_trigger_error(
				'_wp_register_default_icons',
				__( 'Core icon collection manifest is missing or unreadable.' )
			);
			return;
		}

		/**
		 * @var array<lowercase-string&non-falsy-string, array{
		 *     label: string,
		 *     filePath: non-empty-string,
		 *     collections: non-empty-list<lowercase-string&non-falsy-string>,
		 *     keywords?: list<string>,
		 *     dashicons?: non-empty-list<non-falsy-string>
		 * }> $collection
		 */
		$collection = include $manifest_path;

		if ( empty( $collection ) ) {
			wp_trigger_error(
				'_wp_register_default_icons',
				__( 'Core icon collection manifest is empty or invalid.' )
			);
			return;
		}

		foreach ( $collection as $icon_name => $icon_data ) {
			if (
				empty( $icon_data['filePath'] )
				|| ! is_string( $icon_data['filePath'] )
			) {
				_doing_it_wrong(
					'_wp_register_default_icons',
					__( 'Core icon collection manifest must provide a valid "filePath" for each icon.' ),
					'7.0.0'
				);
				return;
			}

			if ( empty( $icon_data['collections'] ) || ! is_array( $icon_data['collections'] ) ) {
				_doing_it_wrong(
					'_wp_register_default_icons',
					__( 'Core icon collection manifest must provide a non-empty "collections" array for each icon.' ),
					'7.2.0'
				);
				return;
			}

			$icon_args = array(
				'label'     => $icon_data['label'],
				'file_path' => $icons_directory . $icon_data['filePath'],
			);

			if ( isset( $icon_data['keywords'] ) ) {
				$icon_args['keywords'] = $icon_data['keywords'];
			}

			foreach ( $icon_data['collections'] as $collection_slug ) {
				wp_register_icon( $collection_slug . '/' . $icon_name, $icon_args );
			}
		}
	}
}
