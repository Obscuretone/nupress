<?php
/**
 * Implements functions declared in blocks.php.
 *
 * @package WordPress
 */

class WP_Blocks_Functions {
	/** @see remove_block_asset_path_prefix() */
	public static function remove_block_asset_path_prefix( $asset_handle_or_path ) {
		$path_prefix = 'file:';
		if ( ! str_starts_with( $asset_handle_or_path, $path_prefix ) ) {
			return $asset_handle_or_path;
		}
		$path = substr(
			$asset_handle_or_path,
			strlen( $path_prefix )
		);
		if ( str_starts_with( $path, './' ) ) {
			$path = substr( $path, 2 );
		}
		return $path;
	}

	/** @see generate_block_asset_handle() */
	public static function generate_block_asset_handle( $block_name, $field_name, $index = 0 ) {
		if ( str_starts_with( $block_name, 'core/' ) ) {
			$asset_handle = str_replace( 'core/', 'wp-block-', $block_name );
			if ( str_starts_with( $field_name, 'editor' ) ) {
				$asset_handle .= '-editor';
			}
			if ( str_starts_with( $field_name, 'view' ) ) {
				$asset_handle .= '-view';
			}
			if ( str_ends_with( strtolower( $field_name ), 'scriptmodule' ) ) {
				$asset_handle .= '-script-module';
			}
			if ( $index > 0 ) {
				$asset_handle .= '-' . ( $index + 1 );
			}
			return $asset_handle;
		}

		$field_mappings = array(
			'editorScript'     => 'editor-script',
			'editorStyle'      => 'editor-style',
			'script'           => 'script',
			'style'            => 'style',
			'viewScript'       => 'view-script',
			'viewScriptModule' => 'view-script-module',
			'viewStyle'        => 'view-style',
		);
		$asset_handle   = str_replace( '/', '-', $block_name ) .
			'-' . $field_mappings[ $field_name ];
		if ( $index > 0 ) {
			$asset_handle .= '-' . ( $index + 1 );
		}
		return $asset_handle;
	}

	/** @see get_block_asset_url() */
	public static function get_block_asset_url( $path ) {
		if ( empty( $path ) ) {
			return false;
		}

		// Path needs to be normalized to work in Windows env.
		static $wpinc_path_norm = '';
		if ( ! $wpinc_path_norm ) {
			$wpinc_path_norm = wp_normalize_path( realpath( ABSPATH . WPINC ) );
		}

		if ( str_starts_with( $path, $wpinc_path_norm ) ) {
			return includes_url( str_replace( $wpinc_path_norm, '', $path ) );
		}

		/** @var array<string, string> $template_paths_norm */
		static $template_paths_norm = array();

		$template = get_template();
		if ( ! isset( $template_paths_norm[ $template ] ) ) {
			$template_paths_norm[ $template ] = wp_normalize_path( realpath( get_template_directory() ) );
		}

		if ( str_starts_with( $path, trailingslashit( $template_paths_norm[ $template ] ) ) ) {
			return get_theme_file_uri( str_replace( $template_paths_norm[ $template ], '', $path ) );
		}

		if ( is_child_theme() ) {
			$stylesheet = get_stylesheet();
			if ( ! isset( $template_paths_norm[ $stylesheet ] ) ) {
				$template_paths_norm[ $stylesheet ] = wp_normalize_path( realpath( get_stylesheet_directory() ) );
			}

			if ( str_starts_with( $path, trailingslashit( $template_paths_norm[ $stylesheet ] ) ) ) {
				return get_theme_file_uri( str_replace( $template_paths_norm[ $stylesheet ], '', $path ) );
			}
		}

		return plugins_url( basename( $path ), $path );
	}

	/** @see register_block_style_handle() */
	public static function register_block_style_handle( $metadata, $field_name, $index = 0 ) {
		if ( empty( $metadata[ $field_name ] ) ) {
			return false;
		}

		$style_handle = $metadata[ $field_name ];
		if ( is_array( $style_handle ) ) {
			if ( empty( $style_handle[ $index ] ) ) {
				return false;
			}
			$style_handle = $style_handle[ $index ];
		}

		$style_handle_name = generate_block_asset_handle( $metadata['name'], $field_name, $index );
		// If the style handle is already registered, skip re-registering.
		if ( wp_style_is( $style_handle_name, 'registered' ) ) {
			return $style_handle_name;
		}

		static $wpinc_path_norm = '';
		if ( ! $wpinc_path_norm ) {
			$wpinc_path_norm = wp_normalize_path( realpath( ABSPATH . WPINC ) );
		}

		$is_core_block = isset( $metadata['file'] ) && str_starts_with( $metadata['file'], $wpinc_path_norm );
		// Skip registering individual styles for each core block when a bundled version provided.
		if ( $is_core_block && ! wp_should_load_separate_core_block_assets() ) {
			return false;
		}

		$style_path      = remove_block_asset_path_prefix( $style_handle );
		$is_style_handle = $style_handle === $style_path;
		// Allow only passing style handles for core blocks.
		if ( $is_core_block && ! $is_style_handle ) {
			return false;
		}
		// Return the style handle unless it's the first item for every core block that requires special treatment.
		if ( $is_style_handle && ! ( $is_core_block && 0 === $index ) ) {
			return $style_handle;
		}

		// Check whether styles should have a ".min" suffix or not.
		$suffix = SCRIPT_DEBUG ? '' : '.min';
		if ( $is_core_block ) {
			$style_path = ( 'editorStyle' === $field_name ) ? "editor{$suffix}.css" : "style{$suffix}.css";
		}

		$style_path_norm = wp_normalize_path( realpath( dirname( $metadata['file'] ) . '/' . $style_path ) );
		$style_uri       = get_block_asset_url( $style_path_norm );

		$block_version = ! $is_core_block && isset( $metadata['version'] ) ? $metadata['version'] : false;
		$version       = $style_path_norm && defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? filemtime( $style_path_norm ) : $block_version;
		$result        = wp_register_style(
			$style_handle_name,
			$style_uri,
			array(),
			$version
		);
		if ( ! $result ) {
			return false;
		}

		if ( $style_uri ) {
			wp_style_add_data( $style_handle_name, 'path', $style_path_norm );

			if ( $is_core_block ) {
				$rtl_file = str_replace( "{$suffix}.css", "-rtl{$suffix}.css", $style_path_norm );
			} else {
				$rtl_file = str_replace( '.css', '-rtl.css', $style_path_norm );
			}

			if ( is_rtl() && file_exists( $rtl_file ) ) {
				wp_style_add_data( $style_handle_name, 'rtl', 'replace' );
				wp_style_add_data( $style_handle_name, 'suffix', $suffix );
				wp_style_add_data( $style_handle_name, 'path', $rtl_file );
			}
		}

		return $style_handle_name;
	}

