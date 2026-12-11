<?php
/**
 * Implements functions declared in dashboard.php.
 *
 * @package WordPress
 */

class WP_Admin_Dashboard_Functions {
	/** @see wp_dashboard_setup() */
	public static function wp_dashboard_setup() {
		global $wp_registered_widgets, $wp_registered_widget_controls, $wp_dashboard_control_callbacks;

		$screen = get_current_screen();

		/* Register Widgets and Controls */
		$wp_dashboard_control_callbacks = array();

		// Browser version
		$check_browser = wp_check_browser_version();

		if ( $check_browser && $check_browser['upgrade'] ) {
			add_filter( 'postbox_classes_dashboard_dashboard_browser_nag', 'dashboard_browser_nag_class' );

			if ( $check_browser['insecure'] ) {
				wp_add_dashboard_widget( 'dashboard_browser_nag', __( 'You are using an insecure browser!' ), 'wp_dashboard_browser_nag' );
			} else {
				wp_add_dashboard_widget( 'dashboard_browser_nag', __( 'Your browser is out of date!' ), 'wp_dashboard_browser_nag' );
			}
		}

		// PHP Version.
		$check_php = wp_check_php_version();

		if ( $check_php && current_user_can( 'update_php' ) ) {
			// If "not acceptable" the widget will be shown.
			if ( isset( $check_php['is_acceptable'] ) && ! $check_php['is_acceptable'] ) {
				add_filter( 'postbox_classes_dashboard_dashboard_php_nag', 'dashboard_php_nag_class' );

				if ( $check_php['is_lower_than_future_minimum'] ) {
					wp_add_dashboard_widget( 'dashboard_php_nag', __( 'PHP Update Required' ), 'wp_dashboard_php_nag' );
				} else {
					wp_add_dashboard_widget( 'dashboard_php_nag', __( 'PHP Update Recommended' ), 'wp_dashboard_php_nag' );
				}
			}
		}

		// Site Health.
		if ( current_user_can( 'view_site_health_checks' ) && ! is_network_admin() ) {
			if ( ! class_exists( 'WP_Site_Health' ) ) {
				class_exists( 'WP_Site_Health' );
			}

			WP_Site_Health::get_instance();

			wp_enqueue_style( 'site-health' );
			wp_enqueue_script( 'site-health' );

			wp_add_dashboard_widget( 'dashboard_site_health', __( 'Site Health Status' ), 'wp_dashboard_site_health' );
		}

		// Right Now.
		if ( is_blog_admin() && current_user_can( 'edit_posts' ) ) {
			wp_add_dashboard_widget( 'dashboard_right_now', __( 'At a Glance' ), 'wp_dashboard_right_now' );
		}

		if ( is_network_admin() ) {
			wp_add_dashboard_widget( 'network_dashboard_right_now', __( 'Right Now' ), 'wp_network_dashboard_right_now' );
		}

		// Activity Widget.
		if ( is_blog_admin() ) {
			wp_add_dashboard_widget( 'dashboard_activity', __( 'Activity' ), 'wp_dashboard_site_activity' );
		}

		// QuickPress Widget.
		if ( is_blog_admin() && current_user_can( get_post_type_object( 'post' )->cap->create_posts ) ) {
			$quick_draft_title = sprintf( '<span class="hide-if-no-js">%1$s</span> <span class="hide-if-js">%2$s</span>', __( 'Quick Draft' ), __( 'Your Recent Drafts' ) );
			wp_add_dashboard_widget( 'dashboard_quick_press', $quick_draft_title, 'wp_dashboard_quick_press' );
		}

		// WordPress Events and News.
		wp_add_dashboard_widget( 'dashboard_primary', __( 'WordPress Events and News' ), 'wp_dashboard_events_news' );

		if ( is_network_admin() ) {

			/**
			 * Fires after core widgets for the Network Admin dashboard have been registered.
			 *
			 * @since 3.1.0
			 */
			do_action( 'wp_network_dashboard_setup' );

			/**
			 * Filters the list of widgets to load for the Network Admin dashboard.
			 *
			 * @since 3.1.0
			 *
			 * @param string[] $dashboard_widgets An array of dashboard widget IDs.
			 */
			$dashboard_widgets = apply_filters( 'wp_network_dashboard_widgets', array() );
		} elseif ( is_user_admin() ) {

			/**
			 * Fires after core widgets for the User Admin dashboard have been registered.
			 *
			 * @since 3.1.0
			 */
			do_action( 'wp_user_dashboard_setup' );

			/**
			 * Filters the list of widgets to load for the User Admin dashboard.
			 *
			 * @since 3.1.0
			 *
			 * @param string[] $dashboard_widgets An array of dashboard widget IDs.
			 */
			$dashboard_widgets = apply_filters( 'wp_user_dashboard_widgets', array() );
		} else {

			/**
			 * Fires after core widgets for the admin dashboard have been registered.
			 *
			 * @since 2.5.0
			 */
			do_action( 'wp_dashboard_setup' );

			/**
			 * Filters the list of widgets to load for the admin dashboard.
			 *
			 * @since 2.5.0
			 *
			 * @param string[] $dashboard_widgets An array of dashboard widget IDs.
			 */
			$dashboard_widgets = apply_filters( 'wp_dashboard_widgets', array() );
		}

		foreach ( $dashboard_widgets as $widget_id ) {
			$name = empty( $wp_registered_widgets[ $widget_id ]['all_link'] ) ? $wp_registered_widgets[ $widget_id ]['name'] : $wp_registered_widgets[ $widget_id ]['name'] . " <a href='{$wp_registered_widgets[$widget_id]['all_link']}' class='edit-box open-box'>" . __( 'View all' ) . '</a>';
			wp_add_dashboard_widget( $widget_id, $name, $wp_registered_widgets[ $widget_id ]['callback'], $wp_registered_widget_controls[ $widget_id ]['callback'] );
		}

		if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['widget_id'] ) ) {
			check_admin_referer( 'edit-dashboard-widget_' . $_POST['widget_id'], 'dashboard-widget-nonce' );
			ob_start(); // Hack - but the same hack wp-admin/widgets.php uses.
			wp_dashboard_trigger_widget_control( $_POST['widget_id'] );
			ob_end_clean();
			wp_redirect( remove_query_arg( 'edit' ) );
			exit;
		}

		/** This action is documented in wp-admin/includes/meta-boxes.php */
		do_action( 'do_meta_boxes', $screen->id, 'normal', '' );

		/** This action is documented in wp-admin/includes/meta-boxes.php */
		do_action( 'do_meta_boxes', $screen->id, 'side', '' );
	}

	/** @see wp_add_dashboard_widget() */
	public static function wp_add_dashboard_widget( $widget_id, $widget_name, $callback, $control_callback = null, $callback_args = null, $context = 'normal', $priority = 'core' ) {
		global $wp_dashboard_control_callbacks;

		$screen = get_current_screen();

		$private_callback_args = array( '__widget_basename' => $widget_name );

		if ( is_null( $callback_args ) ) {
			$callback_args = $private_callback_args;
		} elseif ( is_array( $callback_args ) ) {
			$callback_args = array_merge( $callback_args, $private_callback_args );
		}

		if ( $control_callback && is_callable( $control_callback ) && current_user_can( 'edit_dashboard' ) ) {
			$wp_dashboard_control_callbacks[ $widget_id ] = $control_callback;

			if ( isset( $_GET['edit'] ) && $widget_id === $_GET['edit'] ) {
				list($url)    = explode( '#', add_query_arg( 'edit', false ), 2 );
				$widget_name .= ' <span class="postbox-title-action"><a href="' . esc_url( $url ) . '">' . __( 'Cancel' ) . '</a></span>';
				$callback     = '_wp_dashboard_control_callback';
			} else {
				list($url)    = explode( '#', add_query_arg( 'edit', $widget_id ), 2 );
				$widget_name .= ' <span class="postbox-title-action"><a href="' . esc_url( "$url#$widget_id" ) . '" class="edit-box open-box">' . __( 'Configure' ) . '</a></span>';
			}
		}

		$side_widgets = array( 'dashboard_quick_press', 'dashboard_primary' );

		if ( in_array( $widget_id, $side_widgets, true ) ) {
			$context = 'side';
		}

		$high_priority_widgets = array( 'dashboard_browser_nag', 'dashboard_php_nag' );

		if ( in_array( $widget_id, $high_priority_widgets, true ) ) {
			$priority = 'high';
		}

		if ( empty( $context ) ) {
			$context = 'normal';
		}

		if ( empty( $priority ) ) {
			$priority = 'core';
		}

		add_meta_box( $widget_id, $widget_name, $callback, $screen, $context, $priority, $callback_args );
	}

	/** @see _wp_dashboard_control_callback() */
	public static function _wp_dashboard_control_callback( $dashboard, $meta_box ) {
		echo '<form method="post" class="dashboard-widget-control-form wp-clearfix">';
		wp_dashboard_trigger_widget_control( $meta_box['id'] );
		wp_nonce_field( 'edit-dashboard-widget_' . $meta_box['id'], 'dashboard-widget-nonce' );
		echo '<input type="hidden" name="widget_id" value="' . esc_attr( $meta_box['id'] ) . '" />';
		submit_button( __( 'Save Changes' ) );
		echo '</form>';
	}

	/** @see wp_dashboard_recent_drafts() */
	public static function wp_dashboard_recent_drafts( $drafts = false ) {
		if ( ! $drafts ) {
			$query_args = array(
				'post_type'      => 'post',
				'post_status'    => 'draft',
				'author'         => get_current_user_id(),
				'posts_per_page' => 4,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			);

			/**
			 * Filters the post query arguments for the 'Recent Drafts' dashboard widget.
			 *
			 * @since 4.4.0
			 *
			 * @param array $query_args The query arguments for the 'Recent Drafts' dashboard widget.
			 */
			$query_args = apply_filters( 'dashboard_recent_drafts_query_args', $query_args );

			$drafts = get_posts( $query_args );
			if ( ! $drafts ) {
				echo '<div class="no-drafts">';
				echo '<p>' . __( 'There are no recent drafts.' ) . '</p>';
				echo '</div>';
				return;
			}
		}

		echo '<div class="drafts">';

		if ( count( $drafts ) > 3 ) {
			printf(
				'<p class="view-all"><a href="%s">%s</a></p>' . "\n",
				esc_url( admin_url( 'edit.php?post_status=draft' ) ),
				__( 'View all drafts' )
			);
		}

		echo '<h2 class="hide-if-no-js">' . __( 'Your Recent Drafts' ) . "</h2>\n";
		echo '<ul>';

		/* translators: Maximum number of words used in a preview of a draft on the dashboard. */
		$draft_length = (int) _x( '10', 'draft_length' );

		$drafts = array_slice( $drafts, 0, 3 );
		foreach ( $drafts as $draft ) {
			$url   = get_edit_post_link( $draft->ID );
			$title = _draft_or_post_title( $draft->ID );

			echo "<li>\n";
			printf(
				'<div class="draft-title"><a href="%s" aria-label="%s">%s</a><time datetime="%s">%s</time></div>',
				esc_url( $url ),
				/* translators: %s: Post title. */
				esc_attr( sprintf( __( 'Edit &#8220;%s&#8221;' ), $title ) ),
				esc_html( $title ),
				get_the_time( 'c', $draft ),
				get_the_time( __( 'F j, Y' ), $draft )
			);

			$the_content = wp_trim_words( $draft->post_content, $draft_length );

			if ( $the_content ) {
				echo '<p class="draft-content">' . $the_content . '</p>';
			}
			echo "</li>\n";
		}

		echo "</ul>\n";
		echo '</div>';
	}

	/** @see wp_dashboard_site_activity() */
	public static function wp_dashboard_site_activity() {

		echo '<div id="activity-widget">';

		$future_posts = wp_dashboard_recent_posts(
			array(
				'max'    => 5,
				'status' => 'future',
				'order'  => 'ASC',
				'title'  => __( 'Publishing Soon' ),
				'id'     => 'future-posts',
			)
		);
		$recent_posts = wp_dashboard_recent_posts(
			array(
				'max'    => 5,
				'status' => 'publish',
				'order'  => 'DESC',
				'title'  => __( 'Recently Published' ),
				'id'     => 'published-posts',
			)
		);

		$recent_comments = wp_dashboard_recent_comments();

		if ( ! $future_posts && ! $recent_posts && ! $recent_comments ) {
			echo '<div class="no-activity">';
			echo '<p>' . __( 'No activity yet!' ) . '</p>';
			echo '</div>';
		}

		echo '</div>';
	}

	/** @see wp_dashboard_recent_posts() */
	public static function wp_dashboard_recent_posts( $args ) {
		$query_args = array(
			'post_type'      => 'post',
			'post_status'    => $args['status'],
			'orderby'        => 'date',
			'order'          => $args['order'],
			'posts_per_page' => (int) $args['max'],
			'no_found_rows'  => true,
			'cache_results'  => true,
			'perm'           => ( 'future' === $args['status'] ) ? 'editable' : 'readable',
		);

		/**
		 * Filters the query arguments used for the Recent Posts widget.
		 *
		 * @since 4.2.0
		 *
		 * @param array $query_args The arguments passed to WP_Query to produce the list of posts.
		 */
		$query_args = apply_filters( 'dashboard_recent_posts_query_args', $query_args );

		$posts = new WP_Query( $query_args );

		if ( $posts->have_posts() ) {

			echo '<div id="' . $args['id'] . '" class="activity-block">';

			echo '<h3>' . $args['title'] . '</h3>';

			echo '<ul>';

			$today    = current_time( 'Y-m-d' );
			$tomorrow = current_datetime()->modify( '+1 day' )->format( 'Y-m-d' );
			$year     = current_time( 'Y' );

			while ( $posts->have_posts() ) {
				$posts->the_post();

				$time = get_the_time( 'U' );

				if ( ! is_int( $time ) ) {
					/* translators: Date and time format for recent posts on the dashboard, from a different calendar year, see https://www.php.net/manual/datetime.format.php */
					$date = get_the_date( __( 'M jS Y' ) );
				} elseif ( gmdate( 'Y-m-d', $time ) === $today ) {
					$date = __( 'Today' );
				} elseif ( gmdate( 'Y-m-d', $time ) === $tomorrow ) {
					$date = __( 'Tomorrow' );
				} elseif ( gmdate( 'Y', $time ) !== $year ) {
					/* translators: Date and time format for recent posts on the dashboard, from a different calendar year, see https://www.php.net/manual/datetime.format.php */
					$date = date_i18n( __( 'M jS Y' ), $time );
				} else {
					/* translators: Date and time format for recent posts on the dashboard, see https://www.php.net/manual/datetime.format.php */
					$date = date_i18n( __( 'M jS' ), $time );
				}

				// Use the post edit link for those who can edit, the permalink otherwise.
				$recent_post_link = current_user_can( 'edit_post', get_the_ID() ) ? get_edit_post_link() : get_permalink();

				$draft_or_post_title = _draft_or_post_title();
				printf(
					'<li><span>%1$s</span> <a href="%2$s" aria-label="%3$s">%4$s</a></li>',
					/* translators: 1: Relative date, 2: Time. */
					sprintf( _x( '%1$s, %2$s', 'dashboard' ), $date, get_the_time() ),
					$recent_post_link,
					/* translators: %s: Post title. */
					esc_attr( sprintf( __( 'Edit &#8220;%s&#8221;' ), $draft_or_post_title ) ),
					$draft_or_post_title
				);
			}

			echo '</ul>';
			echo '</div>';

		} else {
			return false;
		}

		wp_reset_postdata();

		return true;
	}

	/** @see wp_dashboard_recent_comments() */
	public static function wp_dashboard_recent_comments( $total_items = 5 ) {
		// Select all comment types and filter out spam later for better query performance.
		$comments = array();

		$comments_query = array(
			'number' => $total_items * 5,
			'offset' => 0,
		);

		if ( ! current_user_can( 'edit_posts' ) ) {
			$comments_query['status'] = 'approve';
		}

		$comments_count = 0;
		do {
			$possible = get_comments( $comments_query );

			if ( empty( $possible ) || ! is_array( $possible ) ) {
				break;
			}

			foreach ( $possible as $comment ) {
				if ( ! current_user_can( 'edit_post', $comment->comment_post_ID )
					&& ( post_password_required( $comment->comment_post_ID )
						|| ! current_user_can( 'read_post', $comment->comment_post_ID ) )
				) {
					// The user has no access to the post and thus cannot see the comments.
					continue;
				}

				$comments[]     = $comment;
				$comments_count = count( $comments );

				if ( $comments_count === $total_items ) {
					break 2;
				}
			}

			$comments_query['offset'] += $comments_query['number'];
			$comments_query['number']  = $total_items * 10;
		} while ( $comments_count < $total_items );

		if ( $comments ) {
			echo '<div id="latest-comments" class="activity-block table-view-list">';
			echo '<h3>' . __( 'Recent Comments' ) . '</h3>';

			echo '<ul id="the-comment-list" data-wp-lists="list:comment">';
			foreach ( $comments as $comment ) {
				_wp_dashboard_recent_comments_row( $comment );
			}
			echo '</ul>';

			if ( current_user_can( 'edit_posts' ) ) {
				echo '<h3 class="screen-reader-text">' .
					/* translators: Hidden accessibility text. */
					__( 'View more comments' ) .
				'</h3>';
				_get_list_table( 'WP_Comments_List_Table' )->views();
			}

			wp_comment_reply( -1, false, 'dashboard', false );
			wp_comment_trashnotice();

			echo '</div>';
		} else {
			return false;
		}
		return true;
	}

	/** @see wp_dashboard_rss_output() */
	public static function wp_dashboard_rss_output( $widget_id ) {
		$widgets = get_option( 'dashboard_widget_options' );
		echo '<div class="rss-widget">';
		wp_widget_rss_output( $widgets[ $widget_id ] );
		echo '</div>';
	}

	/** @see wp_dashboard_trigger_widget_control() */
	public static function wp_dashboard_trigger_widget_control( $widget_control_id = false ) {
		global $wp_dashboard_control_callbacks;

		if ( is_scalar( $widget_control_id ) && $widget_control_id
			&& isset( $wp_dashboard_control_callbacks[ $widget_control_id ] )
			&& is_callable( $wp_dashboard_control_callbacks[ $widget_control_id ] )
		) {
			call_user_func(
				$wp_dashboard_control_callbacks[ $widget_control_id ],
				'',
				array(
					'id'       => $widget_control_id,
					'callback' => $wp_dashboard_control_callbacks[ $widget_control_id ],
				)
			);
		}
	}

	/** @see wp_dashboard_rss_control() */
	public static function wp_dashboard_rss_control( $widget_id, $form_inputs = array() ) {
		$widget_options = get_option( 'dashboard_widget_options' );

		if ( ! $widget_options ) {
			$widget_options = array();
		}

		$widget_options[ $widget_id ] ??= array();

		$number = 1; // Hack to use wp_widget_rss_form().

		$widget_options[ $widget_id ]['number'] = $number;

		if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['widget-rss'][ $number ] ) ) {
			$_POST['widget-rss'][ $number ]         = wp_unslash( $_POST['widget-rss'][ $number ] );
			$widget_options[ $widget_id ]           = wp_widget_rss_process( $_POST['widget-rss'][ $number ] );
			$widget_options[ $widget_id ]['number'] = $number;

			// Title is optional. If blank, fill it if possible.
			if ( ! $widget_options[ $widget_id ]['title'] && isset( $_POST['widget-rss'][ $number ]['title'] ) ) {
				$rss = fetch_feed( $widget_options[ $widget_id ]['url'] );
				if ( is_wp_error( $rss ) ) {
					$widget_options[ $widget_id ]['title'] = htmlentities( __( 'Unknown Feed' ) );
				} else {
					$widget_options[ $widget_id ]['title'] = htmlentities( strip_tags( $rss->get_title() ) );
					$rss->__destruct();
					unset( $rss );
				}
			}

			update_option( 'dashboard_widget_options', $widget_options, false );

			$locale    = get_user_locale();
			$cache_key = 'dash_v2_' . md5( $widget_id . '_' . $locale );
			delete_transient( $cache_key );
		}

		wp_widget_rss_form( $widget_options[ $widget_id ], $form_inputs );
	}

	/** @see wp_dashboard_primary() */
	public static function wp_dashboard_primary() {
		$feeds = array(
			'news'   => array(

				/**
				 * Filters the primary link URL for the 'WordPress Events and News' dashboard widget.
				 *
				 * @since 2.5.0
				 *
				 * @param string $link The widget's primary link URL.
				 */
				'link'         => apply_filters( 'dashboard_primary_link', __( 'https://wordpress.org/news/' ) ),

				/**
				 * Filters the primary feed URL for the 'WordPress Events and News' dashboard widget.
				 *
				 * @since 2.3.0
				 *
				 * @param string $url The widget's primary feed URL.
				 */
				'url'          => apply_filters( 'dashboard_primary_feed', __( 'https://wordpress.org/news/feed/' ) ),

				/**
				 * Filters the primary link title for the 'WordPress Events and News' dashboard widget.
				 *
				 * @since 2.3.0
				 *
				 * @param string $title Title attribute for the widget's primary link.
				 */
				'title'        => apply_filters( 'dashboard_primary_title', __( 'WordPress Blog' ) ),
				'items'        => 2,
				'show_summary' => 0,
				'show_author'  => 0,
				'show_date'    => 0,
			),
			'planet' => array(

				/**
				 * Filters the secondary link URL for the 'WordPress Events and News' dashboard widget.
				 *
				 * @since 2.3.0
				 *
				 * @param string $link The widget's secondary link URL.
				 */
				'link'         => apply_filters(
					'dashboard_secondary_link',
					/* translators: Link to the Planet website of the locale. */
					__( 'https://planet.wordpress.org/' )
				),

				/**
				 * Filters the secondary feed URL for the 'WordPress Events and News' dashboard widget.
				 *
				 * @since 2.3.0
				 *
				 * @param string $url The widget's secondary feed URL.
				 */
				'url'          => apply_filters(
					'dashboard_secondary_feed',
					/* translators: Link to the Planet feed of the locale. */
					__( 'https://planet.wordpress.org/feed/' )
				),

				/**
				 * Filters the secondary link title for the 'WordPress Events and News' dashboard widget.
				 *
				 * @since 2.3.0
				 *
				 * @param string $title Title attribute for the widget's secondary link.
				 */
				'title'        => apply_filters( 'dashboard_secondary_title', __( 'Other WordPress News' ) ),

				/**
				 * Filters the number of secondary link items for the 'WordPress Events and News' dashboard widget.
				 *
				 * @since 4.4.0
				 *
				 * @param string $items How many items to show in the secondary feed.
				 */
				'items'        => apply_filters( 'dashboard_secondary_items', 3 ),
				'show_summary' => 0,
				'show_author'  => 0,
				'show_date'    => 0,
			),
		);

		wp_dashboard_cached_rss_widget( 'dashboard_primary', 'wp_dashboard_primary_output', $feeds );
	}

	/** @see wp_dashboard_primary_output() */
	public static function wp_dashboard_primary_output( $widget_id, $feeds ) {
		foreach ( $feeds as $type => $args ) {
			$args['type'] = $type;
			echo '<div class="rss-widget">';
				wp_widget_rss_output( $args['url'], $args );
			echo '</div>';
		}
	}

	/** @see wp_dashboard_browser_nag() */
	public static function wp_dashboard_browser_nag() {
		global $is_IE;

		$notice   = '';
		$response = wp_check_browser_version();

		if ( $response ) {
			if ( $is_IE ) {
				$msg = __( 'Internet Explorer does not give you the best WordPress experience. Switch to Microsoft Edge, or another more modern browser to get the most from your site.' );
			} elseif ( $response['insecure'] ) {
				$msg = sprintf(
					/* translators: %s: Browser name and link. */
					__( "It looks like you're using an insecure version of %s. Using an outdated browser makes your computer unsafe. For the best WordPress experience, please update your browser." ),
					sprintf( '<a href="%s">%s</a>', esc_url( $response['update_url'] ), esc_html( $response['name'] ) )
				);
			} else {
				$msg = sprintf(
					/* translators: %s: Browser name and link. */
					__( "It looks like you're using an old version of %s. For the best WordPress experience, please update your browser." ),
					sprintf( '<a href="%s">%s</a>', esc_url( $response['update_url'] ), esc_html( $response['name'] ) )
				);
			}

			$browser_nag_class = '';
			if ( ! empty( $response['img_src'] ) ) {
				$img_src = ( is_ssl() && ! empty( $response['img_src_ssl'] ) ) ? $response['img_src_ssl'] : $response['img_src'];

				$notice           .= '<div class="alignright browser-icon"><img src="' . esc_url( $img_src ) . '" alt="" /></div>';
				$browser_nag_class = ' has-browser-icon';
			}
			$notice .= "<p class='browser-update-nag{$browser_nag_class}'>{$msg}</p>";

			$browsehappy = 'https://browsehappy.com/';
			$locale      = get_user_locale();
			if ( 'en_US' !== $locale ) {
				$browsehappy = add_query_arg( 'locale', $locale, $browsehappy );
			}

			if ( $is_IE ) {
				$msg_browsehappy = sprintf(
					/* translators: %s: Browse Happy URL. */
					__( 'Learn how to <a href="%s" class="update-browser-link">browse happy</a>' ),
					esc_url( $browsehappy )
				);
			} else {
				$msg_browsehappy = sprintf(
					/* translators: 1: Browser update URL, 2: Browser name, 3: Browse Happy URL. */
					__( '<a href="%1$s" class="update-browser-link">Update %2$s</a> or learn how to <a href="%3$s" class="browse-happy-link">browse happy</a>' ),
					esc_attr( $response['update_url'] ),
					esc_html( $response['name'] ),
					esc_url( $browsehappy )
				);
			}

			$notice .= '<p>' . $msg_browsehappy . '</p>';
			$notice .= '<p class="hide-if-no-js"><a href="" class="dismiss" aria-label="' . esc_attr__( 'Dismiss the browser warning panel' ) . '">' . __( 'Dismiss' ) . '</a></p>';
			$notice .= '<div class="clear"></div>';
		}

		/**
		 * Filters the notice output for the 'Browse Happy' nag meta box.
		 *
		 * @since 3.2.0
		 *
		 * @param string      $notice   The notice content.
		 * @param array|false $response An array containing web browser information, or
		 *                              false on failure. See wp_check_browser_version().
		 */
		echo apply_filters( 'browse-happy-notice', $notice, $response ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores
	}

	/** @see dashboard_browser_nag_class() */
	public static function dashboard_browser_nag_class( $classes ) {
		$response = wp_check_browser_version();

		if ( $response && $response['insecure'] ) {
			$classes[] = 'browser-insecure';
		}

		return $classes;
	}

	/** @see wp_check_browser_version() */
	public static function wp_check_browser_version() {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return false;
		}

		$key = md5( $_SERVER['HTTP_USER_AGENT'] );

		$response = get_site_transient( 'browser_' . $key );

		if ( false === $response ) {
			$url     = 'http://api.wordpress.org/core/browse-happy/1.1/';
			$options = array(
				'body'       => array( 'useragent' => $_SERVER['HTTP_USER_AGENT'] ),
				'user-agent' => 'WordPress/' . wp_get_wp_version() . '; ' . home_url( '/' ),
			);

			if ( wp_http_supports( array( 'ssl' ) ) ) {
				$url = set_url_scheme( $url, 'https' );
			}

			$response = wp_remote_post( $url, $options );

			if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
				return false;
			}

			/**
			 * Response should be an array with:
			 *  'platform' - string - A user-friendly platform name, if it can be determined
			 *  'name' - string - A user-friendly browser name
			 *  'version' - string - The version of the browser the user is using
			 *  'current_version' - string - The most recent version of the browser
			 *  'upgrade' - boolean - Whether the browser needs an upgrade
			 *  'insecure' - boolean - Whether the browser is deemed insecure
			 *  'update_url' - string - The url to visit to upgrade
			 *  'img_src' - string - An image representing the browser
			 *  'img_src_ssl' - string - An image (over SSL) representing the browser
			 */
			$response = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( ! is_array( $response ) ) {
				return false;
			}

			set_site_transient( 'browser_' . $key, $response, WEEK_IN_SECONDS );
		}

		return $response;
	}

	/** @see dashboard_php_nag_class() */
	public static function dashboard_php_nag_class( $classes ) {
		$response = wp_check_php_version();

		if ( ! $response ) {
			return $classes;
		}

		if ( isset( $response['is_secure'] ) && ! $response['is_secure'] ) {
			$classes[] = 'php-no-security-updates';
		} elseif ( $response['is_lower_than_future_minimum'] ) {
			$classes[] = 'php-version-lower-than-future-minimum';
		}

		return $classes;
	}
}
