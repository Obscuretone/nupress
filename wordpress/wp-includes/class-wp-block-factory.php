<?php
/**
 * Constructs blocks, child lists, and block registrations.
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

	public static function create_type( string $name, $args ): WP_Block_Type {
		return new WP_Block_Type( $name, $args );
	}

	public static function create_binding_source( string $name, array $properties ): WP_Block_Bindings_Source {
		return new WP_Block_Bindings_Source( $name, $properties );
	}

	public static function create_pattern_directory_request(): WP_REST_Request {
		return new WP_REST_Request( 'GET', '/wp/v2/pattern-directory/patterns' );
	}

	public static function create_parser( $parser_class ): object {
		return new $parser_class();
	}

	public static function create_processor( $document ): WP_Block_Processor {
		return new WP_Block_Processor( $document );
	}

	public static function create_parser_block( $name, $attrs, $html = '', $content = array() ): WP_Block_Parser_Block {
		return new WP_Block_Parser_Block( $name, $attrs, array(), $html, $content );
	}

	public static function create_parser_frame( $block, $offset, $length, $previous_offset, $leading_html_start ): WP_Block_Parser_Frame {
		return new WP_Block_Parser_Frame( $block, $offset, $length, $previous_offset, $leading_html_start );
	}

	public static function create_tag_processor( $html ): WP_HTML_Tag_Processor {
		return new WP_HTML_Tag_Processor( $html );
	}

	public static function create_theme_json( $data, $origin = 'theme' ): WP_Theme_JSON {
		return new WP_Theme_JSON( $data, $origin );
	}

	public static function create_style_declarations(): WP_Style_Engine_CSS_Declarations {
		return new WP_Style_Engine_CSS_Declarations();
	}
}