	/** @see get_block_metadata_i18n_schema() */
	public static function get_block_metadata_i18n_schema() {
		static $i18n_block_schema;

		if ( ! isset( $i18n_block_schema ) ) {
			$i18n_block_schema = wp_json_file_decode( __DIR__ . '/block-i18n.json' );
		}

		return $i18n_block_schema;
	}

	/** @see wp_register_block_types_from_metadata_collection() */
	public static function wp_register_block_types_from_metadata_collection( $path, $manifest = '' ) {
		if ( $manifest ) {
			wp_register_block_metadata_collection( $path, $manifest );
		}

		$block_metadata_files = WP_Block_Metadata_Registry::get_collection_block_metadata_files( $path );
		foreach ( $block_metadata_files as $block_metadata_file ) {
			register_block_type_from_metadata( $block_metadata_file );
		}
	}

	/** @see wp_register_block_metadata_collection() */
	public static function wp_register_block_metadata_collection( $path, $manifest ) {
		WP_Block_Metadata_Registry::register_collection( $path, $manifest );
	}

	/** @see register_block_type() */
	public static function register_block_type( $block_type, $args = array() ) {
		if ( is_string( $block_type ) && file_exists( $block_type ) ) {
			return register_block_type_from_metadata( $block_type, $args );
		}

		/** @var (lowercase-string&non-falsy-string)|WP_Block_Type $block_type A string that is not a path to block metadata should be a block type name. */
		return WP_Block_Type_Registry::get_instance()->register( $block_type, $args );
	}

	/** @see unregister_block_type() */
	public static function unregister_block_type( $name ) {
		return WP_Block_Type_Registry::get_instance()->unregister( $name );
	}

	/** @see has_blocks() */
	public static function has_blocks( $post = null ) {
		if ( ! is_string( $post ) ) {
			$wp_post = get_post( $post );

			if ( ! $wp_post instanceof WP_Post ) {
				return false;
			}

			$post = $wp_post->post_content;
		}

		return str_contains( (string) $post, '<!-- wp:' );
	}

	/** @see has_block() */
	public static function has_block( $block_name, $post = null ) {
		if ( ! has_blocks( $post ) ) {
			return false;
		}

		if ( ! is_string( $post ) ) {
			$wp_post = get_post( $post );
			if ( $wp_post instanceof WP_Post ) {
				$post = $wp_post->post_content;
			}
		}

		/*
		 * Normalize block name to include namespace, if provided as non-namespaced.
		 * This matches behavior for WordPress 5.0.0 - 5.3.0 in matching blocks by
		 * their serialized names.
		 */
		if ( ! str_contains( $block_name, '/' ) ) {
			$block_name = 'core/' . $block_name;
		}

		// Test for existence of block by its fully qualified name.
		$has_block = str_contains( $post, '<!-- wp:' . $block_name . ' ' );

		if ( ! $has_block ) {
			/*
			 * If the given block name would serialize to a different name, test for
			 * existence by the serialized form.
			 */
			$serialized_block_name = strip_core_block_namespace( $block_name );
			if ( $serialized_block_name !== $block_name ) {
				$has_block = str_contains( $post, '<!-- wp:' . $serialized_block_name . ' ' );
			}
		}

		return $has_block;
	}

	/** @see get_dynamic_block_names() */
	public static function get_dynamic_block_names() {
		$dynamic_block_names = array();

		$block_types = WP_Block_Type_Registry::get_instance()->get_all_registered();
		foreach ( $block_types as $block_type ) {
			if ( $block_type->is_dynamic() ) {
				$dynamic_block_names[] = $block_type->name;
			}
		}

		return $dynamic_block_names;
	}

	/** @see get_hooked_blocks() */
	public static function get_hooked_blocks() {
		$block_types   = WP_Block_Type_Registry::get_instance()->get_all_registered();
		$hooked_blocks = array();
		foreach ( $block_types as $block_type ) {
			if ( ! ( $block_type instanceof WP_Block_Type ) || ! is_array( $block_type->block_hooks ) ) {
				continue;
			}
			foreach ( $block_type->block_hooks as $anchor_block_type => $relative_position ) {
				$hooked_blocks[ $anchor_block_type ][ $relative_position ][] = $block_type->name;
			}
		}

		return $hooked_blocks;
	}

	/** @see remove_serialized_parent_block() */
	public static function remove_serialized_parent_block( $serialized_block ) {
		$start = strpos( $serialized_block, '-->' ) + strlen( '-->' );
		$end   = strrpos( $serialized_block, '<!--' );
		return substr( $serialized_block, $start, $end - $start );
	}

	/** @see extract_serialized_parent_block() */
	public static function extract_serialized_parent_block( $serialized_block ) {
		$start = strpos( $serialized_block, '-->' ) + strlen( '-->' );
		$end   = strrpos( $serialized_block, '<!--' );
		return substr( $serialized_block, 0, $start ) . substr( $serialized_block, $end );
	}

