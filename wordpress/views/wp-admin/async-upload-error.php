<?php
/**
 * Asynchronous upload error notice.
 *
 * @package WordPress
 * @subpackage Administration
 */

	$button_unique_id     = uniqid( 'dismiss-' );
	$error_description_id = uniqid( 'error-description-' );
	$message              = sprintf(
		'%s <strong>%s</strong><br />%s',
		sprintf(
			'<button type="button" id="%1$s" class="dismiss button-link" aria-describedby="%2$s">%3$s</button>',
			WP_Formatting_Functions::esc_attr( $button_unique_id ),
			WP_Formatting_Functions::esc_attr( $error_description_id ),
			__( 'Dismiss' )
		),
		sprintf(
			/* translators: %s: Name of the file that failed to upload. */
			__( '&#8220;%s&#8221; has failed to upload.' ),
			WP_Formatting_Functions::esc_html( $filename )
		),
		WP_Formatting_Functions::esc_html( $error_message )
	);

	WP_Functions_Functions::wp_admin_notice(
		$message,
		array(
			'id'                 => $error_description_id,
			'additional_classes' => array( 'error-div', 'error' ),
			'paragraph_wrap'     => false,
		)
	);

	$speak_message = sprintf(
		/* translators: %s: Name of the file that failed to upload. */
		__( '%s has failed to upload.' ),
		$filename
	);

	$js_function = <<<'JS'
		/**
		 * Announces the upload failure and wires up its dismiss button.
		 *
		 * @param {JQueryStatic} $                   The jQuery object.
		 * @param {Object}       args                PHP exports.
		 * @param {string}       args.speakMessage   Message announced to assistive technology.
		 * @param {string}       args.buttonSelector Selector for the notice's dismiss button.
		 * @return {void}
		 */
		( $, { speakMessage, buttonSelector } ) => {
			setTimeout( () => wp.a11y.speak( speakMessage ), 1500 );
			$( buttonSelector ).on( 'click', function () {
				$( this )
					.parents( 'div.media-item' )
					.slideUp( 200, function () {
						$( this ).remove();
						wp.a11y.speak( wp.i18n.__( 'Error dismissed.' ) );
						$( '#plupload-browse-button' ).trigger( 'focus' );
					} );
			} );
		}
	JS;
	WP_Script_Loader_Functions::wp_print_inline_script_tag(
		sprintf(
			'( %s )( jQuery, %s )',
			$js_function,
			WP_Functions_Functions::wp_json_encode(
				array(
					'speakMessage'   => $speak_message,
					'buttonSelector' => 'button#' . $button_unique_id,
				),
				JSON_HEX_TAG | JSON_UNESCAPED_SLASHES
			)
		)
	);
