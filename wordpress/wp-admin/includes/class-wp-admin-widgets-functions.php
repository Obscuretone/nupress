<?php
/**
 * Implements functions declared in widgets.php.
 *
 * @package WordPress
 */

class WP_Admin_Widgets_Functions {
	/** @see wp_list_widgets() */
	public static function wp_list_widgets() {
		global $wp_registered_widgets, $wp_registered_widget_controls;

		$sort = $wp_registered_widgets;
		usort( $sort, '_sort_name_callback' );
		$done = array();

		foreach ( $sort as $widget ) {
			if ( in_array( $widget['callback'], $done, true ) ) { // We already showed this multi-widget.
				continue;
			}

			$sidebar = is_active_widget( $widget['callback'], $widget['id'], false, false );
			$done[]  = $widget['callback'];

			$widget['params'][0] ??= array();

			$args = array(
				'widget_id'   => $widget['id'],
				'widget_name' => $widget['name'],
				'_display'    => 'template',
			);

			if ( isset( $wp_registered_widget_controls[ $widget['id'] ]['id_base'] ) && isset( $widget['params'][0]['number'] ) ) {
				$id_base            = $wp_registered_widget_controls[ $widget['id'] ]['id_base'];
				$args['_temp_id']   = "$id_base-__i__";
				$args['_multi_num'] = next_widget_id_number( $id_base );
				$args['_add']       = 'multi';
			} else {
				$args['_add'] = 'single';
				if ( $sidebar ) {
					$args['_hide'] = '1';
				}
			}

			$control_args = array(
				0 => $args,
				1 => $widget['params'][0],
			);
			$sidebar_args = wp_list_widget_controls_dynamic_sidebar( $control_args );

			wp_widget_control( ...$sidebar_args );
		}
	}

	/** @see _sort_name_callback() */
	public static function _sort_name_callback( $a, $b ) {
		return strnatcasecmp( $a['name'], $b['name'] );
	}

	/** @see wp_list_widget_controls_dynamic_sidebar() */
	public static function wp_list_widget_controls_dynamic_sidebar( $params ) {
		global $wp_registered_widgets;
		static $i = 0;
		++$i;

		$widget_id = $params[0]['widget_id'];
		$id        = $params[0]['_temp_id'] ?? $widget_id;
		$hidden    = isset( $params[0]['_hide'] ) ? ' style="display:none;"' : '';

		$params[0]['before_widget'] = "<div id='widget-{$i}_{$id}' class='widget'$hidden>";
		$params[0]['after_widget']  = '</div>';
		$params[0]['before_title']  = '%BEG_OF_TITLE%'; // Deprecated.
		$params[0]['after_title']   = '%END_OF_TITLE%'; // Deprecated.

		if ( is_callable( $wp_registered_widgets[ $widget_id ]['callback'] ) ) {
			$wp_registered_widgets[ $widget_id ]['_callback'] = $wp_registered_widgets[ $widget_id ]['callback'];
			$wp_registered_widgets[ $widget_id ]['callback']  = 'wp_widget_control';
		}

		return $params;
	}

	/** @see next_widget_id_number() */
	public static function next_widget_id_number( $id_base ) {
		global $wp_registered_widgets;
		$number = 1;

		foreach ( $wp_registered_widgets as $widget_id => $widget ) {
			if ( preg_match( '/' . preg_quote( $id_base, '/' ) . '-([0-9]+)$/', $widget_id, $matches ) ) {
				$number = max( $number, $matches[1] );
			}
		}
		++$number;

		return $number;
	}

	/** @see wp_widgets_access_body_class() */
	public static function wp_widgets_access_body_class( $classes ) {
		return "$classes widgets_access ";
	}
}