	/** @see update_ignored_hooked_blocks_postmeta() */
	public static function update_ignored_hooked_blocks_postmeta( $post ) {
		/*
		 * In this scenario the user has likely tried to create a new post object via the REST API.
		 * In which case we won't have a post ID to work with and store meta against.
		 */
		if ( empty( $post->ID ) ) {
			return $post;
		}

		/*
		 * Skip meta generation when consumers intentionally update specific fields
		 * and omit the content update.
		 */
		if ( ! isset( $post->post_content ) ) {
			return $post;
		}

		/*
		 * Skip meta generation if post type is not set.
		 */
		if ( ! isset( $post->post_type ) ) {
			return $post;
		}

		$attributes = array();

		$ignored_hooked_blocks = get_post_meta( $post->ID, '_wp_ignored_hooked_blocks', true );
		if ( ! empty( $ignored_hooked_blocks ) ) {
			$ignored_hooked_blocks  = json_decode( $ignored_hooked_blocks, true );
			$attributes['metadata'] = array(
				'ignoredHookedBlocks' => $ignored_hooked_blocks,
			);
		}

		if ( 'wp_navigation' === $post->post_type ) {
			$wrapper_block_type = 'core/navigation';
		} elseif ( 'wp_block' === $post->post_type ) {
			$wrapper_block_type = 'core/block';
		} else {
			$wrapper_block_type = 'core/post-content';
		}

		$markup = get_comment_delimited_block_content(
			$wrapper_block_type,
			$attributes,
			$post->post_content
		);

		$existing_post = get_post( $post->ID );
		// Merge the existing post object with the updated post object to pass to the block hooks algorithm for context.
		$context          = (object) array_merge( (array) $existing_post, (array) $post );
		$context          = new WP_Post( $context ); // Convert to WP_Post object.
		$serialized_block = apply_block_hooks_to_content( $markup, $context, 'set_ignored_hooked_blocks_metadata' );
		$root_block       = parse_blocks( $serialized_block )[0];

		$ignored_hooked_blocks = $root_block['attrs']['metadata']['ignoredHookedBlocks'] ?? array();

		if ( ! empty( $ignored_hooked_blocks ) ) {
			$existing_ignored_hooked_blocks = get_post_meta( $post->ID, '_wp_ignored_hooked_blocks', true );
			if ( ! empty( $existing_ignored_hooked_blocks ) ) {
				$existing_ignored_hooked_blocks = json_decode( $existing_ignored_hooked_blocks, true );
				$ignored_hooked_blocks          = array_unique( array_merge( $ignored_hooked_blocks, $existing_ignored_hooked_blocks ) );
			}

			$post->meta_input['_wp_ignored_hooked_blocks'] = json_encode( $ignored_hooked_blocks );
		}

		$post->post_content = remove_serialized_parent_block( $serialized_block );
		return $post;
	}

	/** @see insert_hooked_blocks_into_rest_response() */
	public static function insert_hooked_blocks_into_rest_response( $response, $post ) {
		if ( empty( $response->data['content']['raw'] ) ) {
			return $response;
		}

		$ignored_hooked_blocks_at_root    = array();
		$response->data['content']['raw'] = apply_block_hooks_to_content_from_post_object(
			$response->data['content']['raw'],
			$post,
			'insert_hooked_blocks_and_set_ignored_hooked_blocks_metadata',
			$ignored_hooked_blocks_at_root
		);

		if ( ! empty( $ignored_hooked_blocks_at_root ) ) {
			$response->data['meta']['_wp_ignored_hooked_blocks'] = wp_json_encode( $ignored_hooked_blocks_at_root );
		}

		// If the rendered content was previously empty, we leave it like that.
		if ( empty( $response->data['content']['rendered'] ) ) {
			return $response;
		}

		// `apply_block_hooks_to_content` is called above. Ensure it is not called again as a filter.
		$priority = has_filter( 'the_content', 'apply_block_hooks_to_content_from_post_object' );
		if ( false !== $priority ) {
			remove_filter( 'the_content', 'apply_block_hooks_to_content_from_post_object', $priority );
		}

		/** This filter is documented in wp-includes/post-template.php */
		$response->data['content']['rendered'] = apply_filters(
			'the_content',
			$response->data['content']['raw']
		);

		// Restore the filter if it was set initially.
		if ( false !== $priority ) {
			add_filter( 'the_content', 'apply_block_hooks_to_content_from_post_object', $priority );
		}

		return $response;
	}

