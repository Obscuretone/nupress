<?php
/**
 * WordPress administration body opening.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
</head>
<?php
/**
 * Filters the CSS classes for the body tag in the admin.
 *
 * This filter differs from the {@see 'post_class'} and {@see 'body_class'} filters
 * in two important ways:
 *
 * 1. `$classes` is a space-separated string of class names instead of an array.
 * 2. Not all core admin classes are filterable, notably: wp-admin, wp-core-ui,
 *    and no-js cannot be removed.
 *
 * @since 2.3.0
 * @since 7.2.0 Also applied in the Customizer context, where the body tag does not
 *              have the wp-admin class.
 *
 * @param string $classes Space-separated list of CSS classes.
 */
$admin_body_classes = apply_filters( 'admin_body_class', '' );
$admin_body_classes = ltrim( $admin_body_classes . ' ' . $admin_body_class );
?>
<body class="wp-admin wp-core-ui no-js <?php echo WP_Formatting_Functions::esc_attr( $admin_body_classes ); ?>">
<?php
WP_Script_Loader_Functions::wp_print_inline_script_tag(
	<<<'JS'
	document.body.className = document.body.className.replace( 'no-js', 'js' );
	JS
);

// Make sure the customize body classes are correct as early as possible.
if ( WP_Capabilities_Functions::current_user_can( 'customize' ) ) {
	WP_Theme_Functions::wp_customize_support_script();
}
?>

<div id="wpwrap">
<?php require ABSPATH . 'wp-admin/menu-header.php'; ?>
<div id="wpcontent">

<?php
/**
 * Fires at the beginning of the content section in an admin page.
 *
 * @since 3.0.0
 */
do_action( 'in_admin_header' );
?>

<div id="wpbody" role="main">
<?php
