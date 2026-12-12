<?php
/**
 * Constructs the oEmbed client, controller, and XML objects.
 *
 * @package WordPress
 */

/** @internal */
final class WP_oEmbed_Factory {
	public static function create_client(): WP_oEmbed {
		return new WP_oEmbed();
	}

	public static function create_controller(): WP_oEmbed_Controller {
		return new WP_oEmbed_Controller( _wp_compose_instance_dependencies( array( 'wp_embed', 'wp_scripts' ) ) );
	}

	public static function create_document(): DOMDocument {
		return new DOMDocument();
	}

	public static function create_xml_result(): stdClass {
		return new stdClass();
	}

	public static function create_xml(): SimpleXMLElement {
		return new SimpleXMLElement( '<oembed></oembed>' );
	}
}
