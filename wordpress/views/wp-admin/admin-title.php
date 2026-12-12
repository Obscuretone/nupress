<?php
/**
 * WordPress administration document title.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<title><?php echo WP_Formatting_Functions::esc_html( $admin_title ); ?></title>
<?php