	/** @see serialize_block_attributes() */
	public static function serialize_block_attributes( $block_attributes ) {
		$encoded_attributes = wp_json_encode( $block_attributes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		return strtr(
			$encoded_attributes,
			array(
				'\\\\' => '\\u005c',
				'--'   => '\\u002d\\u002d',
				'<'    => '\\u003c',
				'>'    => '\\u003e',
				'&'    => '\\u0026',
				'\\"'  => '\\u0022',
			)
		);
	}

	/** @see strip_core_block_namespace() */
	public static function strip_core_block_namespace( $block_name = null ) {
		if ( is_string( $block_name ) && str_starts_with( $block_name, 'core/' ) ) {
			return substr( $block_name, 5 );
		}

		return $block_name;
	}

	/** @see get_comment_delimited_block_content() */
	public static function get_comment_delimited_block_content( $block_name, $block_attributes, $block_content ) {
		if ( is_null( $block_name ) ) {
			return $block_content;
		}

		$serialized_block_name = strip_core_block_namespace( $block_name );
		$serialized_attributes = empty( $block_attributes ) ? '' : serialize_block_attributes( $block_attributes ) . ' ';

		if ( empty( $block_content ) ) {
			return sprintf( '<!-- wp:%s %s/-->', $serialized_block_name, $serialized_attributes );
		}

		return sprintf(
			'<!-- wp:%s %s-->%s<!-- /wp:%s -->',
			$serialized_block_name,
			$serialized_attributes,
			$block_content,
			$serialized_block_name
		);
	}

	/** @see serialize_block() */
	public static function serialize_block( $block ) {
		$block_content = '';

		$index = 0;
		foreach ( $block['innerContent'] as $chunk ) {
			$block_content .= is_string( $chunk ) ? $chunk : serialize_block( $block['innerBlocks'][ $index++ ] );
		}

		if ( ! is_array( $block['attrs'] ) ) {
			$block['attrs'] = array();
		}

		return get_comment_delimited_block_content(
			$block['blockName'],
			$block['attrs'],
			$block_content
		);
	}

	/** @see serialize_blocks() */
	public static function serialize_blocks( $blocks ) {
		return implode( '', array_map( 'serialize_block', $blocks ) );
	}

	/** @see traverse_and_serialize_block() */
	public static function traverse_and_serialize_block( $block, $pre_callback = null, $post_callback = null ) {
		$block_content = '';
		$block_index   = 0;

		foreach ( $block['innerContent'] as $chunk ) {
			if ( is_string( $chunk ) ) {
				$block_content .= $chunk;
			} else {
				$inner_block = $block['innerBlocks'][ $block_index ];

				if ( is_callable( $pre_callback ) ) {
					$prev = 0 === $block_index
						? null
						: $block['innerBlocks'][ $block_index - 1 ];

					$block_content .= call_user_func_array(
						$pre_callback,
						array( &$inner_block, &$block, $prev )
					);
				}

				if ( is_callable( $post_callback ) ) {
					$next = count( $block['innerBlocks'] ) - 1 === $block_index
						? null
						: $block['innerBlocks'][ $block_index + 1 ];

					$post_markup = call_user_func_array(
						$post_callback,
						array( &$inner_block, &$block, $next )
					);
				}

				$block_content .= traverse_and_serialize_block( $inner_block, $pre_callback, $post_callback );
				$block_content .= $post_markup ?? '';

				++$block_index;
			}
		}

		if ( ! is_array( $block['attrs'] ) ) {
			$block['attrs'] = array();
		}

		return get_comment_delimited_block_content(
			$block['blockName'],
			$block['attrs'],
			$block_content
		);
	}

	/** @see resolve_pattern_blocks() */
	public static function resolve_pattern_blocks( $blocks ) {
		static $inner_content;
		// Keep track of seen references to avoid infinite loops.
		static $seen_refs = array();
		$i                = 0;
		while ( $i < count( $blocks ) ) {
			if ( 'core/pattern' === $blocks[ $i ]['blockName'] ) {
				$attrs = $blocks[ $i ]['attrs'];

				if ( empty( $attrs['slug'] ) ) {
					++$i;
					continue;
				}

				$slug = $attrs['slug'];

				if ( isset( $seen_refs[ $slug ] ) ) {
					// Skip recursive patterns.
					array_splice( $blocks, $i, 1 );
					continue;
				}

				$registry = WP_Block_Patterns_Registry::get_instance();
				$pattern  = $registry->get_registered( $slug );

				// Skip unknown patterns.
				if ( ! $pattern ) {
					++$i;
					continue;
				}

				$blocks_to_insert = parse_blocks( trim( $pattern['content'] ) );

				/*
				 * For single-root patterns, add the pattern name to make this a pattern instance in the editor.
				 * If the pattern has metadata, merge it with the existing metadata.
				 */
				if ( count( $blocks_to_insert ) === 1 ) {
					$block_metadata                = $blocks_to_insert[0]['attrs']['metadata'] ?? array();
					$block_metadata['patternName'] = $slug;

					/*
					 * Merge pattern metadata with existing block metadata.
					 * Pattern metadata takes precedence, but existing block metadata
					 * is preserved as a fallback when the pattern doesn't define that field.
					 * Only the defined fields (name, description, categories) are updated;
					 * other metadata keys are preserved.
					 */
					foreach ( array(
						'name'        => 'title', // 'title' is the field in the pattern object 'name' is the field in the block metadata.
						'description' => 'description',
						'categories'  => 'categories',
					) as $key => $pattern_key ) {
						$value = $pattern[ $pattern_key ] ?? $block_metadata[ $key ] ?? null;
						if ( $value ) {
							$block_metadata[ $key ] = is_array( $value )
								? array_map( 'sanitize_text_field', $value )
								: sanitize_text_field( $value );
						}
					}

					$blocks_to_insert[0]['attrs']['metadata'] = $block_metadata;
				}

				$seen_refs[ $slug ] = true;
				$prev_inner_content = $inner_content;
				$inner_content      = null;
				$blocks_to_insert   = resolve_pattern_blocks( $blocks_to_insert );
				$inner_content      = $prev_inner_content;
				unset( $seen_refs[ $slug ] );
				array_splice( $blocks, $i, 1, $blocks_to_insert );

				// If we have inner content, we need to insert nulls in the
				// inner content array, otherwise serialize_blocks will skip
				// blocks.
				if ( $inner_content ) {
					$null_indices  = array_keys( $inner_content, null, true );
					$content_index = $null_indices[ $i ];
					$nulls         = array_fill( 0, count( $blocks_to_insert ), null );
					array_splice( $inner_content, $content_index, 1, $nulls );
				}

				// Skip inserted blocks.
				$i += count( $blocks_to_insert );
			} else {
				if ( ! empty( $blocks[ $i ]['innerBlocks'] ) ) {
					$prev_inner_content           = $inner_content;
					$inner_content                = $blocks[ $i ]['innerContent'];
					$blocks[ $i ]['innerBlocks']  = resolve_pattern_blocks(
						$blocks[ $i ]['innerBlocks']
					);
					$blocks[ $i ]['innerContent'] = $inner_content;
					$inner_content                = $prev_inner_content;
				}
				++$i;
			}
		}
		return $blocks;
	}

	/** @see traverse_and_serialize_blocks() */
	public static function traverse_and_serialize_blocks( $blocks, $pre_callback = null, $post_callback = null ) {
		$result       = '';
		$parent_block = null; // At the top level, there is no parent block to pass to the callbacks; yet the callbacks expect a reference.

		$pre_callback_is_callable  = is_callable( $pre_callback );
		$post_callback_is_callable = is_callable( $post_callback );

		foreach ( $blocks as $index => $block ) {
			if ( $pre_callback_is_callable ) {
				$prev = 0 === $index
					? null
					: $blocks[ $index - 1 ];

				$result .= call_user_func_array(
					$pre_callback,
					array( &$block, &$parent_block, $prev )
				);
			}

			if ( $post_callback_is_callable ) {
				$next = count( $blocks ) - 1 === $index
					? null
					: $blocks[ $index + 1 ];

				$post_markup = call_user_func_array(
					$post_callback,
					array( &$block, &$parent_block, $next )
				);
			}

			$result .= traverse_and_serialize_block( $block, $pre_callback, $post_callback );
			$result .= $post_markup ?? '';
		}

		return $result;
	}

	/** @see filter_block_content() */
	public static function filter_block_content( $text, $allowed_html = 'post', $allowed_protocols = array() ) {
		$result = '';

		if ( str_contains( $text, '<!--' ) && str_contains( $text, '--->' ) ) {
			$text = preg_replace_callback( '%<!--(.*?)--->%', '_filter_block_content_callback', $text );
		}

		$blocks = parse_blocks( $text );
		foreach ( $blocks as $block ) {
			$block   = filter_block_kses( $block, $allowed_html, $allowed_protocols );
			$result .= serialize_block( $block );
		}

		return $result;
	}

	/** @see _filter_block_content_callback() */
	public static function _filter_block_content_callback( $matches ) {
		return '<!--' . rtrim( $matches[1], '-' ) . '-->';
	}

	/** @see filter_block_kses() */
	public static function filter_block_kses( $block, $allowed_html, $allowed_protocols = array() ) {
		$block['attrs'] = filter_block_kses_value( $block['attrs'], $allowed_html, $allowed_protocols, $block );

		if ( is_array( $block['innerBlocks'] ) ) {
			foreach ( $block['innerBlocks'] as $i => $inner_block ) {
				$block['innerBlocks'][ $i ] = filter_block_kses( $inner_block, $allowed_html, $allowed_protocols );
			}
		}

		return $block;
	}

	/** @see filter_block_kses_value() */
	public static function filter_block_kses_value( $value, $allowed_html, $allowed_protocols = array(), $block_context = null ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $inner_value ) {
				$filtered_key   = filter_block_kses_value( $key, $allowed_html, $allowed_protocols, $block_context );
				$filtered_value = filter_block_kses_value( $inner_value, $allowed_html, $allowed_protocols, $block_context );

				if ( isset( $block_context['blockName'] ) && 'core/template-part' === $block_context['blockName'] ) {
					$filtered_value = filter_block_core_template_part_attributes( $filtered_value, $filtered_key, $allowed_html );
				}
				if ( $filtered_key !== $key ) {
					unset( $value[ $key ] );
				}

				$value[ $filtered_key ] = $filtered_value;
			}
		} elseif ( is_string( $value ) ) {
			return wp_kses( $value, $allowed_html, $allowed_protocols );
		}

