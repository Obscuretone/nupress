<?php
/**
 * Attachment editor fields and preview.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
	<div class="wp_attachment_holder wp-clearfix">
	<?php

		if ( $is_image ) :
			$open_style     = '';
			$not_open_style = '';

			if ( $open ) {
				$open_style = ' style="display:none"';
			} else {
				$not_open_style = ' style="display:none"';
			}

			?>
		<div class="imgedit-response" id="imgedit-response-<?php echo $attachment_id; ?>"></div>

		<div<?php echo $open_style; ?> class="wp_attachment_image wp-clearfix" id="media-head-<?php echo $attachment_id; ?>">
			<p id="thumbnail-head-<?php echo $attachment_id; ?>"><img class="thumbnail" src="<?php echo WP_Link_Template_Functions::set_url_scheme( $thumb_url[0] ); ?>" style="max-width:100%" alt="" /></p>
			<p><?php echo $image_edit_button; ?></p>
		</div>
		<div<?php echo $not_open_style; ?> class="image-editor" id="image-editor-<?php echo $attachment_id; ?>">
		<?php

			if ( $open ) {
				WP_Admin_Image_Edit_Functions::wp_image_editor( $attachment_id );
			}

			?>
		</div>
		<?php
		elseif ( $is_audio ) :

			echo WP_Media_Functions::wp_audio_shortcode( array( 'src' => $att_url ) );

		elseif ( $is_video ) :

			echo \wp_video_shortcode( $video_attributes );

		elseif ( isset( $thumb_url[0] ) ) :
			?>
		<div class="wp_attachment_image wp-clearfix" id="media-head-<?php echo $attachment_id; ?>">
			<p id="thumbnail-head-<?php echo $attachment_id; ?>">
				<img class="thumbnail" src="<?php echo WP_Link_Template_Functions::set_url_scheme( $thumb_url[0] ); ?>" style="max-width:100%" alt="" />
			</p>
		</div>
		<?php

		else :

			/**
			 * Fires when an attachment type can't be rendered in the edit form.
			 *
			 * @since 4.6.0
			 *
			 * @param WP_Post $post A post object.
			 */
			do_action( 'wp_edit_form_attachment_display', $post );

		endif;

		?>
	</div>
	<div class="wp_attachment_details edit-form-section">
	<?php if ( str_starts_with( $post->post_mime_type, 'image' ) ) : ?>
		<p class="attachment-alt-text">
			<label for="attachment_alt"><strong><?php _e( 'Alternative Text' ); ?></strong></label><br />
			<textarea class="widefat" name="_wp_attachment_image_alt" id="attachment_alt" aria-describedby="alt-text-description"><?php echo WP_Formatting_Functions::esc_attr( $alt_text ); ?></textarea>
		</p>
		<p class="attachment-alt-text-description" id="alt-text-description">
		<?php

			printf(
				/* translators: 1: Link to tutorial, 2: Additional link attributes, 3: Accessibility text. */
				__( '<a href="%1$s" %2$s>Learn how to describe the purpose of the image%3$s</a>. Leave empty if the image is purely decorative.' ),
				/* translators: Localized tutorial, if one exists. W3C Web Accessibility Initiative link has list of existing translations. */
				WP_Formatting_Functions::esc_url( __( 'https://www.w3.org/WAI/tutorials/images/decision-tree/' ) ),
				'target="_blank"',
				sprintf(
					'<span class="screen-reader-text"> %s</span><span aria-hidden="true" class="dashicons dashicons-external"></span>',
					/* translators: Hidden accessibility text. */
					__( '(opens in a new tab)' )
				)
			);

			?>
		</p>
	<?php endif; ?>

		<p>
			<label for="attachment_caption"><strong>
				<?php
					if ( WP_Post_Functions::wp_attachment_is( 'image', $post ) ) {
						esc_html_e( 'Image Caption' );
					} else {
						esc_html_e( 'Short Description' );
					}
					?>
			</strong></label><br />
			<textarea class="widefat" name="excerpt" id="attachment_caption"><?php echo $post->post_excerpt; ?></textarea>
		</p>

	<?php

		$quicktags_settings = array( 'buttons' => 'strong,em,link,block,del,ins,img,ul,ol,li,code,close' );
		$editor_args        = array(
			'textarea_name' => 'content',
			'textarea_rows' => 5,
			'media_buttons' => false,
			/**
			 * Filters the TinyMCE argument for the media description field on the attachment details screen.
			 *
			 * @since 6.6.0
			 *
			 * @param bool $tinymce Whether to activate TinyMCE in media description field. Default false.
			 */
			'tinymce'       => apply_filters( 'activate_tinymce_for_media_description', false ),
			'quicktags'     => $quicktags_settings,
		);

		?>

	<label for="attachment_content" class="attachment-content-description"><strong><?php _e( 'Description' ); ?></strong>
	<?php

		if ( preg_match( '#^(audio|video)/#', $post->post_mime_type ) ) {
			echo ': ' . __( 'Displayed on attachment pages.' );
		}

		?>
	</label>
	<?php WP_General_Template_Functions::wp_editor( WP_Formatting_Functions::format_to_edit( $post->post_content ), 'attachment_content', $editor_args ); ?>

	</div>
	<?php

		$extras = WP_Admin_Media_Functions::get_compat_media_markup( $post->ID );
		echo $extras['item'];
		echo '<input type="hidden" id="image-edit-context" value="edit-attachment" />' . "\n";
