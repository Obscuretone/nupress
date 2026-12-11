<?php
/**
 * Implements functions declared in update.php.
 *
 * @package WordPress
 */

class WP_Update_Functions {
	/** @see wp_get_translation_updates() */
	public static function wp_get_translation_updates() {
		$updates    = array();
		$transients = array(
			'update_core'    => 'core',
			'update_plugins' => 'plugin',
			'update_themes'  => 'theme',
		);

		foreach ( $transients as $transient => $type ) {
			$transient = get_site_transient( $transient );

			if ( empty( $transient->translations ) ) {
				continue;
			}

			foreach ( $transient->translations as $translation ) {
				$updates[] = (object) $translation;
			}
		}

		return $updates;
	}

	/** @see wp_get_translation_update_id() */
	public static function wp_get_translation_update_id( $update ) {
		$update = (object) $update;

		return md5(
			wp_json_encode(
				array(
					'type'     => $update->type ?? '',
					'slug'     => $update->slug ?? '',
					'language' => $update->language ?? '',
					'version'  => $update->version ?? '',
				)
			)
		);
	}

	/** @see wp_get_translation_updates_by_id() */
	public static function wp_get_translation_updates_by_id( $updates = null ) {
		if ( null === $updates ) {
			$updates = wp_get_translation_updates();
		}

		$translation_updates = array();

		foreach ( (array) $updates as $update ) {
			$translation_updates[ wp_get_translation_update_id( $update ) ] = (object) $update;
		}

		return $translation_updates;
	}

	/** @see wp_get_deferred_translation_updates() */
	public static function wp_get_deferred_translation_updates( $updates = null ) {
		$stored_updates = get_site_option( 'deferred_translation_updates', array() );

		if ( ! is_array( $stored_updates ) ) {
			return array();
		}

		$deferred_updates = array();

		foreach ( $stored_updates as $stored_update ) {
			if ( ! is_array( $stored_update ) ) {
				continue;
			}

			$stored_update = (object) array(
				'type'     => $stored_update['type'] ?? '',
				'slug'     => $stored_update['slug'] ?? '',
				'language' => $stored_update['language'] ?? '',
				'version'  => $stored_update['version'] ?? '',
			);

			$deferred_updates[ wp_get_translation_update_id( $stored_update ) ] = (array) $stored_update;
		}

		if ( null !== $updates ) {
			$deferred_updates = array_intersect_key( $deferred_updates, wp_get_translation_updates_by_id( $updates ) );
		}

		return $deferred_updates;
	}

	/** @see wp_is_translation_update_deferred() */
	public static function wp_is_translation_update_deferred( $update, $deferred_updates = null ) {
		if ( null === $deferred_updates ) {
			$deferred_updates = wp_get_deferred_translation_updates();
		}

		return isset( $deferred_updates[ wp_get_translation_update_id( $update ) ] );
	}

	/** @see wp_set_deferred_translation_updates() */
	public static function wp_set_deferred_translation_updates( $updates ) {
		$deferred_updates = array();

		foreach ( (array) $updates as $update ) {
			$update = (object) $update;

			$translation_update = array(
				'type'     => $update->type ?? '',
				'slug'     => $update->slug ?? '',
				'language' => $update->language ?? '',
				'version'  => $update->version ?? '',
			);

			$deferred_updates[ wp_get_translation_update_id( $translation_update ) ] = $translation_update;
		}

		if ( empty( $deferred_updates ) ) {
			delete_site_option( 'deferred_translation_updates' );
			return;
		}

		update_site_option( 'deferred_translation_updates', $deferred_updates );
	}

