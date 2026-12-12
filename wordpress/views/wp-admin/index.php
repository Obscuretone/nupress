<?php
/**
 * Dashboard administration view.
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

	<?php
	if ( null !== $reminder_message ) :
		WP_Functions_Functions::wp_admin_notice(
			$reminder_message,
			array(
				'type'        => 'success',
				'dismissible' => true,
			)
		);
	endif;
	?>

<?php
if ( WP_Plugin_Functions::has_action( 'welcome_panel' ) && WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) ) :
	$classes = 'welcome-panel';

	$option = (int) WP_User_Functions::get_user_meta( WP_User_Functions::get_current_user_id(), 'show_welcome_panel', true );
	// 0 = hide, 1 = toggled to show or single site creator, 2 = multisite site owner.
	$hide = ( 0 === $option || ( 2 === $option && wp_get_current_user()->user_email !== \get_option( 'admin_email' ) ) );
	if ( $hide ) {
		$classes .= ' hidden';
	}
	?>

	<div id="welcome-panel" class="<?php echo WP_Formatting_Functions::esc_attr( $classes ); ?>">
		<?php WP_Functions_Functions::wp_nonce_field( 'welcome-panel-nonce', 'welcomepanelnonce', false ); ?>
		<a class="welcome-panel-close" href="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( '?welcome=0' ) ); ?>" aria-label="<?php esc_attr_e( 'Dismiss the welcome panel' ); ?>"><?php _e( 'Dismiss' ); ?></a>
		<?php
		/**
		 * Fires when adding content to the welcome panel on the admin dashboard.
		 *
		 * To remove the default welcome panel, use remove_action():
		 *
		 *     remove_action( 'welcome_panel', 'wp_welcome_panel' );
		 *
		 * @since 3.5.0
		 */
		do_action( 'welcome_panel' );
		?>
	</div>
<?php endif; ?>

	<div id="dashboard-widgets-wrap">
	<?php WP_Admin_Dashboard_Functions::wp_dashboard(); ?>
	</div><!-- dashboard-widgets-wrap -->

</div><!-- wrap -->

<?php
WP_Admin_Dashboard_Functions::wp_print_community_events_templates();

require_once ABSPATH . 'wp-admin/admin-footer.php';
