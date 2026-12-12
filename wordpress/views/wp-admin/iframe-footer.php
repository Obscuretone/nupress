<?php
/**
 * Admin iframe footer.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
	<div class="hidden">
	<?php
/** This action is documented in wp-admin/admin-footer.php */
do_action( 'admin_footer', $hook_suffix );

/** This action is documented in wp-admin/admin-footer.php */
do_action( "admin_print_footer_scripts-{$hook_suffix}" ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

/** This action is documented in wp-admin/admin-footer.php */
do_action( 'admin_print_footer_scripts' );
?>
	</div>
	<?php
WP_Script_Loader_Functions::wp_print_inline_script_tag(
	<<<'JS'
	if ( typeof wpOnload === 'function' ) {
	wpOnload();
}
JS
);
?>
</body>
</html>
	<?php
