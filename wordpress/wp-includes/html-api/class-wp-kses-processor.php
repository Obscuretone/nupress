<?php
/**
 * Processes HTML for KSES sanitization.
 *
 * @package WordPress
 * @subpackage HTML-API
 */

/** @internal */
final class WP_Kses_Processor extends WP_HTML_Tag_Processor {
	/**
	 * An array of allowed HTML elements and attributes, or a context name such as 'post'.
	 *
	 * It’s important to store this alongside the resolved allowable HTML because some
	 * filters in some plugins look for the string values, e.g. for “post” instead of
	 * the resolved array, and apply logic based on that context.
	 *
	 * @see wp_kses_allowed_html() for the list of accepted context names.
	 * @see self::$allowed_html for the resolved array of allowable HTML elements and attributes.
	 *
	 * @since 7.2.0
	 *
	 * @var array[]|string
	 */
	private $specified_allowed_html;

	/**
	 * An array of allowed HTML elements and attributes.
	 *
	 * This array of allowable HTML elements and attributes is resolved from the value provided
	 * to the sanitizer function. It’s resolved at the start to avoid repeatedly calling the
	 * filter stack and array-merging computations. However, it’s still necessary to carry along
	 * the provided context so that filters expecting the array-or-string version continue to
	 * operate properly.
	 *
	 * @see self::$specified_allowed_html
	 *
	 * @since 7.2.0
	 *
	 * @var array[]
	 */
	private $allowed_html;

	/**
	 * Array of allowed URL protocols.
	 *
	 * @see \wp_allowed_protocols()
	 *
	 * @since 7.2.0
	 *
	 * @var string[]
	 */
	private $allowed_protocols;

	/**
	 * List of attributes whose values are expected to be considered URLs.
	 *
	 * @see \wp_kses_uri_attributes()
	 *
	 * @since 7.2.0
	 *
	 * @var string[]
	 */
	private $uri_attributes;

	/**
	 * Tracks balanced tags when inside foreign content.
	 *
	 * @since 7.2.0
	 *
	 * @var string[]
	 */
	private $foreign_content_stack = array();

	/**
	 * Tracks how deeply into a MathML ANNOTATION-XML element the current token is;
	 * an optimization to avoid checking up the open-element stack on every token.
	 *
	 * @since 7.2.0
	 *
	 * @var int
	 */
	private $math_annotation_xml_depth = 0;

	/**
	 * Tracks, for each TEMPLATE element open in the output, whether a browser parses
	 * its contents in the "in column group" insertion mode, which ignores the start
	 * tags of special atomic elements.
	 *
	 * Each entry is `null` until the first start tag written into the template decides
	 * it: a COL element starts a column group, while most other start tags start other
	 * insertion modes, none of which ignore these start tags.
	 *
	 * @since 7.2.0
	 *
	 * @var array<bool|null>
	 */
	private $template_column_groups = array();

	/**
	 * Constructor function, used internally.
	 *
	 * @since 7.2.0
	 * @access private
	 *
	 * @param string         $html                   Content to filter.
	 * @param array[]|string $specified_allowed_html Context passed into sanitizer.
	 * @param array[]        $allowed_html           Resolved allowable HTML.
	 * @param string[]       $allowed_protocols      Resolved allowable protocols.
	 * @param string[]       $uri_attributes         Resolved URI attributes.
	 */
	public function __construct( $html, $specified_allowed_html, $allowed_html, $allowed_protocols, $uri_attributes ) {
		parent::__construct( $html );

		$this->specified_allowed_html = $specified_allowed_html;
		$this->allowed_html           = $allowed_html;
		$this->allowed_protocols      = $allowed_protocols;
		$this->uri_attributes         = $uri_attributes;
	}

	/**
	 * Returns the raw byte-span of the currently-matched token,
	 * assuming that the parser is matched on a token.
	 *
	 * @since 7.2.0
	 * @access private
	 *
	 * @return WP_HTML_Span|null
	 */
	private function get_span() {
		$this->set_bookmark( 'here' );

		if ( ! isset( $this->bookmarks['here'] ) ) {
			return null;
		}

		return $this->bookmarks['here'];
	}

