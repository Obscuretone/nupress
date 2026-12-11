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

		if ( is_rtl() ) {
			$body_classes[] = 'rtl';
		}

		header( 'Content-Type: text/html; charset=utf-8' );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<meta name="robots" content="noindex,nofollow" />
	<title><?php _e( 'WordPress &rsaquo; Setup Configuration File' ); ?></title>
	<?php wp_admin_css( 'install', true ); ?>
</head>
<body class="<?php echo implode( ' ', $body_classes ); ?>">
<p id="logo"><?php _e( 'WordPress' ); ?></p>
	<?php
	}
}
