<?php
/**
 * Network Dashboard view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>

<div class="wrap">
<h1><?php echo WP_Formatting_Functions::esc_html( $title ); ?></h1>

<div id="dashboard-widgets-wrap">

<?php WP_Admin_Dashboard_Functions::wp_dashboard(); ?>

<div class="clear"></div>
</div><!-- dashboard-widgets-wrap -->

</div><!-- wrap -->

<?php
WP_Admin_Dashboard_Functions::wp_print_community_events_templates();
require_once ABSPATH . 'wp-admin/admin-footer.php';
