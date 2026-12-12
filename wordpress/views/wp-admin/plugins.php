<?php
/**
 * Installed Plugins administration view.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


if ( ! empty( $invalid ) ) {
	foreach ( $invalid as $plugin_file => $error ) {
		$deactivated_message = sprintf(
			/* translators: 1: Plugin file, 2: Error message. */
			__( 'The plugin %1$s has been deactivated due to an error: %2$s' ),
			'<code>' . WP_Formatting_Functions::esc_html( $plugin_file ) . '</code>',
			WP_Formatting_Functions::esc_html( $error->get_error_message() )
		);
		WP_Functions_Functions::wp_admin_notice(
			$deactivated_message,
			array(
				'id'                 => 'message',
				'additional_classes' => array( 'error' ),
			)
		);
	}
}

// Used by wp_admin_notice() updated notices.
$updated_notice_args = array(
	'id'                 => 'message',
	'additional_classes' => array( 'updated' ),
	'dismissible'        => true,
);
if ( isset( $list_query['error'] ) ) {

	if ( isset( $list_query['main'] ) ) {
		$errmsg = __( 'You cannot delete a plugin while it is active on the main site.' );
	} elseif ( isset( $list_query['charsout'] ) ) {
		$errmsg = sprintf(
			/* translators: %d: Number of characters. */
			_n(
				'The plugin generated %d character of <strong>unexpected output</strong> during activation.',
				'The plugin generated %d characters of <strong>unexpected output</strong> during activation.',
				$list_query['charsout']
			),
			$list_query['charsout']
		);
		$errmsg .= ' ' . __( 'If you notice &#8220;headers already sent&#8221; messages, problems with syndication feeds or other issues, try deactivating or removing this plugin.' );
	} elseif ( 'resuming' === $list_query['error'] ) {
		$errmsg = __( 'Plugin could not be resumed because it triggered a <strong>fatal error</strong>.' );
	} else {
		$errmsg = __( 'Plugin could not be activated because it triggered a <strong>fatal error</strong>.' );
	}

	if ( ! isset( $list_query['main'] ) && ! isset( $list_query['charsout'] )
		&& isset( $list_query['_error_nonce'] ) && wp_verify_nonce( $list_query['_error_nonce'], 'plugin-activation-error_' . $plugin )
	) {
		$iframe_url = \add_query_arg(
			array(
				'action'   => 'error_scrape',
				'plugin'   => urlencode( $plugin ),
				'_wpnonce' => urlencode( $list_query['_error_nonce'] ),
			),
			WP_Link_Template_Functions::admin_url( 'plugins.php' )
		);

		$errmsg .= '<iframe style="border:0" width="100%" height="70px" src="' . WP_Formatting_Functions::esc_url( $iframe_url ) . '"></iframe>';
	}

	WP_Functions_Functions::wp_admin_notice(
		$errmsg,
		array(
			'id'                 => 'message',
			'additional_classes' => array( 'error' ),
		)
	);

} elseif ( isset( $list_query['deleted'] ) ) {
	$delete_result = $consume_delete_result();

	if ( WP_Load_Functions::is_wp_error( $delete_result ) ) {
		$plugin_not_deleted_message = sprintf(
			/* translators: %s: Error message. */
			__( 'Plugin could not be deleted due to an error: %s' ),
			WP_Formatting_Functions::esc_html( $delete_result->get_error_message() )
		);
		WP_Functions_Functions::wp_admin_notice(
			$plugin_not_deleted_message,
			array(
				'id'                 => 'message',
				'additional_classes' => array( 'error' ),
				'dismissible'        => true,
			)
		);
	} else {
		if ( 1 === (int) $list_query['deleted'] ) {
			$plugins_deleted_message = __( 'The selected plugin has been deleted.' );
		} else {
			$plugins_deleted_message = __( 'The selected plugins have been deleted.' );
		}
		WP_Functions_Functions::wp_admin_notice( $plugins_deleted_message, $updated_notice_args );
	}
} elseif ( isset( $list_query['activate'] ) ) {
	WP_Functions_Functions::wp_admin_notice( __( 'Plugin activated.' ), $updated_notice_args );
} elseif ( isset( $list_query['activate-multi'] ) ) {
	WP_Functions_Functions::wp_admin_notice( __( 'Selected plugins activated.' ), $updated_notice_args );
} elseif ( isset( $list_query['deactivate'] ) ) {
	WP_Functions_Functions::wp_admin_notice( __( 'Plugin deactivated.' ), $updated_notice_args );
} elseif ( isset( $list_query['deactivate-multi'] ) ) {
	WP_Functions_Functions::wp_admin_notice( __( 'Selected plugins deactivated.' ), $updated_notice_args );
} elseif ( isset( $list_query['resume'] ) ) {
	WP_Functions_Functions::wp_admin_notice( __( 'Plugin resumed.' ), $updated_notice_args );
} elseif ( isset( $list_query['enabled-auto-update'] ) ) {
	WP_Functions_Functions::wp_admin_notice( __( 'Plugin will be auto-updated.' ), $updated_notice_args );
} elseif ( isset( $list_query['disabled-auto-update'] ) ) {
	WP_Functions_Functions::wp_admin_notice( __( 'Plugin will no longer be auto-updated.' ), $updated_notice_args );
} elseif ( isset( $list_query['enabled-auto-update-multi'] ) ) {
	WP_Functions_Functions::wp_admin_notice( __( 'Selected plugins will be auto-updated.' ), $updated_notice_args );
} elseif ( isset( $list_query['disabled-auto-update-multi'] ) ) {
	WP_Functions_Functions::wp_admin_notice( __( 'Selected plugins will no longer be auto-updated.' ), $updated_notice_args );
}
?>