	/** @see wp_get_update_data() */
	public static function wp_get_update_data() {
		$counts = array(
			'plugins'      => 0,
			'themes'       => 0,
			'wordpress'    => 0,
			'translations' => 0,
		);

		$plugins = current_user_can( 'update_plugins' );

		if ( $plugins ) {
			$update_plugins = get_site_transient( 'update_plugins' );

			if ( ! empty( $update_plugins->response ) ) {
				$counts['plugins'] = count( $update_plugins->response );
			}
		}

		$themes = current_user_can( 'update_themes' );

		if ( $themes ) {
			$update_themes = get_site_transient( 'update_themes' );

			if ( ! empty( $update_themes->response ) ) {
				$counts['themes'] = count( $update_themes->response );
			}
		}

		$core = current_user_can( 'update_core' );

		if ( $core && function_exists( 'get_core_updates' ) ) {
			$update_wordpress = get_core_updates( array( 'dismissed' => false ) );

			if ( ! empty( $update_wordpress )
				&& ! in_array( $update_wordpress[0]->response, array( 'development', 'latest' ), true )
				&& current_user_can( 'update_core' )
			) {
				$counts['wordpress'] = 1;
			}
		}

		if ( $core || $plugins || $themes ) {
			$counts['translations'] = count( wp_get_translation_updates() );
		}

		$counts['total'] = $counts['plugins'] + $counts['themes'] + $counts['wordpress'] + $counts['translations'];
		$titles          = array();

		if ( $counts['wordpress'] ) {
			/* translators: %d: Number of available WordPress updates. */
			$titles['wordpress'] = sprintf( __( '%d WordPress Update' ), $counts['wordpress'] );
		}

		if ( $counts['plugins'] ) {
			/* translators: %d: Number of available plugin updates. */
			$titles['plugins'] = sprintf( _n( '%d Plugin Update', '%d Plugin Updates', $counts['plugins'] ), $counts['plugins'] );
		}

		if ( $counts['themes'] ) {
			/* translators: %d: Number of available theme updates. */
			$titles['themes'] = sprintf( _n( '%d Theme Update', '%d Theme Updates', $counts['themes'] ), $counts['themes'] );
		}

		if ( $counts['translations'] ) {
			$titles['translations'] = __( 'Translation Updates' );
		}

		$update_title = $titles ? esc_attr( implode( ', ', $titles ) ) : '';

		$update_data = array(
			'counts' => $counts,
			'title'  => $update_title,
		);
		/**
		 * Filters the returned array of update data for plugins, themes, and WordPress core.
		 *
		 * @since 3.5.0
		 *
		 * @param array $update_data {
		 *     Fetched update data.
		 *
		 *     @type int[]   $counts       An array of counts for available plugin, theme, and WordPress updates.
		 *     @type string  $update_title Titles of available updates.
		 * }
		 * @param array $titles An array of update counts and UI strings for available updates.
		 */
		return apply_filters( 'wp_get_update_data', $update_data, $titles );
	}

	/** @see _maybe_update_core() */
	public static function _maybe_update_core() {
		$current = get_site_transient( 'update_core' );

		if ( isset( $current->last_checked, $current->version_checked )
			&& 12 * HOUR_IN_SECONDS > ( time() - $current->last_checked )
			&& wp_get_wp_version() === $current->version_checked
		) {
			return;
		}

		wp_version_check();
	}

	/** @see _maybe_update_plugins() */
	public static function _maybe_update_plugins() {
		$current = get_site_transient( 'update_plugins' );

		if ( isset( $current->last_checked )
			&& 12 * HOUR_IN_SECONDS > ( time() - $current->last_checked )
		) {
			return;
		}

		wp_update_plugins();
	}

	/** @see _maybe_update_themes() */
	public static function _maybe_update_themes() {
		$current = get_site_transient( 'update_themes' );

		if ( isset( $current->last_checked )
			&& 12 * HOUR_IN_SECONDS > ( time() - $current->last_checked )
		) {
			return;
		}

		wp_update_themes();
	}

	/** @see wp_schedule_update_checks() */
	public static function wp_schedule_update_checks() {
		if ( ! wp_next_scheduled( 'wp_version_check' ) && ! wp_installing() ) {
			wp_schedule_event( time(), 'twicedaily', 'wp_version_check' );
		}

		if ( ! wp_next_scheduled( 'wp_update_plugins' ) && ! wp_installing() ) {
			wp_schedule_event( time(), 'twicedaily', 'wp_update_plugins' );
		}

		if ( ! wp_next_scheduled( 'wp_update_themes' ) && ! wp_installing() ) {
			wp_schedule_event( time(), 'twicedaily', 'wp_update_themes' );
		}
	}

	/** @see wp_clean_update_cache() */
	public static function wp_clean_update_cache() {
		if ( function_exists( 'wp_clean_plugins_cache' ) ) {
			wp_clean_plugins_cache();
		} else {
			delete_site_transient( 'update_plugins' );
		}

		wp_clean_themes_cache();

		delete_site_transient( 'update_core' );
	}

	/** @see wp_delete_all_temp_backups() */
	public static function wp_delete_all_temp_backups() {
		/*
		 * Check if there is a lock, or if currently performing an Ajax request,
		 * in which case there is a chance an update is running.
		 * Reschedule for an hour from now and exit early.
		 */
		if ( get_option( 'core_updater.lock' ) || get_option( 'auto_updater.lock' ) || wp_doing_ajax() ) {
			wp_schedule_single_event( time() + HOUR_IN_SECONDS, 'wp_delete_temp_updater_backups' );
			return;
		}

		// This action runs on shutdown to make sure there are no plugin updates currently running.
		add_action( 'shutdown', '_wp_delete_all_temp_backups' );
	}
}
