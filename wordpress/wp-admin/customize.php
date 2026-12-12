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

if ( $wp_customize->changeset_post_id() ) {
	$changeset_post = \get_post( $wp_customize->changeset_post_id() );

	if ( ! WP_Capabilities_Functions::current_user_can( \get_post_type_object( 'customize_changeset' )->cap->edit_post, $changeset_post->ID ) ) {
		\wp_die(
			'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
			'<p>' . __( 'Sorry, you are not allowed to edit this changeset.' ) . '</p>',
			403
		);
	}

	$missed_schedule = (
		'future' === $changeset_post->post_status &&
		WP_General_Template_Functions::get_post_time( 'G', true, $changeset_post ) < time()
	);
	if ( $missed_schedule ) {
		/*
		 * Note that an Ajax request spawns here instead of just calling `wp_publish_post( $changeset_post->ID )`.
		 *
		 * Because WP_Customize_Manager is not instantiated for customize.php with the `settings_previewed=false`
		 * argument, settings cannot be reliably saved. Some logic short-circuits if the current value is the
		 * same as the value being saved. This is particularly true for options via `update_option()`.
		 *
		 * By opening an Ajax request, this is avoided and the changeset is published. See #39221.
		 */
		$nonces       = $wp_customize->get_nonces();
		$request_args = array(
			'nonce'                      => $nonces['save'],
			'customize_changeset_uuid'   => $wp_customize->changeset_uuid(),
			'wp_customize'               => 'on',
			'customize_changeset_status' => 'publish',
		);
		ob_start();
		?>
		<?php \wp_print_scripts( array( 'wp-util' ) ); ?>
		<script>
			wp.ajax.post( 'customize_save', <?php echo WP_Functions_Functions::wp_json_encode( $request_args, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ); ?> );
		</script>
		<?php
		$script = ob_get_clean();

		\wp_die(
			'<h1>' . __( 'Your scheduled changes just published' ) . '</h1>' .
			'<p><a href="' . WP_Formatting_Functions::esc_url( WP_Functions_Functions::remove_query_arg( 'changeset_uuid' ) ) . '">' . __( 'Customize New Changes' ) . '</a></p>' . $script,
			200
		);
	}

	if ( in_array( WP_Post_Functions::get_post_status( $changeset_post->ID ), array( 'publish', 'trash' ), true ) ) {
		\wp_die(
			'<h1>' . __( 'An error occurred while saving your changeset.' ) . '</h1>' .
			'<p>' . __( 'Please try again or start a new changeset. This changeset cannot be further modified.' ) . '</p>' .
			'<p><a href="' . WP_Formatting_Functions::esc_url( WP_Functions_Functions::remove_query_arg( 'changeset_uuid' ) ) . '">' . __( 'Customize New Changes' ) . '</a></p>',
			403
		);
	}
}

$url       = ! empty( $_REQUEST['url'] ) ? WP_Formatting_Functions::esc_url_raw( WP_Formatting_Functions::wp_unslash( $_REQUEST['url'] ) ) : '';
$return    = ! empty( $_REQUEST['return'] ) ? WP_Formatting_Functions::esc_url_raw( WP_Formatting_Functions::wp_unslash( $_REQUEST['return'] ) ) : '';
$autofocus = ! empty( $_REQUEST['autofocus'] ) && is_array( $_REQUEST['autofocus'] )
	? array_map( 'sanitize_text_field', WP_Formatting_Functions::wp_unslash( $_REQUEST['autofocus'] ) )
	: array();

if ( ! empty( $url ) ) {
	$wp_customize->set_preview_url( $url );
}
if ( ! empty( $return ) ) {
	$wp_customize->set_return_url( $return );
}
if ( ! empty( $autofocus ) ) {
	$wp_customize->set_autofocus( $autofocus );
}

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
$response->send();
