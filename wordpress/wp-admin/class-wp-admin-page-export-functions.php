<?php
/**
 * Implements functions declared in export.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Export_Functions {
	/** @see export_add_js() */
	public static function export_add_js() {
		?>
<script>
	jQuery( function($) {
		var form = $('#export-filters'),
			filters = form.find('.export-filters');
		filters.hide();
		form.find('input:radio').on( 'change', function() {
			filters.slideUp('fast');
			switch ( $(this).val() ) {
				case 'attachment': $('#attachment-filters').slideDown(); break;
				case 'posts': $('#post-filters').slideDown(); break;
				case 'pages': $('#page-filters').slideDown(); break;
			}
		});
	} );
</script>
	<?php
	}

	/** @see export_date_options() */
	public static function export_date_options( &$wpdb, &$wp_locale, $post_type = 'post' ) {
		$months = WP_Post_Gateway::find_export_months( $wpdb, $post_type );

		$month_count = count( $months );
		if ( ! $month_count || ( 1 === $month_count && 0 === (int) $months[0]->month ) ) {
			return;
		}

		foreach ( $months as $date ) {
			if ( 0 === (int) $date->year ) {
				continue;
			}

			$month = WP_Formatting_Functions::zeroise( $date->month, 2 );

			printf(
				'<option value="%1$s">%2$s</option>',
				WP_Formatting_Functions::esc_attr( $date->year . '-' . $month ),
				$wp_locale->get_month( $month ) . ' ' . $date->year
			);
		}
	}
}
