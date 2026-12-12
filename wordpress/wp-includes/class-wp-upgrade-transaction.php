<?php
/**
 * Coordinates upgrader locks and batched WordPress data migrations.
 *
 * @package WordPress
 */

class WP_Upgrade_Transaction {
	public static function acquire_upgrader_lock( &$wpdb, $lock_name, $release_timeout ) {
		if ( ! $release_timeout ) {
			$release_timeout = HOUR_IN_SECONDS;
		}
		$lock_option = $lock_name . '.lock';

		// Try to lock.
		$lock_result = WP_Option_Gateway::insert_lock( $wpdb, $lock_option, time(), 'off' );

		if ( ! $lock_result ) {
			$lock_result = \get_option( $lock_option );

			// If a lock couldn't be created, and there isn't a lock, bail.
			if ( ! $lock_result ) {
				return false;
			}

			// Check to see if the lock is still valid. If it is, bail.
			if ( $lock_result > ( time() - $release_timeout ) ) {
				return false;
			}

			// There must exist an expired lock, clear it and re-gain it.
			self::release_upgrader_lock( $lock_name );

			return self::acquire_upgrader_lock( $wpdb, $lock_name, $release_timeout );
		}

		// Update the lock, as by this point we've definitely got a lock, just need to fire the actions.
		\update_option( $lock_option, time(), false );

		return true;
	}

	public static function release_upgrader_lock( $lock_name ) {
		return \delete_option( $lock_name . '.lock' );
	}

	public static function upgrade_revisions( $wpdb, $post, $revisions ) {
		// Add post option exclusively.
		$lock   = "revision-upgrade-{$post->ID}";
		$now    = time();
		$result = WP_Option_Gateway::insert_lock( $wpdb, $lock, $now, 'off' );

		if ( ! $result ) {
			// If we couldn't get a lock, see how old the previous lock is.
			$locked = \get_option( $lock );

			if ( ! $locked ) {
				/*
				 * Can't write to the lock, and can't read the lock.
				 * Something broken has happened.
				 */
				return false;
			}

			if ( $locked > $now - HOUR_IN_SECONDS ) {
				// Lock is not too old: some other process may be upgrading this post. Bail.
				return false;
			}

			// Lock is too old - update it (below) and continue.
		}

		// If we could get a lock, re-"add" the option to fire all the correct filters.
		\update_option( $lock, $now );

		reset( $revisions );
		$add_last = true;

		do {
			$this_revision = current( $revisions );
			$prev_revision = next( $revisions );

			$this_revision_version = WP_Revision_Functions::_wp_get_post_revision_version( $this_revision );

			// Something terrible happened.
			if ( false === $this_revision_version ) {
				continue;
			}

			/*
			 * 1 is the latest revision version, so we're already up to date.
			 * No need to add a copy of the post as latest revision.
			 */
			if ( 0 < $this_revision_version ) {
				$add_last = false;
				continue;
			}

			// Always update the revision version.
			$update = array(
				'post_name' => preg_replace( '/^(\d+-(?:autosave|revision))[\d-]*$/', '$1-v1', $this_revision->post_name ),
			);

			/*
			 * If this revision is the oldest revision of the post, i.e. no $prev_revision,
			 * the correct post_author is probably $post->post_author, but that's only a good guess.
			 * Update the revision version only and Leave the author as-is.
			 */
			if ( $prev_revision ) {
				$prev_revision_version = WP_Revision_Functions::_wp_get_post_revision_version( $prev_revision );

				// If the previous revision is already up to date, it no longer has the information we need :(
				if ( $prev_revision_version < 1 ) {
					$update['post_author'] = $prev_revision->post_author;
				}
			}

			// Upgrade this revision.
			$result = WP_Post_Gateway::update( $wpdb, $this_revision->ID, $update );

			if ( $result ) {
				wp_cache_delete( $this_revision->ID, 'posts' );
			}
		} while ( $prev_revision );

		\delete_option( $lock );

		// Add a copy of the post as latest revision.
		if ( $add_last ) {
			WP_Revision_Functions::wp_save_post_revision( $post->ID );
		}

		return true;
	}

