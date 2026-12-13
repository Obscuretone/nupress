<?php
/**
 * WordPress Updates screen view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
	<div class="wrap">
	<h1><?php _e( 'NuPress Updates' ); ?></h1>
	<p><?php _e( 'Updates may take several minutes to complete. If there is no feedback after 5 minutes, or if there are errors please refer to the Help section above.' ); ?></p>

	<?php
	if ( $selection_notice ) {
		WP_Functions_Functions::wp_admin_notice(
			$selection_notice,
			array( 'additional_classes' => array( 'error' ) )
		);
	}

	if ( 'deferred' === $translation_updates_status ) {
		WP_Functions_Functions::wp_admin_notice(
			__( 'The unchecked translation updates will remain available until you select them.' ),
			array(
				'type' => 'success',
			)
		);
	}

	echo '<h2 class="wp-current-version">';
	/* translators: Current version of WordPress. */
	printf( __( 'WordPress base version %s' ), WP_Formatting_Functions::esc_html( WP_Functions_Functions::wp_get_wp_version() ) );
	echo '</h2>';

	echo '<p class="update-last-checked">';

	printf(
		/* translators: 1: Date, 2: Time. */
		__( 'Last checked on %1$s at %2$s.' ),
		/* translators: Last update date format. See https://www.php.net/manual/datetime.format.php */
		WP_Functions_Functions::date_i18n( __( 'F j, Y' ), $last_update_check ),
		/* translators: Last update time format. See https://www.php.net/manual/datetime.format.php */
		WP_Functions_Functions::date_i18n( __( 'g:i a T' ), $last_update_check )
	);
	echo ' <a href="' . WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::self_admin_url( 'update-core.php?force-check=1' ) ) . '">' . __( 'Check again.' ) . '</a>';
	echo '</p>';

	if ( WP_Capabilities_Functions::current_user_can( 'update_core' ) ) {
		echo '<p>' . esc_html__( 'The core packages listed here come from WordPress.org. Installing one replaces NuPress files with WordPress files.' ) . '</p>';
		\core_auto_updates_settings();
		WP_Admin_Page_Update_Core_Functions::core_upgrade_preamble();
	}
	if ( WP_Capabilities_Functions::current_user_can( 'update_plugins' ) ) {
		WP_Admin_Page_Update_Core_Functions::list_plugin_updates();
	}
	if ( WP_Capabilities_Functions::current_user_can( 'update_themes' ) ) {
		WP_Admin_Page_Update_Core_Functions::list_theme_updates();
	}
	if ( WP_Capabilities_Functions::current_user_can( 'update_languages' ) ) {
		WP_Admin_Page_Update_Core_Functions::list_translation_updates();
	}

	/**
	 * Fires after the core, plugin, and theme update tables.
	 *
	 * @since 2.9.0
	 */
	do_action( 'core_upgrade_preamble' );
	echo '</div>';
