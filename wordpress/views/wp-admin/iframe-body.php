<?php
/**
 * Admin iframe body opening.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
</head>
	<?php
$admin_body_id = isset( $body_id ) ? 'id="' . $body_id . '" ' : '';

/** This filter is documented in wp-admin/admin-header.php */
$admin_body_classes = apply_filters( 'admin_body_class', '' );
$admin_body_classes = ltrim( $admin_body_classes . ' ' . $admin_body_class );
?>
<body <?php echo $admin_body_id; ?>class="wp-admin wp-core-ui no-js iframe <?php echo WP_Formatting_Functions::esc_attr( $admin_body_classes ); ?>">
	<?php
WP_Script_Loader_Functions::wp_print_inline_script_tag(
	<<<'JS'
	document.body.className = document.body.className.replace( 'no-js', 'js' );
JS
);
