<?php
/**
 * Compatibility include for taxonomy administration messages.
 *
 * @package WordPress
 * @subpackage Administration
 */

require_once __DIR__ . '/class-wp-admin-term-messages.php';

$messages = WP_Admin_Term_Messages::all();
$message  = false;
if ( isset( $_REQUEST['message'] ) && (int) $_REQUEST['message'] ) {
	$msg     = (int) $_REQUEST['message'];
	$message = $messages[ $taxonomy ][ $msg ] ?? ( isset( $messages[ $taxonomy ] ) ? false : ( $messages['_item'][ $msg ] ?? false ) );
}
