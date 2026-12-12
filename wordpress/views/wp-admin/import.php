<?php
/**
 * Import administration view.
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
if ( ! empty( $invalid_importer ) ) :
	$importer_not_installed = '<strong>' . __( 'Error:' ) . '</strong> ' . sprintf(
		/* translators: %s: Importer slug. */
		__( 'The %s importer is invalid or is not installed.' ),
		'<strong>' . WP_Formatting_Functions::esc_html( $invalid_importer ) . '</strong>'
	);
	WP_Functions_Functions::wp_admin_notice(
		$importer_not_installed,
		array(
			'additional_classes' => array( 'error' ),
		)
	);
endif;
?>
<p><?php _e( 'If you have posts or comments in another system, WordPress can import those into this site. To get started, choose a system to import from below:' ); ?></p>

<?php

if ( empty( $importers ) ) {
	echo '<p>' . __( 'No importers are available.' ) . '</p>'; // TODO: Make more helpful.
} else {
	?>
<table class="widefat importers striped">

	<?php
	foreach ( $importers as $importer_id => $data ) {
		$plugin_slug         = '';
		$action              = '';
		$is_plugin_installed = false;

		if ( isset( $data['install'] ) ) {
			$plugin_slug = $data['install'];

			if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin_slug ) ) {
				// Looks like an importer is installed, but not active.
				$plugins = WP_Admin_Plugin_Functions::get_plugins( '/' . $plugin_slug );
				if ( ! empty( $plugins ) ) {
					$plugin_file = $plugin_slug . '/' . array_key_first( $plugins );
					$url         = WP_Functions_Functions::wp_nonce_url(
						\add_query_arg(
							array(
								'action' => 'activate',
								'plugin' => $plugin_file,
								'from'   => 'import',
							),
							WP_Link_Template_Functions::admin_url( 'plugins.php' )
						),
						'activate-plugin_' . $plugin_file
					);
					$action      = sprintf(
						'<a href="%s" aria-label="%s">%s</a>',
						WP_Formatting_Functions::esc_url( $url ),
						/* translators: %s: Importer name. */
						WP_Formatting_Functions::esc_attr( sprintf( __( 'Run %s' ), $data[0] ) ),
						__( 'Run Importer' )
					);

					$is_plugin_installed = true;
				}
			}

			if ( empty( $action ) ) {
				if ( WP_Functions_Functions::is_main_site() ) {
					$url    = WP_Functions_Functions::wp_nonce_url(
						\add_query_arg(
							array(
								'action' => 'install-plugin',
								'plugin' => $plugin_slug,
								'from'   => 'import',
							),
							WP_Link_Template_Functions::self_admin_url( 'update.php' )
						),
						'install-plugin_' . $plugin_slug
					);
					$action = sprintf(
						'<a href="%1$s" class="install-now" data-slug="%2$s" data-name="%3$s" aria-label="%4$s">%5$s</a>',
						WP_Formatting_Functions::esc_url( $url ),
						WP_Formatting_Functions::esc_attr( $plugin_slug ),
						WP_Formatting_Functions::esc_attr( $data[0] ),
						/* translators: %s: Importer name. */
						WP_Formatting_Functions::esc_attr( sprintf( _x( 'Install %s now', 'plugin' ), $data[0] ) ),
						_x( 'Install Now', 'plugin' )
					);
				} else {
					$action = sprintf(
						/* translators: %s: URL to Import screen on the main site. */
						__( 'This importer is not installed. Please install importers from <a href="%s">the main site</a>.' ),
						WP_Link_Template_Functions::get_admin_url( WP_Load_Functions::get_current_network_id(), 'import.php' )
					);
				}
			}
		} else {
			$url    = \add_query_arg(
				array(
					'import' => $importer_id,
				),
				WP_Link_Template_Functions::self_admin_url( 'admin.php' )
			);
			$action = sprintf(
				'<a href="%1$s" aria-label="%2$s">%3$s</a>',
				WP_Formatting_Functions::esc_url( $url ),
				/* translators: %s: Importer name. */
				WP_Formatting_Functions::esc_attr( sprintf( __( 'Run %s' ), $data[0] ) ),
				__( 'Run Importer' )
			);

			$is_plugin_installed = true;
		}

		if ( ! $is_plugin_installed && WP_Functions_Functions::is_main_site() ) {
			$url     = \add_query_arg(
				array(
					'tab'       => 'plugin-information',
					'plugin'    => $plugin_slug,
					'from'      => 'import',
					'TB_iframe' => 'true',
					'width'     => 600,
					'height'    => 550,
				),
				WP_Link_Template_Functions::network_admin_url( 'plugin-install.php' )
			);
			$action .= sprintf(
				' | <a href="%1$s" class="thickbox open-plugin-details-modal" aria-label="%2$s">%3$s</a>',
				WP_Formatting_Functions::esc_url( $url ),
				/* translators: %s: Importer name. */
				WP_Formatting_Functions::esc_attr( sprintf( __( 'More information about %s' ), $data[0] ) ),
				__( 'Details' )
			);
		}

		echo "
			<tr class='importer-item'>
				<td class='import-system'>
					<span class='importer-title'>{$data[0]}</span>
					<span class='importer-action'>{$action}</span>
				</td>
				<td class='desc'>
					<span class='importer-desc'>{$data[1]}</span>
				</td>
			</tr>";
	}
	?>
</table>
	<?php
}

if ( WP_Capabilities_Functions::current_user_can( 'install_plugins' ) ) {
	echo '<p>' . sprintf(
		/* translators: %s: URL to Add Plugins screen. */
		__( 'If the importer you need is not listed, <a href="%s">search the plugin directory</a> to see if an importer is available.' ),
		WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::network_admin_url( 'plugin-install.php?tab=search&type=tag&s=importer' ) )
	) . '</p>';
}

/**
 * Fires at the end of the Import screen.
 *
 * @since 6.8.0
 */
do_action( 'import_filters' );
?>

</div>

<?php
WP_Admin_File_Functions::wp_print_request_filesystem_credentials_modal();
WP_Admin_Update_Functions::wp_print_admin_notice_templates();

require_once ABSPATH . 'wp-admin/admin-footer.php';
