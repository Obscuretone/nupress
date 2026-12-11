<?php
/**
 * Implements functions declared in ms-deprecated.php.
 *
 * @package WordPress
 */

class WP_MS_Deprecated_Functions {
	/** @see get_dashboard_blog() */
	public static function get_dashboard_blog() {
	    WP_Functions_Functions::_deprecated_function( 'get_dashboard_blog', '3.1.0', 'get_site()' );
	    if ( $blog = WP_Option_Functions::get_site_option( 'dashboard_blog' ) ) {
		    return WP_MS_Site_Functions::get_site( $blog );
	    }

	    return WP_MS_Site_Functions::get_site( WP_MS_Network_Functions::get_network()->site_id );
	}

	/** @see generate_random_password() */
	public static function generate_random_password( $len = 8 ) {
		WP_Functions_Functions::_deprecated_function( 'generate_random_password', '3.0.0', 'wp_generate_password()' );
		return wp_generate_password( $len );
	}

	/** @see is_site_admin() */
	public static function is_site_admin( $user_login = '' ) {
		WP_Functions_Functions::_deprecated_function( 'is_site_admin', '3.0.0', 'is_super_admin()' );

		if ( empty( $user_login ) ) {
			$user_id = WP_User_Functions::get_current_user_id();
			if ( !$user_id )
				return false;
		} else {
			$user = get_user_by( 'login', $user_login );
			if ( ! $user->exists() )
				return false;
			$user_id = $user->ID;
		}

		return WP_Capabilities_Functions::is_super_admin( $user_id );
	}

	/** @see get_user_details() */
	public static function get_user_details( $username ) {
		WP_Functions_Functions::_deprecated_function( 'get_user_details', '3.0.0', 'get_user_by()' );
		return get_user_by('login', $username);
	}

	/** @see clear_global_post_cache() */
	public static function clear_global_post_cache( $post_id ) {
		WP_Functions_Functions::_deprecated_function( 'clear_global_post_cache', '3.0.0', 'clean_post_cache()' );
	}

	/** @see is_main_blog() */
	public static function is_main_blog() {
		WP_Functions_Functions::_deprecated_function( 'is_main_blog', '3.0.0', 'is_main_site()' );
		return WP_Functions_Functions::is_main_site();
	}

	/** @see validate_email() */
	public static function validate_email( $email, $check_domain = true) {
		WP_Functions_Functions::_deprecated_function( 'validate_email', '3.0.0', 'is_email()' );
		return WP_Formatting_Functions::is_email( $email );
	}

	/** @see get_blog_list() */
	public static function get_blog_list( &$wpdb, $start = 0, $num = 10, $deprecated = '' ) {
		WP_Functions_Functions::_deprecated_function( 'get_blog_list', '3.0.0', 'wp_get_sites()' );

		$blogs = $wpdb->get_results( $wpdb->prepare( "SELECT blog_id, domain, path FROM $wpdb->blogs WHERE site_id = %d AND public = '1' AND archived = '0' AND mature = '0' AND spam = '0' AND deleted = '0' ORDER BY registered DESC", WP_Load_Functions::get_current_network_id() ), ARRAY_A );

		$blog_list = array();
		foreach ( (array) $blogs as $details ) {
			$blog_list[ $details['blog_id'] ] = $details;
			$blog_list[ $details['blog_id'] ]['postcount'] = $wpdb->get_var( "SELECT COUNT(ID) FROM " . $wpdb->get_blog_prefix( $details['blog_id'] ). "posts WHERE post_status='publish' AND post_type='post'" );
		}

		if ( ! $blog_list ) {
			return array();
		}

		if ( 'all' === $num ) {
			return array_slice( $blog_list, $start, count( $blog_list ) );
		} else {
			return array_slice( $blog_list, $start, $num );
		}
	}

	/** @see get_most_active_blogs() */
	public static function get_most_active_blogs( $num = 10, $display = true ) {
		WP_Functions_Functions::_deprecated_function( 'get_most_active_blogs', '3.0.0' );

		$blogs = \get_blog_list( 0, 'all', false ); // $blog_id -> $details
		if ( is_array( $blogs ) ) {
			reset( $blogs );
			$most_active = array();
			$blog_list = array();
			foreach ( (array) $blogs as $key => $details ) {
				$most_active[ $details['blog_id'] ] = $details['postcount'];
				$blog_list[ $details['blog_id'] ] = $details; // array_slice() removes keys!
			}
			arsort( $most_active );
			reset( $most_active );
			$t = array();
			foreach ( (array) $most_active as $key => $details ) {
				$t[ $key ] = $blog_list[ $key ];
			}
			unset( $most_active );
			$most_active = $t;
		}

		if ( $display ) {
			if ( is_array( $most_active ) ) {
				reset( $most_active );
				foreach ( (array) $most_active as $key => $details ) {
					$url = WP_Formatting_Functions::esc_url('http://' . $details['domain'] . $details['path']);
					echo '<li>' . $details['postcount'] . " <a href='$url'>$url</a></li>";
				}
			}
		}
		return array_slice( $most_active, 0, $num );
	}

