<?php
/**
 * Network database upgrade view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo '<div class="wrap">';
echo '<h1>' . __( 'Upgrade Network' ) . '</h1>';

if ( null !== $next_offset ) {
	if ( empty( $completed_sites ) ) {
		echo '<p>' . __( 'All done!' ) . '</p>';
	} else {
		echo '<ul>';
		foreach ( $completed_sites as $site ) {
			echo '<li>' . WP_Formatting_Functions::esc_html( $site['url'] ) . '</li>';
			echo $site['hook_output']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output from upgrade hooks.
		}
		if ( $upgrade_failed ) {
			return;
		}
		echo '</ul>';
		?><p><?php _e( 'If your browser does not start loading the next page automatically, click this link:' ); ?> <a class="button" href="upgrade.php?action=upgrade&amp;n=<?php echo (int) $next_offset; ?>"><?php _e( 'Next Sites' ); ?></a></p>
		<script>
		<!--
		function nextpage() {
			location.href = "upgrade.php?action=upgrade&n=<?php echo (int) $next_offset; ?>";
		}
		setTimeout( "nextpage()", 250 );
		//-->
		</script>
		<?php
	}
} else {
	if ( $db_update_required ) :
		?>
		<h2><?php _e( 'Database Update Required' ); ?></h2>
		<p><?php _e( 'WordPress has been updated! Next and final step is to individually upgrade the sites in your network.' ); ?></p>
	<?php endif; ?>

	<p><?php _e( 'The database update process may take a little while, so please be patient.' ); ?></p>
	<p><a class="button button-primary" href="upgrade.php?action=upgrade"><?php _e( 'Upgrade Network' ); ?></a></p>
	<?php
	/**
	 * Fires before the footer on the network upgrade screen.
	 *
	 * @since MU (3.0.0)
	 */
	do_action( 'wpmu_upgrade_page' );
}
?>
</div>

<?php require_once ABSPATH . 'wp-admin/admin-footer.php'; ?>