		return $value;
	}

	/** @see filter_block_core_template_part_attributes() */
	public static function filter_block_core_template_part_attributes( $attribute_value, $attribute_name, $allowed_html ) {
		if ( empty( $attribute_value ) || 'tagName' !== $attribute_name ) {
			return $attribute_value;
		}
		if ( ! is_array( $allowed_html ) ) {
			$allowed_html = wp_kses_allowed_html( $allowed_html );
		}
		return isset( $allowed_html[ $attribute_value ] ) ? $attribute_value : '';
	}

	/** @see excerpt_remove_blocks() */
	public static function excerpt_remove_blocks( $content ) {
		if ( ! has_blocks( $content ) ) {
			return $content;
		}

		$allowed_inner_blocks = array(
			// Classic blocks have their blockName set to null.
			null,
			'core/freeform',
			'core/heading',
			'core/html',
			'core/list',
			'core/list-item',
			'core/media-text',
			'core/paragraph',
			'core/preformatted',
			'core/pullquote',
			'core/quote',
			'core/table',
			'core/verse',
		);

		$allowed_wrapper_blocks = array(
			'core/columns',
			'core/column',
			'core/group',
			'core/list',
		);

		/**
		 * Filters the list of blocks that can be used as wrapper blocks, allowing
		 * excerpts to be generated from the `innerBlocks` of these wrappers.
		 *
		 * @since 5.8.0
		 *
		 * @param string[] $allowed_wrapper_blocks The list of names of allowed wrapper blocks.
		 */
		$allowed_wrapper_blocks = apply_filters( 'excerpt_allowed_wrapper_blocks', $allowed_wrapper_blocks );

		$allowed_blocks = array_merge( $allowed_inner_blocks, $allowed_wrapper_blocks );

		/**
		 * Filters the list of blocks that can contribute to the excerpt.
		 *
		 * If a dynamic block is added to this list, it must not generate another
		 * excerpt, as this will cause an infinite loop to occur.
		 *
		 * @since 5.0.0
		 *
		 * @param string[] $allowed_blocks The list of names of allowed blocks.
		 */
		$allowed_blocks = apply_filters( 'excerpt_allowed_blocks', $allowed_blocks );
		$blocks         = parse_blocks( $content );
		$output         = '';

		foreach ( $blocks as $block ) {
			// Hide the block whenever the value is boolean false, regardless of the
			// block's current visibility support. This prevents blocks that previously
			// supported visibility from unintentionally appearing on the front end
			// after their support was disabled.
			if ( false === ( $block['attrs']['metadata']['blockVisibility'] ?? null ) ) {
				continue;
			}

			if ( in_array( $block['blockName'], $allowed_blocks, true ) ) {
				if ( ! empty( $block['innerBlocks'] ) ) {
					if ( in_array( $block['blockName'], $allowed_wrapper_blocks, true ) ) {
						$output .= _excerpt_render_inner_blocks( $block, $allowed_blocks );
						continue;
					}

					// Skip the block if it has disallowed or nested inner blocks.
					foreach ( $block['innerBlocks'] as $inner_block ) {
						if (
							! in_array( $inner_block['blockName'], $allowed_inner_blocks, true ) ||
							! empty( $inner_block['innerBlocks'] )
						) {
							continue 2;
						}
					}
				}

				$output .= render_block( $block );
			}
		}

		return $output;
	}

	/** @see excerpt_remove_footnotes() */
	public static function excerpt_remove_footnotes( $content ) {
		if ( ! str_contains( $content, 'data-fn' ) ) {
			return $content;
		}

		$processor = new class( $content ) extends WP_HTML_Tag_Processor {
			public function is_whitespace_text_node(): bool {
				if ( self::STATE_TEXT_NODE !== $this->parser_state ) {
					return false;
				}

				$this->subdivide_text_appropriately();
				return self::TEXT_IS_WHITESPACE === $this->text_node_classification;
			}

			public function get_span(): WP_HTML_Span {
				$this->set_bookmark( 'here' );

				return $this->bookmarks['here'];
			}
		};

		$output          = '';
		$at              = 0;
		$reprocess_token = false;

		while ( $reprocess_token || $processor->next_token() ) {
			$reprocess_token = false;

			// Match the <sup data-fn="..." class="..."> opening tag.
			if (
				$processor->is_tag_closer() ||
				'SUP' !== $processor->get_tag() ||
				null === $processor->get_attribute( 'data-fn' ) ||
				null === $processor->get_attribute( 'class' )
			) {
				continue;
			}

			$footnote_opening = $processor->get_span();

			if ( ! $processor->next_token() ) {
				break;
			}

			// Skip any whitespace-only text between the tags.
			if ( '#text' === $processor->get_token_name() ) {
				if ( ! $processor->is_whitespace_text_node() ) {
					$reprocess_token = true;
					continue;
				}

				$processor->next_token();
			}

			// Match the <a href="..." id="..."> opening tag.
			if (
				$processor->is_tag_closer() ||
				'A' !== $processor->get_token_name() ||
				null === $processor->get_attribute( 'href' ) ||
				null === $processor->get_attribute( 'id' )
			) {
				$reprocess_token = true;
				continue;
			}

			// Match an all-digit text node.
			if ( ! $processor->next_token() || '#text' !== $processor->get_token_name() ) {
				$reprocess_token = true;
				continue;
			}

			$footnote_number = $processor->get_modifiable_text();
			$digit_count     = strspn( $footnote_number, '0123456789' );
			if ( 0 === $digit_count || strlen( $footnote_number ) !== $digit_count ) {
				$reprocess_token = true;
				continue;
			}

			// Match the closing </a> tag.
			if (
				! $processor->next_token() ||
				'A' !== $processor->get_token_name() ||
				! $processor->is_tag_closer()
			) {
				$reprocess_token = true;
				continue;
			}

			if ( ! $processor->next_token() ) {
				break;
			}

			// Skip any whitespace-only text between the tags.
			if ( '#text' === $processor->get_token_name() ) {
				if ( ! $processor->is_whitespace_text_node() ) {
					$reprocess_token = true;
					continue;
				}

				$processor->next_token();
			}

			// Match the closing </sup> tag.
			if (
				'SUP' !== $processor->get_token_name() ||
				! $processor->is_tag_closer()
			) {
				$reprocess_token = true;
				continue;
			}

			$footnote_closing = $processor->get_span();

			// Remove the section and continue.
			$output .= substr( $content, $at, $footnote_opening->start - $at );
			$at      = $footnote_closing->start + $footnote_closing->length;
		}

		// No footnotes were found and removed: return the original input.
		if ( 0 === $at ) {
			return $content;
		}

		if ( $at < strlen( $content ) ) {
			$output .= substr( $content, $at );
		}

		return $output;
	}

	/** @see _excerpt_render_inner_blocks() */
	public static function _excerpt_render_inner_blocks( $parsed_block, $allowed_blocks ) {
		$output = '';

		foreach ( $parsed_block['innerBlocks'] as $inner_block ) {
			// Hide the block whenever the value is boolean false, regardless of the
			// block's current visibility support. This prevents blocks that previously
			// supported visibility from unintentionally appearing on the front end
			// after their support was disabled.
			if ( false === ( $inner_block['attrs']['metadata']['blockVisibility'] ?? null ) ) {
				continue;
			}

			if ( ! in_array( $inner_block['blockName'], $allowed_blocks, true ) ) {
				continue;
			}

			if ( empty( $inner_block['innerBlocks'] ) ) {
				$output .= render_block( $inner_block );
			} else {
				$output .= _excerpt_render_inner_blocks( $inner_block, $allowed_blocks );
			}
		}

		return $output;
	}

	/** @see render_block() */
	public static function render_block( $parsed_block ) {
		global $post;
		$parent_block = null;

		/**
		 * Allows render_block() to be short-circuited, by returning a non-null value.
		 *
		 * @since 5.1.0
		 * @since 5.9.0 The `$parent_block` parameter was added.
		 *
		 * @param string|null   $pre_render   The pre-rendered content. Default null.
		 * @param array         $parsed_block {
		 *     An associative array of the block being rendered. See WP_Block_Parser_Block.
		 *
		 *     @type string|null $blockName    Name of block.
		 *     @type array       $attrs        Attributes from block comment delimiters.
		 *     @type array[]     $innerBlocks  List of inner blocks. An array of arrays that
		 *                                     have the same structure as this one.
		 *     @type string      $innerHTML    HTML from inside block comment delimiters.
		 *     @type array       $innerContent List of string fragments and null markers where
		 *                                     inner blocks were found.
		 * }
		 * @param WP_Block|null $parent_block If this is a nested block, a reference to the parent block.
		 */
		$pre_render = apply_filters( 'pre_render_block', null, $parsed_block, $parent_block );
		if ( ! is_null( $pre_render ) ) {
			return $pre_render;
		}

		$source_block = $parsed_block;

		/**
		 * Filters the block being rendered in render_block(), before it's processed.
		 *
		 * @since 5.1.0
		 * @since 5.9.0 The `$parent_block` parameter was added.
		 *
		 * @param array         $parsed_block {
		 *     An associative array of the block being rendered. See WP_Block_Parser_Block.
		 *
		 *     @type string|null $blockName    Name of block.
		 *     @type array       $attrs        Attributes from block comment delimiters.
		 *     @type array[]     $innerBlocks  List of inner blocks. An array of arrays that
		 *                                     have the same structure as this one.
		 *     @type string      $innerHTML    HTML from inside block comment delimiters.
		 *     @type array       $innerContent List of string fragments and null markers where
		 *                                     inner blocks were found.
		 * }
		 * @param array         $source_block {
		 *     An un-modified copy of `$parsed_block`, as it appeared in the source content.
		 *     See WP_Block_Parser_Block.
		 *
		 *     @type string|null $blockName    Name of block.
		 *     @type array       $attrs        Attributes from block comment delimiters.
		 *     @type array[]     $innerBlocks  List of inner blocks. An array of arrays that
		 *                                     have the same structure as this one.
		 *     @type string      $innerHTML    HTML from inside block comment delimiters.
		 *     @type array       $innerContent List of string fragments and null markers where
		 *                                     inner blocks were found.
		 * }
		 * @param WP_Block|null $parent_block If this is a nested block, a reference to the parent block.
		 */
		$parsed_block = apply_filters( 'render_block_data', $parsed_block, $source_block, $parent_block );

		$context = array();

		if ( $post instanceof WP_Post ) {
			$context['postId'] = $post->ID;

			/*
			 * The `postType` context is largely unnecessary server-side, since the ID
			 * is usually sufficient on its own. That being said, since a block's
			 * manifest is expected to be shared between the server and the client,
			 * it should be included to consistently fulfill the expectation.
			 */
			$context['postType'] = $post->post_type;
		}

		/**
		 * Filters the default context provided to a rendered block.
		 *
		 * @since 5.5.0
		 * @since 5.9.0 The `$parent_block` parameter was added.
		 *
		 * @param array         $context      Default context.
		 * @param array         $parsed_block {
		 *     An associative array of the block being rendered. See WP_Block_Parser_Block.
		 *
		 *     @type string|null $blockName    Name of block.
		 *     @type array       $attrs        Attributes from block comment delimiters.
		 *     @type array[]     $innerBlocks  List of inner blocks. An array of arrays that
		 *                                     have the same structure as this one.
		 *     @type string      $innerHTML    HTML from inside block comment delimiters.
		 *     @type array       $innerContent List of string fragments and null markers where
		 *                                     inner blocks were found.
		 * }
		 * @param WP_Block|null $parent_block If this is a nested block, a reference to the parent block.
		 */
		$context = apply_filters( 'render_block_context', $context, $parsed_block, $parent_block );

		$block = new WP_Block( $parsed_block, $context );

		return $block->render();
	}

	/** @see parse_blocks() */
	public static function parse_blocks( $content ) {
		/**
		 * Filter to allow plugins to replace the server-side block parser.
		 *
		 * @since 5.0.0
		 *
		 * @param string $parser_class Name of block parser class.
		 */
		$parser_class = apply_filters( 'block_parser_class', 'WP_Block_Parser' );

		$parser = new $parser_class();
		return $parser->parse( $content );
	}

	/** @see do_blocks() */
	public static function do_blocks( $content ) {
		$blocks                = parse_blocks( $content );
		$top_level_block_count = count( $blocks );
		$output                = '';

		/**
		 * Parsed blocks consist of a list of top-level blocks. Those top-level
		 * blocks may themselves contain nested inner blocks. However, every
		 * top-level block is rendered independently, meaning there are no data
		 * dependencies between them.
		 *
		 * Ideally, therefore, the parser would only need to parse one complete
		 * top-level block at a time, render it, and move on. Unfortunately, this
		 * is not possible with {@see \parse_blocks()} because it must parse the
		 * entire given document at once.
		 *
		 * While the current implementation prevents this optimization, it’s still
		 * possible to reduce the peak memory use when calls to `render_block()`
		 * on those top-level blocks are memory-heavy (which many of them are).
		 * By setting each parsed block to `NULL` after rendering it, any memory
		 * allocated during the render will be freed and reused for the next block.
		 * Before making this change, that memory was retained and would lead to
		 * out-of-memory crashes for certain posts that now run with this change.
		 */
		for ( $i = 0; $i < $top_level_block_count; $i++ ) {
			$output      .= render_block( $blocks[ $i ] );
			$blocks[ $i ] = null;
		}

		// If there are blocks in this content, we shouldn't run wpautop() on it later.
		$priority = has_filter( 'the_content', 'wpautop' );
		if ( false !== $priority && doing_filter( 'the_content' ) && has_blocks( $content ) ) {
			remove_filter( 'the_content', 'wpautop', $priority );
			add_filter( 'the_content', '_restore_wpautop_hook', $priority + 1 );
		}

		return $output;
	}

	/** @see _restore_wpautop_hook() */
	public static function _restore_wpautop_hook( $content ) {
		$current_priority = has_filter( 'the_content', '_restore_wpautop_hook' );

		add_filter( 'the_content', 'wpautop', $current_priority - 1 );
		remove_filter( 'the_content', '_restore_wpautop_hook', $current_priority );

		return $content;
	}

	/** @see block_version() */
	public static function block_version( $content ) {
		return has_blocks( $content ) ? 1 : 0;
	}

	/** @see register_block_style() */
	public static function register_block_style( $block_name, $style_properties ) {
		return WP_Block_Styles_Registry::get_instance()->register( $block_name, $style_properties );
	}

	/** @see unregister_block_style() */
	public static function unregister_block_style( $block_name, $block_style_name ) {
		return WP_Block_Styles_Registry::get_instance()->unregister( $block_name, $block_style_name );
	}

	/** @see block_has_support() */
	public static function block_has_support( $block_type, $feature, $default_value = false ) {
		$block_support = $default_value;
		if ( $block_type instanceof WP_Block_Type ) {
			if ( is_array( $feature ) && count( $feature ) === 1 ) {
				$feature = $feature[0];
			}

			if ( is_array( $feature ) ) {
				$block_support = _wp_array_get( $block_type->supports, $feature, $default_value );
			} elseif ( isset( $block_type->supports[ $feature ] ) ) {
				$block_support = $block_type->supports[ $feature ];
			}
		}

		return true === $block_support || is_array( $block_support );
	}

	/** @see wp_migrate_old_typography_shape() */
	public static function wp_migrate_old_typography_shape( $metadata ) {
		if ( ! isset( $metadata['supports'] ) ) {
			return $metadata;
		}

		$typography_keys = array(
			'__experimentalFontFamily',
			'__experimentalFontStyle',
			'__experimentalFontWeight',
			'__experimentalLetterSpacing',
			'__experimentalTextDecoration',
			'__experimentalTextTransform',
			'fontSize',
			'lineHeight',
		);

		foreach ( $typography_keys as $typography_key ) {
			$support_for_key = $metadata['supports'][ $typography_key ] ?? null;

			if ( null !== $support_for_key ) {
				_doing_it_wrong(
					'register_block_type_from_metadata()',
					sprintf(
						/* translators: 1: Block type, 2: Typography supports key, e.g: fontSize, lineHeight, etc. 3: block.json, 4: Old metadata key, 5: New metadata key. */
						__( 'Block "%1$s" is declaring %2$s support in %3$s file under %4$s. %2$s support is now declared under %5$s.' ),
						$metadata['name'],
						"<code>$typography_key</code>",
						'<code>block.json</code>',
						"<code>supports.$typography_key</code>",
						"<code>supports.typography.$typography_key</code>"
					),
					'5.8.0'
				);

				_wp_array_set( $metadata['supports'], array( 'typography', $typography_key ), $support_for_key );
				unset( $metadata['supports'][ $typography_key ] );
			}
		}

		return $metadata;
	}

	/** @see get_query_pagination_arrow() */
	public static function get_query_pagination_arrow( $block, $is_next ) {
		$arrow_map = array(
			'none'    => '',
			'arrow'   => array(
				'next'     => '→',
				'previous' => '←',
			),
			'chevron' => array(
				'next'     => '»',
				'previous' => '«',
			),
		);
		if ( ! empty( $block->context['paginationArrow'] ) && array_key_exists( $block->context['paginationArrow'], $arrow_map ) && ! empty( $arrow_map[ $block->context['paginationArrow'] ] ) ) {
			$pagination_type = $is_next ? 'next' : 'previous';
			$arrow_attribute = $block->context['paginationArrow'];
			$arrow           = $arrow_map[ $block->context['paginationArrow'] ][ $pagination_type ];
			$arrow_classes   = "wp-block-query-pagination-$pagination_type-arrow is-arrow-$arrow_attribute";
			return "<span class='$arrow_classes' aria-hidden='true'>$arrow</span>";
		}
		return null;
	}

	/** @see build_comment_query_vars_from_block() */
	public static function build_comment_query_vars_from_block( $block ) {

		$comment_args = array(
			'orderby'       => 'comment_date_gmt',
			'order'         => 'ASC',
			'status'        => 'approve',
			'no_found_rows' => false,
		);

		if ( is_user_logged_in() ) {
			$comment_args['include_unapproved'] = array( get_current_user_id() );
		} else {
			$unapproved_email = wp_get_unapproved_comment_author_email();

			if ( $unapproved_email ) {
				$comment_args['include_unapproved'] = array( $unapproved_email );
			}
		}

		if ( ! empty( $block->context['postId'] ) ) {
			$comment_args['post_id'] = (int) $block->context['postId'];
		}

		if ( get_option( 'thread_comments' ) ) {
			$comment_args['hierarchical'] = 'threaded';
		} else {
			$comment_args['hierarchical'] = false;
		}

		if ( get_option( 'page_comments' ) === '1' || get_option( 'page_comments' ) === true ) {
			$per_page     = get_option( 'comments_per_page' );
			$default_page = get_option( 'default_comments_page' );
			if ( $per_page > 0 ) {
				$comment_args['number'] = $per_page;

				$page = (int) get_query_var( 'cpage' );
				if ( $page ) {
					$comment_args['paged'] = $page;
				} elseif ( 'oldest' === $default_page ) {
					$comment_args['paged'] = 1;
				} elseif ( 'newest' === $default_page ) {
					$max_num_pages = (int) ( new WP_Comment_Query( $comment_args ) )->max_num_pages;
					if ( 0 !== $max_num_pages ) {
						$comment_args['paged'] = $max_num_pages;
					}
				}
			}
		}

		return $comment_args;
	}

	/** @see get_comments_pagination_arrow() */
	public static function get_comments_pagination_arrow( $block, $pagination_type = 'next' ) {
		$arrow_map = array(
			'none'    => '',
			'arrow'   => array(
				'next'     => '→',
				'previous' => '←',
			),
			'chevron' => array(
				'next'     => '»',
				'previous' => '«',
			),
		);
		if ( ! empty( $block->context['comments/paginationArrow'] ) && ! empty( $arrow_map[ $block->context['comments/paginationArrow'] ][ $pagination_type ] ) ) {
			$arrow_attribute = $block->context['comments/paginationArrow'];
			$arrow           = $arrow_map[ $block->context['comments/paginationArrow'] ][ $pagination_type ];
			$arrow_classes   = "wp-block-comments-pagination-$pagination_type-arrow is-arrow-$arrow_attribute";
			return "<span class='$arrow_classes' aria-hidden='true'>$arrow</span>";
		}
		return null;
	}

	/** @see _wp_filter_post_meta_footnotes() */
	public static function _wp_filter_post_meta_footnotes( $footnotes ) {
		$footnotes_decoded = json_decode( $footnotes, true );
		if ( ! is_array( $footnotes_decoded ) ) {
			return '';
		}
		$footnotes_sanitized = array();
		foreach ( $footnotes_decoded as $footnote ) {
			if ( ! empty( $footnote['content'] ) && ! empty( $footnote['id'] ) ) {
				$footnotes_sanitized[] = array(
					'id'      => sanitize_key( $footnote['id'] ),
					'content' => wp_unslash( wp_filter_post_kses( wp_slash( $footnote['content'] ) ) ),
				);
			}
		}
		return wp_json_encode( $footnotes_sanitized );
	}

	/** @see _wp_footnotes_kses_init_filters() */
	public static function _wp_footnotes_kses_init_filters() {
		add_filter( 'sanitize_post_meta_footnotes', '_wp_filter_post_meta_footnotes' );
	}

	/** @see _wp_footnotes_remove_filters() */
	public static function _wp_footnotes_remove_filters() {
		remove_filter( 'sanitize_post_meta_footnotes', '_wp_filter_post_meta_footnotes' );
	}

	/** @see _wp_footnotes_kses_init() */
	public static function _wp_footnotes_kses_init() {
		_wp_footnotes_remove_filters();
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			_wp_footnotes_kses_init_filters();
		}
	}

	/** @see _wp_footnotes_force_filtered_html_on_import_filter() */
	public static function _wp_footnotes_force_filtered_html_on_import_filter( $arg ) {
		// If `force_filtered_html_on_import` is true, we need to init the global styles kses filters.
		if ( $arg ) {
			_wp_footnotes_kses_init_filters();
		}
		return $arg;
	}

	/** @see _wp_enqueue_auto_register_blocks() */
	public static function _wp_enqueue_auto_register_blocks() {
		$auto_register_blocks = array();
		$registered_blocks    = WP_Block_Type_Registry::get_instance()->get_all_registered();

		foreach ( $registered_blocks as $block_name => $block_type ) {
			if ( ! empty( $block_type->supports['autoRegister'] ) && ! empty( $block_type->render_callback ) ) {
				$auto_register_blocks[] = $block_name;
			}
		}

		if ( ! empty( $auto_register_blocks ) ) {
			wp_add_inline_script(
				'wp-block-library',
				sprintf( 'window.__unstableAutoRegisterBlocks = %s;', wp_json_encode( $auto_register_blocks ) ),
				'before'
			);
		}
	}
}