	/**
	 * Returns a representation of the given substring of input HTML text content where the
	 * character references are normalized and unescaped syntax characters are escaped.
	 *
	 * @since 7.2.0
	 * @access private
	 * @ignore
	 *
	 * @param 'data'|'attribute' $context Apply decoding rules pertaining to the appropriate context.
	 * @param string             $html    Raw HTML document containing the referenced text content.
	 * @param int                $start   The text span starts here.
	 * @param int                $length  The text span extends this many bytes.
	 * @return string Normalized text node content.
	 */
	private static function normalize_text( string $context, string $html, int $start, int $length ): string {
		$output     = '';
		$ref_length = 0;
		$at         = $start;
		$was_at     = $start;
		$end        = $start + $length;

		while ( $at < $end ) {
			$next_at = $at + strcspn( $html, '&', $at, $end - $at );
			if ( $next_at >= $end ) {
				break;
			}

			$decoded = WP_HTML_Decoder::read_character_reference( $context, $html, $next_at, $ref_length );

			/**
			 * Decoding past the end of the text span might return a different decode than
			 * one which decodes a truncated string.
			 *
			 * In the cases of a failure to decode, the length of seven bytes comes from the
			 * fact that the longest matchable named character references containing no
			 * semicolons are seven ASCII bytes long. It’s exactly these situations within
			 * attributes where the following character might impact what’s decoded; this is
			 * what {@see WP_HTML_Decoder::read_character_reference()} might see since it
			 * doesn’t allow specifying a final offset at which to stop searching.
			 *
			 * Therefore, if a match failed within that distance from the end inside an HTML
			 * attribute’s value, then it is best to cut off the trailing part of the input
			 * and normalize that separately.
			 *
			 * Example:
			 *
			 *     '&middot=' is rejected when the length is seven because the following '='
			 *                is not unambiguous. However, that '=' was not part of the span
			 *                of text to decode.
			 *
			 *     '&middot' on the other hand, has no ambiguous follower, and will thus be
			 *               decoded in attribute value contexts.
			 */
			$remaining_length = $start + $length - $next_at;
			if (
				$end < strlen( $html ) &&
				(
					( null !== $decoded && $ref_length > $remaining_length ) ||
					( null === $decoded && 'attribute' === $context && $remaining_length <= 7 )
				)
			) {
				$output .= substr( $html, $was_at, $next_at - $was_at );
				$output .= self::normalize_text( $context, substr( $html, $next_at, $remaining_length ), 0, $remaining_length );
				$was_at  = $end;
				break;
			}

			/*
			 * Failure to decode implies that there’s an unescaped AMPERSAND character; escape it.
			 */
			if ( null === $decoded ) {
				$output .= substr( $html, $was_at, $next_at - $was_at );
				$output .= '&amp;';
				$at      = $next_at + 1;
				$was_at  = $at;
				continue;
			}

			$has_semicolon = ';' === $html[ $next_at + $ref_length - 1 ];

			if ( '#' === $html[ $next_at + 1 ] ) {
				/*
				 * Given that the character decoded at least partially, there are
				 * certain guarantees on the syntax forms here. The only exceptions
				 * are where the decoder returns U+FFFD because the digits failed
				 * to represent a valid code point.
				 */
				$digits_end     = $next_at + $ref_length - ( $has_semicolon ? 1 : 0 );
				$hex_sigil      = $html[ $next_at + 2 ];
				$is_hex         = 'x' === $hex_sigil || 'X' === $hex_sigil;
				$digits_at      = $next_at + ( $is_hex ? 3 : 2 );
				$zero_count     = strspn( $html, '0', $digits_at, $digits_end - $digits_at );
				$non_zero_start = $digits_at + $zero_count;
				$digit_count    = $digits_end - $non_zero_start;
				$has_no_lowers  = strcspn( $html, 'abcdef', $digits_at + $zero_count, $digit_count ) === $digit_count;

				/*
				 * Only an actual numeric character reference indicating U+FFFD should be retained;
				 * other malformed sequences should actually receive the U+FFFD in the output.
				 */
				if (
					"\u{FFFD}" === $decoded &&
					( 0 === $digit_count || 0 !== substr_compare( $html, $is_hex ? 'FFFD' : '65533', $digits_at + $zero_count, $digit_count, true ) )
				) {
					$output .= substr( $html, $was_at, $next_at - $was_at );
					$output .= "\u{FFFD}";
					$at      = $next_at + $ref_length;
					$was_at  = $at;
					continue;
				}

				// Fully-normalized numeric character references may be passed through.
				if ( 0 === $zero_count && $has_semicolon && ( ! $is_hex || ( 'x' === $hex_sigil && $has_no_lowers ) ) ) {
					$at = $next_at + $ref_length;
					continue;
				}

				// Otherwise rebuild them.
				$sigil   = $is_hex ? 'x' : '';
				$digits  = strtoupper( substr( $html, $digits_at + $zero_count, $digit_count ) );
				$output .= substr( $html, $was_at, $next_at - $was_at );
				$output .= "&#{$sigil}{$digits};";
				$at      = $next_at + $ref_length;
				$was_at  = $at;
				continue;
			}

			// Semicolon-terminated named character references may pass through.
			if ( $has_semicolon ) {
				$at = $next_at + $ref_length;
				continue;
			}

			// Otherwise add the missing semicolon.
			$output .= substr( $html, $was_at, $next_at + $ref_length - $was_at );
			$output .= ';';
			$at      = $next_at + $ref_length;
			$was_at  = $at;
		}

		if ( $start === $was_at ) {
			$output = substr( $html, $start, $length );
		} elseif ( $was_at < $end ) {
			$output .= substr( $html, $was_at, $end - $was_at );
		}

		return strtr(
			$output,
			'attribute' === $context
				? array(
					'<' => '&lt;',
					'>' => '&gt;',
					'"' => '&quot;',
					"'" => '&apos;',
				)
				: array(
					'<' => '&lt;',
					'>' => '&gt;',
				)
		);
	}

