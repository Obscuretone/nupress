<?php
/**
 * Handles classic Widgets screen form submissions.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Widgets_Action_Controller {
	public function widgets_access() {
		$widgets_access = WP_Option_Functions::get_user_setting( 'widgets_access' );
		if ( isset( $_GET['widgets-access'] ) ) {
			check_admin_referer( 'widgets-access' );

			$widgets_access = 'on' === $_GET['widgets-access'] ? 'on' : 'off';
			WP_Option_Functions::set_user_setting( 'widgets_access', $widgets_access );
		}

		return $widgets_access;
	}

	public function save_widget( &$sidebars_widgets, &$wp_registered_widget_updates ): void {
		$widget_id = $_POST['widget-id'];
		check_admin_referer( "save-delete-widget-$widget_id" );

		$number = isset( $_POST['multi_number'] ) ? (int) $_POST['multi_number'] : '';
		if ( $number ) {
			foreach ( $_POST as $key => $val ) {
				if ( is_array( $val ) && preg_match( '/__i__|%i%/', key( $val ) ) ) {
					$_POST[ $key ] = array( $number => array_shift( $val ) );
					break;
				}
			}
		}

		$sidebar_id = $_POST['sidebar'];
		$position   = isset( $_POST[ $sidebar_id . '_position' ] ) ? (int) $_POST[ $sidebar_id . '_position' ] - 1 : 0;

		$id_base = $_POST['id_base'];
		$sidebar = $sidebars_widgets[ $sidebar_id ] ?? array();

		// Delete.
		if ( isset( $_POST['removewidget'] ) && $_POST['removewidget'] ) {

			if ( ! in_array( $widget_id, $sidebar, true ) ) {
				wp_redirect( WP_Link_Template_Functions::admin_url( 'widgets.php?error=0' ) );
				return;
			}

			$sidebar = array_diff( $sidebar, array( $widget_id ) );
			$_POST   = array(
				'sidebar'            => $sidebar_id,
				'widget-' . $id_base => array(),
				'the-widget-id'      => $widget_id,
				'delete_widget'      => '1',
			);

			/**
			 * Fires immediately after a widget has been marked for deletion.
			 *
			 * @since 4.4.0
			 *
			 * @param string $widget_id  ID of the widget marked for deletion.
			 * @param string $sidebar_id ID of the sidebar the widget was deleted from.
			 * @param string $id_base    ID base for the widget.
			 */
			do_action( 'delete_widget', $widget_id, $sidebar_id, $id_base );
		}

		$_POST['widget-id'] = $sidebar;

		foreach ( (array) $wp_registered_widget_updates as $name => $control ) {
			if ( $name !== $id_base || ! is_callable( $control['callback'] ) ) {
				continue;
			}

			ob_start();
				call_user_func_array( $control['callback'], $control['params'] );
			ob_end_clean();

			break;
		}

		$sidebars_widgets[ $sidebar_id ] = $sidebar;

		// Remove old position.
		if ( ! isset( $_POST['delete_widget'] ) ) {
			foreach ( $sidebars_widgets as $sidebar_widget_id => $sidebar_widget ) {
				if ( is_array( $sidebar_widget ) ) {
					$sidebars_widgets[ $sidebar_widget_id ] = array_diff( $sidebar_widget, array( $widget_id ) );
				}
			}

			array_splice( $sidebars_widgets[ $sidebar_id ], $position, 0, $widget_id );
		}

		\wp_set_sidebars_widgets( $sidebars_widgets );
		wp_redirect( WP_Link_Template_Functions::admin_url( 'widgets.php?message=0' ) );
	}

	public function remove_inactive_widgets( &$sidebars_widgets ): void {
		check_admin_referer( 'remove-inactive-widgets', '_wpnonce_remove_inactive_widgets' );

		if ( $_POST['removeinactivewidgets'] ) {
			foreach ( $sidebars_widgets['wp_inactive_widgets'] as $key => $widget_id ) {
				$pieces       = explode( '-', $widget_id );
				$multi_number = array_pop( $pieces );
				$id_base      = implode( '-', $pieces );
				$widget       = \get_option( 'widget_' . $id_base );
				unset( $widget[ $multi_number ] );
				\update_option( 'widget_' . $id_base, $widget );
				unset( $sidebars_widgets['wp_inactive_widgets'][ $key ] );
			}

			\wp_set_sidebars_widgets( $sidebars_widgets );
		}

		wp_redirect( WP_Link_Template_Functions::admin_url( 'widgets.php?message=0' ) );
	}
}
