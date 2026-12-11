<?php
/**
 * Server-side file upload handler from wp-plupload or other asynchronous upload methods.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( isset( $_REQUEST['action'] ) && 'upload-attachment' === $_REQUEST['action'] ) {
	define( 'DOING_AJAX', true );
}

if ( ! defined( 'WP_ADMIN' ) ) {
	define( 'WP_ADMIN', true );
}

/** Load WordPress Bootstrap */
require_once dirname( __DIR__ ) . '/wp-load.php';

require_once ABSPATH . 'wp-admin/admin.php';

header( 'Content-Type: text/plain; charset=' . WP_Option_Functions::get_option( 'blog_charset' ) );

if ( isset( $_REQUEST['action'] ) && 'upload-attachment' === $_REQUEST['action'] ) {
	WP_Admin_Ajax_Actions_Functions::register_legacy_functions();

	WP_Functions_Functions::send_nosniff_header();
	WP_Functions_Functions::nocache_headers();

	WP_Admin_Ajax_Actions_Functions::wp_ajax_upload_attachment();
	die( '0' );
}

if ( ! WP_Capabilities_Functions::current_user_can( 'upload_files' ) ) {
	WP_Functions_Functions::wp_die( __( 'Sorry, you are not allowed to upload files.' ) );
}

// Just fetch the detail form for that attachment.
if ( isset( $_REQUEST['attachment_id'] ) && (int) $_REQUEST['attachment_id'] && $_REQUEST['fetch'] ) {
	$id   = (int) $_REQUEST['attachment_id'];
	$post = WP_Post_Functions::get_post( $id );
	if ( 'attachment' !== $post->post_type ) {
		WP_Functions_Functions::wp_die( __( 'Invalid post type.' ) );
	}

	switch ( $_REQUEST['fetch'] ) {
		case 3:
			?>
			<div class="media-item-wrapper">
				<div class="attachment-details">
					<?php
					$thumb_url = WP_Media_Functions::wp_get_attachment_image_src( $id, 'thumbnail', true );
					if ( $thumb_url ) {
						echo '<img class="pinkynail" src="' . WP_Formatting_Functions::esc_url( $thumb_url[0] ) . '" alt="" />';
					}

					// Title shouldn't ever be empty, but use filename just in case.
					$file     = WP_Post_Functions::get_attached_file( $post->ID );
					$file_url = WP_Post_Functions::wp_get_attachment_url( $post->ID );
					$title    = $post->post_title ? $post->post_title : WP_Formatting_Functions::wp_basename( $file );
					?>
					<div class="filename new">
						<span class="media-list-title word-wrap-break-word"><strong><?php echo WP_Formatting_Functions::esc_html( WP_Formatting_Functions::wp_html_excerpt( $title, 60, '&hellip;' ) ); ?></strong></span>
						<span class="media-list-subtitle word-wrap-break-word"><?php echo WP_Formatting_Functions::esc_html( WP_Formatting_Functions::wp_basename( $file ) ); ?></span>
						<div class="attachment-tools">
							<?php
							if ( WP_Capabilities_Functions::current_user_can( 'edit_post', $id ) ) {
								echo '<a class="edit-attachment" href="' . WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_edit_post_link( $id ) ) . '">' . _x( 'Edit', 'media item' ) . '</a>';
							} else {
								echo '<span class="edit-attachment">' . _x( 'Success', 'media item' ) . '</span>';
							}
							?>
							<span class="media-item-copy-container copy-to-clipboard-container edit-attachment">
								<button type="button" class="button button-small copy-attachment-url"
									data-clipboard-text="<?php echo WP_Formatting_Functions::esc_url( $file_url ); ?>"
								><?php _e( 'Copy URL to clipboard' ); ?></button>
								<span class="success hidden" aria-hidden="true"><?php _e( 'Copied!' ); ?></span>
							</span>
						</div>
					</div>
				</div>
			</div>
			<?php
			break;
		case 2:
			WP_Plugin_Functions::add_filter( 'attachment_fields_to_edit', 'media_single_attachment_fields_to_edit', 10, 2 );
			echo WP_Admin_Media_Functions::get_media_item(
				$id,
				array(
					'send'   => false,
					'delete' => true,
				)
			);
			break;
		default:
			WP_Plugin_Functions::add_filter( 'attachment_fields_to_edit', 'media_post_single_attachment_fields_to_edit', 10, 2 );
			echo WP_Admin_Media_Functions::get_media_item( $id );
			break;
	}
	exit;
}

check_admin_referer( 'media-form' );

$post_id = 0;
if ( isset( $_REQUEST['post_id'] ) ) {
	$post_id = WP_Load_Functions::absint( $_REQUEST['post_id'] );
	if ( ! WP_Post_Functions::get_post( $post_id ) || ! WP_Capabilities_Functions::current_user_can( 'edit_post', $post_id ) ) {
		$post_id = 0;
	}
}

$id = WP_Admin_Media_Functions::media_handle_upload( 'async-upload', $post_id );
if ( WP_Load_Functions::is_wp_error( $id ) ) {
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
			WP_Formatting_Functions::esc_html( $_FILES['async-upload']['name'] )
		),
		WP_Formatting_Functions::esc_html( $id->get_error_message() )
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
		$_FILES['async-upload']['name']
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
	exit;
}

if ( $_REQUEST['short'] ) {
	// Short form response - attachment ID only.
	echo $id;
} else {
	// Long form response - big chunk of HTML.
	$type = $_REQUEST['type'];

	/**
	 * Filters the returned ID of an uploaded attachment.
	 *
	 * The dynamic portion of the hook name, `$type`, refers to the attachment type.
	 *
	 * Possible hook names include:
	 *
	 *  - `async_upload_audio`
	 *  - `async_upload_file`
	 *  - `async_upload_image`
	 *  - `async_upload_video`
	 *
	 * @since 2.5.0
	 *
	 * @param int $id Uploaded attachment ID.
	 */
	echo apply_filters( "async_upload_{$type}", $id );
}