	/**
	 * Indicates if the currently-matched token, given the parsed context, would require more
	 * complicated parsing rules to proceed without risking escape from foreign content.
	 *
	 * @since 7.2.0
	 * @access private
	 *
	 * @param bool $is_inside_mathml_text_integration_point Whether the token is inside a MathML text integration point.
	 * @param bool $is_inside_svg_html_integration_point    Whether the token is inside an SVG HTML integration point.
	 * @return bool Whether the current token risks escaping foreign content.
	 */
	private function could_escape_foreign_content( bool $is_inside_mathml_text_integration_point, bool $is_inside_svg_html_integration_point ): bool {
		$token_name   = $this->get_token_name();
		$is_closer    = $this->is_tag_closer();
		$namespace    = $this->get_namespace();
		$self_closing = ! $is_closer && $this->has_self_closing_flag();

		if ( ! $is_closer && $is_inside_svg_html_integration_point ) {
			return true;
		}

		/*
		 * These two elements are excepted in HTML from the normal processing
		 * rules because they function in similar ways to character data.
		 *
		 * > The mglyph element is used to represent non-standard characters or
		 * > symbols by images; the malignmark element establishes an alignment
		 * > point for use within table constructs, and is otherwise invisible.
		 *
		 * They must contain no elements, so only allow self-closing tags.
		 */
		if ( ! $is_closer && $is_inside_mathml_text_integration_point ) {
			return ! ( $self_closing && ( 'MGLYPH' === $token_name || 'MALIGNMARK' === $token_name ) );
		}

		if (
			! $is_closer &&
			'FONT' === $token_name &&
			(
				null !== $this->get_attribute( 'color' ) ||
				null !== $this->get_attribute( 'face' ) ||
				null !== $this->get_attribute( 'size' )
			)
		) {
			return true;
		}

		if (
			! $is_closer &&
			in_array(
				$token_name,
				array(
					'B',
					'BIG',
					'BLOCKQUOTE',
					'BODY',
					'BR',
					'CENTER',
					'CODE',
					'DD',
					'DIV',
					'DL',
					'DT',
					'EM',
					'EMBED',
					'H1',
					'H2',
					'H3',
					'H4',
					'H5',
					'H6',
					'HEAD',
					'HR',
					'I',
					'IMG',
					'LI',
					'LISTING',
					'MENU',
					'META',
					'NOBR',
					'OL',
					'P',
					'PRE',
					'RUBY',
					'S',
					'SMALL',
					'SPAN',
					'STRONG',
					'STRIKE',
					'SUB',
					'SUP',
					'TABLE',
					'TT',
					'U',
					'UL',
					'VAR',
				),
				true
			) ||
			(
				$is_closer &&
				in_array(
					$token_name,
					array(
						'BR',
						'P',
					),
					true
				)
			)
		) {
			return true;
		}

		if ( 'math' === $namespace && ! $is_closer && ! $self_closing ) {
			$encoding = $this->get_attribute( 'encoding' );
			if (
				'ANNOTATION-XML' === $token_name &&
				is_string( $encoding ) &&
				(
					0 === strcasecmp( $encoding, 'text/html' ) ||
					0 === strcasecmp( $encoding, 'application/xhtml+xml' )
				)
			) {
				return true;
			}

			/*
			 * When SVG becomes a direct descendant of a MathML ANNOTATION-XML,
			 * the namespace remains `math` but there could be an SVG element
			 * with an HTML integration point. Conservatively reject any child
			 * SVG element inside a MathML ANNOTATION-XML to prevent this.
			 */
			if ( 'SVG' === $token_name && $this->math_annotation_xml_depth > 0 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Indicates if a given string contains text that would parse as a block delimiter.
	 *
	 * @since 7.2.0
	 * @access private
	 *
	 * @param string $text Text to check for a block comment delimiter.
	 * @return bool Whether a block comment delimiter of any kind was found in the given string.
	 */
	private static function contains_a_block_delimiter( string $text ): bool {
		if ( '' === $text ) {
			return false;
		}

		$processor = WP_Block_Factory::create_processor( $text );

		return $processor->next_delimiter();
	}

	/**
	 * Finds the next token, first telling the tokenizer which special atomic elements a
	 * browser would insert from their start tags, given the output written so far.
	 *
	 * Where a browser ignores one of these start tags, it parses what follows as markup
	 * instead of as the element's text, so it must be sanitized as markup.
	 *
	 * @since 7.2.0
	 * @access private
	 *
	 * @return bool Whether a token was parsed.
	 */
	public function next_token(): bool {
		$this->inserts_special_atomic_elements = true !== end( $this->template_column_groups );

		return parent::next_token();
	}

	/**
	 * Records how a start tag written to the output affects the parsing of special
	 * atomic elements in a browser.
	 *
	 * @since 7.2.0
	 * @access private
	 *
	 * @param string $token_name Name of the start tag written to the output.
	 * @param string $token_namespace Namespace of the start tag.
	 * @phpstan-param non-falsy-string $token_name
	 * @phpstan-param non-falsy-string $token_namespace
	 */
	private function note_written_start_tag( string $token_name, string $token_namespace ): void {
		$innermost = count( $this->template_column_groups ) - 1;
		if ( $innermost < 0 || null !== $this->template_column_groups[ $innermost ] ) {
			return;
		}

		// These start tags are processed without deciding how the template contents are parsed.
		if (
			'html' === $token_namespace &&
			in_array( $token_name, array( 'BASE', 'BASEFONT', 'BGSOUND', 'LINK', 'META', 'NOFRAMES', 'SCRIPT', 'STYLE', 'TEMPLATE', 'TITLE' ), true )
		) {
			return;
		}

		$this->template_column_groups[ $innermost ] = 'html' === $token_namespace && 'COL' === $token_name;
	}

	/**
	 * Returns a sanitized copy of the input HTML.
	 *
	 * @since 7.2.0
	 * @access private
	 *
	 * @return string Sanitized copy of given input HTML.
	 */
	public function sanitize() {
		$template_depth            = 0;
		$output                    = '';
		$input_special_newline_at  = PHP_INT_MIN;
		$special_newline_at        = PHP_INT_MIN;
		$foreign_content_starts_at = PHP_INT_MAX;
		$open_blocks               = array();
		$open_blocks_at            = array();
		$foreign_closed_blocks     = array();

		$is_in_mathml_text_integration_point = false;
		$is_in_svg_html_integration_point    = false;

		/**
		 * These are treated as void elements inside the HTML API
		 * due to the special handling of their inner text content.
		 */
		$special_atomic_elements = array(
			'IFRAME',
			'NOEMBED',
			'NOFRAMES',
			'SCRIPT',
			'STYLE',
			'TEXTAREA',
			'TITLE',
			'XMP',
		);

		while ( $this->next_token() ) {
			$token_name = $this->get_token_name();
			$token_type = $this->get_token_type();
			$namespace  = $this->get_namespace();
			$is_closer  = $this->is_tag_closer();
			$here       = $this->get_span();

			if ( ! $is_closer && 'html' === $namespace && ( 'PRE' === $token_name || 'LISTING' === $token_name ) ) {
				$input_special_newline_at = $here->start + $here->length;
			}

			/*
			 * Prevent allowing NOSCRIPT elements whose parsing rules change
			 * based on whether the scripting flag is enabled in a browser.
			 * Rely on trusted inputs for producing the appropriate NOSCRIPT
			 * content, and prevent untrusted inputs from generating it.
			 */
			if ( 'NOSCRIPT' === $token_name && ! $is_closer ) {
				break;
			}

			/*
			 * Output should only ever render inside a BODY element or its
			 * descendants, where FRAMESET is ignored. Prevent untrusted
			 * sources from creating these tags to avoid further confusion.
			 */
			if ( 'FRAMESET' === $token_name && 'html' === $namespace ) {
				continue;
			}

			/*
			 * PLAINTEXT is unique in that it changes the tokenization. Everything in
			 * a document following the PLAINTEXT opening tag is interpreted as character
			 * data, meaning there are no more tags, comments, or anything. Because of
			 * this, it is the only element without a closing tag.
			 *
			 * Because of its unique role, it’s risky to leave in place because very few
			 * parsers are going to recognize the tag and properly switch modes for the
			 * rest of the document. Instead, the PLAINTEXT tag is removed and its content
			 * is re-written as an escaped text node.
			 *
			 * This changes the structure of the document, because no PLAINTEXT element
			 * will appear, and it won’t be possible to style its contents, but the element
			 * is discouraged anyway and should not be allowed from untrusted inputs.
			 */
			if ( 'PLAINTEXT' === $token_name && 'html' === $namespace && ! $is_closer ) {
				if ( $template_depth > 0 && ! isset( $this->allowed_html['template'] ) ) {
					break;
				}

				$text = substr( $this->html, $here->start + $here->length );

				$needs_special_newline = (
					strlen( $output ) === $special_newline_at &&
					1 === strspn( $text, "\n\r", 0, 1 )
				);

				if ( $needs_special_newline ) {
					$output .= "\n";
				}

				$output .= strtr(
					$text,
					array(
						"\x00" => "\u{FFFD}",
						"\r\n" => "\n",
						"\r"   => "\n",
						'<'    => '&lt;',
						'&'    => '&amp;',
						'>'    => '&gt;',
					)
				);

				break;
			}

			$is_in_text_integration_point = (
				$is_in_mathml_text_integration_point ||
				( ! $is_closer && $is_in_svg_html_integration_point )
			);

			$text = ( '#text' !== $token_type ) ? $this->get_modifiable_text() : '';

			/*
			 * Enter the foreign content and change the parsing namespace
			 * so that the parser recognizes real self-closing elements.
			 */
			$is_svg_or_math        = 'MATH' === $token_name || 'SVG' === $token_name;
			$has_self_closing_flag = ! $is_closer && $this->has_self_closing_flag();
			if ( $is_svg_or_math && ! $is_closer && 'html' === $namespace ) {
				$this->change_parsing_namespace( strtolower( $token_name ) );
				$namespace = $this->get_namespace();
			}

			if ( 'html' !== $namespace && '#tag' === $token_type ) {
				/*
				 * Ensure that only well-formed foreign content is allowed.
				 * Since un-balanced closing tags might implicitly close the
				 * open foreign-content element, these must be rejected.
				 */
				if ( $is_closer ) {
					$open_element = array_pop( $this->foreign_content_stack );
					if ( null === $open_element || $token_name !== $open_element ) {
						break;
					}

					if ( 'math' === $namespace && 'ANNOTATION-XML' === $open_element ) {
						--$this->math_annotation_xml_depth;
					}

					/*
					 * Reset the foreign content tracker so it doesn’t truncate
					 * unintentionally after foreign content has properly closed.
					 */
					if ( empty( $this->foreign_content_stack ) ) {
						$foreign_content_starts_at = PHP_INT_MAX;
					}
				} else {
					/*
					 * Track the opening of the last transition into foreign
					 * content so that it can be discarded when encountering
					 * tags that would require more substantial parsing.
					 */
					if ( empty( $this->foreign_content_stack ) ) {
						$foreign_content_starts_at = strlen( $output );
					}

					$this->foreign_content_stack[] = $token_name;

					if ( 'math' === $namespace && 'ANNOTATION-XML' === $token_name ) {
						++$this->math_annotation_xml_depth;
					}
				}
			}

			if ( 'TEMPLATE' === $token_name && 'html' === $namespace && ! $is_closer ) {
				++$template_depth;
				$this->template_column_groups[] = null;
			}

			$skip_token = (
				(
					$template_depth > 0 &&
					! isset( $this->allowed_html['template'] )
				) ||
				(
					! empty( $this->foreign_content_stack ) &&
					! isset( $this->allowed_html[ strtolower( $this->foreign_content_stack[0] ) ] )
				)
			);

			switch ( $token_type ) {
				case '#text':
					if ( $skip_token ) {
						break;
					}

					$text = self::normalize_text( 'data', $this->html, $here->start, $here->length );
					$text = str_replace( array( "\r\n", "\r" ), "\n", $text );

					/*
					 * A PRE or LISTING element consumes a leading newline even if stripped from the
					 * output, so detect and remove one, remembering the original leading newline.
					 */
					$special_newline = "\n";
					if ( $here->start === $input_special_newline_at ) {
						$starting_char  = $text[0] ?? '';
						$newline_length = 1;
						if ( '&' === $starting_char ) {
							$starting_char = WP_HTML_Decoder::read_character_reference( 'data', $text, 0, $newline_length );
						}

						if ( "\n" === $starting_char ) {
							$special_newline = substr( $text, 0, $newline_length );
							$text            = substr( $text, $newline_length );
						}
					}

					$text = ( 'html' === $namespace || $is_in_text_integration_point )
						? str_replace( "\x00", '', $text )
						: str_replace( "\x00", "\u{FFFD}", $text );

					if ( strlen( $output ) === $special_newline_at && strlen( $text ) > 0 ) {
						$starting_char = $text[0];
						if ( '&' === $starting_char ) {
							$starting_char = WP_HTML_Decoder::read_character_reference( 'data', $text );
						}

						if ( 1 === strspn( $starting_char, "\r\n", 0, 1 ) ) {
							$output .= $special_newline;
						}
					}

					$output .= $text;
					break;

				/*
				 * Untrusted sources should not be creating these kinds of tokens,
				 * so remove them entirely from the output.
				 */
				case '#doctype':
				case '#presumptuous-tag':
				case '#processing-instruction':
					break;

				/*
				 * It’s questionable whether these should be allowed through, but
				 * the legacy behavior supports it. Therefore, allow them as long
				 * as they don’t contain potentially confusing syntax characters.
				 */
				case '#funky-comment':
					if ( ! $skip_token && ! str_contains( $text, '<' ) ) {
						$output .= substr( $this->html, $here->start, $here->length );
					}
					break;

				/*
				 * `wp_kses()` runs iteratively on the content inside of these tokens,
				 * but the content is benign in a browser.
				 */
				case '#comment':
					if ( $skip_token ) {
						break;
					}

					/*
					 * There are several kinds of malformed HTML which are handled by interpreting
					 * them as HTML comments. For example, `<?>` is called a “bogus comment” by the
					 * HTML specification, but when loaded by a browser is equivalent to `<!--?-->`.
					 * In this way, interacting with the DOM via JavaScript differs from handling
					 * the textual representation of a page in PHP.
					 *
					 * Ignore these non-normative comment forms to protect downstream parsers which
					 * might not be expecting their kinds of syntax. This prevents mis-parses for
					 * code which over-simplifies HTML parsing.
					 */
					if ( WP_HTML_Tag_Processor::COMMENT_AS_HTML_COMMENT !== $this->get_comment_type() ) {
						break;
					}

					// Apply special filtering for block comment delimiters with JSON attributes.
					$comment = substr( $this->html, $here->start, $here->length );

					/*
					 * A comment like `<!-- notes --!>` still appears as a normative HTML comment,
					 * but as an incorrectly-closed comment. Ignore these as well, as part of only
					 * allowing normative comment contents.
					 */
					$was_incorrectly_closed = '!' === $comment[ strlen( $comment ) - 2 ];
					if ( $was_incorrectly_closed ) {
						break;
					}

					$block_processor = WP_Block_Factory::create_processor( $comment );
					if ( $block_processor->next_token() && ! $block_processor->is_html() ) {
						$block_type          = $block_processor->get_block_type();
						$implicit_block_type = str_starts_with( $block_type, 'core/' )
							? substr( $block_type, /* 'core/' */ 5 )
							: $block_type;

						switch ( $block_processor->get_delimiter_type() ) {
							// Track when blocks open and when they don’t self-close.
							case WP_Block_Processor::OPENER:
								$open_blocks[]    = $implicit_block_type;
								$open_blocks_at[] = strlen( $output );
								break;

							// Track when blocks close.
							case WP_Block_Processor::CLOSER:
								if ( empty( $open_blocks ) ) {
									break 2;
								}

								/*
								 * The default parser closes any open block, even when
								 * the names don’t match. Preserve this behavior here
								 * to avoid differences in sanitization and parsing.
								 */
								$closed_block    = array_pop( $open_blocks );
								$closed_block_at = array_pop( $open_blocks_at );

								if ( 'html' !== $namespace && $closed_block_at < $foreign_content_starts_at ) {
									$foreign_closed_blocks[] = $closed_block;
								}
						}

						// Filter block attributes for opening delimiters.
						$attributes = $block_processor->allocate_and_return_parsed_attributes();
						$voider     = WP_Block_Processor::VOID === $block_processor->get_delimiter_type() ? '/' : '';
						if ( $block_processor->opens_block() ) {
							if ( isset( $attributes ) ) {
								$attributes = WP_Blocks_Functions::filter_block_kses_value(
									$attributes,
									$this->specified_allowed_html,
									$this->allowed_protocols,
									array( 'blockName' => $block_type )
								);
							}
						}

						// Fully normalize all block delimiters: name, whitespace, attributes, flags.
						if ( WP_Block_Processor::CLOSER === $block_processor->get_delimiter_type() ) {
							$text = " /wp:{$implicit_block_type} ";
						} elseif ( ! empty( $attributes ) ) {
							$serialized_attributes = WP_Blocks_Functions::serialize_block_attributes( $attributes );

							$text = " wp:{$implicit_block_type} {$serialized_attributes} {$voider}";
						} else {
							$text = " wp:{$implicit_block_type} {$voider}";
						}
					}

					/*
					 * Legacy `wp_kses()` recursively calls itself on the contents of comments.
					 * Since comment content is not escaped, this changes the meaning of those
					 * comments when parsed. Still, code often expects to find tag-like syntax
					 * only when they are real tags. This legacy defect is preserved to avoid
					 * presenting content that downstream parsers might misinterpret as markup.
					 */
					$text = strtr( $text, array( '<' => '&lt;' ) );

					$output .= "<!--{$text}-->";
					break;

				/*
				 * True CDATA sections only exist within embedded SVG and MathML content,
				 * where they represent text data without any escaping. However, because
				 * parsers tend to vary on how to parse these, for untrusted inputs,
				 * rewrite all CDATA sections as normal escaped text.
				 */
				case '#cdata-section':
					if ( ! $skip_token ) {
						$output .= strtr(
							$text,
							array(
								"\x00" => "\u{FFFD}",
								'<'    => '&lt;',
								'&'    => '&amp;',
								'>'    => '&gt;',
							)
						);
					}

					break;

				case '#tag':
					/*
					 * Any failures inside foreign content should return the part of
					 * the post processed up until the entrance of the foreign content.
					 * This is necessary because it’s only inside foreign content that
					 * the self-closing flag indicates a self-closing element.
					 *
					 * While the HTML Processor can enter into SVG and MATH and track
					 * when they close, it’s substantially more complicated and requires
					 * considerable accounting. To avoid all of that, and to accept the
					 * kind of content that is nominal and safe, track only when the
					 * next tag _could_ lead to implicit changing of the parsing namespace
					 * or insertion mode.
					 */
					if (
						'html' !== $namespace &&
						$this->could_escape_foreign_content(
							$is_in_mathml_text_integration_point,
							$is_in_svg_html_integration_point
						)
					) {
						break 2;
					}

					if ( $skip_token ) {
						break;
					}

					$tag_name = strtolower( $token_name );

					// Skip unallowed elements by tag name
					if ( ! isset( $this->allowed_html[ $tag_name ] ) ) {
						break;
					}

					if ( $is_closer ) {
						$output .= "</{$tag_name}>";
						break;
					}

					$is_special_atomic_element = (
						'html' === $namespace &&
						in_array( $token_name, $special_atomic_elements, true )
					);

					// A browser ignores this start tag, so leave it out; its contents were parsed as markup.
					if (
						$is_special_atomic_element &&
						true !== $this->inserts_special_atomic_elements &&
						$token_name !== $this->inserts_special_atomic_elements
					) {
						break;
					}

					$expects_closer = ! (
						'html' === $namespace
							? ( WP_HTML_Processor::is_void( $token_name ) || $is_special_atomic_element )
							: $has_self_closing_flag
					);

					$self_closer = ( 'html' !== $namespace && $has_self_closing_flag ) ? ' /' : '';
					$closing_tag = $is_special_atomic_element ? "</{$tag_name}>" : '';

					$attribute_names    = $this->get_attribute_names_with_prefix( '' );
					$element_attributes = $this->allowed_html[ $tag_name ];

					// Check for required attributes.
					$required_attributes = array();
					if ( is_array( $element_attributes ) ) {
						foreach ( $element_attributes as $name => $spec ) {
							if ( true === ( $spec['required'] ?? false ) ) {
								$required_attributes[ $name ] = true;
							}
						}
					}

					/*
					 * Allow `data-*` attributes.
					 *
					 * When specifying `$allowed_html`, the attribute name should be set as
					 * `data-*` (not to be mixed with the HTML 4.0 `data` attribute, see
					 * https://www.w3.org/TR/html40/struct/objects.html#adef-data).
					 *
					 * Note: the attribute name should only contain `A-Za-z0-9_-` chars.
					 */
					if ( ! empty( $element_attributes['data-*'] ) ) {
						if ( is_array( $attribute_names ) ) {
							foreach ( $attribute_names as $name ) {
								if (
									1 === preg_match( '/^data-[a-z0-9_-]+$/', $name ) &&
									(
										! isset( $element_attributes[ $name ] ) ||
										'' === $element_attributes[ $name ]
									)
								) {
									$element_attributes[ $name ] = $element_attributes['data-*'];
								}
							}
						}

						unset( $element_attributes['data-*'] );
					}

					$tag_maker = WP_HTML_Factory::create_kses_processor(
						"<{$tag_name}{$self_closer}>{$closing_tag}",
						$this->specified_allowed_html,
						$this->allowed_html,
						$this->allowed_protocols,
						$this->uri_attributes
					);
					$tag_maker->change_parsing_namespace( $namespace );
					$tag_maker->next_token();
					if ( is_array( $attribute_names ) ) {
						foreach ( $attribute_names as $name ) {
							$spec = $element_attributes[ $name ] ?? null;

							// This attribute is not specified, thus not allowed. Skip it.
							if ( null === $spec || '' === $spec ) {
								continue;
							}

							/*
							 * An Interactivity API binding replaces an attribute value when the content
							 * is rendered, after KSES has checked it. Where KSES restricts attribute values
							 * on an element, only bindings of attributes it allows there with any value
							 * are kept.
							 */
							if (
								str_starts_with( $name, 'data-wp-bind--' ) &&
								WP_Kses_Functions::_wp_kses_directive_binds_value_restricted_attribute( $name, $this->allowed_html[ $tag_name ] )
							) {
								continue;
							}

							$raw_value   = $this->get_attribute( $name );
							$value       = is_string( $raw_value ) ? $raw_value : '';
							$given_value = $value;

							// Process the style attribute through CSS sanitization.
							if ( 'style' === $name ) {
								if ( ! is_string( $raw_value ) ) {
									continue;
								}

								$value = WP_Kses_Functions::safecss_filter_attr( $value );
								if ( '' === trim( $value ) ) {
									continue;
								}
							}

							$is_url_ish = in_array( strtolower( $name ), $this->uri_attributes, true );
							if ( $is_url_ish ) {
								$value = WP_Kses_Functions::wp_kses_bad_protocol( $value, $this->allowed_protocols );
							}

							/*
							 * Process the remaining attributes according to their policies.
							 *
							 * Non-array values for the attribute specification are assumed
							 * to be `true`, thus permitting the attribute.
							 */
							if ( is_array( $spec ) ) {
								foreach ( $spec as $property => $constraint ) {
									$vless = true === $raw_value ? 'y' : 'n';

									if ( ! WP_Kses_Functions::wp_kses_check_attr_val( $value, $vless, $property, $constraint ) ) {
										continue 2;
									}
								}
							}

							// All updates are enqueued as boolean placeholders.
							if ( ! $tag_maker->set_attribute( $name, true ) ) {
								continue;
							}

							$should_remain_true = true === $raw_value && '' === $value;

							if ( ! $should_remain_true ) {
								$lower_name = strtolower( $name );
								$escaped    = null;

								/*
								 * If the value did not change through sanitization, then preserve
								 * as much of the original escaping as possible.
								 *
								 * Fetch the original value by modifying it from the input string,
								 * reading the span, and then erasing the update.
								 */
								if (
									is_string( $raw_value ) &&
									$given_value === $value &&
									$this->set_attribute( $lower_name, true )
								) {
									$original     = $this->lexical_updates[ $lower_name ];
									$original_at  = $original->start;
									$original_end = $original->start + $original->length;
									unset( $this->lexical_updates[ $lower_name ] );

									// Assignment follows the first `=` not at the beginning of the attribute name.
									$equals_at = $original_at + 1 + strcspn( $this->html, '=', $original_at + 1, $original->length - 1 );
									if ( $equals_at < $original_end && 1 === strspn( $this->html, '"\'', $original_end - 1, 1 ) ) {
										// This might be a quoted attribute; find the opening quote.
										$quoting_at = $equals_at + 1 + strspn( $this->html, " \t\f\r\n", $equals_at + 1, $original_end - $equals_at - 1 );
										if ( $this->html[ $original_end - 1 ] === $this->html[ $quoting_at ] ) {
											$escaped = self::normalize_text( 'attribute', $this->html, $quoting_at + 1, $original_end - $quoting_at - 2 );
											$escaped = str_replace( "\r\n", "\n", $escaped );
											$escaped = str_replace( "\r", "\n", $escaped );
											$escaped = str_replace( "\x00", "\u{FFFD}", $escaped );
										}
									}
								}

								if ( ! isset( $escaped ) ) {
									$escaped = strtr(
										$value,
										array(
											"\r" => '&#xD;',
											'"'  => '&quot;',
											"'"  => '&apos;',
											'<'  => '&lt;',
											'&'  => '&amp;',
											'>'  => '&gt;',
											'['  => '&#x5B;',
											']'  => '&#x5D;',
										)
									);
								}

								$tag_maker->lexical_updates[ $lower_name ]->text = " {$lower_name}=\"{$escaped}\"";
							}

							unset( $required_attributes[ $name ] );
						}
					}

					$needs_special_newline = 'html' === $namespace && ( 'PRE' === $token_name || 'LISTING' === $token_name );

					if ( ! empty( $required_attributes ) ) {
						if ( ! $expects_closer ) {
							break;
						}

						/*
						 * Since this processor cannot track nesting of HTML elements
						 * generally, leave opening tags when required attributes are
						 * missing, but strip them of their attributes.
						 */
						$output .= "<{$tag_name}>";
						$this->note_written_start_tag( $token_name, $namespace );
						if ( $needs_special_newline ) {
							$special_newline_at = strlen( $output );
						}
						break;
					}

					if ( $is_special_atomic_element ) {
						switch ( $token_name ) {
							case 'IFRAME':
								/*
								 * IFRAME contents are ignored, so there is no reason to allow
								 * them from untrusted inputs.
								 */
								$tag_maker->set_modifiable_text( '' );
								break;

							case 'TEXTAREA':
							case 'TITLE':
								// Extract the raw text span via temporarily modifying the modifiable text.
								$this->set_modifiable_text( '' );
								$raw_text_bounds = $this->lexical_updates['modifiable text'];
								unset( $this->lexical_updates['modifiable text'] );

								$normalized_text = self::normalize_text( 'data', $this->html, $raw_text_bounds->start, $raw_text_bounds->length );
								$normalized_text = strtr(
									$normalized_text,
									array(
										"\x00" => "\u{FFFD}",
										"\r"   => '&#xD;',
									)
								);

								/*
								 * RCDATA nodes can be safely escaped, but this must be
								 * done after enqueuing the update to avoid double-escaping.
								 */
								$tag_maker->set_modifiable_text( '' );
								$tag_maker->lexical_updates['modifiable text']->text = $normalized_text;
								break;

							case 'NOEMBED':
							case 'NOFRAMES':
							case 'XMP':
								/*
								 * These elements are obsolete and their contents are not
								 * unescaped; therefore make a visual change to prevent
								 * downstream parsers from interpreting content as markup.
								 * The alternative is rejecting the elements entirely, which
								 * is the default behavior unless they are specifically allowed.
								 *
								 * Replacing angle brackets with U+27E8 and U+27E9 is a practical
								 * content degradation that will mostly preserve the contents
								 * perceptually while retaining as much as is safely possible.
								 */
								$text = strtr(
									$text,
									array(
										'<' => '⟨',
										'>' => '⟩',
									)
								);
								$tag_maker->set_modifiable_text( $text );
								break;

							default:
								if ( self::contains_a_block_delimiter( $text ) ) {
									/*
									 * Reject special atomic elements whose contents contain the syntax
									 * for a block comment delimiter to prevent accidental parses. There
									 * is no reliable way to escape their content, so rejecting it is a
									 * more fitting approach for untrusted inputs.
									 */
									$tag_maker->set_modifiable_text( '' );
								} else {
									// Otherwise consider the contents safe to pass through.
									$tag_maker->set_modifiable_text( $text );
								}
						}
					}

					$output .= $tag_maker->get_updated_html();
					$this->note_written_start_tag( $token_name, $namespace );
					if ( $needs_special_newline ) {
						$special_newline_at = strlen( $output );
					}

					break;
			}

			// Re-enter the HTML namespace.
			if ( 'html' !== $namespace ) {
				if ( $has_self_closing_flag ) {
					array_pop( $this->foreign_content_stack );

					if ( 'math' === $namespace && 'ANNOTATION-XML' === $token_name ) {
						--$this->math_annotation_xml_depth;
					}
				}

				if ( empty( $this->foreign_content_stack ) ) {
					$is_in_mathml_text_integration_point = false;
					$is_in_svg_html_integration_point    = false;
					$this->change_parsing_namespace( 'html' );
					$foreign_content_starts_at = PHP_INT_MAX;
					$foreign_closed_blocks     = array();
				} elseif ( '#tag' === $token_type && ! $has_self_closing_flag ) {
					switch ( $token_name ) {
						case 'MI':
						case 'MN':
						case 'MO':
						case 'MS':
						case 'MTEXT':
							$is_in_mathml_text_integration_point = ! $is_closer && 'math' === $namespace;
							break;

						case 'DESC':
						case 'FOREIGNOBJECT':
						case 'TITLE':
							$is_in_svg_html_integration_point = ! $is_closer && 'svg' === $namespace;
							break;
					}
				}
			}

			if ( 'TEMPLATE' === $token_name && $template_depth > 0 && $is_closer && 'html' === $namespace ) {
				--$template_depth;
				array_pop( $this->template_column_groups );
			}
		}

		/*
		 * While there might have been an incomplete token in the output stream,
		 * there is no need to render it to the output. They would disappear on
		 * their own in a browser if they ended the document, but here they do
		 * not end the document; instead, they are likely being inserted into an
		 * existing document, where the incomplete token might mess with the rest
		 * of the page’s HTML structure.
		 */

		$sanitized = substr( $output, 0, $foreign_content_starts_at );

		// Templates should be contained within blocks, so close them first.
		if ( $template_depth > 0 && isset( $this->allowed_html['template'] ) ) {
			$sanitized .= str_repeat( '</template>', $template_depth );
		}

		// Close any remaining-open blocks ensure isolation of block content.
		foreach ( $foreign_closed_blocks as $block_name ) {
			$sanitized .= "<!-- /wp:{$block_name} -->";
		}

		for ( $i = count( $open_blocks ) - 1; $i >= 0; $i-- ) {
			// Skip blocks that were opened when inside truncated foreign content.
			if ( $open_blocks_at[ $i ] >= $foreign_content_starts_at ) {
				continue;
			}

			$block_name = $open_blocks[ $i ];
			$sanitized .= "<!-- /wp:{$block_name} -->";
		}

		return $sanitized;
	}
}
