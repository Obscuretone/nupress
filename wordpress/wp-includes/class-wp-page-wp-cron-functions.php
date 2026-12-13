<?php
/**
 * Implements functions declared in wp-cron.php.
 *
 * @package WordPress
 */

class WP_Page_Wp_Cron_Functions {
	/** @see _get_cron_lock() */
	public static function _get_cron_lock( &$wpdb ) {
		$value = 0;
		if ( \wp_using_ext_object_cache() ) {
			/*
			 * Skip local cache and force re-fetch of doing_cron transient
			 * in case another process updated the cache.
			 */
			$value = wp_cache_get( 'doing_cron', 'transient', true );
		} else {
			$row = WP_Option_Gateway::find_value_row( $wpdb, '_transient_doing_cron' );
			if ( is_object( $row ) ) {
				$value = $row->option_value;
			}
		}

		return $value;
	}

	/** Sends the cron response headers and claims this request for cron. */
	public static function begin_request( array $request_post ): bool {
		ignore_user_abort( true );

		if ( ! headers_sent() ) {
			WP_Page_Response::for_headers(
				array(
					'Expires: Wed, 11 Jan 1984 05:00:00 GMT',
					'Cache-Control: no-cache, must-revalidate, max-age=0',
				)
			)->send();
		}

		// Don't run cron until the request finishes, if possible.
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		} elseif ( function_exists( 'litespeed_finish_request' ) ) {
			litespeed_finish_request();
		}

		if ( ! empty( $request_post ) || defined( 'DOING_AJAX' ) || defined( 'DOING_CRON' ) ) {
			return false;
		}

		/**
		 * Tell WordPress the cron task is running.
		 *
		 * @var bool
		 */
		define( 'DOING_CRON', true );

		return true;
	}

	/**
	 * Runs ready events for the request's cron lock.
	 *
	 * @return bool Whether the entry point should end the request. A contended or lost lock returns false.
	 */
	public static function run_ready_jobs( &$wpdb, &$doing_wp_cron, array &$request_get ): bool {
		WP_Functions_Functions::wp_raise_memory_limit( 'cron' );
		self::register_legacy_functions();

		$crons = WP_Cron_Functions::wp_get_ready_cron_jobs();
		if ( empty( $crons ) ) {
			return true;
		}

		$gmt_time = microtime( true );

		// The cron lock: a unix timestamp from when the cron was spawned.
		$doing_cron_transient = WP_Option_Functions::get_transient( 'doing_cron' );

		// Use global $doing_wp_cron lock, otherwise use the GET lock. If no lock, try to grab a new lock.
		if ( empty( $doing_wp_cron ) ) {
			if ( empty( $request_get['doing_wp_cron'] ) ) {
				// Called from external script/job. Try setting a lock.
				if ( $doing_cron_transient && ( $doing_cron_transient + WP_CRON_LOCK_TIMEOUT > $gmt_time ) ) {
					return false;
				}
				$doing_wp_cron        = sprintf( '%.22F', microtime( true ) );
				$doing_cron_transient = $doing_wp_cron;
				WP_Option_Functions::set_transient( 'doing_cron', $doing_wp_cron );
			} else {
				$doing_wp_cron = $request_get['doing_wp_cron'];
			}
		}

		/*
		 * The cron lock (a unix timestamp set when the cron was spawned),
		 * must match $doing_wp_cron (the "key").
		 */
		if ( $doing_cron_transient !== $doing_wp_cron ) {
			return false;
		}

		foreach ( $crons as $timestamp => $cronhooks ) {
			if ( $timestamp > $gmt_time ) {
				break;
			}

			foreach ( $cronhooks as $hook => $keys ) {

				foreach ( $keys as $k => $v ) {

					$schedule = $v['schedule'];

					if ( $schedule ) {
						$result = WP_Cron_Functions::wp_reschedule_event( $timestamp, $schedule, $hook, $v['args'], true );

						if ( WP_Load_Functions::is_wp_error( $result ) ) {
							error_log(
								sprintf(
									/* translators: 1: Hook name, 2: Error code, 3: Error message, 4: Event data. */
									__( 'Cron reschedule event error for hook: %1$s, Error code: %2$s, Error message: %3$s, Data: %4$s' ),
									$hook,
									$result->get_error_code(),
									$result->get_error_message(),
									WP_Functions_Functions::wp_json_encode( $v )
								)
							);

							/**
							 * Fires if an error happens when rescheduling a cron event.
							 *
							 * @since 6.1.0
							 *
							 * @param WP_Error $result The WP_Error object.
							 * @param string   $hook   Action hook to execute when the event is run.
							 * @param array    $v      Event data.
							 */
							do_action( 'cron_reschedule_event_error', $result, $hook, $v );
						}
					}

					$result = WP_Cron_Functions::wp_unschedule_event( $timestamp, $hook, $v['args'], true );

					if ( WP_Load_Functions::is_wp_error( $result ) ) {
						error_log(
							sprintf(
								/* translators: 1: Hook name, 2: Error code, 3: Error message, 4: Event data. */
								__( 'Cron unschedule event error for hook: %1$s, Error code: %2$s, Error message: %3$s, Data: %4$s' ),
								$hook,
								$result->get_error_code(),
								$result->get_error_message(),
								WP_Functions_Functions::wp_json_encode( $v )
							)
						);

						/**
						 * Fires if an error happens when unscheduling a cron event.
						 *
						 * @since 6.1.0
						 *
						 * @param WP_Error $result The WP_Error object.
						 * @param string   $hook   Action hook to execute when the event is run.
						 * @param array    $v      Event data.
						 */
						do_action( 'cron_unschedule_event_error', $result, $hook, $v );
					}

					/**
					 * Fires scheduled events.
					 *
					 * @ignore
					 * @since 2.1.0
					 *
					 * @param string $hook Name of the hook that was scheduled to be fired.
					 * @param array  $args The arguments to be passed to the hook.
					 */
					do_action_ref_array( $hook, $v['args'] );

					// If the hook ran too long and another cron process stole the lock, quit.
					if ( self::_get_cron_lock( $wpdb ) !== $doing_wp_cron ) {
						return false;
					}
				}
			}
		}

		if ( self::_get_cron_lock( $wpdb ) === $doing_wp_cron ) {
			WP_Option_Functions::delete_transient( 'doing_cron' );
		}

		return true;
	}

	/** Registers the cron lock helper before dispatching scheduled callbacks. */
	private static function register_legacy_functions(): void {
		if ( function_exists( '_get_cron_lock' ) ) {
			return;
		}

		/**
		 * Retrieves the cron lock.
		 *
		 * Returns the uncached `doing_cron` transient.
		 *
		 * @ignore
		 * @since 3.3.0
		 *
		 * @global wpdb $wpdb WordPress database abstraction object.
		 *
		 * @return string|int|false Value of the `doing_cron` transient, 0|false otherwise.
		 */
		function _get_cron_lock() {
			global $wpdb;

			return WP_Page_Wp_Cron_Functions::_get_cron_lock( $wpdb );
		}
	}

}
