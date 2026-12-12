<?php
/**
 * Legacy media library form.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
	<form id="filter" method="get">
	<input type="hidden" name="type" value="<?php echo WP_Formatting_Functions::esc_attr( $type ); ?>" />
	<input type="hidden" name="tab" value="<?php echo WP_Formatting_Functions::esc_attr( $tab ); ?>" />
	<input type="hidden" name="post_id" value="<?php echo (int) $post_id; ?>" />
	<input type="hidden" name="post_mime_type" value="<?php echo WP_Formatting_Functions::esc_attr( $initial_post_mime_type ); ?>" />
	<input type="hidden" name="context" value="<?php echo isset( $request_get['context'] ) ? WP_Formatting_Functions::esc_attr( $request_get['context'] ) : ''; ?>" />

	<p id="media-search" class="search-box">
		<label class="screen-reader-text" for="media-search-input">
			<?php
				/* translators: Hidden accessibility text. */
				_e( 'Search Media:' );
				?>
		</label>
		<input type="search" id="media-search-input" name="s" value="<?php echo WP_Formatting_Functions::esc_attr( $search_query ); ?>" />
		<?php WP_Admin_Template_Functions::submit_button( __( 'Search Media' ), '', '', false ); ?>
	</p>

	<ul class="subsubsub">
		<?php
			$type_links = array();
			if ( empty( $request_get['post_mime_type'] ) || 'all' === $request_get['post_mime_type'] ) {
				$class = ' class="current"';
			} else {
				$class = '';
			}
			$type_links[] = '<li><a href="' . WP_Formatting_Functions::esc_url(
				\add_query_arg(
					array(
						'post_mime_type' => 'all',
						'paged'          => false,
						'm'              => false,
					)
				)
			) . '"' . $class . '>' . __( 'All Types' ) . '</a>';
			foreach ( $post_mime_types as $mime_type => $label ) {
				$class = '';

				if ( ! WP_Post_Functions::wp_match_mime_types( $mime_type, $avail_post_mime_types ) ) {
					continue;
				}

				if ( isset( $request_get['post_mime_type'] ) && WP_Post_Functions::wp_match_mime_types( $mime_type, $request_get['post_mime_type'] ) ) {
					$class = ' class="current"';
				}

				$type_links[] = '<li><a href="' . WP_Formatting_Functions::esc_url(
					\add_query_arg(
						array(
							'post_mime_type' => $mime_type,
							'paged'          => false,
						)
					)
				) . '"' . $class . '>' . sprintf( WP_L10n_Functions::translate_nooped_plural( $label[2], $num_posts[ $mime_type ] ), '<span id="' . $mime_type . '-counter">' . \number_format_i18n( $num_posts[ $mime_type ] ) . '</span>' ) . '</a>';
			}
			/**
			 * Filters the media upload mime type list items.
			 *
			 * Returned values should begin with an `<li>` tag.
			 *
			 * @since 3.1.0
			 *
			 * @param string[] $type_links An array of list items containing mime type link HTML.
			 */
			echo implode( ' | </li>', apply_filters( 'media_upload_mime_type_links', $type_links ) ) . '</li>';
			unset( $type_links );
			?>
	</ul>

	<div class="tablenav">

		<?php
			$page_links = \paginate_links(
				array(
					'base'      => \add_query_arg( 'paged', '%#%' ),
					'format'    => '',
					'prev_text' => __( '&laquo;' ),
					'next_text' => __( '&raquo;' ),
					'total'     => (int) ceil( $wp_query->found_posts / 10 ),
					'current'   => $q['paged'],
				)
			);

			if ( $page_links ) {
				echo "<div class='tablenav-pages'>$page_links</div>";
			}
			?>

	<div class="alignleft actions">
		<?php
			$month_count    = count( $months );
			$selected_month = isset( $request_get['m'] ) ? (int) $request_get['m'] : 0;

			if ( $month_count && ( 1 !== $month_count || 0 !== (int) $months[0]->month ) ) {
				?>
			<select name='m'>
				<option<?php WP_General_Template_Functions::selected( $selected_month, 0 ); ?> value='0'><?php _e( 'All dates' ); ?></option>
			<?php
				foreach ( $months as $arc_row ) {
					if ( 0 === (int) $arc_row->year ) {
						continue;
					}

					$month = WP_Formatting_Functions::zeroise( $arc_row->month, 2 );
					$year  = $arc_row->year;

					printf(
						"<option %s value='%s'>%s</option>\n",
						WP_General_Template_Functions::selected( $selected_month, $year . $month, false ),
						WP_Formatting_Functions::esc_attr( $year . $month ),
						/* translators: 1: Month name, 2: 4-digit year. */
						WP_Formatting_Functions::esc_html( sprintf( __( '%1$s %2$d' ), $wp_locale->get_month( $month ), $year ) )
					);
				}
				?>
			</select>
		<?php } ?>

		<?php WP_Admin_Template_Functions::submit_button( __( 'Filter &#187;' ), 'compact', 'post-query-submit', false ); ?>

	</div>

	<br class="clear" />
	</div>
	</form>

	<form enctype="multipart/form-data" method="post" action="<?php echo WP_Formatting_Functions::esc_url( $form_action_url ); ?>" class="<?php echo $form_class; ?>" id="library-form">
	<?php WP_Functions_Functions::wp_nonce_field( 'media-form' ); ?>

	<?php
		WP_Script_Loader_Functions::wp_print_inline_script_tag(
			<<<'JS'
			jQuery( function ( $ ) {
			var preloaded = $( '.media-item.preloaded' );
			if ( preloaded.length > 0 ) {
				preloaded.each( function () {
					prepareMediaItem( { id: this.id.replace( /[^0-9]/g, '' ) }, '' );
				} );
				updateMediaForm();
			}
		} );
		JS
		);
		?>

	<div id="media-items">
		<?php \add_filter( 'attachment_fields_to_edit', 'media_post_single_attachment_fields_to_edit', 10, 2 ); ?>
		<?php echo WP_Admin_Media_Functions::get_media_items( $wp_dependency_wp_the_query, $redir_tab, $request_get, $request_parameters, $wp_request_post, null, $errors ); ?>
	</div>
	<p class="ml-submit">
		<?php WP_Admin_Template_Functions::submit_button( __( 'Save all changes' ), 'savebutton', 'save', false ); ?>
	<input type="hidden" name="post_id" id="post_id" value="<?php echo (int) $post_id; ?>" />
	</p>
	</form>
	<?php