	/** @see wpmu_admin_do_redirect() */
	public static function wpmu_admin_do_redirect( &$request_get, &$request_post, &$request_server, $url = '' ) {
		WP_Functions_Functions::_deprecated_function( 'wpmu_admin_do_redirect', '3.3.0', 'wp_redirect()' );

		$ref = '';
		if ( isset( $request_get['ref'] ) && isset( $request_post['ref'] ) && $request_get['ref'] !== $request_post['ref'] ) {
			WP_Functions_Functions::wp_die( __( 'A variable mismatch has been detected.' ), __( 'Sorry, you are not allowed to view this item.' ), 400 );
		} elseif ( isset( $request_post['ref'] ) ) {
			$ref = $request_post['ref'];
		} elseif ( isset( $request_get['ref'] ) ) {
			$ref = $request_get['ref'];
		}

		if ( $ref ) {
			$ref = WP_MS_Deprecated_Functions::wpmu_admin_redirect_add_updated_param( $ref );
			wp_redirect( $ref );
			exit;
		}
		if ( ! empty( $request_server['HTTP_REFERER'] ) ) {
			wp_redirect( $request_server['HTTP_REFERER'] );
			exit;
		}

		$url = WP_MS_Deprecated_Functions::wpmu_admin_redirect_add_updated_param( $url );
		if ( isset( $request_get['redirect'] ) && isset( $request_post['redirect'] ) && $request_get['redirect'] !== $request_post['redirect'] ) {
			WP_Functions_Functions::wp_die( __( 'A variable mismatch has been detected.' ), __( 'Sorry, you are not allowed to view this item.' ), 400 );
		} elseif ( isset( $request_get['redirect'] ) ) {
			if ( str_starts_with( $request_get['redirect'], 's_' ) )
				$url .= '&action=blogs&s='. WP_Formatting_Functions::esc_html( substr( $request_get['redirect'], 2 ) );
		} elseif ( isset( $request_post['redirect'] ) ) {
			$url = WP_MS_Deprecated_Functions::wpmu_admin_redirect_add_updated_param( $request_post['redirect'] );
		}
		wp_redirect( $url );
		exit;
	}

	/** @see wpmu_admin_redirect_add_updated_param() */
	public static function wpmu_admin_redirect_add_updated_param( $url = '' ) {
		WP_Functions_Functions::_deprecated_function( 'wpmu_admin_redirect_add_updated_param', '3.3.0', 'add_query_arg()' );

		if ( ! str_contains( $url, 'updated=true' ) ) {
			if ( ! str_contains( $url, '?' ) )
				return $url . '?updated=true';
			else
				return $url . '&updated=true';
		}
		return $url;
	}

	/** @see get_user_id_from_string() */
	public static function get_user_id_from_string( $email_or_login ) {
		WP_Functions_Functions::_deprecated_function( 'get_user_id_from_string', '3.6.0', 'get_user_by()' );

		if ( WP_Formatting_Functions::is_email( $email_or_login ) )
			$user = get_user_by( 'email', $email_or_login );
		elseif ( is_numeric( $email_or_login ) )
			return $email_or_login;
		else
			$user = get_user_by( 'login', $email_or_login );

		if ( $user )
			return $user->ID;
		return 0;
	}

	/** @see get_blogaddress_by_domain() */
	public static function get_blogaddress_by_domain( &$request_server, $domain, $path ) {
		WP_Functions_Functions::_deprecated_function( 'get_blogaddress_by_domain', '3.7.0' );

		if ( WP_MS_Load_Functions::is_subdomain_install() ) {
			$url = "http://" . $domain.$path;
		} else {
			if ( $domain != $request_server['HTTP_HOST'] ) {
				$blogname = substr( $domain, 0, strpos( $domain, '.' ) );
				$url = 'http://' . substr( $domain, strpos( $domain, '.' ) + 1 ) . $path;
				// We're not installing the main blog.
				if ( 'www.' !== $blogname )
					$url .= $blogname . '/';
			} else { // Main blog.
				$url = 'http://' . $domain . $path;
			}
		}
		return WP_Formatting_Functions::sanitize_url( $url );
	}

