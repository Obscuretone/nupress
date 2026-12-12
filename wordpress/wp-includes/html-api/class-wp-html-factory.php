<?php
/**
 * Constructs HTML processors for callers that transform markup.
 *
 * @package WordPress
 */

/** @internal */
final class WP_HTML_Factory {
	public static function create_tag_processor( $html, ?callable $create_span = null, ?callable $create_text_replacement = null, ?callable $create_attribute_token = null ): WP_HTML_Tag_Processor {
		return new WP_HTML_Tag_Processor( $html, $create_span, $create_text_replacement, $create_attribute_token );
	}

	public static function create_span( int $start, int $length ): WP_HTML_Span {
		return new WP_HTML_Span( $start, $length );
	}

	public static function create_text_replacement( int $start, int $length, string $text ): WP_HTML_Text_Replacement {
		return new WP_HTML_Text_Replacement( $start, $length, $text );
	}

	public static function create_token( ?string $bookmark_name, string $node_name, bool $has_self_closing_flag, ?callable $on_destroy = null ): WP_HTML_Token {
		return new WP_HTML_Token( $bookmark_name, $node_name, $has_self_closing_flag, $on_destroy );
	}

	public static function create_attribute_token( $name, $value_start, $value_length, $start, $length, $is_true ): WP_HTML_Attribute_Token {
		return new WP_HTML_Attribute_Token( $name, $value_start, $value_length, $start, $length, $is_true );
	}

	public static function create_stack_event( WP_HTML_Token $token, string $operation, string $provenance ): WP_HTML_Stack_Event {
		return new WP_HTML_Stack_Event( $token, $operation, $provenance );
	}

	public static function create_open_elements(): WP_HTML_Open_Elements {
		return new WP_HTML_Open_Elements();
	}

	public static function create_active_formatting_elements(): WP_HTML_Active_Formatting_Elements {
		return new WP_HTML_Active_Formatting_Elements();
	}

	public static function create_processor_state(): WP_HTML_Processor_State {
		return new WP_HTML_Processor_State( self::create_open_elements(), self::create_active_formatting_elements() );
	}

	public static function create_token_editor( $html ): WP_HTML_Token_Editor {
		return new WP_HTML_Token_Editor( $html );
	}

	/** @param class-string<WP_HTML_Processor> $processor_class Parser class to instantiate. */
	public static function create_html_processor( string $processor_class, string $html ): WP_HTML_Processor {
		static $instantiate;
		// Preserve constructor access for subclasses with protected constructors.
		$instantiate ??= Closure::bind(
			static fn ( $class, $source ) => new $class( $source, WP_HTML_Processor::CONSTRUCTOR_UNLOCK_CODE ),
			null,
			WP_HTML_Processor::class
		);

		return $instantiate( $processor_class, $html );
	}

	public static function create_image_caption_processor( $html ): WP_HTML_Image_Caption_Processor {
		return new WP_HTML_Image_Caption_Processor( $html );
	}

	public static function create_footnote_processor( $html ): WP_HTML_Footnote_Processor {
		return new WP_HTML_Footnote_Processor( $html );
	}

	public static function create_doctype_info( ?string $name, ?string $public_id, ?string $system_id, bool $force_quirks ): WP_HTML_Doctype_Info {
		// Keep the value object's constructor private so callers still enter through the parser.
		static $create = null;
		$create ??= Closure::bind(
			static function ( ?string $name, ?string $public_id, ?string $system_id, bool $force_quirks ): WP_HTML_Doctype_Info {
				return new WP_HTML_Doctype_Info( $name, $public_id, $system_id, $force_quirks );
			},
			null,
			WP_HTML_Doctype_Info::class
		);

		return $create( $name, $public_id, $system_id, $force_quirks );
	}

	public static function create_unsupported_exception(
		string $message,
		string $token_name,
		int $token_at,
		string $token,
		array $stack_of_open_elements,
		array $active_formatting_elements
	): WP_HTML_Unsupported_Exception {
		return new WP_HTML_Unsupported_Exception( $message, $token_name, $token_at, $token, $stack_of_open_elements, $active_formatting_elements );
	}

	public static function create_token_map(): WP_Token_Map {
		return new WP_Token_Map();
	}

	public static function create_kses_processor( $html, $specified_allowed_html, $allowed_html, $allowed_protocols, $uri_attributes ): WP_Kses_Processor {
		return new WP_Kses_Processor( $html, $specified_allowed_html, $allowed_html, $allowed_protocols, $uri_attributes );
	}
}
