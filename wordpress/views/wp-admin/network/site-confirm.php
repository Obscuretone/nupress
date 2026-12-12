<?php
/**
 * Network site action confirmation view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
			<div class="wrap">
				<h1><?php _e( 'Confirm your action' ); ?></h1>
				<form action="sites.php?action=<?php echo WP_Formatting_Functions::esc_attr( $site_action ); ?>" method="post">
					<input type="hidden" name="action" value="<?php echo WP_Formatting_Functions::esc_attr( $site_action ); ?>" />
					<input type="hidden" name="id" value="<?php echo WP_Formatting_Functions::esc_attr( $id ); ?>" />
					<input type="hidden" name="_wp_http_referer" value="<?php echo WP_Formatting_Functions::esc_attr( \wp_get_referer() ); ?>" />
					<?php WP_Functions_Functions::wp_nonce_field( $site_action . '_' . $id, '_wpnonce', false ); ?>
					<?php
					if ( 'deleteblog' === $site_action ) {
						$submit = __( 'Delete this site permanently' );
						?>
						<div class="notice notice-warning inline">
							<p><?php _e( 'Deleting a site is a permanent action that cannot be undone. This will delete the entire site and its uploads directory.' ); ?>
						</div>
						<?php
					} elseif ( 'archiveblog' === $site_action ) {
						?>
						<div class="notice notice-warning inline">
							<p><?php _e( 'Archiving a site makes the site unavailable to its users and visitors. This is a reversible action.' ); ?>
						</div>
						<?php
					} elseif ( 'deactivateblog' === $site_action ) {
						?>
						<div class="notice notice-warning inline">
							<p><?php _e( 'Flagging a site for deletion makes the site unavailable to its users and visitors. This is a reversible action. A super admin can permanently delete the site at a later date.' ); ?>
						</div>
						<?php
					}
					?>
					<p><?php printf( $confirmation_message, "<strong>{$site_address}</strong>" ); ?></p>
					<?php WP_Admin_Template_Functions::submit_button( $submit, 'primary' ); ?>
				</form>
			</div>
		<?php