<?php WP_Plugin_Dependencies::display_admin_notice_for_unmet_dependencies(); ?>
<?php WP_Plugin_Dependencies::display_admin_notice_for_circular_dependencies(); ?>
<div class="wrap">
<h1 class="wp-heading-inline">
<?php
echo WP_Formatting_Functions::esc_html( $title );
?>
</h1>

<?php
if ( ( ! WP_Load_Functions::is_multisite() || \is_network_admin() ) && WP_Capabilities_Functions::current_user_can( 'install_plugins' ) ) {
	?>
	<a href="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::self_admin_url( 'plugin-install.php' ) ); ?>" class="page-title-action"><?php echo esc_html__( 'Add Plugin' ); ?></a>
	<?php
}

if ( strlen( $s ) ) {
	echo '<span class="subtitle">';
	printf(
		/* translators: %s: Search query. */
		__( 'Search results for: %s' ),
		'<strong>' . WP_Formatting_Functions::esc_html( urldecode( $s ) ) . '</strong>'
	);
	echo '</span>';
}
?>

<hr class="wp-header-end">

<?php
/**
 * Fires before the plugins list table is rendered.
 *
 * This hook also fires before the plugins list table is rendered in the Network Admin.
 *
 * Please note: The 'active' portion of the hook name does not refer to whether the current
 * view is for active plugins, but rather all plugins actively-installed.
 *
 * @since 3.0.0
 *
 * @param array[] $plugins_all An array of arrays containing information on all installed plugins.
 */
do_action( 'pre_current_active_plugins', $plugins['all'] );
?>

<?php $wp_list_table->views(); ?>

<form class="search-form search-plugins" method="get">
<?php $wp_list_table->search_box( __( 'Search installed plugins' ), 'plugin' ); ?>
</form>

<form method="post" id="bulk-action-form">

<input type="hidden" name="plugin_status" value="<?php echo WP_Formatting_Functions::esc_attr( $status ); ?>" />
<input type="hidden" name="paged" value="<?php echo WP_Formatting_Functions::esc_attr( $page ); ?>" />

<?php $wp_list_table->display(); ?>
</form>

	<span class="spinner"></span>
</div>

<?php
WP_Admin_File_Functions::wp_print_request_filesystem_credentials_modal();
WP_Admin_Update_Functions::wp_print_admin_notice_templates();
WP_Admin_Update_Functions::wp_print_update_row_templates();

require_once ABSPATH . 'wp-admin/admin-footer.php';