	/** @see create_empty_blog() */
	public static function create_empty_blog( $domain, $path, $weblog_title, $site_id = 1 ) {
		WP_Functions_Functions::_deprecated_function( 'create_empty_blog', '4.4.0' );

		if ( empty($path) )
			$path = '/';

		// Check if the domain has been used already. We should return an error message.
		if ( WP_MS_Functions_Functions::domain_exists($domain, $path, $site_id) )
			return __( '<strong>Error:</strong> Site URL you&#8217;ve entered is already taken.' );

		/*
		 * Need to back up wpdb table names, and create a new wp_blogs entry for new blog.
		 * Need to get blog_id from wp_blogs, and create new table names.
		 * Must restore table names at the end of function.
		 */

		if ( ! $blog_id = WP_MS_Deprecated_Functions::insert_blog($domain, $path, $site_id) )
			return __( '<strong>Error:</strong> There was a problem creating site entry.' );

		\switch_to_blog($blog_id);
		\install_blog($blog_id);
		\restore_current_blog();

		return $blog_id;
	}

	/** @see get_admin_users_for_domain() */
	public static function get_admin_users_for_domain( &$wpdb, $domain = '', $path = '' ) {
		WP_Functions_Functions::_deprecated_function( 'get_admin_users_for_domain', '4.4.0' );

		if ( ! $domain ) {
			$network_id = WP_Load_Functions::get_current_network_id();
		} else {
			$_networks  = WP_MS_Network_Functions::get_networks( array(
				'fields' => 'ids',
				'number' => 1,
				'domain' => $domain,
				'path'   => $path,
			) );
			$network_id = ! empty( $_networks ) ? array_shift( $_networks ) : 0;
		}

		if ( $network_id )
			return $wpdb->get_results( $wpdb->prepare( "SELECT u.ID, u.user_login, u.user_pass FROM $wpdb->users AS u, $wpdb->sitemeta AS sm WHERE sm.meta_key = 'admin_user_id' AND u.ID = sm.meta_value AND sm.site_id = %d", $network_id ), ARRAY_A );

		return false;
	}

	/** @see wp_get_sites() */
	public static function wp_get_sites( $args = array() ) {
		WP_Functions_Functions::_deprecated_function( 'wp_get_sites', '4.6.0', 'get_sites()' );

		if ( WP_MS_Functions_Functions::wp_is_large_network() )
			return array();

		$defaults = array(
			'network_id' => WP_Load_Functions::get_current_network_id(),
			'public'     => null,
			'archived'   => null,
			'mature'     => null,
			'spam'       => null,
			'deleted'    => null,
			'limit'      => 100,
			'offset'     => 0,
		);

		$args = WP_Functions_Functions::wp_parse_args( $args, $defaults );

		// Backward compatibility.
		if( is_array( $args['network_id'] ) ){
			$args['network__in'] = $args['network_id'];
			$args['network_id'] = null;
		}

		if( is_numeric( $args['limit'] ) ){
			$args['number'] = $args['limit'];
			$args['limit'] = null;
		} elseif ( ! $args['limit'] ) {
			$args['number'] = 0;
			$args['limit'] = null;
		}

		// Make sure count is disabled.
		$args['count'] = false;

		$_sites  = WP_MS_Site_Functions::get_sites( $args );

		$results = array();

		foreach ( $_sites as $_site ) {
			$_site = WP_MS_Site_Functions::get_site( $_site );
			$results[] = $_site->to_array();
		}

		return $results;
	}

	/** @see is_user_option_local() */
	public static function is_user_option_local( &$wpdb, $key, $user_id = 0, $blog_id = 0 ) {
		WP_Functions_Functions::_deprecated_function( 'is_user_option_local', '4.9.0' );

		$current_user = wp_get_current_user();
		if ( $blog_id == 0 ) {
			$blog_id = WP_Load_Functions::get_current_blog_id();
		}
		$local_key = $wpdb->get_blog_prefix( $blog_id ) . $key;

		return isset( $current_user->$local_key );
	}

	/** @see insert_blog() */
	public static function insert_blog($domain, $path, $site_id) {
		WP_Functions_Functions::_deprecated_function( 'insert_blog', '5.1.0', 'wp_insert_site()' );

		$data = array(
			'domain'  => $domain,
			'path'    => $path,
			'site_id' => $site_id,
		);

		$site_id = WP_MS_Site_Functions::wp_insert_site( $data );
		if ( WP_Load_Functions::is_wp_error( $site_id ) ) {
			return false;
		}

		WP_MS_Site_Functions::clean_blog_cache( $site_id );

		return $site_id;
	}

