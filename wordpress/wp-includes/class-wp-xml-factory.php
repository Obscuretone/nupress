<?php
/**
 * Constructs native XML and DOM objects used by core.
 *
 * @package WordPress
 */

/** @internal */
final class WP_XML_Factory {
	public static function create_document(): DOMDocument {
		return new DOMDocument();
	}

	public static function create_xpath( DOMDocument $document ): DOMXPath {
		return new DOMXPath( $document );
	}

	public static function create_element( string $xml ): SimpleXMLElement {
		return new SimpleXMLElement( $xml );
	}
}
