<?php
/**
 * Implements functions declared in capabilities.php.
 *
 * @package WordPress
 */

class WP_Capabilities_Functions {
	/** @see get_role() */
	public static function get_role( $role ) {
		return wp_roles()->get_role( $role );
	}

	/** @see add_role() */
	public static function add_role( $role, $display_name, $capabilities = array() ) {
		if ( empty( $role ) ) {
			return null;
		}

		return wp_roles()->add_role( $role, $display_name, $capabilities );
	}

	/** @see remove_role() */
	public static function remove_role( $role ) {
		wp_roles()->remove_role( $role );
	}

	/** @see get_super_admins() */
	public static function get_super_admins() {
		global $super_admins;

		return $super_admins ?? get_site_option( 'site_admins', array( 'admin' ) );
	}

	/** @see is_super_admin() */
	public static function is_super_admin( $user_id = false ) {
		if ( ! $user_id ) {
			$user = wp_get_current_user();
		} else {
			$user = get_userdata( $user_id );
		}

		if ( ! $user || ! $user->exists() ) {
			return false;
		}

		if ( is_multisite() ) {
			$super_admins = get_super_admins();
			if ( is_array( $super_admins ) && in_array( $user->user_login, $super_admins, true ) ) {
				return true;
			}
		} elseif ( $user->has_cap( 'delete_users' ) ) {
			return true;
		}

		return false;
	}

	/** @see grant_super_admin() */
	public static function grant_super_admin( $user_id ) {
		// If global super_admins override is defined, there is nothing to do here.
		if ( isset( $GLOBALS['super_admins'] ) || ! is_multisite() ) {
			return false;
		}

		/**
		 * Fires before the user is granted Super Admin privileges.
		 *
		 * @since 3.0.0
		 *
		 * @param int $user_id ID of the user that is about to be granted Super Admin privileges.
		 */
		do_action( 'grant_super_admin', $user_id );

		// Directly fetch site_admins instead of using get_super_admins().
		$super_admins = get_site_option( 'site_admins', array( 'admin' ) );

		$user = get_userdata( $user_id );
		if ( $user && ! in_array( $user->user_login, $super_admins, true ) ) {
			$super_admins[] = $user->user_login;
			update_site_option( 'site_admins', $super_admins );

			/**
			 * Fires after the user is granted Super Admin privileges.
			 *
			 * @since 3.0.0
			 *
			 * @param int $user_id ID of the user that was granted Super Admin privileges.
			 */
			do_action( 'granted_super_admin', $user_id );
			return true;
		}
		return false;
	}

	/** @see revoke_super_admin() */
	public static function revoke_super_admin( $user_id ) {
		// If global super_admins override is defined, there is nothing to do here.
		if ( isset( $GLOBALS['super_admins'] ) || ! is_multisite() ) {
			return false;
		}

		/**
		 * Fires before the user's Super Admin privileges are revoked.
		 *
		 * @since 3.0.0
		 *
		 * @param int $user_id ID of the user Super Admin privileges are being revoked from.
		 */
		do_action( 'revoke_super_admin', $user_id );

		// Directly fetch site_admins instead of using get_super_admins().
		$super_admins = get_site_option( 'site_admins', array( 'admin' ) );

		$user = get_userdata( $user_id );
		if ( $user ) {
			$key = array_search( $user->user_login, $super_admins, true );
			if ( false !== $key ) {
				unset( $super_admins[ $key ] );
				update_site_option( 'site_admins', $super_admins );

				/**
				 * Fires after the user's Super Admin privileges are revoked.
				 *
				 * @since 3.0.0
				 *
				 * @param int $user_id ID of the user Super Admin privileges were revoked from.
				 */
				do_action( 'revoked_super_admin', $user_id );
				return true;
			}
		}
		return false;
	}

	/** @see wp_maybe_grant_install_languages_cap() */
	public static function wp_maybe_grant_install_languages_cap( $allcaps ) {
		if ( ! empty( $allcaps['update_core'] ) || ! empty( $allcaps['install_plugins'] ) || ! empty( $allcaps['install_themes'] ) ) {
			$allcaps['install_languages'] = true;
		}

		return $allcaps;
	}

	/** @see wp_maybe_grant_resume_extensions_caps() */
	public static function wp_maybe_grant_resume_extensions_caps( $allcaps ) {
		// Even in a multisite, regular administrators should be able to resume plugins.
		if ( ! empty( $allcaps['activate_plugins'] ) ) {
			$allcaps['resume_plugins'] = true;
		}

		// Even in a multisite, regular administrators should be able to resume themes.
		if ( ! empty( $allcaps['switch_themes'] ) ) {
			$allcaps['resume_themes'] = true;
		}

		return $allcaps;
	}

	/** @see wp_maybe_grant_site_health_caps() */
	public static function wp_maybe_grant_site_health_caps( $allcaps, $caps, $args, $user ) {
		if ( ! empty( $allcaps['install_plugins'] ) && ( ! is_multisite() || is_super_admin( $user->ID ) ) ) {
			$allcaps['view_site_health_checks'] = true;
		}

		return $allcaps;
	}
}
