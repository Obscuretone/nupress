<?php
/**
 * Accessible widget settings view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

	?>
	<div class="wrap">
	<h1><?php echo WP_Formatting_Functions::esc_html( $title ); ?></h1>
	<div class="editwidget"<?php echo $width; ?>>
	<h2>
	<?php
	/* translators: %s: Widget name. */
	printf( __( 'Widget %s' ), $name );
	?>
	</h2>

	<form action="widgets.php" method="post">
	<div class="widget-inside">
	<?php
	if ( is_callable( $control_callback ) ) {
		call_user_func_array( $control_callback, $control['params'] );
	} else {
		echo '<p>' . __( 'There are no options for this widget.' ) . "</p>\n";
	}
	?>
	</div>

	<p class="describe"><?php _e( 'Select both the sidebar for this widget and the position of the widget in that sidebar.' ); ?></p>
	<div class="widget-position">
	<table class="widefat"><thead><tr><th><?php _e( 'Sidebar' ); ?></th><th><?php _e( 'Position' ); ?></th></tr></thead><tbody>
	<?php
	foreach ( $wp_registered_sidebars as $sidebar_name => $sidebar_data ) {
		echo "\t\t<tr><td><label><input type='radio' name='sidebar' value='" . WP_Formatting_Functions::esc_attr( $sidebar_name ) . "'" .
			WP_General_Template_Functions::checked( $sidebar_name, $sidebar, false ) . " /> $sidebar_data[name]</label></td><td>";

		if ( 'wp_inactive_widgets' === $sidebar_name || str_starts_with( $sidebar_name, 'orphaned_widgets' ) ) {
			echo '&nbsp;';
		} else {
			if ( ! isset( $sidebars_widgets[ $sidebar_name ] ) || ! is_array( $sidebars_widgets[ $sidebar_name ] ) ) {
				$widget_count = 1;

				$sidebars_widgets[ $sidebar_name ] = array();
			} else {
				$widget_count = count( $sidebars_widgets[ $sidebar_name ] );

				if ( isset( $_GET['addnew'] ) || ! in_array( $widget_id, $sidebars_widgets[ $sidebar_name ], true ) ) {
					++$widget_count;
				}
			}

			$selected = '';

			echo "\t\t<select name='{$sidebar_name}_position'>\n";
			echo "\t\t<option value=''>" . __( '&mdash; Select &mdash;' ) . "</option>\n";

			for ( $i = 1; $i <= $widget_count; $i++ ) {
				if ( in_array( $widget_id, $sidebars_widgets[ $sidebar_name ], true ) ) {
					$selected = WP_General_Template_Functions::selected( $i, $key + 1, false );
				}

				echo "\t\t<option value='$i'$selected> $i </option>\n";
			}

			echo "\t\t</select>\n";
		}

		echo "</td></tr>\n";
	}
	?>
	</tbody></table>
	</div>

	<div class="widget-control-actions">
		<div class="left-actions">
			<?php if ( ! isset( $_GET['addnew'] ) ) : ?>
				<input type="submit" name="removewidget" id="removewidget" class="button-link button-link-delete widget-control-remove" value="<?php esc_attr_e( 'Delete' ); ?>" />
				<span class="widget-control-close-wrapper">
					| <a href="widgets.php" class="button-link widget-control-close"><?php _e( 'Cancel' ); ?></a>
				</span>
			<?php else : ?>
				<a href="widgets.php" class="button-link widget-control-close"><?php _e( 'Cancel' ); ?></a>
			<?php endif; ?>
		</div>
		<div class="right-actions">
			<?php WP_Admin_Template_Functions::submit_button( __( 'Save Widget' ), 'primary alignright', 'savewidget', false ); ?>
			<input type="hidden" name="widget-id" class="widget-id" value="<?php echo WP_Formatting_Functions::esc_attr( $widget_id ); ?>" />
			<input type="hidden" name="id_base" class="id_base" value="<?php echo WP_Formatting_Functions::esc_attr( $id_base ); ?>" />
			<input type="hidden" name="multi_number" class="multi_number" value="<?php echo WP_Formatting_Functions::esc_attr( $multi_number ); ?>" />
			<?php WP_Functions_Functions::wp_nonce_field( "save-delete-widget-$widget_id" ); ?>
		</div>
	</div>

	</form>
	</div>
	</div>
	<?php
	require_once ABSPATH . 'wp-admin/admin-footer.php';