	public static function update_comment_type_batch( $wpdb ) {
		$lock_name = 'update_comment_type.lock';

		// Try to lock.
		$lock_result = WP_Option_Gateway::insert_lock( $wpdb, $lock_name, time() );

		if ( ! $lock_result ) {
			$lock_result = \get_option( $lock_name );

			// Bail if we were unable to create a lock, or if the existing lock is still valid.
			if ( ! $lock_result || ( $lock_result > ( time() - HOUR_IN_SECONDS ) ) ) {
				WP_Cron_Functions::wp_schedule_single_event( time() + ( 5 * MINUTE_IN_SECONDS ), 'wp_update_comment_type_batch' );
				return;
			}
		}

		// Update the lock, as by this point we've definitely got a lock, just need to fire the actions.
		\update_option( $lock_name, time() );

		// Check if there's still an empty comment type.
		$empty_comment_type = WP_Comment_Gateway::find_untyped_id( $wpdb );

		// No empty comment type, we're done here.
		if ( ! $empty_comment_type ) {
			\update_option( 'finished_updating_comment_type', true );
			\delete_option( $lock_name );
			return;
		}

		// Empty comment type found? We'll need to run this script again.
		WP_Cron_Functions::wp_schedule_single_event( time() + ( 2 * MINUTE_IN_SECONDS ), 'wp_update_comment_type_batch' );

		/**
		 * Filters the comment batch size for updating the comment type.
		 *
		 * @since 5.5.0
		 *
		 * @param int $comment_batch_size The comment batch size. Default 100.
		 */
		$comment_batch_size = (int) apply_filters( 'wp_update_comment_type_batch_size', 100 );

		// Get the IDs of the comments to update.
		$comment_ids = WP_Comment_Gateway::find_untyped_ids( $wpdb, $comment_batch_size );

		if ( $comment_ids ) {
			WP_Comment_Gateway::update_untyped_comments( $wpdb, $comment_ids );

			// Make sure to clean the comment cache.
			WP_Comment_Functions::clean_comment_cache( $comment_ids );
		}

		\delete_option( $lock_name );
	}

	public static function split_shared_terms_batch( &$wpdb, &$_wp_suspend_cache_invalidation ) {
		$lock_name = 'term_split.lock';

		// Try to lock.
		$lock_result = WP_Option_Gateway::insert_lock( $wpdb, $lock_name, time(), 'off' );

		if ( ! $lock_result ) {
			$lock_result = \get_option( $lock_name );

			// Bail if we were unable to create a lock, or if the existing lock is still valid.
			if ( ! $lock_result || ( $lock_result > ( time() - HOUR_IN_SECONDS ) ) ) {
				WP_Cron_Functions::wp_schedule_single_event( time() + ( 5 * MINUTE_IN_SECONDS ), 'wp_split_shared_term_batch' );
				return;
			}
		}

		// Update the lock, as by this point we've definitely got a lock, just need to fire the actions.
		\update_option( $lock_name, time() );

		// Get a list of shared terms (those with more than one associated row in term_taxonomy).
		$shared_terms = WP_Taxonomy_Gateway::find_shared_terms( $wpdb, 10 );

		// No more terms, we're done here.
		if ( ! $shared_terms ) {
			\update_option( 'finished_splitting_shared_terms', true );
			\delete_option( $lock_name );
			return;
		}

		// Shared terms found? We'll need to run this script again.
		WP_Cron_Functions::wp_schedule_single_event( time() + ( 2 * MINUTE_IN_SECONDS ), 'wp_split_shared_term_batch' );

		// Rekey shared term array for faster lookups.
		$_shared_terms = array();
		foreach ( $shared_terms as $shared_term ) {
			$term_id                   = (int) $shared_term->term_id;
			$_shared_terms[ $term_id ] = $shared_term;
		}
		$shared_terms = $_shared_terms;

		// Get term taxonomy data for all shared terms.
		$shared_tts = WP_Taxonomy_Gateway::find_taxonomy_rows_for_terms( $wpdb, array_keys( $shared_terms ) );

		// Split term data recording is slow, so we do it just once, outside the loop.
		$split_term_data    = \get_option( '_split_terms', array() );
		$skipped_first_term = array();
		$taxonomies         = array();
		foreach ( $shared_tts as $shared_tt ) {
			$term_id = (int) $shared_tt->term_id;

			// Don't split the first tt belonging to a given term_id.
			if ( ! isset( $skipped_first_term[ $term_id ] ) ) {
				$skipped_first_term[ $term_id ] = 1;
				continue;
			}

			$split_term_data[ $term_id ] ??= array();

			// Keep track of taxonomies whose hierarchies need flushing.
			if ( ! isset( $taxonomies[ $shared_tt->taxonomy ] ) ) {
				$taxonomies[ $shared_tt->taxonomy ] = 1;
			}

			// Split the term.
			$split_term_data[ $term_id ][ $shared_tt->taxonomy ] = WP_Taxonomy_Functions::_split_shared_term( $wpdb, $_wp_suspend_cache_invalidation, $shared_terms[ $term_id ], $shared_tt, false );
		}

		// Rebuild the cached hierarchy for each affected taxonomy.
		foreach ( array_keys( $taxonomies ) as $tax ) {
			\delete_option( "{$tax}_children" );
			WP_Taxonomy_Functions::_get_term_hierarchy( $tax );
		}

		\update_option( '_split_terms', $split_term_data );

		\delete_option( $lock_name );
	}
}
