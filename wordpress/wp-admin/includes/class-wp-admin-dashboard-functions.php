<?php
/**
 * Implements functions declared in dashboard.php.
 *
 * @package WordPress
 */

class WP_Admin_Dashboard_Functions {
	/** @see wp_dashboard_setup() */
	public static function wp_dashboard_setup( &$wp_registered_widgets, &$wp_registered_widget_controls, &$wp_dashboard_control_callbacks, &$request_server, &$request_post, &$request_get ) {
		$screen = \get_current_screen();

		/* Register Widgets and Controls */
		$wp_dashboard_control_callbacks = array();

		// Browser version
		$check_browser = WP_Admin_Dashboard_Functions::wp_check_browser_version( $request_server );

		if ( $check_browser && $check_browser['upgrade'] ) {
			WP_Plugin_Functions::add_filter( 'postbox_classes_dashboard_dashboard_browser_nag', 'dashboard_browser_nag_class' );

			if ( $check_browser['insecure'] ) {
				WP_Admin_Dashboard_Functions::wp_add_dashboard_widget( $wp_dashboard_control_callbacks, $request_get, 'dashboard_browser_nag', __( 'You are using an insecure browser!' ), 'wp_dashboard_browser_nag' );
			} else {
				WP_Admin_Dashboard_Functions::wp_add_dashboard_widget( $wp_dashboard_control_callbacks, $request_get, 'dashboard_browser_nag', __( 'Your browser is out of date!' ), 'wp_dashboard_browser_nag' );
			}
		}

		// PHP Version.
		$check_php = WP_Admin_Misc_Functions::wp_check_php_version();

		if ( $check_php && WP_Capabilities_Functions::current_user_can( 'update_php' ) ) {
			// If "not acceptable" the widget will be shown.
			if ( isset( $check_php['is_acceptable'] ) && ! $check_php['is_acceptable'] ) {
				WP_Plugin_Functions::add_filter( 'postbox_classes_dashboard_dashboard_php_nag', 'dashboard_php_nag_class' );

				if ( $check_php['is_lower_than_future_minimum'] ) {
					WP_Admin_Dashboard_Functions::wp_add_dashboard_widget( $wp_dashboard_control_callbacks, $request_get, 'dashboard_php_nag', __( 'PHP Update Required' ), 'wp_dashboard_php_nag' );
				} else {
					WP_Admin_Dashboard_Functions::wp_add_dashboard_widget( $wp_dashboard_control_callbacks, $request_get, 'dashboard_php_nag', __( 'PHP Update Recommended' ), 'wp_dashboard_php_nag' );
				}
			}
		}

		// Site Health.
		if ( WP_Capabilities_Functions::current_user_can( 'view_site_health_checks' ) && ! WP_Load_Functions::is_network_admin() ) {
			if ( ! class_exists( 'WP_Site_Health' ) ) {
				class_exists( 'WP_Site_Health' );
			}

			WP_Site_Health::get_instance();

			WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'site-health' );
			WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'site-health' );

