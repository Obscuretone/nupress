<?php
/**
 * Plugin editor empty state.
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
		WP_Functions_Functions::wp_admin_notice(
			__( 'No plugins are currently available.' ),
			array(
				'id'                 => 'message',
				'additional_classes' => array( 'error' ),
			)
		);
		?>
	</div>
	<?php
	require_once ABSPATH . 'wp-admin/admin-footer.php';
