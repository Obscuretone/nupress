<?php
/**
 * Permalink Settings Administration Screen.
 *
 * @package WordPress
 * @subpackage Administration
 */

/** WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( ! WP_Capabilities_Functions::current_user_can( 'manage_options' ) ) {
	\wp_die( __( 'Sorry, you are not allowed to manage options for this site.' ) );
}

// Used in the HTML title tag.
$title       = __( 'Permalink Settings' );
$parent_file = 'options-general.php';

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'overview',
		'title'   => __( 'Overview' ),
		'content' => '<p>' . __( 'Permalinks are the permanent URLs to your individual pages and blog posts, as well as your category and tag archives. A permalink is the web address used to link to your content. The URL to each post should be permanent, and never change &#8212; hence the name permalink.' ) . '</p>' .
			'<p>' . __( 'This screen allows you to choose your permalink structure. You can choose from common settings or create custom URL structures.' ) . '</p>' .
			'<p>' . __( 'You must click the Save Changes button at the bottom of the screen for new settings to take effect.' ) . '</p>',
	)
);

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'permalink-settings',
		'title'   => __( 'Permalink Settings' ),
		'content' => '<p>' . __( 'Permalinks can contain useful information, such as the post date, title, or other elements. You can choose from any of the suggested permalink formats, or you can craft your own if you select Custom Structure.' ) . '</p>' .
			'<p>' . sprintf(
				/* translators: %s: Percent sign (%). */
				__( 'If you pick an option other than Plain, your general URL path with structure tags (terms surrounded by %s) will also appear in the custom structure field and your path can be further modified there.' ),
				'<code>%</code>'
			) . '</p>' .
			'<p>' . sprintf(
				/* translators: 1: %category%, 2: %tag% */
				__( 'When you assign multiple categories or tags to a post, only one can show up in the permalink: the lowest numbered category. This applies if your custom structure includes %1$s or %2$s.' ),
				'<code>%category%</code>',
				'<code>%tag%</code>'
			) . '</p>' .
			'<p>' . __( 'You must click the Save Changes button at the bottom of the screen for new settings to take effect.' ) . '</p>',
	)
);

\get_current_screen()->add_help_tab(
	array(
		'id'      => 'custom-structures',
		'title'   => __( 'Custom Structures' ),
		'content' => '<p>' . __( 'The Optional fields let you customize the &#8220;category&#8221; and &#8220;tag&#8221; base names that will appear in archive URLs. For example, the page listing all posts in the &#8220;Uncategorized&#8221; category could be <code>/topics/uncategorized</code> instead of <code>/category/uncategorized</code>.' ) . '</p>' .
			'<p>' . __( 'You must click the Save Changes button at the bottom of the screen for new settings to take effect.' ) . '</p>',
	)
);

$help_sidebar_content = '<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/settings-permalinks-screen/">Documentation on Permalinks Settings</a>' ) . '</p>' .
	'<p>' . __( '<a href="https://wordpress.org/documentation/article/customize-permalinks/">Documentation on Using Permalinks</a>' ) . '</p>';

if ( $is_nginx ) {
	$help_sidebar_content .= '<p>' . __( '<a href="https://developer.wordpress.org/advanced-administration/server/web-server/nginx/">Documentation on Nginx configuration</a>.' ) . '</p>';
}

$help_sidebar_content .= '<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>';

\get_current_screen()->set_help_sidebar( $help_sidebar_content );
unset( $help_sidebar_content );

/** @global WP_Rewrite $wp_rewrite WordPress rewrite component. */
global $wp_rewrite;

$home_path           = \get_home_path();
$iis7_permalinks     = \iis7_supports_permalinks();
$permalink_structure = \get_option( 'permalink_structure' );

$index_php_prefix = '';
$blog_prefix      = '';

if ( ! \got_url_rewrite() ) {
	$index_php_prefix = '/index.php';
}

/*
 * In a subdirectory configuration of multisite, the `/blog` prefix is used by
 * default on the main site to avoid collisions with other sites created on that
 * network. If the `permalink_structure` option has been changed to remove this
 * base prefix, WordPress core can no longer account for the possible collision.
 */
if ( WP_Load_Functions::is_multisite() && ! WP_MS_Load_Functions::is_subdomain_install() && WP_Functions_Functions::is_main_site()
	&& str_starts_with( $permalink_structure, '/blog/' )
) {
	$blog_prefix = '/blog';
}

$category_base = \get_option( 'category_base' );
$tag_base      = \get_option( 'tag_base' );
$random_base   = \get_option( 'wp_random_base' );
$random_base   = is_string( $random_base ) ? $random_base : '';

$structure_updated        = false;
$htaccess_update_required = false;

$controller = WP_Page_Controller_Factories::for_page( __FILE__, 'admin-permalink-settings', $_lab_page_factory ?? null )();
$controller->save(
	$_POST,
	$wp_rewrite,
	$index_php_prefix,
	$blog_prefix,
	$permalink_structure,
	$category_base,
	$tag_base,
	$random_base,
	$structure_updated
);

if ( $iis7_permalinks ) {
	if ( ( ! file_exists( $home_path . 'web.config' )
		&& WP_Functions_Functions::win_is_writable( $home_path ) ) || WP_Functions_Functions::win_is_writable( $home_path . 'web.config' )
	) {
		$writable = true;
	} else {
		$writable = false;
	}
} elseif ( $is_nginx || $is_caddy ) {
	$writable = false;
} else {
	if ( ( ! file_exists( $home_path . '.htaccess' )
		&& is_writable( $home_path ) ) || is_writable( $home_path . '.htaccess' )
	) {
		$writable = true;
	} else {
		$writable       = false;
		$existing_rules = array_filter( WP_Admin_Misc_Functions::extract_from_markers( $home_path . '.htaccess', 'WordPress' ) );
		$new_rules      = array_filter( explode( "\n", $wp_rewrite->mod_rewrite_rules() ) );

		$htaccess_update_required = ( $new_rules !== $existing_rules );
	}
}

$using_index_permalinks = $wp_rewrite->using_index_permalinks();

if ( $structure_updated ) {
	$controller->record_update_notice(
		$permalink_structure,
		$using_index_permalinks,
		$iis7_permalinks,
		$writable,
		$is_nginx,
		$is_caddy,
		$htaccess_update_required
	);
	wp_redirect( WP_Link_Template_Functions::admin_url( 'options-permalink.php?settings-updated=true' ) );
	exit;
}

\flush_rewrite_rules();

require_once ABSPATH . 'wp-admin/admin-header.php';
$submitted = isset( $_POST['submit'] );

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/options-permalink.php',
	array(
		'title'                    => &$title,
		'blog_prefix'              => $blog_prefix,
		'category_base'            => $category_base,
		'home_path'                => $home_path,
		'htaccess_update_required' => $htaccess_update_required,
		'iis7_permalinks'          => $iis7_permalinks,
		'index_php_prefix'         => $index_php_prefix,
		'permalink_structure'      => $permalink_structure,
		'random_base'              => $random_base,
		'submitted'                => $submitted,
		'tag_base'                 => $tag_base,
		'using_index_permalinks'   => $using_index_permalinks,
		'wp_rewrite'               => &$wp_rewrite,
		'writable'                 => $writable,
	)
);
return $response->finish( __FILE__ );
