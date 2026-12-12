<?php
/**
 * Network setup administration view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="wrap">
<h1><?php echo WP_Formatting_Functions::esc_html( $title ); ?></h1>

<?php
if ( $show_configuration ) {
	\network_step2( $errors );
} else {
	\network_step1( $errors );
}
?>
</div>

<?php require_once ABSPATH . 'wp-admin/admin-footer.php'; ?>
