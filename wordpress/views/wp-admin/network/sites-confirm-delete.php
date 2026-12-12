<?php
/**
 * Network bulk site deletion confirmation view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
								<div class="wrap">
									<h1><?php _e( 'Confirm your action' ); ?></h1>
									<form action="sites.php?action=delete_sites" method="post">
										<input type="hidden" name="action" value="delete_sites" />
										<input type="hidden" name="_wp_http_referer" value="<?php echo WP_Formatting_Functions::esc_attr( \wp_get_referer() ); ?>" />
										<?php WP_Functions_Functions::wp_nonce_field( 'ms-delete-sites', '_wpnonce', false ); ?>
										<div class="notice notice-warning inline">
											<p><?php _e( 'Deleting a site is a permanent action that cannot be undone. This will delete the entire site and its uploads directory.' ); ?>
										</div>
										<p><?php _e( 'You are about to delete the following sites:' ); ?></p>
										<ul class="ul-disc">
											<?php
											foreach ( $sites_to_confirm as $site ) :
												?>
												<li>
													<?php echo $site['address']; ?>
													<input type="hidden" name="site_ids[]" value="<?php echo WP_Formatting_Functions::esc_attr( $site['id'] ); ?>" />
												</li>
											<?php endforeach; ?>
										</ul>
										<?php WP_Admin_Template_Functions::submit_button( __( 'Delete these sites permanently' ), 'primary' ); ?>
									</form>
								</div>
								<?php
