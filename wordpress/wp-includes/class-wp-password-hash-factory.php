<?php
/**
 * Constructs legacy portable password hashers.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Password_Hash_Factory {
	public static function create_portable_hasher(): PasswordHash {
		require_once ABSPATH . WPINC . '/class-phpass.php';
		return new PasswordHash( 8, true );
	}
}
