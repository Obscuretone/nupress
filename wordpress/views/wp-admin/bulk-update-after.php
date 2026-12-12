<?php
/**
 * Bulk update progress result view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo '</p></div>';
if ( $failed ) {
	if ( $error ) {
		$after_error_message = sprintf( $strings['skin_update_failed_error'], $title, '<strong>' . $error . '</strong>' );
	} else {
		$after_error_message = sprintf( $strings['skin_update_failed'], $title );
	}
	WP_Functions_Functions::wp_admin_notice(
		$after_error_message,
		array(
			'additional_classes' => array( 'error' ),
		)
	);

	$js_function = <<<'JS'
		( selector ) => {
			jQuery( selector ).show();
		}
		JS;
	WP_Script_Loader_Functions::wp_print_inline_script_tag(
		sprintf(
			'( %s )( %s );',
			$js_function,
			WP_Functions_Functions::wp_json_encode( '#progress-' . $current, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES )
		)
	);
}
if ( $completed ) {
	if ( ! $error ) {
		echo '<div class="updated js-update-details" data-update-details="progress-' . WP_Formatting_Functions::esc_attr( $current ) . '">' .
			'<p>' . sprintf( $strings['skin_update_successful'], $title ) .
			' <button type="button" class="hide-if-no-js button-link js-update-details-toggle" aria-expanded="false">' . __( 'More details.' ) . '<span class="dashicons dashicons-arrow-down" aria-hidden="true"></span></button>' .
			'</p></div>';
	}

	$js_function = <<<'JS'
		( selector ) => {
			jQuery( selector ).hide();
		}
		JS;
	WP_Script_Loader_Functions::wp_print_inline_script_tag(
		sprintf(
			'( %s )( %s );',
			$js_function,
			WP_Functions_Functions::wp_json_encode( '.waiting-' . $current, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES )
		)
	);
}
