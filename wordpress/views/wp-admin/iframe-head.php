<?php
/**
 * Admin iframe head.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<title><?php WP_General_Template_Functions::bloginfo( 'name' ); ?> &rsaquo; <?php echo $title; ?> &#8212; <?php _e( 'WordPress' ); ?></title>
	<?php
WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'colors' );

// Print the global admin inline scripts through the script tag API so the
// `wp_inline_script_attributes` filter (e.g. a CSP nonce) applies.
WP_Script_Loader_Functions::wp_print_inline_script_tag(
	<<<'JS'
	function addLoadEvent( func ) {
	if ( typeof jQuery !== 'undefined' ) {
		jQuery( function () {
			func();
		} );
	} else if ( typeof wpOnload !== 'function' ) {
		window.wpOnload = func;
	} else {
		const oldOnload = window.wpOnload;
		window.wpOnload = function () {
			oldOnload();
			func();
		};
	}
}

function tb_close() {
	( window.dialogArguments || opener || parent || top ).tb_remove();
}
JS
);
WP_Script_Loader_Functions::wp_print_inline_script_tag(
	sprintf(
		'Object.assign( window, %s );',
		WP_Functions_Functions::wp_json_encode(
			array(
				'ajaxurl'            => WP_Link_Template_Functions::admin_url( 'admin-ajax.php', 'relative' ),
				'pagenow'            => $current_screen->id ?? '',
				'typenow'            => $current_screen->post_type ?? '',
				'adminpage'          => $admin_body_class,
				'thousandsSeparator' => $wp_locale->number_format['thousands_sep'],
				'decimalPoint'       => $wp_locale->number_format['decimal_point'],
				'isRtl'              => (int) \is_rtl(),
			),
			JSON_HEX_TAG | JSON_UNESCAPED_SLASHES
		)
	)
);

/** This action is documented in wp-admin/admin-header.php */
do_action( 'admin_enqueue_scripts', $hook_suffix );

/** This action is documented in wp-admin/admin-header.php */
do_action( "admin_print_styles-{$hook_suffix}" );  // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

/** This action is documented in wp-admin/admin-header.php */
do_action( 'admin_print_styles' );

/** This action is documented in wp-admin/admin-header.php */
do_action( "admin_print_scripts-{$hook_suffix}" ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

/** This action is documented in wp-admin/admin-header.php */
do_action( 'admin_print_scripts' );

/** This action is documented in wp-admin/admin-header.php */
do_action( "admin_head-{$hook_suffix}" ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

/** This action is documented in wp-admin/admin-header.php */
do_action( 'admin_head' );
