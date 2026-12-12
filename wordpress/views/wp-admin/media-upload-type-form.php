<?php
/**
 * Legacy media upload form.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
	<form enctype="multipart/form-data" method="post" action="<?php echo WP_Formatting_Functions::esc_url( $form_action_url ); ?>" class="<?php echo $form_class; ?>" id="<?php echo $type; ?>-form">
		<?php WP_Admin_Template_Functions::submit_button( '', 'hidden', 'save', false ); ?>
	<input type="hidden" name="post_id" id="post_id" value="<?php echo (int) $post_id; ?>" />
		<?php WP_Functions_Functions::wp_nonce_field( 'media-form' ); ?>

	<h3 class="media-title"><?php _e( 'Add media files from your computer' ); ?></h3>

	<?php \media_upload_form( $errors ); ?>

	<?php
		WP_Script_Loader_Functions::wp_print_inline_script_tag(
			<<<'JS'
			jQuery( function ( $ ) {
			var preloaded = $( '.media-item.preloaded' );
			if ( preloaded.length > 0 ) {
				preloaded.each( function () {
					prepareMediaItem( { id: this.id.replace( /[^0-9]/g, '' ) }, '' );
				} );
			}
			updateMediaForm();
		} );
		JS
		);
		?>
	<div id="media-items">
	<?php

		if ( $id ) {
			if ( ! WP_Load_Functions::is_wp_error( $id ) ) {
				\add_filter( 'attachment_fields_to_edit', 'media_post_single_attachment_fields_to_edit', 10, 2 );
				echo WP_Admin_Media_Functions::get_media_items( $wp_dependency_wp_the_query, $redir_tab, $request_get, $request_parameters, $wp_request_post, $id, $errors );
			} else {
				echo '<div id="media-upload-error">' . WP_Formatting_Functions::esc_html( $id->get_error_message() ) . '</div></div>';
				exit;
			}
		}

		?>
	</div>

	<p class="savebutton ml-submit">
		<?php WP_Admin_Template_Functions::submit_button( __( 'Save all changes' ), '', 'save', false ); ?>
	</p>
	</form>
	<?php
