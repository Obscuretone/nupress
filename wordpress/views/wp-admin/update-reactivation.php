<?php
/**
 * Plugin reactivation status view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( $success ) {
	echo '<p>' . __( 'Plugin reactivated successfully.' ) . '</p>';
}
if ( $failure ) {
	echo '<p>' . __( 'Plugin failed to reactivate due to a fatal error.' ) . '</p>';
}