	/** @see update_user_status() */
	public static function update_user_status( &$wpdb, $id, $pref, $value, $deprecated = null ) {
		WP_Functions_Functions::_deprecated_function( 'update_user_status', '5.3.0', 'wp_update_user()' );

		if ( null !== $deprecated ) {
			WP_Functions_Functions::_deprecated_argument( 'update_user_status', '3.0.2' );
		}

		$wpdb->update( $wpdb->users, array( WP_Formatting_Functions::sanitize_key( $pref ) => $value ), array( 'ID' => $id ) );

		$user = new WP_User( $id );
		WP_User_Functions::clean_user_cache( $user );

		if ( 'spam' === $pref ) {
			if ( $value == 1 ) {
				/** This filter is documented in wp-includes/user.php */
				do_action( 'make_spam_user', $id );
			} else {
				/** This filter is documented in wp-includes/user.php */
				do_action( 'make_ham_user', $id );
			}
		}

		return $value;
	}

	/** @see global_terms() */
	public static function global_terms( $term_id, $deprecated = '' ) {
		WP_Functions_Functions::_deprecated_function( 'global_terms', '6.1.0' );

		return $term_id;
	}

	/** @see install_blog() */
	public static function install_blog( &$wpdb, &$wp_roles, $blog_id, $blog_title = '' ) {
		WP_Functions_Functions::_deprecated_function( 'install_blog', '5.1.0' );

		// Cast for security.
		$blog_id = (int) $blog_id;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$suppress = $wpdb->suppress_errors();
		if ( $wpdb->get_results( "DESCRIBE {$wpdb->posts}" ) ) {
			die( '<h1>' . __( 'Already Installed' ) . '</h1><p>' . __( 'You appear to have already installed WordPress. To reinstall please clear your old database tables first.' ) . '</p></body></html>' );
		}
		$wpdb->suppress_errors( $suppress );

		$url = WP_MS_Blogs_Functions::get_blogaddress_by_id( $blog_id );

		// Set everything up.
		WP_Admin_Upgrade_Functions::make_db_current_silent( 'blog' );
		WP_Admin_Schema_Functions::populate_options();
		WP_Admin_Schema_Functions::populate_roles();

		// populate_roles() clears previous role definitions so we start over.
		$wp_roles = new WP_Roles();

		$siteurl = $home = WP_Formatting_Functions::untrailingslashit( $url );

		if ( ! WP_MS_Load_Functions::is_subdomain_install() ) {

			if ( 'https' === parse_url( WP_Option_Functions::get_site_option( 'siteurl' ), PHP_URL_SCHEME ) ) {
				$siteurl = WP_Link_Template_Functions::set_url_scheme( $siteurl, 'https' );
			}
			if ( 'https' === parse_url( WP_Link_Template_Functions::get_home_url( WP_MS_Network_Functions::get_network()->site_id ), PHP_URL_SCHEME ) ) {
				$home = WP_Link_Template_Functions::set_url_scheme( $home, 'https' );
			}
		}

		WP_Option_Functions::update_option( 'siteurl', $siteurl );
		WP_Option_Functions::update_option( 'home', $home );

		if ( WP_Option_Functions::get_site_option( 'ms_files_rewriting' ) ) {
			WP_Option_Functions::update_option( 'upload_path', UPLOADBLOGSDIR . "/$blog_id/files" );
		} else {
			WP_Option_Functions::update_option( 'upload_path', WP_MS_Blogs_Functions::get_blog_option( WP_MS_Network_Functions::get_network()->site_id, 'upload_path' ) );
		}

		WP_Option_Functions::update_option( 'blogname', WP_Formatting_Functions::wp_unslash( $blog_title ) );
		WP_Option_Functions::update_option( 'admin_email', '' );

		// Remove all permissions.
		$table_prefix = $wpdb->get_blog_prefix();
		\delete_metadata( 'user', 0, $table_prefix . 'user_level', null, true );   // Delete all.
		\delete_metadata( 'user', 0, $table_prefix . 'capabilities', null, true ); // Delete all.
	}

	/** @see install_blog_defaults() */
	public static function install_blog_defaults( &$wpdb, $blog_id, $user_id ) {
		WP_Functions_Functions::_deprecated_function( 'install_blog_defaults', 'MU' );

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$suppress = $wpdb->suppress_errors();

		wp_install_defaults( $user_id );

		$wpdb->suppress_errors( $suppress );
	}

	/** @see graceful_fail() */
	public static function graceful_fail( $message ) {
		WP_Functions_Functions::_deprecated_function( 'graceful_fail', '3.0.0', 'wp_die()' );
		$message = apply_filters( 'graceful_fail', $message );
		$message_template = apply_filters( 'graceful_fail_template',
	'<!DOCTYPE html>
<html><head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Error!</title>
<style>
img {
	border: 0;
}
body {
line-height: 1.6em; font-family: Georgia, serif; width: 390px; margin: auto;
text-align: center;
}
.message {
	font-size: 22px;
	width: 350px;
	margin: auto;
}
</style>
</head>
<body>
<p class="message">%s</p>
</body>
</html>' );
		die( sprintf( $message_template, $message ) );
	}
}
