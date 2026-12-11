<?php

$password = trim( stream_get_contents( STDIN ) );
if ( strlen( $password ) < 32 ) {
	throw new RuntimeException( 'Supply the lab admin password on standard input.' );
}

$url   = 'http://127.0.0.1:8789';
$title = 'Defiant CMS Lab';

define( 'WP_INSTALLING', true );
$_SERVER['HTTP_HOST'] = '127.0.0.1:8789';
$_SERVER['PHP_SELF']  = '/wp-admin/install.php';

require '/var/www/html/wp-load.php';
require ABSPATH . 'wp-admin/includes/upgrade.php';

if ( ! is_blog_installed() ) {
	add_filter( 'pre_wp_mail', '__return_true' );
	wp_install( $title, 'lab-admin', 'lab-admin@example.test', false, '', $password );
	update_option( 'home', $url );
	update_option( 'siteurl', $url );
}

if ( get_option( 'blogname' ) !== $title || get_option( 'siteurl' ) !== $url ) {
	throw new RuntimeException( 'Unexpected WordPress site. The lab fixture was not written.' );
}

if ( ! get_page_by_path( 'defiant-baseline', OBJECT, 'post' ) ) {
	$post_id = wp_insert_post(
		array(
			'post_title'   => 'Defiant baseline fixture',
			'post_name'    => 'defiant-baseline',
			'post_content' => 'Synthetic content for the WordPress modernization lab.',
			'post_status'  => 'publish',
			'post_author'  => get_user_by( 'login', 'lab-admin' )->ID,
			'ping_status'  => 'closed',
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		throw new RuntimeException( $post_id->get_error_message() );
	}
}

echo "WordPress lab is installed and seeded.\n";
