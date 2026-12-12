<?php
/**
 * Implements functions declared in setup-config.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Setup_Config_Functions {
	/** @see setup_config_display_header() */
	public static function setup_config_display_header( $body_classes = array() ) {
		$body_classes   = (array) $body_classes;
		$body_classes[] = 'wp-core-ui';
		$body_classes[] = 'admin-color-modern';

		if ( \is_rtl() ) {
			$body_classes[] = 'rtl';
		}

		header( 'Content-Type: text/html; charset=utf-8' );
		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/setup-config-header.php',
			array( 'body_classes' => $body_classes )
		);
		$response->send(); WP_General_Template_Functions::wp_admin_css( 'install', true ); ?>
</head>
<body class="<?php echo implode( ' ', $body_classes ); ?>">
<p id="logo"><?php _e( 'WordPress' ); ?></p>
	<?php
	}
}
