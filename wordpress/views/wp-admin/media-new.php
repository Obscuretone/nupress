<?php
/**
 * Upload Media administration view.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="wrap">
	<h1><?php echo WP_Formatting_Functions::esc_html( $title ); ?></h1>

	<form enctype="multipart/form-data" method="post" action="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'media-new.php' ) ); ?>" class="<?php echo WP_Formatting_Functions::esc_attr( $form_class ); ?>" id="file-form">

	<?php \media_upload_form(); ?>

	<script>
	var post_id = <?php echo WP_Load_Functions::absint( $post_id ); ?>, shortform = 3;
	</script>
	<input type="hidden" name="post_id" id="post_id" value="<?php echo WP_Load_Functions::absint( $post_id ); ?>" />
	<?php WP_Functions_Functions::wp_nonce_field( 'media-form' ); ?>
	<div id="media-items" class="hide-if-no-js"></div>
	</form>
</div>

<?php
require_once ABSPATH . 'wp-admin/admin-footer.php';
