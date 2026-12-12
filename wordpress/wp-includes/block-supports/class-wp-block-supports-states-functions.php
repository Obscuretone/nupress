<?php
/**
 * Implements functions declared in states.php.
 *
 * @package WordPress
 */

class WP_Block_Supports_States_Functions {
	/** @see wp_normalize_state_preset_vars() */
	public static function wp_normalize_state_preset_vars( $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $nested_value ) {
				$value[ $key ] = WP_Block_Supports_States_Functions::wp_normalize_state_preset_vars( $nested_value );
			}
			return $value;
		}

		if ( ! is_string( $value ) || ! str_starts_with( $value, 'var:preset|' ) ) {
			return $value;
		}

		$parts = explode( '|', substr( $value, strlen( 'var:' ) ) );

		/*
		 * The slug is kebab-cased when the preset's custom property is generated,
		 * so a reference has to be converted the same way or it points at a
		 * property that does not exist (`--wp--preset--font-size--3xl` for a preset
		 * generated as `--wp--preset--font-size--3-xl`). Mirrors
		 * `WP_Theme_JSON::convert_custom_properties()` and the JavaScript style
		 * engine's `getCSSValueFromRawStyle()`.
		 */
		if ( 3 === count( $parts ) ) {
			$parts[2] = WP_Functions_Functions::_wp_to_kebab_case( $parts[2] );
		}

		return 'var(--wp--' . implode( '--', $parts ) . ')';
	}

	/** @see wp_normalize_state_style_for_css_output() */
	public static function wp_normalize_state_style_for_css_output( $style ) {
		// Layout is processed separately by wp_render_layout_support_flag(), so we remove it before declaration generation.
		unset( $style['layout'] );
		$style = WP_Block_Supports_States_Functions::wp_normalize_state_preset_vars( $style );
		return $style;
	}

	/** @see wp_get_state_declarations_with_fallback_border_styles() */
	public static function wp_get_state_declarations_with_fallback_border_styles( $declarations ) {
		if ( ! is_array( $declarations ) ) {
			return $declarations;
		}

		$has_border_style = isset( $declarations['border-style'] ) && '' !== $declarations['border-style'];
		$has_border_color = isset( $declarations['border-color'] ) && '' !== $declarations['border-color'];
		$has_border_width = isset( $declarations['border-width'] ) && '' !== $declarations['border-width'];

		if ( ! $has_border_style && ( $has_border_color || $has_border_width ) ) {
			$declarations['border-style'] = 'solid';
		}

		$sides = array( 'top', 'right', 'bottom', 'left' );
		foreach ( $sides as $side ) {
			$side_style_property = "border-$side-style";
			$side_color_property = "border-$side-color";
			$side_width_property = "border-$side-width";

			$has_side_style = isset( $declarations[ $side_style_property ] ) && '' !== $declarations[ $side_style_property ];
			$has_side_color = isset( $declarations[ $side_color_property ] ) && '' !== $declarations[ $side_color_property ];
			$has_side_width = isset( $declarations[ $side_width_property ] ) && '' !== $declarations[ $side_width_property ];

			if ( ! $has_border_style && ! $has_side_style && ( $has_side_color || $has_side_width ) ) {
				$declarations[ $side_style_property ] = 'solid';
			}
		}

		return $declarations;
	}

	/** @see wp_get_state_declarations_with_background_resets() */
	public static function wp_get_state_declarations_with_background_resets( $declarations ) {
		if ( ! is_array( $declarations ) ) {
			return $declarations;
		}

		$has_background_color = isset( $declarations['background-color'] ) && '' !== $declarations['background-color'];
		$has_background       = isset( $declarations['background'] ) && '' !== $declarations['background'];
		$has_background_image = isset( $declarations['background-image'] ) && '' !== $declarations['background-image'];

		/*
		 * When the state sets a solid background-color but no gradient of its own,
		 * emit `background-image: unset` to clear any gradient (whether stored as
		 * the `background` shorthand or as `background-image`) that was applied to
		 * the default / normal state via an inline style attribute. The declaration
		 * is marked important when the state rule is registered with the style engine.
		 */
		if ( $has_background_color && ! $has_background && ! $has_background_image ) {
			$declarations['background-image'] = 'unset';
		}

		return $declarations;
	}

	/** @see wp_merge_state_style_objects() */
	public static function wp_merge_state_style_objects( $target, $source ) {
		$target = is_array( $target ) ? $target : array();
		$source = is_array( $source ) ? $source : array();
		$merged = $target;

		foreach ( $source as $key => $value ) {
			$merged[ $key ] = is_array( $value ) && isset( $merged[ $key ] ) && is_array( $merged[ $key ] )
				? WP_Block_Supports_States_Functions::wp_merge_state_style_objects( $merged[ $key ], $value )
				: $value;
		}

		return $merged;
	}

	/** @see wp_state_paints_own_background() */
	public static function wp_state_paints_own_background( array $state_style ): bool {
		return ! empty( $state_style['background']['gradient'] ) ||
			! empty( $state_style['background']['backgroundImage'] ) ||
			! empty( $state_style['color']['gradient'] );
	}

	/** @see wp_get_state_text_clip_escape() */
	public static function wp_get_state_text_clip_escape( array $state_style, string $base_clip ): array {
		$state_clip = $state_style['background']['backgroundClip'] ?? '';
		if ( ! in_array( $state_clip, WP_Style_Engine::VALID_BACKGROUND_CLIP_VALUES, true ) ) {
			$state_clip = '';
		}
		if ( empty( $state_clip ) || 'text' === $state_clip || 'text' !== $base_clip || WP_Block_Supports_States_Functions::wp_state_paints_own_background( $state_style ) ) {
			return array();
		}
		return array( 'background-image' => 'unset' );
	}

	/** @see wp_get_state_text_fill_reset() */
	public static function wp_get_state_text_fill_reset( array $state_style ): array {
		$state_clip = $state_style['background']['backgroundClip'] ?? '';
		if ( ! in_array( $state_clip, WP_Style_Engine::VALID_BACKGROUND_CLIP_VALUES, true ) ) {
			$state_clip = '';
		}
		if ( ! empty( $state_clip ) || empty( $state_style['color']['text'] ) || WP_Block_Supports_States_Functions::wp_state_paints_own_background( $state_style ) ) {
			return array();
		}
		return array( '-webkit-text-fill-color' => 'currentColor' );
	}

	/** @see wp_get_state_style_with_fallback_dimension_styles() */
	public static function wp_get_state_style_with_fallback_dimension_styles( $state_style ) {
		if ( ! is_array( $state_style ) ) {
			return $state_style;
		}

		$dimensions = isset( $state_style['dimensions'] ) && is_array( $state_style['dimensions'] )
			? $state_style['dimensions']
			: array();

		if ( empty( $dimensions ) ) {
			return $state_style;
		}

		if ( WP_Block_Supports_Dimensions_Functions::wp_is_explicit_aspect_ratio_value( $dimensions['aspectRatio'] ?? null ) ) {
			return array_replace_recursive(
				$state_style,
				array(
					'dimensions' => array(
						'minHeight' => 'unset',
						'height'    => 'unset',
					),
				)
			);
		}

		$has_min_height = isset( $dimensions['minHeight'] ) && ( is_string( $dimensions['minHeight'] ) || is_numeric( $dimensions['minHeight'] ) ) && '' !== trim( (string) $dimensions['minHeight'] );
		$has_height     = isset( $dimensions['height'] ) && ( is_string( $dimensions['height'] ) || is_numeric( $dimensions['height'] ) ) && '' !== trim( (string) $dimensions['height'] );

		if ( $has_min_height || $has_height ) {
			return array_replace_recursive(
				$state_style,
				array(
					'dimensions' => array(
						'aspectRatio' => 'unset',
					),
				)
			);
		}

		return $state_style;
	}

	/** @see wp_add_state_style_group() */
	public static function wp_add_state_style_group( &$groups, $selector, $style ) {
		$key = is_string( $selector ) ? $selector : '';

		if ( ! isset( $groups[ $key ] ) ) {
			$groups[ $key ] = array(
				'selector' => $selector,
				'style'    => array(),
			);
		}

		$groups[ $key ]['style'] = array_replace_recursive( $groups[ $key ]['style'], $style );
	}

	/** @see wp_get_state_style_groups() */
	public static function wp_get_state_style_groups( $state_style, $block_selectors ) {
		$groups = array();

		foreach ( $state_style as $feature => $feature_styles ) {
			$feature_selectors = $block_selectors[ $feature ] ?? null;

			if ( is_string( $feature_selectors ) ) {
				WP_Block_Supports_States_Functions::wp_add_state_style_group(
					$groups,
					$feature_selectors,
					array( $feature => $feature_styles )
				);
				continue;
			}

			if ( is_array( $feature_selectors ) && is_array( $feature_styles ) ) {
				$remaining_styles = $feature_styles;

				foreach ( $feature_selectors as $subfeature => $subfeature_selector ) {
					if (
						'root' === $subfeature ||
						! is_string( $subfeature_selector ) ||
						! array_key_exists( $subfeature, $feature_styles )
					) {
						continue;
					}

					WP_Block_Supports_States_Functions::wp_add_state_style_group(
						$groups,
						$subfeature_selector,
						array(
							$feature => array(
								$subfeature => $feature_styles[ $subfeature ],
							),
						)
					);
					unset( $remaining_styles[ $subfeature ] );
				}

				if ( array() !== $remaining_styles ) {
					WP_Block_Supports_States_Functions::wp_add_state_style_group(
						$groups,
						$feature_selectors['root'] ?? ( $block_selectors['root'] ?? null ),
						array( $feature => $remaining_styles )
					);
				}
				continue;
			}

			WP_Block_Supports_States_Functions::wp_add_state_style_group(
				$groups,
				$block_selectors['root'] ?? null,
				array( $feature => $feature_styles )
			);
		}

		return array_values( $groups );
	}

	/** @see wp_get_root_state_style() */
	public static function wp_get_root_state_style( $state_style, $nested_keys ) {
		if ( ! is_array( $state_style ) ) {
			return $state_style;
		}

		$root_style = $state_style;
		foreach ( $nested_keys as $key ) {
			unset( $root_style[ $key ] );
		}

		return $root_style;
	}

	/** @see wp_get_block_state_element_selectors() */
	public static function wp_get_block_state_element_selectors( $root_selector ) {
		if ( ! is_string( $root_selector ) || '' === trim( $root_selector ) ) {
			return array();
		}

		$block_selectors   = WP_Block_Supports_States_Functions::wp_split_selector_list( $root_selector );
		$element_selectors = array();

		foreach ( WP_Theme_JSON::ELEMENTS as $element_name => $element_selector ) {
			$selectors = array();

			foreach ( $block_selectors as $block_selector ) {
				$block_selector = trim( $block_selector );
				if ( '' === $block_selector ) {
					continue;
				}

				if ( $block_selector === $element_selector ) {
					$selectors = array( $element_selector );
					break;
				}

				$selector_prefix = "$block_selector ";
				if ( ! str_contains( $element_selector, ',' ) ) {
					$selectors[] = $selector_prefix . $element_selector;
					continue;
				}

				$prepended_selectors = array();
				foreach ( WP_Block_Supports_States_Functions::wp_split_selector_list( $element_selector ) as $selector ) {
					$prepended_selectors[] = $selector_prefix . $selector;
				}
				$selectors[] = implode( ',', $prepended_selectors );
			}

			if ( ! empty( $selectors ) ) {
				$element_selectors[ $element_name ] = implode( ',', $selectors );
			}
		}

		return $element_selectors;
	}

	/** @see wp_add_block_state_style_rule() */
	public static function wp_add_block_state_style_rule( &$css_rules, $state, $selector, $style, $rules_group = null, $base_style = null ) {
		if ( empty( $style ) || ! is_array( $style ) ) {
			return;
		}

		$style = WP_Block_Supports_States_Functions::wp_get_state_style_with_fallback_dimension_styles( $style );

		$compiled     = WP_Style_Engine_Functions::wp_style_engine_get_styles(
			WP_Block_Supports_States_Functions::wp_normalize_state_style_for_css_output( $style )
		);
		$declarations = $compiled['declarations'] ?? array();
		$text_align   = $style['typography']['textAlign'] ?? null;
		// Base text alignment is class-based, so state styles need a declaration.
		if ( is_string( $text_align ) && '' !== trim( $text_align ) ) {
			$declarations['text-align'] = $text_align;
		}

		// Only block states pass a base; element states match the editor and skip it.
		if ( null !== $base_style ) {
			$base_clip    = $base_style['background']['backgroundClip'] ?? '';
			$declarations = array_merge(
				$declarations,
				WP_Block_Supports_States_Functions::wp_get_state_text_clip_escape( $style, is_string( $base_clip ) ? $base_clip : '' ),
				WP_Block_Supports_States_Functions::wp_get_state_text_fill_reset( $style )
			);
		}

		if ( empty( $declarations ) ) {
			return;
		}

		$css_rules[] = array(
			'state'        => $state,
			'selector'     => $selector,
			'declarations' => $declarations,
		);
		if ( ! empty( $rules_group ) ) {
			$css_rules[ count( $css_rules ) - 1 ]['rules_group'] = $rules_group;
		}
	}

	/** @see wp_get_block_state_style_rules() */
	public static function wp_get_block_state_style_rules( $state_styles, $block_type, $rules_group = null, $base_style = null ) {
		// Only a block that supports the clip can sit under a text clip to escape.
		if ( ! WP_Blocks_Functions::block_has_support( $block_type, array( 'background', 'backgroundClip' ), false ) ) {
			$base_style = null;
		}

		$css_rules       = array();
		$block_selectors = is_array( $block_type->selectors )
			? $block_type->selectors
			: array();

		foreach ( $state_styles as $state => $state_style ) {
			if ( empty( $state_style ) || ! is_array( $state_style ) ) {
				continue;
			}

			foreach ( WP_Block_Supports_States_Functions::wp_get_state_style_groups( $state_style, $block_selectors ) as $group ) {
				WP_Block_Supports_States_Functions::wp_add_block_state_style_rule(
					$css_rules,
					$state,
					$group['selector'],
					$group['style'],
					$rules_group,
					$base_style
				);
			}
		}

		return $css_rules;
	}

	/** @see wp_get_block_state_unique_class() */
	public static function wp_get_block_state_unique_class( $block_name, $css_rules ) {
		return 'wp-states-' . substr(
			md5(
				WP_Functions_Functions::wp_json_encode(
					array(
						'blockName' => $block_name,
						'rules'     => $css_rules,
					)
				)
			),
			0,
			8
		);
	}

	/** @see wp_split_selector_list() */
	public static function wp_split_selector_list( $selector ) {
		if ( ! str_contains( $selector, ',' ) ) {
			return array( $selector );
		}

		$selectors         = array();
		$current_selector  = '';
		$parentheses_depth = 0;
		$selector_length   = strlen( $selector );

		for ( $i = 0; $i < $selector_length; $i++ ) {
			$char = $selector[ $i ];

			if ( '(' === $char ) {
				++$parentheses_depth;
			} elseif ( ')' === $char && $parentheses_depth > 0 ) {
				--$parentheses_depth;
			} elseif ( ',' === $char && 0 === $parentheses_depth ) {
				$selectors[]      = $current_selector;
				$current_selector = '';
				continue;
			}

			$current_selector .= $char;
		}

		$selectors[] = $current_selector;

		return $selectors;
	}

	/** @see wp_get_state_selector_ancestor() */
	public static function wp_get_state_selector_ancestor( $selector, $block_name ) {
		if (
			! is_string( $block_name ) ||
			'' === $block_name ||
			! preg_match( '/^\.(wp-block-[-_a-zA-Z0-9]+)/', $selector, $matches ) ||
			WP_Block_Supports_Generated_Classname_Functions::wp_get_block_default_classname( $block_name ) === $matches[1]
		) {
			return '';
		}

		$ancestor_length = 0;
		$next_compound   = '';
		$depth           = 0;
		$selector_length = strlen( $selector );

		for ( $i = 0; $i < $selector_length; $i++ ) {
			$char = $selector[ $i ];

			if ( '(' === $char || '[' === $char ) {
				++$depth;
			} elseif ( ( ')' === $char || ']' === $char ) && $depth > 0 ) {
				--$depth;
			} elseif ( 0 === $depth && str_contains( " \t\n\r\f>+~", $char ) ) {
				if ( $ancestor_length ) {
					break;
				}
				$ancestor_length = $i + strspn( $selector, " \t\n\r\f>+~", $i );
				$i               = $ancestor_length - 1;
			} elseif ( 0 === $depth && $ancestor_length ) {
				$next_compound .= $char;
			}
		}

		if ( '' === $next_compound || str_contains( $next_compound, '.wp-block-' ) ) {
			return '';
		}

		return substr( $selector, 0, $ancestor_length );
	}

	/** @see wp_build_state_selector() */
	public static function wp_build_state_selector( $base_selector, $block_selector, $state, $block_name = null ) {
		if ( ! is_string( $block_selector ) || '' === trim( $block_selector ) ) {
			return $base_selector . $state;
		}

		$selectors        = WP_Block_Supports_States_Functions::wp_split_selector_list( $block_selector );
		$scoped_selectors = array();

		foreach ( $selectors as $selector ) {
			$selector = trim( $selector );
			if ( '' === $selector ) {
				continue;
			}

			$ancestor = WP_Block_Supports_States_Functions::wp_get_state_selector_ancestor( $selector, $block_name );
			$selector = substr( $selector, strlen( $ancestor ) );

			/*
			 * Replace only the leading block selector part (e.g. class name,
			 * attribute selector, ID, or tag name) with the block instance selector.
			 * Preserve anything after that prefix, including modifier classes on the
			 * same element and combinators without spaces.
			 */
			if ( preg_match( '/^([.#]?[-_a-zA-Z0-9]+|\[[^\]]+\])/', $selector, $matches ) ) {
				$scoped_selectors[] = $ancestor . $base_selector . substr( $selector, strlen( $matches[0] ) ) . $state;
				continue;
			}

			$scoped_selectors[] = $ancestor . $base_selector . $state;
		}

		return empty( $scoped_selectors )
			? $base_selector . $state
			: implode( ', ', $scoped_selectors );
	}

	/** @see wp_render_block_states_support() */
	public static function wp_render_block_states_support( $block_content, $block, ?callable $create_processor = null, ?callable $create_declarations = null ) {
		$create_processor ??= array( WP_HTML_Factory::class, 'create_tag_processor' );

		if ( empty( $block['blockName'] ) || empty( $block_content ) ) {
			return $block_content;
		}

		/*
		 * Every CSS rule this function can produce is keyed off the block's `style`
		 * attribute. Without it there is nothing to generate, so bail before doing
		 * any of the lookups below — this runs for every block on every request.
		 */
		$style = $block['attrs']['style'] ?? array();
		if ( empty( $style ) || ! is_array( $style ) ) {
			return $block_content;
		}

		$block_name = $block['blockName'];
		$block_type = WP_Block_Type_Registry::get_instance()->get_registered( $block_name );
		if ( ! $block_type ) {
			return $block_content;
		}

		$supported_pseudo_states  = WP_Theme_JSON::VALID_BLOCK_PSEUDO_SELECTORS[ $block_name ] ?? array();
		$css_rules                = array();
		$default_root_style       = WP_Block_Supports_States_Functions::wp_get_root_state_style(
			$style,
			array_merge( array( 'elements' ), $supported_pseudo_states )
		);
		$viewport_settings        = WP_Global_Styles_And_Settings_Functions::wp_get_global_settings( array( 'viewport' ) );
		$responsive_media_queries = WP_Theme_JSON::get_viewport_media_queries( $viewport_settings );

		foreach ( $supported_pseudo_states as $pseudo_state ) {
			if ( empty( $style[ $pseudo_state ] ) || ! is_array( $style[ $pseudo_state ] ) ) {
				continue;
			}

			$css_rules = array_merge(
				$css_rules,
				WP_Block_Supports_States_Functions::wp_get_block_state_style_rules(
					array( $pseudo_state => $style[ $pseudo_state ] ),
					$block_type,
					null,
					$default_root_style
				)
			);
		}

		foreach ( $responsive_media_queries as $breakpoint => $media_query ) {
			if ( empty( $style[ $breakpoint ] ) || ! is_array( $style[ $breakpoint ] ) ) {
				continue;
			}

			$root_state_style = WP_Block_Supports_States_Functions::wp_get_root_state_style(
				$style[ $breakpoint ],
				array_merge( array( 'elements' ), $supported_pseudo_states )
			);

			if ( ! empty( $root_state_style ) ) {
				$css_rules = array_merge(
					$css_rules,
					WP_Block_Supports_States_Functions::wp_get_block_state_style_rules(
						array( '' => $root_state_style ),
						$block_type,
						$media_query,
						$default_root_style
					)
				);
			}

			if (
				! empty( $style[ $breakpoint ]['elements'] ) &&
				is_array( $style[ $breakpoint ]['elements'] )
			) {
				$element_selectors = WP_Block_Supports_States_Functions::wp_get_block_state_element_selectors(
					WP_Global_Styles_And_Settings_Functions::wp_get_block_css_selector( $block_type )
				);

				foreach ( $style[ $breakpoint ]['elements'] as $element_name => $element_style ) {
					if (
						empty( $element_style ) ||
						! is_array( $element_style ) ||
						empty( $element_selectors[ $element_name ] )
					) {
						continue;
					}

					$element_pseudo_states = WP_Theme_JSON::VALID_ELEMENT_PSEUDO_SELECTORS[ $element_name ]
						?? array();
					$root_element_style    = WP_Block_Supports_States_Functions::wp_get_root_state_style(
						$element_style,
						$element_pseudo_states
					);

					WP_Block_Supports_States_Functions::wp_add_block_state_style_rule(
						$css_rules,
						'',
						$element_selectors[ $element_name ],
						$root_element_style,
						$media_query
					);

					foreach ( $element_pseudo_states as $pseudo_state ) {
						if (
							empty( $element_style[ $pseudo_state ] ) ||
							! is_array( $element_style[ $pseudo_state ] )
						) {
							continue;
						}

						WP_Block_Supports_States_Functions::wp_add_block_state_style_rule(
							$css_rules,
							$pseudo_state,
							$element_selectors[ $element_name ],
							$element_style[ $pseudo_state ],
							$media_query
						);
					}
				}
			}

			foreach ( $supported_pseudo_states as $pseudo_state ) {
				if ( empty( $style[ $breakpoint ][ $pseudo_state ] ) || ! is_array( $style[ $breakpoint ][ $pseudo_state ] ) ) {
					continue;
				}

				$css_rules = array_merge(
					$css_rules,
					WP_Block_Supports_States_Functions::wp_get_block_state_style_rules(
						array( $pseudo_state => $style[ $breakpoint ][ $pseudo_state ] ),
						$block_type,
						$media_query,
						WP_Block_Supports_States_Functions::wp_merge_state_style_objects(
							$default_root_style,
							$root_state_style
						)
					)
				);
			}
		}

		if ( empty( $css_rules ) ) {
			return $block_content;
		}

		$unique_class = WP_Block_Supports_States_Functions::wp_get_block_state_unique_class( $block_name, $css_rules );

		/*
		 * Register each state's CSS rules with the block-supports style engine store.
		 * The store deduplicates rules by selector — two block instances with identical
		 * state styles share the same hash class and therefore the same selector,
		 * so only one CSS rule is emitted. The store is flushed to the page by
		 * wp_enqueue_stored_styles() rather than injected inline here.
		 *
		 * State declarations need !important to apply reliably over inline styles and
		 * preset utility classes such as .has-accent-3-background-color.
		 *
		 * Layout-driven state styles (responsive layout, blockGap, child layout) are
		 * handled by wp_render_layout_support_flag() so they share a selector with
		 * the base layout and target the correct (inner) wrapper element.
		 */
		$style_rules = array();
		foreach ( $css_rules as $rule ) {
			$declarations                 = $rule['declarations'];
			$important_declaration_values = WP_Block_Supports_States_Functions::wp_get_state_declarations_with_background_resets( $declarations );
			$create_declarations ??= array( WP_Style_Engine_Factory::class, 'create_declarations' );
			$important_declarations       = $create_declarations();
			foreach ( $important_declaration_values as $property => $value ) {
				$important_declarations->add_declaration(
					$property,
					$value,
					array(
						'important' => true,
					)
				);
			}
			$selector             = WP_Block_Supports_States_Functions::wp_build_state_selector(
				".$unique_class",
				$rule['selector'],
				$rule['state'],
				$block_name
			);
			$important_style_rule = array(
				'selector'     => $selector,
				'declarations' => $important_declarations,
			);
			if ( ! empty( $rule['rules_group'] ) ) {
				$important_style_rule['rules_group'] = $rule['rules_group'];
			}
			$style_rules[] = $important_style_rule;

			$fallback_declarations = WP_Block_Supports_States_Functions::wp_get_state_declarations_with_fallback_border_styles( $declarations );
			foreach ( array_keys( $declarations ) as $property ) {
				unset( $fallback_declarations[ $property ] );
			}

			if ( empty( $fallback_declarations ) ) {
				continue;
			}

			$fallback_style_rule = array(
				'selector'     => $selector,
				'declarations' => $fallback_declarations,
			);
			if ( ! empty( $rule['rules_group'] ) ) {
				$fallback_style_rule['rules_group'] = $rule['rules_group'];
			}
			$style_rules[] = $fallback_style_rule;
		}

		WP_Style_Engine_Functions::wp_style_engine_get_stylesheet_from_css_rules(
			$style_rules,
			array(
				'context'  => 'block-supports',
				'prettify' => false,
			)
		);

		$processor = $create_processor( $block_content );
		if ( $processor->next_tag() ) {
			$processor->add_class( $unique_class );
		}
		return $processor->get_updated_html();
	}
}
