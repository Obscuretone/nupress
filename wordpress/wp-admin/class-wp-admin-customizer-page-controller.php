<?php
/**
 * Handles the Customize screen changeset and navigation request.
 *
 * @package WordPress
 * @subpackage Customize
 */

class WP_Admin_Customizer_Page_Controller {
	public function check_changeset( &$wp_customize ): void {
		if ( $wp_customize->changeset_post_id() ) {
			$changeset_post = \get_post( $wp_customize->changeset_post_id() );

			if ( ! WP_Capabilities_Functions::current_user_can( \get_post_type_object( 'customize_changeset' )->cap->edit_post, $changeset_post->ID ) ) {
				\wp_die(
					'<h1>' . __( 'You need a higher level of permission.' ) . '</h1>' .
					'<p>' . __( 'Sorry, you are not allowed to edit this changeset.' ) . '</p>',
					403
				);
			}

			$missed_schedule = (
				'future' === $changeset_post->post_status &&
				WP_General_Template_Functions::get_post_time( 'G', true, $changeset_post ) < time()
			);
			if ( $missed_schedule ) {
				/*
				 * Note that an Ajax request spawns here instead of just calling `wp_publish_post( $changeset_post->ID )`.
				 *
				 * Because WP_Customize_Manager is not instantiated for customize.php with the `settings_previewed=false`
				 * argument, settings cannot be reliably saved. Some logic short-circuits if the current value is the
				 * same as the value being saved. This is particularly true for options via `update_option()`.
				 *
				 * By opening an Ajax request, this is avoided and the changeset is published. See #39221.
				 */
				$nonces       = $wp_customize->get_nonces();
				$request_args = array(
					'nonce'                      => $nonces['save'],
					'customize_changeset_uuid'   => $wp_customize->changeset_uuid(),
					'wp_customize'               => 'on',
					'customize_changeset_status' => 'publish',
				);
				ob_start();
			?>
			<?php \wp_print_scripts( array( 'wp-util' ) ); ?>
			<script>
				wp.ajax.post( 'customize_save', <?php echo WP_Functions_Functions::wp_json_encode( $request_args, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ); ?> );
			</script>
			<?php
				$script = ob_get_clean();

				\wp_die(
					'<h1>' . __( 'Your scheduled changes just published' ) . '</h1>' .
					'<p><a href="' . WP_Formatting_Functions::esc_url( WP_Functions_Functions::remove_query_arg( 'changeset_uuid' ) ) . '">' . __( 'Customize New Changes' ) . '</a></p>' . $script,
					200
				);
			}

			if ( in_array( WP_Post_Functions::get_post_status( $changeset_post->ID ), array( 'publish', 'trash' ), true ) ) {
				\wp_die(
					'<h1>' . __( 'An error occurred while saving your changeset.' ) . '</h1>' .
					'<p>' . __( 'Please try again or start a new changeset. This changeset cannot be further modified.' ) . '</p>' .
					'<p><a href="' . WP_Formatting_Functions::esc_url( WP_Functions_Functions::remove_query_arg( 'changeset_uuid' ) ) . '">' . __( 'Customize New Changes' ) . '</a></p>',
					403
				);
			}
		}
	}

	public function configure_navigation( &$wp_customize, array &$request ): void {
		$url       = ! empty( $request['url'] ) ? WP_Formatting_Functions::esc_url_raw( WP_Formatting_Functions::wp_unslash( $request['url'] ) ) : '';
		$return    = ! empty( $request['return'] ) ? WP_Formatting_Functions::esc_url_raw( WP_Formatting_Functions::wp_unslash( $request['return'] ) ) : '';
		$autofocus = ! empty( $request['autofocus'] ) && is_array( $request['autofocus'] )
			? array_map( 'sanitize_text_field', WP_Formatting_Functions::wp_unslash( $request['autofocus'] ) )
			: array();

		if ( ! empty( $url ) ) {
			$wp_customize->set_preview_url( $url );
		}
		if ( ! empty( $return ) ) {
			$wp_customize->set_return_url( $return );
		}
		if ( ! empty( $autofocus ) ) {
			$wp_customize->set_autofocus( $autofocus );
		}
	}
}
