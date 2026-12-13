<?php
/**
 * Theme Customize Screen.
 *
 * @package WordPress
 * @subpackage Customize
 * @since 3.4.0
 */

define( 'IFRAME_REQUEST', true );

/** Load WordPress Administration Bootstrap */
require_once __DIR__ . '/admin.php';

if ( ! WP_Capabilities_Functions::current_user_can( 'customize' ) ) {
	\wp_die(
		'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
		'<p>' . __( 'Sorry, you are not allowed to customize this site.' ) . '</p>',
		403
	);
}

/**
 * @global WP_Scripts           $wp_scripts
 * @global WP_Customize_Manager $wp_customize
 */
global $wp_scripts, $wp_customize;

$controller = WP_Page_Controller_Factories::for_page( __FILE__, 'admin-customizer', $_lab_page_factory ?? null )();
$controller->check_changeset( $wp_customize );
$controller->configure_navigation( $wp_customize, $_REQUEST );

// Let's roll.
WP_Page_Response::for_headers( array( 'Content-Type: ' . \get_option( 'html_type' ) . '; charset=' . \get_option( 'blog_charset' ) ) )->send();

\wp_user_settings();
\_wp_admin_html_begin();

$registered             = $wp_scripts->registered;
$wp_scripts             = WP_Bootstrap_Factory::create_scripts();
$wp_scripts->registered = $registered;

WP_Plugin_Functions::add_action( 'customize_controls_print_scripts', 'print_head_scripts', 20 );
WP_Plugin_Functions::add_action( 'customize_controls_print_footer_scripts', '_wp_footer_scripts' );
WP_Plugin_Functions::add_action( 'customize_controls_print_styles', 'print_admin_styles', 20 );

/**
 * Fires when Customizer controls are initialized, before scripts are enqueued.
 *
 * @since 3.4.0
 */
do_action( 'customize_controls_init' );

WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'heartbeat' );
WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'customize-controls' );
WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'customize-controls' );

/**
 * Fires when enqueuing Customizer control scripts.
 *
 * @since 3.4.0
 */
do_action( 'customize_controls_enqueue_scripts' );

$body_class = 'wp-core-ui wp-customizer js';

if ( \wp_is_mobile() ) :
	$body_class .= ' mobile';
	\add_filter( 'admin_viewport_meta', '_customizer_mobile_viewport_meta' );
endif;

if ( $wp_customize->is_ios() ) {
	$body_class .= ' ios';
}

if ( \is_rtl() ) {
	$body_class .= ' rtl';
}
$body_class .= ' locale-' . WP_Formatting_Functions::sanitize_html_class( strtolower( str_replace( '_', '-', WP_L10n_Functions::get_user_locale() ) ) );
$admin_color = \get_user_option( 'admin_color' );
$body_class .= ' admin-color-' . WP_Formatting_Functions::sanitize_html_class( is_string( $admin_color ) ? $admin_color : '', 'modern' );

if ( WP_Widgets_Functions::wp_use_widgets_block_editor() ) {
	$body_class .= ' wp-embed-responsive';
}

$admin_title = sprintf( $wp_customize->get_document_title_template(), __( 'Loading&hellip;' ) );

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/customize-head.php',
	array( 'admin_title' => $admin_title )
);
$response->send();

/** This filter is documented in wp-admin/admin-header.php */
$additional_body_class = apply_filters( 'admin_body_class', '' );
if ( is_string( $additional_body_class ) && '' !== $additional_body_class ) {
	$body_class .= ' ' . $additional_body_class;
}

$compatible_wp  = \is_wp_version_compatible( $wp_customize->theme()->get( 'RequiresWP' ) );
$compatible_php = WP_Functions_Functions::is_php_version_compatible( $wp_customize->theme()->get( 'RequiresPHP' ) );
$can_publish    = $compatible_wp && $compatible_php;
$save_text      = _x( 'Cannot Activate', 'theme' );
if ( $can_publish ) {
	$save_text = $wp_customize->is_theme_active() ? __( 'Publish' ) : __( 'Activate &amp; Publish' );
}

$response = WP_Page_Response::for_view(
	ABSPATH . 'views/wp-admin/customize.php',
	array(
		'body_class'          => $body_class,
		'can_publish'         => $can_publish,
		'save_text'           => $save_text,
		'return_url'          => $wp_customize->get_return_url(),
		'block_theme'         => \wp_is_block_theme(),
		'site_name'           => \get_bloginfo( 'name', 'display' ),
		'previewable_devices' => $wp_customize->get_previewable_devices(),
	)
);
return $response->finish( __FILE__ );