			WP_Admin_Dashboard_Functions::wp_add_dashboard_widget( $wp_dashboard_control_callbacks, $request_get, 'dashboard_site_health', __( 'Site Health Status' ), 'wp_dashboard_site_health' );
		}

		// Right Now.
		if ( WP_Load_Functions::is_blog_admin() && WP_Capabilities_Functions::current_user_can( 'edit_posts' ) ) {
			WP_Admin_Dashboard_Functions::wp_add_dashboard_widget( $wp_dashboard_control_callbacks, $request_get, 'dashboard_right_now', __( 'At a Glance' ), 'wp_dashboard_right_now' );
		}

		if ( WP_Load_Functions::is_network_admin() ) {
			WP_Admin_Dashboard_Functions::wp_add_dashboard_widget( $wp_dashboard_control_callbacks, $request_get, 'network_dashboard_right_now', __( 'Right Now' ), 'wp_network_dashboard_right_now' );
		}

		// Activity Widget.
		if ( WP_Load_Functions::is_blog_admin() ) {
			WP_Admin_Dashboard_Functions::wp_add_dashboard_widget( $wp_dashboard_control_callbacks, $request_get, 'dashboard_activity', __( 'Activity' ), 'wp_dashboard_site_activity' );
		}

		// QuickPress Widget.
		if ( WP_Load_Functions::is_blog_admin() && WP_Capabilities_Functions::current_user_can( WP_Post_Functions::get_post_type_object( 'post' )->cap->create_posts ) ) {
			$quick_draft_title = sprintf( '<span class="hide-if-no-js">%1$s</span> <span class="hide-if-js">%2$s</span>', __( 'Quick Draft' ), __( 'Your Recent Drafts' ) );
			WP_Admin_Dashboard_Functions::wp_add_dashboard_widget( $wp_dashboard_control_callbacks, $request_get, 'dashboard_quick_press', $quick_draft_title, 'wp_dashboard_quick_press' );
		}

		// WordPress Events and News.
		WP_Admin_Dashboard_Functions::wp_add_dashboard_widget( $wp_dashboard_control_callbacks, $request_get, 'dashboard_primary', __( 'WordPress Events and News' ), 'wp_dashboard_events_news' );

		if ( WP_Load_Functions::is_network_admin() ) {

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
		} elseif ( WP_Load_Functions::is_user_admin() ) {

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
			WP_Admin_Dashboard_Functions::wp_add_dashboard_widget( $wp_dashboard_control_callbacks, $request_get, $widget_id, $name, $wp_registered_widgets[ $widget_id ]['callback'], $wp_registered_widget_controls[ $widget_id ]['callback'] );
		}

		if ( 'POST' === $request_server['REQUEST_METHOD'] && isset( $request_post['widget_id'] ) ) {
			check_admin_referer( 'edit-dashboard-widget_' . $request_post['widget_id'], 'dashboard-widget-nonce' );
			ob_start(); // Hack - but the same hack wp-admin/widgets.php uses.
			WP_Admin_Dashboard_Functions::wp_dashboard_trigger_widget_control( $wp_dashboard_control_callbacks, $request_post['widget_id'] );
			ob_end_clean();
			wp_redirect( WP_Functions_Functions::remove_query_arg( 'edit' ) );
			exit;
		}

		/** This action is documented in wp-admin/includes/meta-boxes.php */
		do_action( 'do_meta_boxes', $screen->id, 'normal', '' );

		/** This action is documented in wp-admin/includes/meta-boxes.php */
		do_action( 'do_meta_boxes', $screen->id, 'side', '' );
	}

	/** @see wp_add_dashboard_widget() */
	public static function wp_add_dashboard_widget( &$wp_dashboard_control_callbacks, &$request_get, $widget_id, $widget_name, $callback, $control_callback = null, $callback_args = null, $context = 'normal', $priority = 'core' ) {
		$screen = \get_current_screen();

		$private_callback_args = array( '__widget_basename' => $widget_name );

		if ( is_null( $callback_args ) ) {
			$callback_args = $private_callback_args;
		} elseif ( is_array( $callback_args ) ) {
			$callback_args = array_merge( $callback_args, $private_callback_args );
		}

		if ( $control_callback && is_callable( $control_callback ) && WP_Capabilities_Functions::current_user_can( 'edit_dashboard' ) ) {
			$wp_dashboard_control_callbacks[ $widget_id ] = $control_callback;

			if ( isset( $request_get['edit'] ) && $widget_id === $request_get['edit'] ) {
				list($url)    = explode( '#', WP_Functions_Functions::add_query_arg( 'edit', false ), 2 );
				$widget_name .= ' <span class="postbox-title-action"><a href="' . WP_Formatting_Functions::esc_url( $url ) . '">' . __( 'Cancel' ) . '</a></span>';
				$callback     = '_wp_dashboard_control_callback';
			} else {
				list($url)    = explode( '#', WP_Functions_Functions::add_query_arg( 'edit', $widget_id ), 2 );
				$widget_name .= ' <span class="postbox-title-action"><a href="' . WP_Formatting_Functions::esc_url( "$url#$widget_id" ) . '" class="edit-box open-box">' . __( 'Configure' ) . '</a></span>';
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

		WP_Admin_Template_Functions::add_meta_box( $widget_id, $widget_name, $callback, $screen, $context, $priority, $callback_args );
	}

	/** @see _wp_dashboard_control_callback() */
	public static function _wp_dashboard_control_callback( $dashboard, $meta_box ) {
		echo '<form method="post" class="dashboard-widget-control-form wp-clearfix">';
		\wp_dashboard_trigger_widget_control( $meta_box['id'] );
		WP_Functions_Functions::wp_nonce_field( 'edit-dashboard-widget_' . $meta_box['id'], 'dashboard-widget-nonce' );
		echo '<input type="hidden" name="widget_id" value="' . WP_Formatting_Functions::esc_attr( $meta_box['id'] ) . '" />';
		WP_Admin_Template_Functions::submit_button( __( 'Save Changes' ) );
		echo '</form>';
	}

	/** @see wp_dashboard_recent_drafts() */
	public static function wp_dashboard_recent_drafts( $drafts = false ) {
		if ( ! $drafts ) {
			$query_args = array(
				'post_type'      => 'post',
				'post_status'    => 'draft',
				'author'         => WP_User_Functions::get_current_user_id(),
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

			$drafts = WP_Post_Functions::get_posts( $query_args );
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
				WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'edit.php?post_status=draft' ) ),
				__( 'View all drafts' )
			);
		}

		echo '<h2 class="hide-if-no-js">' . __( 'Your Recent Drafts' ) . "</h2>\n";
		echo '<ul>';

		/* translators: Maximum number of words used in a preview of a draft on the dashboard. */
		$draft_length = (int) _x( '10', 'draft_length' );

		$drafts = array_slice( $drafts, 0, 3 );
		foreach ( $drafts as $draft ) {
			$url   = WP_Link_Template_Functions::get_edit_post_link( $draft->ID );
			$title = WP_Admin_Template_Functions::_draft_or_post_title( $draft->ID );

			echo "<li>\n";
			printf(
				'<div class="draft-title"><a href="%s" aria-label="%s">%s</a><time datetime="%s">%s</time></div>',
				WP_Formatting_Functions::esc_url( $url ),
				/* translators: %s: Post title. */
				WP_Formatting_Functions::esc_attr( sprintf( __( 'Edit &#8220;%s&#8221;' ), $title ) ),
				WP_Formatting_Functions::esc_html( $title ),
				WP_General_Template_Functions::get_the_time( 'c', $draft ),
				WP_General_Template_Functions::get_the_time( __( 'F j, Y' ), $draft )
			);

			$the_content = WP_Formatting_Functions::wp_trim_words( $draft->post_content, $draft_length );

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

		$future_posts = WP_Admin_Dashboard_Functions::wp_dashboard_recent_posts(
			array(
				'max'    => 5,
				'status' => 'future',
				'order'  => 'ASC',
				'title'  => __( 'Publishing Soon' ),
				'id'     => 'future-posts',
			)
		);
		$recent_posts = WP_Admin_Dashboard_Functions::wp_dashboard_recent_posts(
			array(
				'max'    => 5,
				'status' => 'publish',
				'order'  => 'DESC',
				'title'  => __( 'Recently Published' ),
				'id'     => 'published-posts',
			)
		);

		$recent_comments = WP_Admin_Dashboard_Functions::wp_dashboard_recent_comments();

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

			$today    = WP_Functions_Functions::current_time( 'Y-m-d' );
			$tomorrow = WP_Functions_Functions::current_datetime()->modify( '+1 day' )->format( 'Y-m-d' );
			$year     = WP_Functions_Functions::current_time( 'Y' );

			while ( $posts->have_posts() ) {
				$posts->the_post();

				$time = WP_General_Template_Functions::get_the_time( 'U' );

				if ( ! is_int( $time ) ) {
					/* translators: Date and time format for recent posts on the dashboard, from a different calendar year, see https://www.php.net/manual/datetime.format.php */
					$date = WP_General_Template_Functions::get_the_date( __( 'M jS Y' ) );
				} elseif ( gmdate( 'Y-m-d', $time ) === $today ) {
					$date = __( 'Today' );
				} elseif ( gmdate( 'Y-m-d', $time ) === $tomorrow ) {
					$date = __( 'Tomorrow' );
				} elseif ( gmdate( 'Y', $time ) !== $year ) {
					/* translators: Date and time format for recent posts on the dashboard, from a different calendar year, see https://www.php.net/manual/datetime.format.php */
					$date = WP_Functions_Functions::date_i18n( __( 'M jS Y' ), $time );
				} else {
					/* translators: Date and time format for recent posts on the dashboard, see https://www.php.net/manual/datetime.format.php */
					$date = WP_Functions_Functions::date_i18n( __( 'M jS' ), $time );
				}

				// Use the post edit link for those who can edit, the permalink otherwise.
				$recent_post_link = WP_Capabilities_Functions::current_user_can( 'edit_post', WP_Post_Template_Functions::get_the_ID() ) ? WP_Link_Template_Functions::get_edit_post_link() : WP_Link_Template_Functions::get_permalink();

				$draft_or_post_title = WP_Admin_Template_Functions::_draft_or_post_title();
				printf(
					'<li><span>%1$s</span> <a href="%2$s" aria-label="%3$s">%4$s</a></li>',
					/* translators: 1: Relative date, 2: Time. */
					sprintf( _x( '%1$s, %2$s', 'dashboard' ), $date, WP_General_Template_Functions::get_the_time() ),
					$recent_post_link,
					/* translators: %s: Post title. */
					WP_Formatting_Functions::esc_attr( sprintf( __( 'Edit &#8220;%s&#8221;' ), $draft_or_post_title ) ),
					$draft_or_post_title
				);
			}

			echo '</ul>';
			echo '</div>';

		} else {
			return false;
		}

		WP_Query_Functions::wp_reset_postdata();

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

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_posts' ) ) {
			$comments_query['status'] = 'approve';
		}

		$comments_count = 0;
		do {
			$possible = WP_Comment_Functions::get_comments( $comments_query );

			if ( empty( $possible ) || ! is_array( $possible ) ) {
				break;
			}

			foreach ( $possible as $comment ) {
				if ( ! WP_Capabilities_Functions::current_user_can( 'edit_post', $comment->comment_post_ID )
					&& ( WP_Post_Template_Functions::post_password_required( $comment->comment_post_ID )
						|| ! WP_Capabilities_Functions::current_user_can( 'read_post', $comment->comment_post_ID ) )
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
				\_wp_dashboard_recent_comments_row( $comment );
			}
			echo '</ul>';

			if ( WP_Capabilities_Functions::current_user_can( 'edit_posts' ) ) {
				echo '<h3 class="screen-reader-text">' .
					/* translators: Hidden accessibility text. */
					__( 'View more comments' ) .
				'</h3>';
				WP_Admin_List_Table_Functions::_get_list_table( 'WP_Comments_List_Table' )->views();
			}

			WP_Admin_Template_Functions::wp_comment_reply( -1, false, 'dashboard', false );
			WP_Admin_Template_Functions::wp_comment_trashnotice();

			echo '</div>';
		} else {
			return false;
		}
		return true;
	}

	/** @see wp_dashboard_rss_output() */
	public static function wp_dashboard_rss_output( $widget_id ) {
		$widgets = WP_Option_Functions::get_option( 'dashboard_widget_options' );
		echo '<div class="rss-widget">';
		WP_Widgets_Functions::wp_widget_rss_output( $widgets[ $widget_id ] );
		echo '</div>';
	}

	/** @see wp_dashboard_trigger_widget_control() */
	public static function wp_dashboard_trigger_widget_control( &$wp_dashboard_control_callbacks, $widget_control_id = false ) {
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
	public static function wp_dashboard_rss_control( &$request_server, &$request_post, $widget_id, $form_inputs = array() ) {
		$widget_options = WP_Option_Functions::get_option( 'dashboard_widget_options' );

		if ( ! $widget_options ) {
			$widget_options = array();
		}

		$widget_options[ $widget_id ] ??= array();

		$number = 1; // Hack to use wp_widget_rss_form().

		$widget_options[ $widget_id ]['number'] = $number;

		if ( 'POST' === $request_server['REQUEST_METHOD'] && isset( $request_post['widget-rss'][ $number ] ) ) {
			$request_post['widget-rss'][ $number ]         = WP_Formatting_Functions::wp_unslash( $request_post['widget-rss'][ $number ] );
			$widget_options[ $widget_id ]           = WP_Widgets_Functions::wp_widget_rss_process( $request_post['widget-rss'][ $number ] );
			$widget_options[ $widget_id ]['number'] = $number;

			// Title is optional. If blank, fill it if possible.
			if ( ! $widget_options[ $widget_id ]['title'] && isset( $request_post['widget-rss'][ $number ]['title'] ) ) {
				$rss = WP_Feed_Functions::fetch_feed( $widget_options[ $widget_id ]['url'] );
				if ( WP_Load_Functions::is_wp_error( $rss ) ) {
					$widget_options[ $widget_id ]['title'] = htmlentities( __( 'Unknown Feed' ) );
				} else {
					$widget_options[ $widget_id ]['title'] = htmlentities( strip_tags( $rss->get_title() ) );
					$rss->__destruct();
					unset( $rss );
				}
			}

			WP_Option_Functions::update_option( 'dashboard_widget_options', $widget_options, false );

			$locale    = WP_L10n_Functions::get_user_locale();
			$cache_key = 'dash_v2_' . md5( $widget_id . '_' . $locale );
			WP_Option_Functions::delete_transient( $cache_key );
		}

		WP_Widgets_Functions::wp_widget_rss_form( $widget_options[ $widget_id ], $form_inputs );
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

		WP_Admin_Dashboard_Functions::wp_dashboard_cached_rss_widget( 'dashboard_primary', 'wp_dashboard_primary_output', $feeds );
	}

	/** @see wp_dashboard_primary_output() */
	public static function wp_dashboard_primary_output( $widget_id, $feeds ) {
		foreach ( $feeds as $type => $args ) {
			$args['type'] = $type;
			echo '<div class="rss-widget">';
				WP_Widgets_Functions::wp_widget_rss_output( $args['url'], $args );
			echo '</div>';
		}
	}

	/** @see wp_dashboard_browser_nag() */
	public static function wp_dashboard_browser_nag( &$is_IE, &$request_server ) {
		$notice   = '';
		$response = WP_Admin_Dashboard_Functions::wp_check_browser_version( $request_server );

		if ( $response ) {
			if ( $is_IE ) {
				$msg = __( 'Internet Explorer does not give you the best WordPress experience. Switch to Microsoft Edge, or another more modern browser to get the most from your site.' );
			} elseif ( $response['insecure'] ) {
				$msg = sprintf(
					/* translators: %s: Browser name and link. */
					__( "It looks like you're using an insecure version of %s. Using an outdated browser makes your computer unsafe. For the best WordPress experience, please update your browser." ),
					sprintf( '<a href="%s">%s</a>', WP_Formatting_Functions::esc_url( $response['update_url'] ), WP_Formatting_Functions::esc_html( $response['name'] ) )
				);
			} else {
				$msg = sprintf(
					/* translators: %s: Browser name and link. */
					__( "It looks like you're using an old version of %s. For the best WordPress experience, please update your browser." ),
					sprintf( '<a href="%s">%s</a>', WP_Formatting_Functions::esc_url( $response['update_url'] ), WP_Formatting_Functions::esc_html( $response['name'] ) )
				);
			}

			$browser_nag_class = '';
			if ( ! empty( $response['img_src'] ) ) {
				$img_src = ( WP_Load_Functions::is_ssl() && ! empty( $response['img_src_ssl'] ) ) ? $response['img_src_ssl'] : $response['img_src'];

				$notice           .= '<div class="alignright browser-icon"><img src="' . WP_Formatting_Functions::esc_url( $img_src ) . '" alt="" /></div>';
				$browser_nag_class = ' has-browser-icon';
			}
			$notice .= "<p class='browser-update-nag{$browser_nag_class}'>{$msg}</p>";

			$browsehappy = 'https://browsehappy.com/';
			$locale      = WP_L10n_Functions::get_user_locale();
			if ( 'en_US' !== $locale ) {
				$browsehappy = WP_Functions_Functions::add_query_arg( 'locale', $locale, $browsehappy );
			}

			if ( $is_IE ) {
				$msg_browsehappy = sprintf(
					/* translators: %s: Browse Happy URL. */
					__( 'Learn how to <a href="%s" class="update-browser-link">browse happy</a>' ),
					WP_Formatting_Functions::esc_url( $browsehappy )
				);
			} else {
				$msg_browsehappy = sprintf(
					/* translators: 1: Browser update URL, 2: Browser name, 3: Browse Happy URL. */
					__( '<a href="%1$s" class="update-browser-link">Update %2$s</a> or learn how to <a href="%3$s" class="browse-happy-link">browse happy</a>' ),
					WP_Formatting_Functions::esc_attr( $response['update_url'] ),
					WP_Formatting_Functions::esc_html( $response['name'] ),
					WP_Formatting_Functions::esc_url( $browsehappy )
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
		$response = \wp_check_browser_version();

		if ( $response && $response['insecure'] ) {
			$classes[] = 'browser-insecure';
		}

		return $classes;
	}

	/** @see wp_check_browser_version() */
	public static function wp_check_browser_version( &$request_server ) {
		if ( empty( $request_server['HTTP_USER_AGENT'] ) ) {
			return false;
		}

		$key = md5( $request_server['HTTP_USER_AGENT'] );

		$response = WP_Option_Functions::get_site_transient( 'browser_' . $key );

		if ( false === $response ) {
			$url     = 'http://api.wordpress.org/core/browse-happy/1.1/';
			$options = array(
				'body'       => array( 'useragent' => $request_server['HTTP_USER_AGENT'] ),
				'user-agent' => 'WordPress/' . WP_Functions_Functions::wp_get_wp_version() . '; ' . WP_Link_Template_Functions::home_url( '/' ),
			);

			if ( WP_HTTP_Functions::wp_http_supports( array( 'ssl' ) ) ) {
				$url = WP_Link_Template_Functions::set_url_scheme( $url, 'https' );
			}

			$response = WP_HTTP_Functions::wp_remote_post( $url, $options );

			if ( WP_Load_Functions::is_wp_error( $response ) || 200 !== WP_HTTP_Functions::wp_remote_retrieve_response_code( $response ) ) {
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
			$response = json_decode( WP_HTTP_Functions::wp_remote_retrieve_body( $response ), true );

			if ( ! is_array( $response ) ) {
				return false;
			}

			WP_Option_Functions::set_site_transient( 'browser_' . $key, $response, WEEK_IN_SECONDS );
		}

		return $response;
	}

	/** @see dashboard_php_nag_class() */
	public static function dashboard_php_nag_class( $classes ) {
		$response = WP_Admin_Misc_Functions::wp_check_php_version();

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

	/** @see wp_dashboard() */
	public static function wp_dashboard() {
		$screen      = \get_current_screen();
		$columns     = WP_Load_Functions::absint( $screen->get_columns() );
		$columns_css = '';

		if ( $columns ) {
			$columns_css = " columns-$columns";
		}
		?>
<div id="dashboard-widgets" class="metabox-holder<?php echo $columns_css; ?>">
	<div id="postbox-container-1" class="postbox-container">
	<?php WP_Admin_Template_Functions::do_meta_boxes( $screen->id, 'normal', '' ); ?>
	</div>
	<div id="postbox-container-2" class="postbox-container">
	<?php WP_Admin_Template_Functions::do_meta_boxes( $screen->id, 'side', '' ); ?>
	</div>
	<div id="postbox-container-3" class="postbox-container">
	<?php WP_Admin_Template_Functions::do_meta_boxes( $screen->id, 'column3', '' ); ?>
	</div>
	<div id="postbox-container-4" class="postbox-container">
	<?php WP_Admin_Template_Functions::do_meta_boxes( $screen->id, 'column4', '' ); ?>
	</div>
</div>

	<?php
		WP_Functions_Functions::wp_nonce_field( 'closedpostboxes', 'closedpostboxesnonce', false );
		WP_Functions_Functions::wp_nonce_field( 'meta-box-order', 'meta-box-order-nonce', false );
	}

	/** @see wp_dashboard_right_now() */
	public static function wp_dashboard_right_now() {
		?>
	<div class="main">
	<ul>
	<?php
		// Posts and Pages.
		foreach ( array( 'post', 'page' ) as $post_type ) {
			$num_posts = WP_Post_Functions::wp_count_posts( $post_type );

			if ( $num_posts && $num_posts->publish ) {
				if ( 'post' === $post_type ) {
					/* translators: %s: Number of posts. */
					$text = _n( '%s Published post', '%s Published posts', $num_posts->publish );
				} else {
					/* translators: %s: Number of pages. */
					$text = _n( '%s Published page', '%s Published pages', $num_posts->publish );
				}

				$text             = sprintf( $text, WP_Functions_Functions::number_format_i18n( $num_posts->publish ) );
				$post_type_object = WP_Post_Functions::get_post_type_object( $post_type );
				$icon             = WP_Icons_Functions::wp_get_icon( 'post' === $post_type ? 'core-admin/pin' : 'core-admin/page', array( 'size' => 20 ) );

				if ( $post_type_object && WP_Capabilities_Functions::current_user_can( $post_type_object->cap->edit_posts ) ) {
					$url = WP_Functions_Functions::add_query_arg(
						array(
							'post_status' => 'publish',
							'post_type'   => $post_type,
						),
						WP_Link_Template_Functions::admin_url( 'edit.php' )
					);
					printf( '<li class="%1$s-count"><a href="%2$s">%3$s%4$s</a></li>', $post_type, WP_Formatting_Functions::esc_url( $url ), $icon, WP_Formatting_Functions::esc_html( $text ) );
				} else {
					printf( '<li class="%1$s-count"><span>%2$s%3$s</span></li>', $post_type, $icon, WP_Formatting_Functions::esc_html( $text ) );
				}
			}
		}

		// Comments.
		$num_comm = WP_Comment_Functions::wp_count_comments();

		if ( $num_comm && ( $num_comm->approved || $num_comm->moderated ) ) {
			/* translators: %s: Number of comments. */
			$text = sprintf( _n( '%s Comment', '%s Comments', $num_comm->approved ), WP_Functions_Functions::number_format_i18n( $num_comm->approved ) );
			?>
		<li class="comment-count">
			<a href="edit-comments.php"><?php echo WP_Icons_Functions::wp_get_icon( 'core-admin/comment', array( 'size' => 20 ) ); ?><span class="comments-count-text"><?php echo $text; ?></span></a>
		</li>
		<?php
			$moderated_comments_count_i18n = WP_Functions_Functions::number_format_i18n( $num_comm->moderated );
			/* translators: %s: Number of comments. */
			$text = sprintf( _n( '%s Comment in moderation', '%s Comments in moderation', $num_comm->moderated ), $moderated_comments_count_i18n );
			?>
		<li class="comment-mod-count<?php echo ! $num_comm->moderated ? ' hidden' : ''; ?>">
			<a href="edit-comments.php?comment_status=moderated"><?php echo WP_Icons_Functions::wp_get_icon( 'core-admin/post-comments', array( 'size' => 20 ) ); ?><span class="comments-in-moderation-text"><?php echo $text; ?></span></a>
		</li>
		<?php
		}

		/**
		 * Filters the array of extra elements to list in the 'At a Glance'
		 * dashboard widget.
		 *
		 * Prior to 3.8.0, the widget was named 'Right Now'. Each element
		 * is wrapped in list-item tags on output.
		 *
		 * @since 3.8.0
		 *
		 * @param string[] $items Array of extra 'At a Glance' widget items.
		 */
		$elements = apply_filters( 'dashboard_glance_items', array() );

		if ( $elements ) {
			echo '<li>' . implode( "</li>\n<li>", $elements ) . "</li>\n";
		}

		?>
	</ul>
	<?php
		WP_Admin_Update_Functions::update_right_now_message();

		// Check if search engines are asked not to index this site.
		if ( ! WP_Load_Functions::is_network_admin() && ! WP_Load_Functions::is_user_admin()
			&& WP_Capabilities_Functions::current_user_can( 'manage_options' ) && ! WP_Option_Functions::get_option( 'blog_public' )
		) {

			/**
			 * Filters the link title attribute for the 'Search engines discouraged'
			 * message displayed in the 'At a Glance' dashboard widget.
			 *
			 * Prior to 3.8.0, the widget was named 'Right Now'.
			 *
			 * @since 3.0.0
			 * @since 4.5.0 The default for `$title` was updated to an empty string.
			 *
			 * @param string $title Default attribute text.
			 */
			$title = apply_filters( 'privacy_on_link_title', '' );

			/**
			 * Filters the link label for the 'Search engines discouraged' message
			 * displayed in the 'At a Glance' dashboard widget.
			 *
			 * Prior to 3.8.0, the widget was named 'Right Now'.
			 *
			 * @since 3.0.0
			 *
			 * @param string $content Default text.
			 */
			$content = apply_filters( 'privacy_on_link_text', __( 'Search engines discouraged' ) );

			$title_attr = '' === $title ? '' : " title='$title'";

			$icon = WP_Icons_Functions::wp_get_icon( 'core-admin/info', array( 'size' => 20 ) );
			echo "<p class='search-engines-info'><a href='options-reading.php'$title_attr>$icon$content</a></p>";
		}
		?>
	</div>
	<?php
		/*
		 * activity_box_end has a core action, but only prints content when multisite.
		 * Using an output buffer is the only way to really check if anything's displayed here.
		 */
		ob_start();

		/**
		 * Fires at the end of the 'At a Glance' dashboard widget.
		 *
		 * Prior to 3.8.0, the widget was named 'Right Now'.
		 *
		 * @since 2.5.0
		 */
		do_action( 'rightnow_end' );

		/**
		 * Fires at the end of the 'At a Glance' dashboard widget.
		 *
		 * Prior to 3.8.0, the widget was named 'Right Now'.
		 *
		 * @since 2.0.0
		 */
		do_action( 'activity_box_end' );

		$actions = ob_get_clean();

		if ( ! empty( $actions ) ) :
			?>
	<div class="sub">
		<?php echo $actions; ?>
	</div>
		<?php
		endif;
	}

	/** @see wp_network_dashboard_right_now() */
	public static function wp_network_dashboard_right_now() {
		$actions = array();

		if ( WP_Capabilities_Functions::current_user_can( 'create_sites' ) ) {
			$actions['create-site'] = '<a href="' . WP_Link_Template_Functions::network_admin_url( 'site-new.php' ) . '">' . __( 'Create a New Site' ) . '</a>';
		}
		if ( WP_Capabilities_Functions::current_user_can( 'create_users' ) ) {
			$actions['create-user'] = '<a href="' . WP_Link_Template_Functions::network_admin_url( 'user-new.php' ) . '">' . __( 'Create a New User' ) . '</a>';
		}

		$c_users = WP_User_Functions::get_user_count();
		$c_blogs = WP_MS_Functions_Functions::get_blog_count();

		/* translators: %s: Number of users on the network. */
		$user_text = sprintf( _n( '%s user', '%s users', $c_users ), WP_Functions_Functions::number_format_i18n( $c_users ) );
		/* translators: %s: Number of sites on the network. */
		$blog_text = sprintf( _n( '%s site', '%s sites', $c_blogs ), WP_Functions_Functions::number_format_i18n( $c_blogs ) );

		/* translators: 1: Text indicating the number of sites on the network, 2: Text indicating the number of users on the network. */
		$sentence = sprintf( __( 'You have %1$s and %2$s.' ), $blog_text, $user_text );

		if ( $actions ) {
			echo '<ul class="subsubsub">';
			foreach ( $actions as $class => $action ) {
				$actions[ $class ] = "\t<li class='$class'>$action";
			}
			echo implode( " |</li>\n", $actions ) . "</li>\n";
			echo '</ul>';
		}
		?>
	<br class="clear" />

	<p class="youhave"><?php echo $sentence; ?></p>


	<?php
			/**
			 * Fires in the Network Admin 'Right Now' dashboard widget
			 * just before the user and site search form fields.
			 *
			 * @since MU (3.0.0)
			 */
			do_action( 'wpmuadminresult' );
		?>

	<form action="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::network_admin_url( 'users.php' ) ); ?>" method="get">
		<p>
			<label class="screen-reader-text" for="search-users">
				<?php
					/* translators: Hidden accessibility text. */
					_e( 'Search Users' );
					?>
			</label>
			<input type="search" name="s" value="" size="30" autocomplete="off" id="search-users" />
			<?php WP_Admin_Template_Functions::submit_button( __( 'Search Users' ), '', false, false, array( 'id' => 'submit_users' ) ); ?>
		</p>
	</form>

	<form action="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::network_admin_url( 'sites.php' ) ); ?>" method="get">
		<p>
			<label class="screen-reader-text" for="search-sites">
				<?php
					/* translators: Hidden accessibility text. */
					_e( 'Search Sites' );
					?>
			</label>
			<input type="search" name="s" value="" size="30" autocomplete="off" id="search-sites" />
			<?php WP_Admin_Template_Functions::submit_button( __( 'Search Sites' ), '', false, false, array( 'id' => 'submit_sites' ) ); ?>
		</p>
	</form>
	<?php
		/**
		 * Fires at the end of the 'Right Now' widget in the Network Admin dashboard.
		 *
		 * @since MU (3.0.0)
		 */
		do_action( 'mu_rightnow_end' );

		/**
		 * Fires at the end of the 'Right Now' widget in the Network Admin dashboard.
		 *
		 * @since MU (3.0.0)
		 */
		do_action( 'mu_activity_box_end' );
	}

	/** @see wp_dashboard_quick_press() */
	public static function wp_dashboard_quick_press( &$post_ID, $message = false, $notice_type = 'error' ) {
		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_posts' ) ) {
			return;
		}

		// Check if a new auto-draft (= no new post_ID) is needed or if the old can be used.
		$last_post_id = (int) WP_User_Functions::get_user_option( 'dashboard_quick_press_last_post_id' ); // Get the last post_ID.

		if ( $last_post_id ) {
			$post = WP_Post_Functions::get_post( $last_post_id );

			if ( empty( $post ) || 'auto-draft' !== $post->post_status ) { // auto-draft doesn't exist anymore.
				$post = WP_Admin_Post_Functions::get_default_post_to_edit( 'post', true );
				WP_User_Functions::update_user_option( WP_User_Functions::get_current_user_id(), 'dashboard_quick_press_last_post_id', (int) $post->ID ); // Save post_ID.
			} else {
				$post->post_title = ''; // Remove the auto draft title.
			}
		} else {
			$post            = WP_Admin_Post_Functions::get_default_post_to_edit( 'post', true );
			$user_id         = WP_User_Functions::get_current_user_id();
			$user_blogs      = WP_User_Functions::get_blogs_of_user( $user_id );
			$current_blog_id = WP_Load_Functions::get_current_blog_id();

			// Don't create an option if this is a super admin who does not belong to this site.
			if ( isset( $user_blogs[ $current_blog_id ] ) ) {
				WP_User_Functions::update_user_option( $user_id, 'dashboard_quick_press_last_post_id', (int) $post->ID ); // Save post_ID.
			}
		}

		$post_ID = (int) $post->ID;
		?>

	<form name="post" action="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'post.php' ) ); ?>" method="post" id="quick-press" class="hide-if-no-js">

		<?php
			if ( $message ) {
				WP_Functions_Functions::wp_admin_notice(
					$message,
					array(
						'type'       => $notice_type,
						'attributes' => array(
							'role' => 'alert',
						),
					)
				);
			}
			?>

		<div class="input-text-wrap" id="title-wrap">
			<label for="title">
				<?php
					/** This filter is documented in wp-admin/edit-form-advanced.php */
					echo apply_filters( 'enter_title_here', __( 'Title' ), $post );
					?>
			</label>
			<input type="text" name="post_title" id="title" autocomplete="off" />
		</div>

		<div class="textarea-wrap" id="description-wrap">
			<label for="content"><?php _e( 'Content' ); ?></label>
			<textarea name="content" id="content" placeholder="<?php esc_attr_e( 'What&#8217;s on your mind?' ); ?>" class="mceEditor" rows="3" cols="15" autocomplete="off"></textarea>
		</div>

		<p class="submit">
			<input type="hidden" name="action" id="quickpost-action" value="post-quickdraft-save" />
			<input type="hidden" name="post_ID" value="<?php echo $post_ID; ?>" />
			<input type="hidden" name="post_type" value="post" />
			<?php WP_Functions_Functions::wp_nonce_field( 'add-post' ); ?>
			<?php WP_Admin_Template_Functions::submit_button( __( 'Save Draft' ), 'primary', 'save', false, array( 'id' => 'save-post' ) ); ?>
			<br class="clear" />
		</p>

	</form>
	<?php
		WP_Admin_Dashboard_Functions::wp_dashboard_recent_drafts();
	}

	/** @see _wp_dashboard_recent_comments_row() */
	public static function _wp_dashboard_recent_comments_row( &$wp_dependency_comment, &$comment, $show_date = true ) {
		$wp_dependency_comment = clone $comment;

		if ( $comment->comment_post_ID > 0 ) {
			$comment_post_title = WP_Admin_Template_Functions::_draft_or_post_title( $comment->comment_post_ID );
			$comment_post_url   = WP_Link_Template_Functions::get_the_permalink( $comment->comment_post_ID );
			$comment_post_link  = '<a href="' . WP_Formatting_Functions::esc_url( $comment_post_url ) . '">' . $comment_post_title . '</a>';
		} else {
			$comment_post_link = '';
		}

		$actions_string = '';
		if ( WP_Capabilities_Functions::current_user_can( 'edit_comment', $comment->comment_ID ) ) {
			// Pre-order it: Approve | Reply | Edit | Spam | Trash.
			$actions = array(
				'approve'   => '',
				'unapprove' => '',
				'reply'     => '',
				'edit'      => '',
				'spam'      => '',
				'trash'     => '',
				'delete'    => '',
				'view'      => '',
			);

			$approve_nonce = WP_Formatting_Functions::esc_html( '_wpnonce=' . wp_create_nonce( 'approve-comment_' . $comment->comment_ID ) );
			$del_nonce     = WP_Formatting_Functions::esc_html( '_wpnonce=' . wp_create_nonce( 'delete-comment_' . $comment->comment_ID ) );

			$action_string = 'comment.php?action=%s&p=' . $comment->comment_post_ID . '&c=' . $comment->comment_ID . '&%s';

			$approve_url   = sprintf( $action_string, 'approvecomment', $approve_nonce );
			$unapprove_url = sprintf( $action_string, 'unapprovecomment', $approve_nonce );
			$spam_url      = sprintf( $action_string, 'spamcomment', $del_nonce );
			$trash_url     = sprintf( $action_string, 'trashcomment', $del_nonce );
			$delete_url    = sprintf( $action_string, 'deletecomment', $del_nonce );

			$actions['approve'] = sprintf(
				'<a href="%s" data-wp-lists="%s" class="vim-a aria-button-if-js" aria-label="%s">%s</a>',
				WP_Formatting_Functions::esc_url( $approve_url ),
				"dim:the-comment-list:comment-{$comment->comment_ID}:unapproved:e7e7d3:e7e7d3:new=approved",
				esc_attr__( 'Approve this comment' ),
				__( 'Approve' )
			);

			$actions['unapprove'] = sprintf(
				'<a href="%s" data-wp-lists="%s" class="vim-u aria-button-if-js" aria-label="%s">%s</a>',
				WP_Formatting_Functions::esc_url( $unapprove_url ),
				"dim:the-comment-list:comment-{$comment->comment_ID}:unapproved:e7e7d3:e7e7d3:new=unapproved",
				esc_attr__( 'Unapprove this comment' ),
				__( 'Unapprove' )
			);

			$actions['edit'] = sprintf(
				'<a href="%s" aria-label="%s">%s</a>',
				"comment.php?action=editcomment&amp;c={$comment->comment_ID}",
				esc_attr__( 'Edit this comment' ),
				__( 'Edit' )
			);

			$actions['reply'] = sprintf(
				'<button type="button" onclick="window.commentReply && commentReply.open(\'%s\',\'%s\');" class="vim-r button-link hide-if-no-js" aria-label="%s">%s</button>',
				$comment->comment_ID,
				$comment->comment_post_ID,
				esc_attr__( 'Reply to this comment' ),
				/* translators: Comment reply button text. */
				_x( 'Reply', 'verb' )
			);

			$actions['spam'] = sprintf(
				'<a href="%s" data-wp-lists="%s" class="vim-s vim-destructive aria-button-if-js" aria-label="%s">%s</a>',
				WP_Formatting_Functions::esc_url( $spam_url ),
				"delete:the-comment-list:comment-{$comment->comment_ID}::spam=1",
				esc_attr__( 'Mark this comment as spam' ),
				/* translators: "Mark as spam" link. */
				_x( 'Spam', 'verb' )
			);

			if ( ! EMPTY_TRASH_DAYS ) {
				$actions['delete'] = sprintf(
					'<a href="%s" data-wp-lists="%s" class="delete vim-d vim-destructive aria-button-if-js" aria-label="%s">%s</a>',
					WP_Formatting_Functions::esc_url( $delete_url ),
					"delete:the-comment-list:comment-{$comment->comment_ID}::trash=1",
					esc_attr__( 'Delete this comment permanently' ),
					__( 'Delete Permanently' )
				);
			} else {
				$actions['trash'] = sprintf(
					'<a href="%s" data-wp-lists="%s" class="delete vim-d vim-destructive aria-button-if-js" aria-label="%s">%s</a>',
					WP_Formatting_Functions::esc_url( $trash_url ),
					"delete:the-comment-list:comment-{$comment->comment_ID}::trash=1",
					esc_attr__( 'Move this comment to the Trash' ),
					_x( 'Trash', 'verb' )
				);
			}

			$actions['view'] = sprintf(
				'<a class="comment-link" href="%s" aria-label="%s">%s</a>',
				WP_Formatting_Functions::esc_url( WP_Comment_Template_Functions::get_comment_link( $comment ) ),
				esc_attr__( 'View this comment' ),
				__( 'View' )
			);

			/** This filter is documented in wp-admin/includes/class-wp-comments-list-table.php */
			$actions = apply_filters( 'comment_row_actions', array_filter( $actions ), $comment );

			$i = 0;

			foreach ( $actions as $action => $link ) {
				++$i;

				if ( ( ( 'approve' === $action || 'unapprove' === $action ) && 2 === $i )
					|| 1 === $i
				) {
					$separator = '';
				} else {
					$separator = ' | ';
				}

				// Reply and quickedit need a hide-if-no-js span.
				if ( 'reply' === $action || 'quickedit' === $action ) {
					$action .= ' hide-if-no-js';
				}

				if ( 'view' === $action && '1' !== $comment->comment_approved ) {
					$action .= ' hidden';
				}

				$actions_string .= "<span class='$action'>{$separator}{$link}</span>";
			}
		}
		?>

		<li id="comment-<?php echo $comment->comment_ID; ?>" <?php WP_Comment_Template_Functions::comment_class( array( 'comment-item', WP_Comment_Functions::wp_get_comment_status( $comment ) ), $comment ); ?>>

			<?php
				$comment_row_class = '';

				if ( WP_Option_Functions::get_option( 'show_avatars' ) ) {
					echo get_avatar( $comment, 50, 'mystery' );
					$comment_row_class .= ' has-avatar';
				}
				?>

			<?php if ( ! $comment->comment_type || 'comment' === $comment->comment_type ) : ?>

			<div class="dashboard-comment-wrap has-row-actions <?php echo $comment_row_class; ?>">
			<p class="comment-meta">
				<?php
					// Comments might not have a post they relate to, e.g. programmatically created ones.
					if ( $comment_post_link ) {
						printf(
							/* translators: 1: Comment author, 2: Post link, 3: Notification if the comment is pending. */
							__( 'From %1$s on %2$s %3$s' ),
							'<cite class="comment-author">' . WP_Comment_Template_Functions::get_comment_author_link( $comment ) . '</cite>',
							$comment_post_link,
							'<span class="approve">' . __( '[Pending]' ) . '</span>'
						);
					} else {
						printf(
							/* translators: 1: Comment author, 2: Notification if the comment is pending. */
							__( 'From %1$s %2$s' ),
							'<cite class="comment-author">' . WP_Comment_Template_Functions::get_comment_author_link( $comment ) . '</cite>',
							'<span class="approve">' . __( '[Pending]' ) . '</span>'
						);
					}
					?>
			</p>

				<?php
				else :
					switch ( $comment->comment_type ) {
						case 'pingback':
							$type = __( 'Pingback' );
							break;
						case 'trackback':
							$type = __( 'Trackback' );
							break;
						default:
							$type = ucwords( $comment->comment_type );
					}
					$type = WP_Formatting_Functions::esc_html( $type );
					?>
			<div class="dashboard-comment-wrap has-row-actions">
			<p class="comment-meta">
				<?php
					// Pingbacks, Trackbacks or custom comment types might not have a post they relate to, e.g. programmatically created ones.
					if ( $comment_post_link ) {
						printf(
							/* translators: 1: Type of comment, 2: Post link, 3: Notification if the comment is pending. */
							_x( '%1$s on %2$s %3$s', 'dashboard' ),
							"<strong>$type</strong>",
							$comment_post_link,
							'<span class="approve">' . __( '[Pending]' ) . '</span>'
						);
					} else {
						printf(
							/* translators: 1: Type of comment, 2: Notification if the comment is pending. */
							_x( '%1$s %2$s', 'dashboard' ),
							"<strong>$type</strong>",
							'<span class="approve">' . __( '[Pending]' ) . '</span>'
						);
					}
					?>
			</p>
			<p class="comment-author"><?php WP_Comment_Template_Functions::comment_author_link( $comment ); ?></p>

			<?php endif; // comment_type ?>
			<blockquote><p><?php WP_Comment_Template_Functions::comment_excerpt( $comment ); ?></p></blockquote>
			<?php if ( $actions_string ) : ?>
			<p class="row-actions"><?php echo $actions_string; ?></p>
			<?php endif; ?>
			</div>
		</li>
	<?php
		$wp_dependency_comment = null;
	}

	/** @see wp_dashboard_cached_rss_widget() */
	public static function wp_dashboard_cached_rss_widget( $widget_id, $callback, $check_urls = array(), ...$args ) {
		$doing_ajax = WP_Load_Functions::wp_doing_ajax();
		$loading    = '<p class="widget-loading hide-if-no-js">' . __( 'Loading&hellip;' ) . '</p>';

		if ( empty( $check_urls ) ) {
			$widgets = WP_Option_Functions::get_option( 'dashboard_widget_options' );

			if ( empty( $widgets[ $widget_id ]['url'] ) && ! $doing_ajax ) {
				echo $loading;
				return false;
			}

			$check_urls = array( $widgets[ $widget_id ]['url'] );
		}

		$locale    = WP_L10n_Functions::get_user_locale();
		$cache_key = 'dash_v2_' . md5( $widget_id . '_' . $locale );
		$output    = WP_Option_Functions::get_transient( $cache_key );

		if ( false !== $output ) {
			echo $output;
			return true;
		}

		if ( ! $doing_ajax ) {
			echo $loading;
			return false;
		}

		if ( $callback && is_callable( $callback ) ) {
			array_unshift( $args, $widget_id, $check_urls );
			ob_start();
			call_user_func_array( $callback, $args );
			// Default lifetime in cache of 12 hours (same as the feeds).
			WP_Option_Functions::set_transient( $cache_key, ob_get_flush(), 12 * HOUR_IN_SECONDS );
		}

		return true;
	}

	/** @see wp_dashboard_events_news() */
	public static function wp_dashboard_events_news() {
		WP_Admin_Dashboard_Functions::wp_print_community_events_markup();

		?>

	<div class="wordpress-news hide-if-no-js">
		<?php WP_Admin_Dashboard_Functions::wp_dashboard_primary(); ?>
	</div>

	<p class="community-events-footer">
		<?php
				printf(
					'<a href="%1$s" target="_blank">%2$s <span class="screen-reader-text"> %3$s</span><span aria-hidden="true" class="dashicons dashicons-external"></span></a>',
					'https://make.wordpress.org/community/meetups-landing-page',
					__( 'Meetups' ),
					/* translators: Hidden accessibility text. */
					__( '(opens in a new tab)' )
				);
			?>

		|

		<?php
				printf(
					'<a href="%1$s" target="_blank">%2$s <span class="screen-reader-text"> %3$s</span><span aria-hidden="true" class="dashicons dashicons-external"></span></a>',
					'https://central.wordcamp.org/schedule/',
					__( 'WordCamps' ),
					/* translators: Hidden accessibility text. */
					__( '(opens in a new tab)' )
				);
			?>

		|

		<?php
				printf(
					'<a href="%1$s" target="_blank">%2$s <span class="screen-reader-text"> %3$s</span><span aria-hidden="true" class="dashicons dashicons-external"></span></a>',
					/* translators: If a Rosetta site exists (e.g. https://es.wordpress.org/news/), then use that. Otherwise, leave untranslated. */
					WP_Formatting_Functions::esc_url( _x( 'https://wordpress.org/news/', 'Events and News dashboard widget' ) ),
					__( 'News' ),
					/* translators: Hidden accessibility text. */
					__( '(opens in a new tab)' )
				);
			?>
	</p>

	<?php
	}

	/** @see wp_print_community_events_markup() */
	public static function wp_print_community_events_markup() {
		$community_events_notice  = '<p class="hide-if-js">' . __( 'The WordPress Events and News feeds require JavaScript.' ) . '</p>';
		$community_events_notice .= '<p class="community-events-error-occurred" aria-hidden="true">' . __( 'An error occurred. Please try again.' ) . '</p>';
		$community_events_notice .= '<p class="community-events-could-not-locate" aria-hidden="true"></p>';

		WP_Functions_Functions::wp_admin_notice(
			$community_events_notice,
			array(
				'type'               => 'error',
				'additional_classes' => array( 'community-events-errors', 'inline', 'hide-if-js' ),
				'paragraph_wrap'     => false,
			)
		);

		/*
		 * Hide the main element when the page first loads, because the content
		 * won't be ready until wp.communityEvents.renderEventsTemplate() has run.
		 */
		?>
	<div id="community-events" class="community-events" aria-hidden="true">
		<div class="activity-block">
			<p>
				<span id="community-events-location-message"></span>

				<button class="button-link community-events-toggle-location" aria-expanded="false">
					<span class="dashicons dashicons-location" aria-hidden="true"></span>
					<span class="community-events-location-edit"><?php _e( 'Select location' ); ?></span>
				</button>
			</p>

			<form class="community-events-form" aria-hidden="true" action="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'admin-ajax.php' ) ); ?>" method="post">
				<label for="community-events-location">
					<?php _e( 'City:' ); ?>
				</label>
				<?php
					/* translators: Replace with a city related to your locale.
					 * Test that it matches the expected location and has upcoming
					 * events before including it. If no cities related to your
					 * locale have events, then use a city related to your locale
					 * that would be recognizable to most users. Use only the city
					 * name itself, without any region or country. Use the endonym
					 * (native locale name) instead of the English name if possible.
					 */
					?>
				<input id="community-events-location" class="regular-text" type="text" name="community-events-location" placeholder="<?php esc_attr_e( 'Cincinnati' ); ?>" />

				<?php WP_Admin_Template_Functions::submit_button( __( 'Submit' ), 'secondary', 'community-events-submit', false ); ?>

				<button class="community-events-cancel button-link" type="button" aria-expanded="false">
					<?php _e( 'Cancel' ); ?>
				</button>

				<span class="spinner"></span>
			</form>
		</div>

		<ul class="community-events-results activity-block last"></ul>
	</div>

	<?php
	}

	/** @see wp_print_community_events_templates() */
	public static function wp_print_community_events_templates() {
		?>

	<script id="tmpl-community-events-attend-event-near" type="text/template">
		<?php
			printf(
				/* translators: %s: The name of a city. */
				__( 'Attend an upcoming event near %s.' ),
				'<strong>{{ data.location.description }}</strong>'
			);
			?>
	</script>

	<script id="tmpl-community-events-could-not-locate" type="text/template">
		<?php
			printf(
				/* translators: %s is the name of the city we couldn't locate.
				 * Replace the examples with cities in your locale, but test
				 * that they match the expected location before including them.
				 * Use endonyms (native locale names) whenever possible.
				 */
				__( '%s could not be located. Please try another nearby city. For example: Kansas City; Springfield; Portland.' ),
				'<em>{{data.unknownCity}}</em>'
			);
			?>
	</script>

	<script id="tmpl-community-events-event-list" type="text/template">
		<# _.each( data.events, function( event ) { #>
			<li class="event event-{{ event.type }} wp-clearfix">
				<div class="event-info">
					<div class="dashicons event-icon" aria-hidden="true"></div>
					<div class="event-info-inner">
						<a class="event-title" href="{{ event.url }}">{{ event.title }}</a>
						<# if ( event.type ) {
							const titleCaseEventType = event.type.replace(
								/\w\S*/g,
								function ( type ) { return type.charAt(0).toUpperCase() + type.substr(1).toLowerCase(); }
							);
						#>
							{{ 'wordcamp' === event.type ? 'WordCamp' : titleCaseEventType }}
							<span class="ce-separator" aria-hidden="true"></span>
						<# } #>
						<span class="event-city">{{ event.location.location }}</span>
					</div>
				</div>

				<div class="event-date-time">
					<span class="event-date">{{ event.user_formatted_date }}</span>
					<# if ( 'meetup' === event.type ) { #>
						<span class="event-time">
							{{ event.user_formatted_time }} {{ event.timeZoneAbbreviation }}
						</span>
					<# } #>
				</div>
			</li>
		<# } ) #>

		<# if ( data.events.length <= 2 ) { #>
			<li class="event-none">
				<?php
					printf(
						/* translators: %s: Localized meetup organization documentation URL. */
						__( 'Want more events? <a href="%s">Help organize the next one</a>!' ),
						__( 'https://make.wordpress.org/community/organize-event-landing-page/' )
					);
					?>
			</li>
		<# } #>

	</script>

	<script id="tmpl-community-events-no-upcoming-events" type="text/template">
		<li class="event-none">
			<# if ( data.location.description ) { #>
				<?php
					printf(
						/* translators: 1: The city the user searched for, 2: Meetup organization documentation URL. */
						__( 'There are no events scheduled near %1$s at the moment. Would you like to <a href="%2$s">organize a WordPress event</a>?' ),
						'{{ data.location.description }}',
						__( 'https://make.wordpress.org/community/handbook/meetup-organizer/welcome/' )
					);
					?>

			<# } else { #>
				<?php
					printf(
						/* translators: %s: Meetup organization documentation URL. */
						__( 'There are no events scheduled near you at the moment. Would you like to <a href="%s">organize a WordPress event</a>?' ),
						__( 'https://make.wordpress.org/community/handbook/meetup-organizer/welcome/' )
					);
					?>
			<# } #>
		</li>
	</script>
	<?php
	}

	/** @see wp_dashboard_quota() */
	public static function wp_dashboard_quota() {
		if ( ! WP_Load_Functions::is_multisite() || ! WP_Capabilities_Functions::current_user_can( 'upload_files' )
			|| WP_Option_Functions::get_site_option( 'upload_space_check_disabled' )
		) {
			return true;
		}

		$quota = WP_MS_Functions_Functions::get_space_allowed();
		$used  = WP_MS_Functions_Functions::get_space_used();

		if ( $used > $quota ) {
			$percentused = '100';
		} else {
			$percentused = ( $used / $quota ) * 100;
		}

		$used_class  = ( $percentused >= 70 ) ? ' warning' : '';
		$used        = round( $used, 2 );
		$percentused = number_format( $percentused );

		?>
	<h3 class="mu-storage"><?php _e( 'Storage Space' ); ?></h3>
	<div class="mu-storage">
	<ul>
		<li class="storage-count">
			<?php
				$text = sprintf(
					/* translators: %s: Number of megabytes. */
					__( '%s MB Space Allowed' ),
					WP_Functions_Functions::number_format_i18n( $quota )
				);
				printf(
					'<a href="%1$s">%2$s%3$s<span class="screen-reader-text"> (%4$s)</span></a>',
					WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'upload.php' ) ),
					WP_Icons_Functions::wp_get_icon( 'core-admin/media', array( 'size' => 20 ) ),
					$text,
					/* translators: Hidden accessibility text. */
					__( 'Manage Uploads' )
				);
				?>
		</li><li class="storage-count <?php echo $used_class; ?>">
			<?php
				$text = sprintf(
					/* translators: 1: Number of megabytes, 2: Percentage. */
					__( '%1$s MB (%2$s%%) Space Used' ),
					WP_Functions_Functions::number_format_i18n( $used, 2 ),
					$percentused
				);
				printf(
					'<a href="%1$s" class="musublink">%2$s%3$s<span class="screen-reader-text"> (%4$s)</span></a>',
					WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'upload.php' ) ),
					WP_Icons_Functions::wp_get_icon( $used_class ? 'core-admin/error' : 'core-admin/media', array( 'size' => 20 ) ),
					$text,
					/* translators: Hidden accessibility text. */
					__( 'Manage Uploads' )
				);
				?>
		</li>
	</ul>
	</div>
	<?php
		return null;
	}

	/** @see wp_dashboard_php_nag() */
	public static function wp_dashboard_php_nag() {
		$response = WP_Admin_Misc_Functions::wp_check_php_version();

		if ( ! $response ) {
			return;
		}

		if ( isset( $response['is_secure'] ) && ! $response['is_secure'] ) {
			// The `is_secure` array key name doesn't actually imply this is a secure version of PHP. It only means it receives security updates.

			if ( $response['is_lower_than_future_minimum'] ) {
				$message = sprintf(
					/* translators: %s: The server PHP version. */
					__( 'Your site is running on an outdated version of PHP (%s), which does not receive security updates and soon will not be supported by WordPress. Ensure that PHP is updated on your server as soon as possible. Otherwise you will not be able to upgrade WordPress.' ),
					PHP_VERSION
				);
			} else {
				$message = sprintf(
					/* translators: %s: The server PHP version. */
					__( 'Your site is running on an outdated version of PHP (%s), which does not receive security updates. It should be updated.' ),
					PHP_VERSION
				);
			}
		} elseif ( $response['is_lower_than_future_minimum'] ) {
			$message = sprintf(
				/* translators: %s: The server PHP version. */
				__( 'Your site is running on an outdated version of PHP (%s), which soon will not be supported by WordPress. Ensure that PHP is updated on your server as soon as possible. Otherwise you will not be able to upgrade WordPress.' ),
				PHP_VERSION
			);
		} else {
			$message = sprintf(
				/* translators: %s: The server PHP version. */
				__( 'Your site is running on an outdated version of PHP (%s), which should be updated.' ),
				PHP_VERSION
			);
		}
		?>
	<p class="bigger-bolder-text"><?php echo $message; ?></p>

	<p><?php _e( 'What is PHP and how does it affect my site?' ); ?></p>
	<p>
		<?php _e( 'PHP is one of the programming languages used to build WordPress. Newer versions of PHP receive regular security updates and may increase your site&#8217;s performance.' ); ?>
		<?php
			if ( ! empty( $response['recommended_version'] ) ) {
				printf(
					/* translators: %s: The minimum recommended PHP version. */
					__( 'The minimum recommended version of PHP is %s.' ),
					$response['recommended_version']
				);
			}
			?>
	</p>

	<p class="button-container">
		<?php
			printf(
				'<a class="button button-primary" href="%1$s" target="_blank">%2$s<span class="screen-reader-text"> %3$s</span><span aria-hidden="true" class="dashicons dashicons-external"></span></a>',
				WP_Formatting_Functions::esc_url( WP_Functions_Functions::wp_get_update_php_url() ),
				__( 'Learn more about updating PHP' ),
				/* translators: Hidden accessibility text. */
				__( '(opens in a new tab)' )
			);
			?>
	</p>
	<?php

		WP_Functions_Functions::wp_update_php_annotation();
		WP_Functions_Functions::wp_direct_php_update_button();
	}

	/** @see wp_dashboard_site_health() */
	public static function wp_dashboard_site_health() {
		$get_issues = WP_Option_Functions::get_transient( 'health-check-site-status-result' );

		$issue_counts = array();

		if ( false !== $get_issues ) {
			$issue_counts = json_decode( $get_issues, true );
		}

		if ( ! is_array( $issue_counts ) || ! $issue_counts ) {
			$issue_counts = array(
				'good'        => 0,
				'recommended' => 0,
				'critical'    => 0,
			);
		}

		$issues_total = $issue_counts['recommended'] + $issue_counts['critical'];
		?>
	<div class="health-check-widget">
		<div class="health-check-widget-title-section site-health-progress-wrapper loading">
			<div class="site-health-progress">
				<svg aria-hidden="true" focusable="false" width="100%" height="100%" viewBox="0 0 200 200" version="1.1" xmlns="http://www.w3.org/2000/svg">
					<circle r="90" cx="100" cy="100" fill="transparent" stroke-dasharray="565.48" stroke-dashoffset="0"></circle>
					<circle id="bar" r="90" cx="100" cy="100" fill="transparent" stroke-dasharray="565.48" stroke-dashoffset="0"></circle>
				</svg>
			</div>
			<div class="site-health-progress-label">
				<?php if ( false === $get_issues ) : ?>
					<?php _e( 'No information yet&hellip;' ); ?>
				<?php else : ?>
					<?php _e( 'Results are still loading&hellip;' ); ?>
				<?php endif; ?>
			</div>
		</div>

		<div class="site-health-details">
			<?php if ( false === $get_issues ) : ?>
				<p>
					<?php
						printf(
							/* translators: %s: URL to Site Health screen. */
							__( 'Site health checks will automatically run periodically to gather information about your site. You can also <a href="%s">visit the Site Health screen</a> to gather information about your site now.' ),
							WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'site-health.php' ) )
						);
						?>
				</p>
			<?php else : ?>
				<p>
					<?php if ( $issues_total <= 0 ) : ?>
						<?php _e( 'Great job! Your site currently passes all site health checks.' ); ?>
					<?php elseif ( 1 === (int) $issue_counts['critical'] ) : ?>
						<?php _e( 'Your site has a critical issue that should be addressed as soon as possible to improve its performance and security.' ); ?>
					<?php elseif ( $issue_counts['critical'] > 1 ) : ?>
						<?php _e( 'Your site has critical issues that should be addressed as soon as possible to improve its performance and security.' ); ?>
					<?php elseif ( 1 === (int) $issue_counts['recommended'] ) : ?>
						<?php _e( 'Your site&#8217;s health is looking good, but there is still one thing you can do to improve its performance and security.' ); ?>
					<?php else : ?>
						<?php _e( 'Your site&#8217;s health is looking good, but there are still some things you can do to improve its performance and security.' ); ?>
					<?php endif; ?>
				</p>
			<?php endif; ?>

			<?php if ( $issues_total > 0 && false !== $get_issues ) : ?>
				<p>
					<?php
						printf(
							/* translators: 1: Number of issues. 2: URL to Site Health screen. */
							_n(
								'Take a look at the <strong>%1$d item</strong> on the <a href="%2$s">Site Health screen</a>.',
								'Take a look at the <strong>%1$d items</strong> on the <a href="%2$s">Site Health screen</a>.',
								$issues_total
							),
							$issues_total,
							WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'site-health.php' ) )
						);
						?>
				</p>
			<?php endif; ?>
		</div>
	</div>

	<?php
	}

	/** @see wp_dashboard_empty() */
	public static function wp_dashboard_empty() {}

	/** @see wp_welcome_panel() */
	public static function wp_welcome_panel() {
		list( $display_version ) = explode( '-', WP_Functions_Functions::wp_get_wp_version() );
		$can_customize           = WP_Capabilities_Functions::current_user_can( 'customize' );
		$is_block_theme          = WP_Theme_Functions::wp_is_block_theme();
		?>
	<div class="welcome-panel-content">
	<div class="welcome-panel-header-wrap">
		<div class="welcome-panel-header">
			<div class="welcome-panel-header-image">
				<?php echo file_get_contents( dirname( __DIR__ ) . '/images/dashboard-background.svg' ); ?>
			</div>
			<h2><?php _e( 'Welcome to WordPress!' ); ?></h2>
			<p>
				<a href="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'about.php' ) ); ?>">
				<?php
						/* translators: %s: Current WordPress version. */
						printf( __( 'Learn more about the %s version.' ), WP_Formatting_Functions::esc_html( $display_version ) );
					?>
				</a>
			</p>
		</div>
	</div>
	<div class="welcome-panel-column-container">
		<div class="welcome-panel-column">
			<svg width="48" height="48" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
				<rect width="48" height="48" rx="4" fill="#1E1E1E"/>
				<path fill-rule="evenodd" clip-rule="evenodd" d="M32.0668 17.0854L28.8221 13.9454L18.2008 24.671L16.8983 29.0827L21.4257 27.8309L32.0668 17.0854ZM16 32.75H24V31.25H16V32.75Z" fill="white"/>
			</svg>
			<div class="welcome-panel-column-content">
				<h3><?php _e( 'Author rich content with blocks and patterns' ); ?></h3>
				<p><?php _e( 'Block patterns are pre-configured block layouts. Use them to get inspired or create new pages in a flash.' ); ?></p>
				<a href="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'post-new.php?post_type=page' ) ); ?>"><?php _e( 'Add a new page' ); ?></a>
			</div>
		</div>
		<div class="welcome-panel-column">
			<svg width="48" height="48" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
				<rect width="48" height="48" rx="4" fill="#1E1E1E"/>
				<path fill-rule="evenodd" clip-rule="evenodd" d="M18 16h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H18a2 2 0 0 1-2-2V18a2 2 0 0 1 2-2zm12 1.5H18a.5.5 0 0 0-.5.5v3h13v-3a.5.5 0 0 0-.5-.5zm.5 5H22v8h8a.5.5 0 0 0 .5-.5v-7.5zm-10 0h-3V30a.5.5 0 0 0 .5.5h2.5v-8z" fill="#fff"/>
			</svg>
			<div class="welcome-panel-column-content">
			<?php if ( $is_block_theme ) : ?>
				<h3><?php _e( 'Customize your entire site with block themes' ); ?></h3>
				<p><?php _e( 'Design everything on your site &#8212; from the header down to the footer, all using blocks and patterns.' ); ?></p>
				<a href="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'site-editor.php' ) ); ?>"><?php _e( 'Open site editor' ); ?></a>
			<?php else : ?>
				<h3><?php _e( 'Start Customizing' ); ?></h3>
				<p><?php _e( 'Configure your site&#8217;s logo, header, menus, and more in the Customizer.' ); ?></p>
				<?php if ( $can_customize ) : ?>
					<a class="load-customize hide-if-no-customize" href="<?php echo WP_Theme_Functions::wp_customize_url(); ?>"><?php _e( 'Open the Customizer' ); ?></a>
				<?php endif; ?>
			<?php endif; ?>
			</div>
		</div>
		<div class="welcome-panel-column">
			<svg width="48" height="48" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
				<rect width="48" height="48" rx="4" fill="#1E1E1E"/>
				<path fill-rule="evenodd" clip-rule="evenodd" d="M31 24a7 7 0 0 1-7 7V17a7 7 0 0 1 7 7zm-7-8a8 8 0 1 1 0 16 8 8 0 0 1 0-16z" fill="#fff"/>
			</svg>
			<div class="welcome-panel-column-content">
			<?php if ( $is_block_theme ) : ?>
				<h3><?php _e( 'Switch up your site&#8217;s look & feel with Styles' ); ?></h3>
				<p><?php _e( 'Tweak your site, or give it a whole new look! Get creative &#8212; how about a new color palette or font?' ); ?></p>
				<a href="<?php echo WP_Formatting_Functions::esc_url( WP_Functions_Functions::add_query_arg( 'p', rawurlencode( '/styles' ), WP_Link_Template_Functions::admin_url( 'site-editor.php' ) ) ); ?>"><?php _e( 'Edit styles' ); ?></a>
			<?php else : ?>
				<h3><?php _e( 'Discover a new way to build your site.' ); ?></h3>
				<p><?php _e( 'There is a new kind of WordPress theme, called a block theme, that lets you build the site you&#8217;ve always wanted &#8212; with blocks and styles.' ); ?></p>
				<a href="<?php echo WP_Formatting_Functions::esc_url( __( 'https://wordpress.org/documentation/article/block-themes/' ) ); ?>"><?php _e( 'Learn about block themes' ); ?></a>
			<?php endif; ?>
			</div>
		</div>
	</div>
	</div>
	<?php
	}

	/** Registers the public functions declared by dashboard.php. */
	public static function register_legacy_functions(): void {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		/**
		 * Registers dashboard widgets.
		 *
		 * Handles POST data, sets up filters.
		 *
		 * @since 2.5.0
		 *
		 * @global array $wp_registered_widgets
		 * @global array $wp_registered_widget_controls
		 * @global callable[] $wp_dashboard_control_callbacks
		 */
		function wp_dashboard_setup() {
			global $wp_registered_widgets, $wp_registered_widget_controls, $wp_dashboard_control_callbacks;

			return WP_Admin_Dashboard_Functions::wp_dashboard_setup( $wp_registered_widgets, $wp_registered_widget_controls, $wp_dashboard_control_callbacks, $_SERVER, $_POST, $_GET );
		}

		/**
		 * Adds a new dashboard widget.
		 *
		 * @since 2.7.0
		 * @since 5.6.0 The `$context` and `$priority` parameters were added.
		 *
		 * @global callable[] $wp_dashboard_control_callbacks
		 *
		 * @param string   $widget_id        Widget ID  (used in the 'id' attribute for the widget).
		 * @param string   $widget_name      Title of the widget.
		 * @param callable $callback         Function that fills the widget with the desired content.
		 *                                   The function should echo its output.
		 * @param callable $control_callback Optional. Function that outputs controls for the widget. Default null.
		 * @param array    $callback_args    Optional. Data that should be set as the $args property of the widget array
		 *                                   (which is the second parameter passed to your callback). Default null.
		 * @param string   $context          Optional. The context within the screen where the box should display.
		 *                                   Accepts 'normal', 'side', 'column3', or 'column4'. Default 'normal'.
		 * @param string   $priority         Optional. The priority within the context where the box should show.
		 *                                   Accepts 'high', 'core', 'default', or 'low'. Default 'core'.
		 */
		function wp_add_dashboard_widget( $widget_id, $widget_name, $callback, $control_callback = null, $callback_args = null, $context = 'normal', $priority = 'core' ) {
			global $wp_dashboard_control_callbacks;

			return WP_Admin_Dashboard_Functions::wp_add_dashboard_widget( $wp_dashboard_control_callbacks, $_GET, $widget_id, $widget_name, $callback, $control_callback, $callback_args, $context, $priority );
		}

		/**
		 * Outputs controls for the current dashboard widget.
		 *
		 * @access private
		 * @since 2.7.0
		 *
		 * @param mixed $dashboard
		 * @param array $meta_box
		 */
		function _wp_dashboard_control_callback( $dashboard, $meta_box ) {
			return WP_Admin_Dashboard_Functions::_wp_dashboard_control_callback( $dashboard, $meta_box );
		}

		/**
		 * Displays the dashboard.
		 *
		 * @since 2.5.0
		 */
		function wp_dashboard() {
			return WP_Admin_Dashboard_Functions::wp_dashboard();
		}

		/**
		 * Dashboard widget that displays some basic stats about the site.
		 *
		 * Formerly 'Right Now'. A streamlined 'At a Glance' as of 3.8.
		 *
		 * @since 2.7.0
		 */
		function wp_dashboard_right_now() {
			return WP_Admin_Dashboard_Functions::wp_dashboard_right_now();
		}

		/**
		 * @since 3.1.0
		 */
		function wp_network_dashboard_right_now() {
			return WP_Admin_Dashboard_Functions::wp_network_dashboard_right_now();
		}

		/**
		 * Displays the Quick Draft widget.
		 *
		 * @since 3.8.0
		 * @since 7.1.0 Added $notice_type parameter.
		 *
		 * @global int $post_ID
		 *
		 * @param string|false $message     Optional. Error or success message. Default false.
		 * @param string       $notice_type Optional. Admin notice type. Default 'error'.
		 */
		function wp_dashboard_quick_press( $message = false, $notice_type = 'error' ) {
			global $post_ID;

			return WP_Admin_Dashboard_Functions::wp_dashboard_quick_press( $post_ID, $message, $notice_type );
		}

		/**
		 * Show recent drafts of the user on the dashboard.
		 *
		 * @since 2.7.0
		 *
		 * @param WP_Post[]|false $drafts Optional. Array of posts to display. Default false.
		 */
		function wp_dashboard_recent_drafts( $drafts = false ) {
			return WP_Admin_Dashboard_Functions::wp_dashboard_recent_drafts( $drafts );
		}

		/**
		 * Outputs a row for the Recent Comments widget.
		 *
		 * @access private
		 * @since 2.7.0
		 *
		 * @global WP_Comment $comment Global comment object.
		 *
		 * @param WP_Comment $comment   The current comment.
		 * @param bool       $show_date Optional. Whether to display the date.
		 */
		function _wp_dashboard_recent_comments_row( &$comment, $show_date = true ) {
			global $comment;

			return WP_Admin_Dashboard_Functions::_wp_dashboard_recent_comments_row( $comment, $comment, $show_date );
		}

		/**
		 * Outputs the Activity widget.
		 *
		 * Callback function for {@see 'dashboard_activity'}.
		 *
		 * @since 3.8.0
		 */
		function wp_dashboard_site_activity() {
			return WP_Admin_Dashboard_Functions::wp_dashboard_site_activity();
		}

		/**
		 * Generates Publishing Soon and Recently Published sections.
		 *
		 * @since 3.8.0
		 *
		 * @param array $args {
		 *     An array of query and display arguments.
		 *
		 *     @type int    $max     Number of posts to display.
		 *     @type string $status  Post status.
		 *     @type string $order   Designates ascending ('ASC') or descending ('DESC') order.
		 *     @type string $title   Section title.
		 *     @type string $id      The container id.
		 * }
		 * @return bool False if no posts were found. True otherwise.
		 */
		function wp_dashboard_recent_posts( $args ) {
			return WP_Admin_Dashboard_Functions::wp_dashboard_recent_posts( $args );
		}

		/**
		 * Show Comments section.
		 *
		 * @since 3.8.0
		 *
		 * @param int $total_items Optional. Number of comments to query. Default 5.
		 * @return bool False if no comments were found. True otherwise.
		 */
		function wp_dashboard_recent_comments( $total_items = 5 ) {
			return WP_Admin_Dashboard_Functions::wp_dashboard_recent_comments( $total_items );
		}

		/**
		 * Display generic dashboard RSS widget feed.
		 *
		 * @since 2.5.0
		 *
		 * @param string $widget_id
		 */
		function wp_dashboard_rss_output( $widget_id ) {
			return WP_Admin_Dashboard_Functions::wp_dashboard_rss_output( $widget_id );
		}

		/**
		 * Checks to see if all of the feed url in $check_urls are cached.
		 *
		 * If $check_urls is empty, look for the rss feed url found in the dashboard
		 * widget options of $widget_id. If cached, call $callback, a function that
		 * echoes out output for this widget. If not cache, echo a "Loading..." stub
		 * which is later replaced by Ajax call (see top of /wp-admin/index.php)
		 *
		 * @since 2.5.0
		 * @since 5.3.0 Formalized the existing and already documented `...$args` parameter
		 *              by adding it to the function signature.
		 *
		 * @param string   $widget_id  The widget ID.
		 * @param callable $callback   The callback function used to display each feed.
		 * @param array    $check_urls RSS feeds.
		 * @param mixed    ...$args    Optional additional parameters to pass to the callback function.
		 * @return bool True on success, false on failure.
		 */
		function wp_dashboard_cached_rss_widget( $widget_id, $callback, $check_urls = array(), ...$args ) {
			return WP_Admin_Dashboard_Functions::wp_dashboard_cached_rss_widget( $widget_id, $callback, $check_urls, ...$args );
		}

		/**
		 * Calls widget control callback.
		 *
		 * @since 2.5.0
		 *
		 * @global callable[] $wp_dashboard_control_callbacks
		 *
		 * @param int|false $widget_control_id Optional. Registered widget ID. Default false.
		 */
		function wp_dashboard_trigger_widget_control( $widget_control_id = false ) {
			global $wp_dashboard_control_callbacks;

			return WP_Admin_Dashboard_Functions::wp_dashboard_trigger_widget_control( $wp_dashboard_control_callbacks, $widget_control_id );
		}

		/**
		 * Sets up the RSS dashboard widget control and $args to be used as input to wp_widget_rss_form().
		 *
		 * Handles POST data from RSS-type widgets.
		 *
		 * @since 2.5.0
		 *
		 * @param string $widget_id
		 * @param array  $form_inputs
		 */
		function wp_dashboard_rss_control( $widget_id, $form_inputs = array() ) {
			return WP_Admin_Dashboard_Functions::wp_dashboard_rss_control( $_SERVER, $_POST, $widget_id, $form_inputs );
		}

		/**
		 * Renders the Events and News dashboard widget.
		 *
		 * @since 4.8.0
		 */
		function wp_dashboard_events_news() {
			return WP_Admin_Dashboard_Functions::wp_dashboard_events_news();
		}

		/**
		 * Prints the markup for the Community Events section of the Events and News Dashboard widget.
		 *
		 * @since 4.8.0
		 */
		function wp_print_community_events_markup() {
			return WP_Admin_Dashboard_Functions::wp_print_community_events_markup();
		}

		/**
		 * Renders the events templates for the Event and News widget.
		 *
		 * @since 4.8.0
		 */
		function wp_print_community_events_templates() {
			return WP_Admin_Dashboard_Functions::wp_print_community_events_templates();
		}

		/**
		 * 'WordPress Events and News' dashboard widget.
		 *
		 * @since 2.7.0
		 * @since 4.8.0 Removed popular plugins feed.
		 */
		function wp_dashboard_primary() {
			return WP_Admin_Dashboard_Functions::wp_dashboard_primary();
		}

		/**
		 * Displays the WordPress events and news feeds.
		 *
		 * @since 3.8.0
		 * @since 4.8.0 Removed popular plugins feed.
		 *
		 * @param string $widget_id Widget ID.
		 * @param array  $feeds     Array of RSS feeds.
		 */
		function wp_dashboard_primary_output( $widget_id, $feeds ) {
			return WP_Admin_Dashboard_Functions::wp_dashboard_primary_output( $widget_id, $feeds );
		}

		/**
		 * Displays file upload quota on dashboard.
		 *
		 * Runs on the {@see 'activity_box_end'} hook in wp_dashboard_right_now().
		 *
		 * @since 3.0.0
		 *
		 * @return true|null True if not multisite, user can't upload files, or the space check option is disabled.
		 */
		function wp_dashboard_quota() {
			return WP_Admin_Dashboard_Functions::wp_dashboard_quota();
		}

		/**
		 * Displays the browser update nag.
		 *
		 * @since 3.2.0
		 * @since 5.8.0 Added a special message for Internet Explorer users.
		 *
		 * @global bool $is_IE
		 */
		function wp_dashboard_browser_nag() {
			global $is_IE;

			return WP_Admin_Dashboard_Functions::wp_dashboard_browser_nag( $is_IE, $_SERVER );
		}

		/**
		 * Adds an additional class to the browser nag if the current version is insecure.
		 *
		 * @since 3.2.0
		 *
		 * @param string[] $classes Array of meta box classes.
		 * @return string[] Modified array of meta box classes.
		 */
		function dashboard_browser_nag_class( $classes ) {
			return WP_Admin_Dashboard_Functions::dashboard_browser_nag_class( $classes );
		}

		/**
		 * Checks if the user needs a browser update.
		 *
		 * @since 3.2.0
		 *
		 * @return array|false Array of browser data on success, false on failure.
		 */
		function wp_check_browser_version() {
			return WP_Admin_Dashboard_Functions::wp_check_browser_version( $_SERVER );
		}

		/**
		 * Displays the PHP update nag.
		 *
		 * @since 5.1.0
		 */
		function wp_dashboard_php_nag() {
			return WP_Admin_Dashboard_Functions::wp_dashboard_php_nag();
		}

		/**
		 * Adds an additional class to the PHP nag if the current version is insecure.
		 *
		 * @since 5.1.0
		 *
		 * @param string[] $classes Array of meta box classes.
		 * @return string[] Modified array of meta box classes.
		 */
		function dashboard_php_nag_class( $classes ) {
			return WP_Admin_Dashboard_Functions::dashboard_php_nag_class( $classes );
		}

		/**
		 * Displays the Site Health Status widget.
		 *
		 * @since 5.4.0
		 */
		function wp_dashboard_site_health() {
			return WP_Admin_Dashboard_Functions::wp_dashboard_site_health();
		}

		/**
		 * Outputs empty dashboard widget to be populated by JS later.
		 *
		 * Usable by plugins.
		 *
		 * @since 2.5.0
		 */
		function wp_dashboard_empty() {
			return WP_Admin_Dashboard_Functions::wp_dashboard_empty();
		}

		/**
		 * Displays a welcome panel to introduce users to WordPress.
		 *
		 * @since 3.3.0
		 * @since 5.9.0 Send users to the Site Editor if the active theme is block-based.
		 */
		function wp_welcome_panel() {
			return WP_Admin_Dashboard_Functions::wp_welcome_panel();
		}
	}
}
