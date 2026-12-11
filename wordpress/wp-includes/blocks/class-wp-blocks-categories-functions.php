<?php
/**
 * Implements functions declared in categories.php.
 *
 * @package WordPress
 */

class WP_Blocks_Categories_Functions {
	/** @see render_block_core_categories() */
	public static function render_block_core_categories( $attributes, $content, $block, ?callable $create_processor = null ) {
		$create_processor ??= array( WP_Block_Factory::class, 'create_tag_processor' );

		static $block_id = 0;
		++$block_id;

		$taxonomy = \get_taxonomy( $attributes['taxonomy'] );

		if ( ! $taxonomy ) {
			return '';
		}

		$args = array(
			'echo'         => false,
			'hierarchical' => ! empty( $attributes['showHierarchy'] ),
			'orderby'      => 'name',
			'show_count'   => ! empty( $attributes['showPostCounts'] ),
			'taxonomy'     => $attributes['taxonomy'],
			'title_li'     => '',
			'hide_empty'   => empty( $attributes['showEmpty'] ),
		);
		if ( ! empty( $attributes['showOnlyTopLevel'] ) && $attributes['showOnlyTopLevel'] ) {
			$args['parent'] = 0;
		}

		if ( ! empty( $attributes['displayAsDropdown'] ) ) {
			$id                       = 'wp-block-categories-' . $block_id;
			$args['id']               = $id;
			$args['name']             = $taxonomy->query_var;
			$args['value_field']      = 'slug';
			$args['show_option_none'] = sprintf(
				/* translators: %s: taxonomy's singular name */
				__( 'Select %s' ),
				$taxonomy->labels->singular_name
			);

			// Pre-select the current term using query var.
			$args['selected'] = \get_query_var( $taxonomy->query_var );

			$show_label     = empty( $attributes['showLabel'] ) ? ' screen-reader-text' : '';
			$default_label  = $taxonomy->label;
			$label_text     = ! empty( $attributes['label'] ) ? WP_Kses_Functions::wp_kses_post( $attributes['label'] ) : $default_label;
			$wrapper_markup = '<div %1$s><label class="wp-block-categories__label' . $show_label . '" for="' . WP_Formatting_Functions::esc_attr( $id ) . '">%3$s</label>%2$s</div>';
			$items_markup   = WP_Category_Template_Functions::wp_dropdown_categories( $args );
			$type           = 'dropdown';

			if ( ! \is_admin() ) {
				// Inject the dropdown script immediately after the select dropdown.
				$items_markup = preg_replace(
					'#(?<=</select>)#',
					WP_Blocks_Categories_Functions::build_dropdown_script_block_core_categories( $id ),
					$items_markup,
					1
				);
			}
		} else {
			$args['show_option_none'] = $taxonomy->labels->no_terms;

			$label_text     = '';
			$wrapper_markup = '<ul %1$s>%2$s</ul>';
			$items_markup   = WP_Category_Template_Functions::wp_list_categories( $args );
			$type           = 'list';

			if ( ! empty( $block->context['enhancedPagination'] ) ) {
				$p = $create_processor( $items_markup );
				while ( $p->next_tag( 'a' ) ) {
					$p->set_attribute( 'data-wp-on--click', 'core/query::actions.navigate' );
				}
				$items_markup = $p->get_updated_html();
			}
		}

		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => "wp-block-categories-{$type} wp-block-categories-taxonomy-{$attributes['taxonomy']}" ) );

		return sprintf(
			$wrapper_markup,
			$wrapper_attributes,
			$items_markup,
			$label_text
		);
	}

	/** @see build_dropdown_script_block_core_categories() */
	public static function build_dropdown_script_block_core_categories( $dropdown_id ) {
		ob_start();

		$exports = array( $dropdown_id, WP_Link_Template_Functions::home_url() );
		?>
	<script>
	( ( [ dropdownId, homeUrl ] ) => {
		const dropdown = document.getElementById( dropdownId );
		function onSelectChange() {
			setTimeout( () => {
				if ( 'escape' === dropdown.dataset.lastkey ) {
					return;
				}
				// Only navigate if a valid term is selected (not the default "Select [taxonomy]" option)
				if ( dropdown.value && dropdown.value !== '-1' && dropdown instanceof HTMLSelectElement ) {
					const url = new URL( homeUrl );
					url.searchParams.set( dropdown.name, dropdown.value );
					location.href = url.href;
				}
			}, 250 );
		}
		function onKeyUp( event ) {
			if ( 'Escape' === event.key ) {
				dropdown.dataset.lastkey = 'escape';
			} else {
				delete dropdown.dataset.lastkey;
			}
		}
		function onClick() {
			delete dropdown.dataset.lastkey;
		}
		dropdown.addEventListener( 'keyup', onKeyUp );
		dropdown.addEventListener( 'click', onClick );
		dropdown.addEventListener( 'change', onSelectChange );
	} )( <?php echo WP_Functions_Functions::wp_json_encode( $exports, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ); ?> );
	</script>
	<?php
		return WP_Script_Loader_Functions::wp_get_inline_script_tag(
			trim( str_replace( array( '<script>', '</script>' ), '', ob_get_clean() ) ) .
			"\n//# sourceURL=" . rawurlencode( 'build_dropdown_script_block_core_categories' )
		);
	}

	/** @see register_block_core_categories() */
	public static function register_block_core_categories() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/categories',
			array(
				'render_callback' => 'render_block_core_categories',
			)
		);
	}
}
