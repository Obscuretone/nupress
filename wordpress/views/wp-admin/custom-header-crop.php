<?php
/**
 * Classic custom header crop form view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>

<div class="wrap">
<h1><?php _e( 'Crop Header Image' ); ?></h1>

<form method="post" action="<?php echo WP_Formatting_Functions::esc_url( \add_query_arg( 'step', 3 ) ); ?>">
	<p class="hide-if-no-js"><?php _e( 'Choose the part of the image you want to use as your header.' ); ?></p>
	<p class="hide-if-js"><strong><?php _e( 'You need JavaScript to choose a part of the image.' ); ?></strong></p>

	<div id="crop_image" style="position: relative">
		<img src="<?php echo WP_Formatting_Functions::esc_url( $url ); ?>" id="upload" width="<?php echo WP_Formatting_Functions::esc_attr( $width ); ?>" height="<?php echo WP_Formatting_Functions::esc_attr( $height ); ?>" alt="" />
	</div>

	<input type="hidden" name="x1" id="x1" value="0" />
	<input type="hidden" name="y1" id="y1" value="0" />
	<input type="hidden" name="width" id="width" value="<?php echo WP_Formatting_Functions::esc_attr( $width ); ?>" />
	<input type="hidden" name="height" id="height" value="<?php echo WP_Formatting_Functions::esc_attr( $height ); ?>" />
	<input type="hidden" name="attachment_id" id="attachment_id" value="<?php echo WP_Formatting_Functions::esc_attr( $attachment_id ); ?>" />
	<input type="hidden" name="oitar" id="oitar" value="<?php echo WP_Formatting_Functions::esc_attr( $oitar ); ?>" />
		<?php if ( $from_media_library ) { ?>
	<input type="hidden" name="create-new-attachment" value="true" />
	<?php } ?>
		<?php WP_Functions_Functions::wp_nonce_field( 'custom-header-crop-image' ); ?>

	<p class="submit">
		<?php WP_Admin_Template_Functions::submit_button( __( 'Crop and Publish' ), 'primary', 'submit', false ); ?>
		<?php
		if ( 1 === $oitar
			&& ( \current_theme_supports( 'custom-header', 'flex-height' )
				|| \current_theme_supports( 'custom-header', 'flex-width' ) )
		) {
			WP_Admin_Template_Functions::submit_button( __( 'Skip Cropping, Publish Image as Is' ), '', 'skip-cropping', false );
		}
		?>
	</p>
</form>
</div>
		<?php
