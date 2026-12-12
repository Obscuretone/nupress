<?php
/**
 * Handles plugin and theme upgrader actions.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Update_Page_Controller {
	public function __construct( private Closure $check_referer ) {}

	public function bulk_selection( string $kind, array &$query, array &$post ): array {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_' . $kind ) ) {
			if ( 'themes' === $kind ) {
				\wp_die( __( 'Sorry, you are not allowed to update themes for this site.' ) );
			}
			\wp_die( __( 'Sorry, you are not allowed to update plugins for this site.' ) );
		}

		($this->check_referer)( 'bulk-update-' . $kind );
		if ( isset( $query[ $kind ] ) ) {
			$items = explode( ',', stripslashes( $query[ $kind ] ) );
		} else {
			$items = (array) ( $post['checked'] ?? array() );
		}

		return array_map( 'urldecode', $items );
	}

	public function bulk_upgrade_context( string $kind, array $items ): array {
		$action = 'themes' === $kind ? 'update-selected-themes' : 'update-selected';
		$url    = 'update.php?action=' . $action . '&amp;' . $kind . '=' . urlencode( implode( ',', $items ) );

		return array( $url, 'bulk-update-' . $kind );
	}

	public function bulk_upgrade( string $kind, array $items, $url, $nonce ): void {
		$theme_update = 'themes' === $kind;
		$skin = WP_Upgrader_Factory::create_skin(
			$theme_update ? Bulk_Theme_Upgrader_Skin::class : Bulk_Plugin_Upgrader_Skin::class,
			compact( 'nonce', 'url' )
		);
		$upgrader = $theme_update ? WP_Upgrader_Factory::create_theme_upgrader( $skin ) : WP_Upgrader_Factory::create_plugin_upgrader( $skin );
		$upgrader->bulk_upgrade( $items );
	}

	public function reactivate_plugin( &$plugin, array &$query ): bool {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_plugins' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to update plugins for this site.' ) );
		}

		($this->check_referer)( 'activate-plugin_' . $plugin );
		if ( ! isset( $query['failure'] ) && ! isset( $query['success'] ) ) {
			wp_redirect( WP_Link_Template_Functions::admin_url( 'update.php?action=activate-plugin&failure=true&plugin=' . urlencode( $plugin ) . '&_wpnonce=' . $query['_wpnonce'] ) );
			\activate_plugin( $plugin, '', ! empty( $query['networkwide'] ), true );
			wp_redirect( WP_Link_Template_Functions::admin_url( 'update.php?action=activate-plugin&success=true&plugin=' . urlencode( $plugin ) . '&_wpnonce=' . $query['_wpnonce'] ) );
			return true;
		}

		return false;
	}

	public function authorize_plugin_upgrade( &$plugin ): void {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_plugins' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to update plugins for this site.' ) );
		}

		($this->check_referer)( 'upgrade-plugin_' . $plugin );
	}

	public function upgrade_plugin( &$plugin, &$title ): void {
		$nonce = 'upgrade-plugin_' . $plugin;
		$url   = 'update.php?action=upgrade-plugin&plugin=' . urlencode( $plugin );

		$upgrader = WP_Upgrader_Factory::create_plugin_upgrader(
			WP_Upgrader_Factory::create_skin( Plugin_Upgrader_Skin::class, compact( 'title', 'nonce', 'url', 'plugin' ) )
		);
		$upgrader->upgrade( $plugin );
	}

	public function authorize_theme_upgrade( &$theme ): void {
		if ( ! WP_Capabilities_Functions::current_user_can( 'update_themes' ) ) {
			\wp_die( __( 'Sorry, you are not allowed to update themes for this site.' ) );
		}

		($this->check_referer)( 'upgrade-theme_' . $theme );
	}

	public function upgrade_theme( &$theme, &$title ): void {
		$nonce = 'upgrade-theme_' . $theme;
		$url   = 'update.php?action=upgrade-theme&theme=' . urlencode( $theme );

		$upgrader = WP_Upgrader_Factory::create_theme_upgrader(
			WP_Upgrader_Factory::create_skin( Theme_Upgrader_Skin::class, compact( 'title', 'nonce', 'url', 'theme' ) )
		);
		$upgrader->upgrade( $theme );
	}

	public function plugin_installation( &$plugin ) {
	if ( ! WP_Capabilities_Functions::current_user_can( 'install_plugins' ) ) {
		\wp_die( __( 'Sorry, you are not allowed to install plugins on this site.' ) );
	}

	WP_Admin_Plugin_Install_Functions::register_legacy_functions(); // For plugins_api().

	($this->check_referer)( 'install-plugin_' . $plugin );
	$api = WP_Admin_Plugin_Install_Functions::plugins_api(
		'plugin_information',
		array(
			'slug'   => $plugin,
			'fields' => array(
				'sections' => false,
			),
		)
	);

	if ( WP_Load_Functions::is_wp_error( $api ) ) {
		\wp_die( $api );
	}

		return $api;
	}

	public function install_plugin( &$plugin, &$api, &$title, array &$query ): void {
	/* translators: %s: Plugin name and version. */
	$title = sprintf( __( 'Installing Plugin: %s' ), $api->name . ' ' . $api->version );
	$nonce = 'install-plugin_' . $plugin;
	$url   = 'update.php?action=install-plugin&plugin=' . urlencode( $plugin );
	if ( isset( $query['from'] ) ) {
		$url .= '&from=' . urlencode( stripslashes( $query['from'] ) );
	}

	$type = 'web'; // Install plugin type, From Web or an Upload.

	$upgrader = WP_Upgrader_Factory::create_plugin_upgrader(
		WP_Upgrader_Factory::create_plugin_installer_skin( compact( 'title', 'url', 'nonce', 'plugin', 'api' ) )
	);
	$upgrader->install( $api->download_link );
	}

	public function prepare_plugin_upload( array &$files ) {
	if ( ! WP_Capabilities_Functions::current_user_can( 'upload_plugins' ) ) {
		\wp_die( __( 'Sorry, you are not allowed to install plugins on this site.' ) );
	}

	($this->check_referer)( 'plugin-upload' );

	if ( isset( $files['pluginzip']['name'] ) && ! str_ends_with( strtolower( $files['pluginzip']['name'] ), '.zip' ) ) {
		\wp_die( __( 'Only .zip archives may be uploaded.' ) );
	}

	return WP_Upgrader_Factory::create_file_upload( 'pluginzip', 'package' );
	}

	public function upload_plugin( &$file_upload, &$title, array &$query ): void {
	/* translators: %s: File name. */
	$title = sprintf( __( 'Installing plugin from uploaded file: %s' ), WP_Formatting_Functions::esc_html( basename( $file_upload->filename ) ) );
	$nonce = 'plugin-upload';
	$url   = \add_query_arg( array( 'package' => $file_upload->id ), 'update.php?action=upload-plugin' );
	$type  = 'upload'; // Install plugin type, From Web or an Upload.

	$overwrite = isset( $query['overwrite'] ) ? WP_Formatting_Functions::sanitize_text_field( $query['overwrite'] ) : '';
	$overwrite = in_array( $overwrite, array( 'update-plugin', 'downgrade-plugin' ), true ) ? $overwrite : '';

	$upgrader = WP_Upgrader_Factory::create_plugin_upgrader(
		WP_Upgrader_Factory::create_plugin_installer_skin( compact( 'type', 'title', 'nonce', 'url', 'overwrite' ) )
	);
	$result   = $upgrader->install( $file_upload->package, array( 'overwrite_package' => $overwrite ) );

	if ( $result ) {
		$file_upload->cleanup();
	}
	}

	public function cancel_plugin_upload( array &$query ): void {
	if ( ! WP_Capabilities_Functions::current_user_can( 'upload_plugins' ) ) {
		\wp_die( __( 'Sorry, you are not allowed to install plugins on this site.' ) );
	}

	($this->check_referer)( 'plugin-upload-cancel-overwrite' );

	// Make sure the attachment still exists, or File_Upload_Upgrader will call wp_die()
	// that shows a generic "Please select a file" error.
	if ( ! empty( $query['package'] ) ) {
		$attachment_id = (int) $query['package'];

		if ( \get_post( $attachment_id ) ) {
			$file_upload = WP_Upgrader_Factory::create_file_upload( 'pluginzip', 'package' );
			$file_upload->cleanup();
		}
	}
	}

	public function theme_installation( &$theme ) {
	if ( ! WP_Capabilities_Functions::current_user_can( 'install_themes' ) ) {
		\wp_die( __( 'Sorry, you are not allowed to install themes on this site.' ) );
	}

	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php'; // For themes_api().

	($this->check_referer)( 'install-theme_' . $theme );
	$api = WP_Admin_Theme_Functions::themes_api(
		'theme_information',
		array(
			'slug'   => $theme,
			'fields' => array(
				'sections' => false,
				'tags'     => false,
			),
		)
	); // Save on a bit of bandwidth.

	if ( WP_Load_Functions::is_wp_error( $api ) ) {
		\wp_die( $api );
	}

		return $api;
	}

	public function install_theme( &$theme, &$plugin, &$api, &$title ): void {
	/* translators: %s: Theme name and version. */
	$title = sprintf( __( 'Installing Theme: %s' ), $api->name . ' ' . $api->version );
	$nonce = 'install-theme_' . $theme;
	$url   = 'update.php?action=install-theme&theme=' . urlencode( $theme );
	$type  = 'web'; // Install theme type, From Web or an Upload.

	$upgrader = WP_Upgrader_Factory::create_theme_upgrader(
		WP_Upgrader_Factory::create_skin( Theme_Installer_Skin::class, compact( 'title', 'url', 'nonce', 'plugin', 'api' ) )
	);
	$upgrader->install( $api->download_link );
	}

	public function prepare_theme_upload( array &$files ) {
	if ( ! WP_Capabilities_Functions::current_user_can( 'upload_themes' ) ) {
		\wp_die( __( 'Sorry, you are not allowed to install themes on this site.' ) );
	}

	($this->check_referer)( 'theme-upload' );

	if ( isset( $files['themezip']['name'] ) && ! str_ends_with( strtolower( $files['themezip']['name'] ), '.zip' ) ) {
		\wp_die( __( 'Only .zip archives may be uploaded.' ) );
	}

	return WP_Upgrader_Factory::create_file_upload( 'themezip', 'package' );
	}

	public function upload_theme( &$file_upload, &$title, array &$query ): void {
	/* translators: %s: File name. */
	$title = sprintf( __( 'Installing theme from uploaded file: %s' ), WP_Formatting_Functions::esc_html( basename( $file_upload->filename ) ) );
	$nonce = 'theme-upload';
	$url   = \add_query_arg( array( 'package' => $file_upload->id ), 'update.php?action=upload-theme' );
	$type  = 'upload'; // Install theme type, From Web or an Upload.

	$overwrite = isset( $query['overwrite'] ) ? WP_Formatting_Functions::sanitize_text_field( $query['overwrite'] ) : '';
	$overwrite = in_array( $overwrite, array( 'update-theme', 'downgrade-theme' ), true ) ? $overwrite : '';

	$upgrader = WP_Upgrader_Factory::create_theme_upgrader(
		WP_Upgrader_Factory::create_skin( Theme_Installer_Skin::class, compact( 'type', 'title', 'nonce', 'url', 'overwrite' ) )
	);
	$result   = $upgrader->install( $file_upload->package, array( 'overwrite_package' => $overwrite ) );

	if ( $result ) {
		$file_upload->cleanup();
	}
	}

	public function cancel_theme_upload( array &$query ): void {
	if ( ! WP_Capabilities_Functions::current_user_can( 'upload_themes' ) ) {
		\wp_die( __( 'Sorry, you are not allowed to install themes on this site.' ) );
	}

	($this->check_referer)( 'theme-upload-cancel-overwrite' );

	// Make sure the attachment still exists, or File_Upload_Upgrader will call wp_die()
	// that shows a generic "Please select a file" error.
	if ( ! empty( $query['package'] ) ) {
		$attachment_id = (int) $query['package'];

		if ( \get_post( $attachment_id ) ) {
			$file_upload = WP_Upgrader_Factory::create_file_upload( 'themezip', 'package' );
			$file_upload->cleanup();
		}
	}
	}
}
