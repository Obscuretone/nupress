<?php
/**
 * Bulk update progress opening view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

printf( '<h2>' . $heading . ' <span class="spinner waiting-' . $current . '"></span></h2>', $title, $current, $count );
$js_function = <<<'JS'
	( selector ) => {
		jQuery( selector ).css( 'display', 'inline-block' );
	}
	JS;
WP_Script_Loader_Functions::wp_print_inline_script_tag(
	sprintf(
		'( %s )( %s );',
		$js_function,
		WP_Functions_Functions::wp_json_encode( '.waiting-' . $current, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES )
	)
);
// This progress messages div gets moved via JavaScript when clicking on "More details.".
echo '<div class="update-messages hide-if-js" id="progress-' . WP_Formatting_Functions::esc_attr( $current ) . '"><p>';
