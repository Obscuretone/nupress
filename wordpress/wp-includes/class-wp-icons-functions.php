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
		WP_Icons_Functions::wp_register_icon_collection(
			'core',
			array(
				'label'       => __( 'WordPress' ),
				'description' => __( 'Default icon collection.' ),
			)
		);
		WP_Icons_Functions::wp_register_icon_collection(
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
	public static function wp_get_icon( $name, $args = array(), ?callable $create_processor = null ) {
		$create_processor ??= array( WP_HTML_Factory::class, 'create_tag_processor' );

		$icon = WP_Icons_Registry::get_instance()->get_registered_icon( $name );
		if ( is_null( $icon ) ) {
			return '';
		}

		$svg = $icon['content'];
		if ( empty( $svg ) ) {
			return '';
		}

		$args = WP_Functions_Functions::wp_parse_args(
			$args,
			array(
				'size'  => 24,
				'class' => '',
				'label' => '',
			)
		);

		$processor = $create_processor( $svg );
		if ( ! $processor->next_tag( 'svg' ) ) {
			return '';
		}

		if ( is_numeric( $args['size'] ) ) {
			$size = WP_Load_Functions::absint( $args['size'] );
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
			WP_Functions_Functions::wp_trigger_error(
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
		$collection = _wp_read_generated_manifest( $manifest_path, false );

		if ( empty( $collection ) ) {
			WP_Functions_Functions::wp_trigger_error(
				'_wp_register_default_icons',
				__( 'Core icon collection manifest is empty or invalid.' )
			);
			return;
		}

		WP_Icons_Functions::wp_register_icon(
			'core-admin/nupress',
			array(
				'label'     => _x( 'NuPress', 'icon label' ),
				'file_path' => $icons_directory . 'nupress.svg',
			)
		);

		foreach ( $collection as $icon_name => $icon_data ) {
			if (
				empty( $icon_data['filePath'] )
				|| ! is_string( $icon_data['filePath'] )
			) {
				WP_Functions_Functions::_doing_it_wrong(
					'_wp_register_default_icons',
					__( 'Core icon collection manifest must provide a valid "filePath" for each icon.' ),
					'7.0.0'
				);
				return;
			}

			if ( empty( $icon_data['collections'] ) || ! is_array( $icon_data['collections'] ) ) {
				WP_Functions_Functions::_doing_it_wrong(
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
				WP_Icons_Functions::wp_register_icon( $collection_slug . '/' . $icon_name, $icon_args );
			}
		}
	}

	/** Registers the public functions declared by icons.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Registers a new icon collection.
		 *
		 * @since 7.1.0
		 * @since 7.2.0 Added the `public` property.
		 *
		 * @param string $slug Icon collection slug.
		 * @param array  $args {
		 *     Arguments for registering an icon collection.
		 *
		 *     @type string $label       Required. A human-readable label for the icon collection.
		 *     @type string $description Optional. A human-readable description for the icon collection.
		 *     @type bool   $public      Optional. Whether the collection and its icons are exposed through
		 *                               the REST API, and therefore selectable in the editor's icon picker.
		 *                               Icons in non-public collections stay available to server-side code
		 *                               via {@see wp_get_icon()}. Default true.
		 * }
		 * @return bool True if the icon collection was registered successfully, else false.
		 *
		 * @phpstan-param lowercase-string&non-empty-string $slug
		 */
		function wp_register_icon_collection( $slug, $args ) {
			return WP_Icons_Functions::wp_register_icon_collection( $slug, $args );
		}

		/**
		 * Unregisters an icon collection.
		 *
		 * @since 7.1.0
		 *
		 * @param string $slug Icon collection slug.
		 * @return bool True if the icon collection was unregistered successfully, else false.
		 */
		function wp_unregister_icon_collection( $slug ) {
			return WP_Icons_Functions::wp_unregister_icon_collection( $slug );
		}

		/**
		 * Registers a new icon.
		 *
		 * @since 7.1.0
		 * @since 7.2.0 Added the `keywords` property.
		 *
		 * @param string $icon_name Namespaced icon name in the form "collection/icon-name"
		 *                          (e.g. "my-plugin/arrow-left"). The "core" and "core-admin"
		 *                          collections are reserved for WordPress core icons; third-party
		 *                          code should register icons under its own collection rather than
		 *                          a reserved one.
		 * @param array  $args      {
		 *     List of properties for the icon.
		 *
		 *     @type string   $label     Required. A human-readable label for the icon.
		 *     @type string   $content   Optional. SVG markup for the icon.
		 *                               If not provided, the content will be retrieved from the `file_path` if set.
		 *                               If both `content` and `file_path` are not set, the icon will not be registered.
		 *     @type string   $file_path Optional. The full path to the file containing the icon content.
		 *     @type string[] $keywords  Optional. Additional search terms for the icon, matched by
		 *                               `get_registered_icons()` alongside the name and label.
		 * }
		 * @return bool True if the icon was registered successfully, else false.
		 *
		 * @phpstan-param lowercase-string&non-falsy-string $icon_name
		 */
		function wp_register_icon( $icon_name, $args ) {
			return WP_Icons_Functions::wp_register_icon( $icon_name, $args );
		}

		/**
		 * Unregisters an icon.
		 *
		 * @since 7.1.0
		 *
		 * @param string $icon_name Namespaced icon name in the form "collection/icon-name"
		 *                          (e.g. "core/arrow-left").
		 * @return bool True if the icon was unregistered successfully, else false.
		 */
		function wp_unregister_icon( $icon_name ) {
			return WP_Icons_Functions::wp_unregister_icon( $icon_name );
		}

		/**
		 * Registers the default icon collections.
		 *
		 * @since 7.1.0
		 * @access private
		 */
		function _wp_register_default_icon_collections() {
			return WP_Icons_Functions::_wp_register_default_icon_collections();
		}

		/**
		 * Registers the default core and core-admin icons from the manifest.
		 *
		 * @since 7.1.0
		 * @access private
		 */
		function _wp_register_default_icons() {
			return WP_Icons_Functions::_wp_register_default_icons();
		}

		/**
		 * Checks whether a value has the form of a namespaced icon name, i.e. "collection/icon-name".
		 *
		 * @since 7.2.0
		 *
		 * @param mixed $icon_name The value to check.
		 * @return bool True if the value has the form of a namespaced icon name, else false.
		 */
		function wp_is_valid_icon_name( $icon_name ) {
			return WP_Icons_Functions::wp_is_valid_icon_name( $icon_name );
		}

		/**
		 * Returns the SVG markup for a registered icon.
		 *
		 * @since 7.1.0
		 *
		 * @param string $name The namespaced icon name (e.g. 'core/plus',
		 *                     'core/arrow-down', 'my-plugin/custom-icon').
		 * @param array  $args {
		 *     Optional. Arguments for the icon. Default empty array.
		 *
		 *     @type int|null $size  Width and height in pixels. Pass null to leave the
		 *                           SVG's intrinsic dimensions untouched. Default 24.
		 *     @type string   $class Additional CSS class names. Multiple classes may be
		 *                           provided as a space-separated string. Default empty string.
		 *     @type string   $label Accessible label. If provided, the SVG gets
		 *                           role="img" and aria-label. If omitted, the SVG
		 *                           gets aria-hidden="true" and focusable="false".
		 *                           Default empty string.
		 * }
		 * @return string SVG markup for the icon, or empty string if not found.
		 */
		function wp_get_icon( $name, $args = array() ) {
			return WP_Icons_Functions::wp_get_icon( $name, $args );
		}
	}
}
