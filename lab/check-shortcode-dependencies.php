<?php

require '/var/www/html/wp-load.php';

$shortcodes = array();
WP_Shortcodes_Functions::add_shortcode( $shortcodes, 'nupress_injected', static fn () => 'injected output' );
$input = '<span title="[nupress_injected]">[nupress_injected]</span>';
$result = WP_Shortcodes_Functions::do_shortcode( $shortcodes, $input );

if ( '<span title="injected output">injected output</span>' !== $result
	|| ! WP_Shortcodes_Functions::has_shortcode( $shortcodes, $input, 'nupress_injected' )
	|| shortcode_exists( 'nupress_injected' ) ) {
	throw new RuntimeException( 'Shortcode rendering fell back to the application registry.' );
}

echo "PASS shortcode detection and rendering use the injected registry.\n";
