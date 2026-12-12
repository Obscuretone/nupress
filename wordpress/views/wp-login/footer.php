<?php
/**
 * Login page footer.
 *
 * @package WordPress
 */

		// Don't allow interim logins to navigate away from the page.
		if ( ! $interim_login ) {
			?>
		<p id="backtoblog">
			<?php
				$html_link = sprintf(
					'<a href="%s">%s</a>',
					WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::home_url( '/' ) ),
					sprintf(
						/* translators: %s: Site title. */
						_x( '&larr; Go to %s', 'site' ),
						\get_bloginfo( 'title', 'display' )
					)
				);
				/**
				 * Filters the "Go to site" link displayed in the login page footer.
				 *
				 * @since 5.7.0
				 *
				 * @param string $link HTML link to the home URL of the current site.
				 */
				echo apply_filters( 'login_site_html_link', $html_link );
				?>
		</p>
		<?php

			WP_Link_Template_Functions::the_privacy_policy_link( '<div class="privacy-policy-page-link">', '</div>' );
		}

		?>
	</div><?php // End of <div id="login">. ?>

	<?php
		if (
			! $interim_login &&
			/**
			 * Filters whether to display the Language selector on the login screen.
			 *
			 * @since 5.9.0
			 *
			 * @param bool $display Whether to display the Language selector on the login screen.
			 */
			apply_filters( 'login_display_language_dropdown', true )
		) {
			$languages = \get_available_languages();

			if ( ! empty( $languages ) ) {
				?>
			<div class="language-switcher">
				<form id="language-switcher" method="get">

					<label for="language-switcher-locales">
						<?php _e( 'Language' ); ?><span class="dashicons dashicons-translation" aria-hidden="true"></span>
					</label>

					<?php
						$args = array(
							'id'                          => 'language-switcher-locales',
							'name'                        => 'wp_lang',
							'selected'                    => \determine_locale(),
							'show_available_translations' => false,
							'explicit_option_en_us'       => true,
							'languages'                   => $languages,
						);

						/**
						 * Filters default arguments for the Language select input on the login screen.
						 *
						 * The arguments get passed to the wp_dropdown_languages() function.
						 *
						 * @since 5.9.0
						 *
						 * @param array $args Arguments for the Language select input on the login screen.
						 */
						WP_L10n_Functions::wp_dropdown_languages( apply_filters( 'login_language_dropdown_args', $args ) );
						?>

					<?php if ( isset( $request_get['redirect_to'] ) && '' !== $request_get['redirect_to'] ) { ?>
						<input type="hidden" name="redirect_to" value="<?php echo WP_Formatting_Functions::sanitize_url( $request_get['redirect_to'] ); ?>" />
					<?php } ?>

					<?php if ( isset( $request_get['action'] ) && '' !== $request_get['action'] ) { ?>
						<input type="hidden" name="action" value="<?php echo WP_Formatting_Functions::esc_attr( $request_get['action'] ); ?>" />
					<?php } ?>

						<input type="submit" class="button" value="<?php esc_attr_e( 'Change' ); ?>">

					</form>
				</div>
		<?php } ?>
	<?php } ?>

	<?php

		if ( ! empty( $input_id ) ) {
			ob_start();
			?>
		<script>
		try{document.getElementById('<?php echo $input_id; ?>').focus();}catch(e){}
		if(typeof wpOnload==='function')wpOnload();
		</script>
		<?php
			WP_Script_Loader_Functions::wp_print_inline_script_tag( WP_Script_Loader_Functions::wp_remove_surrounding_empty_script_tags( ob_get_clean() ) );
		}

		/**
		 * Fires in the login page footer.
		 *
		 * @since 3.1.0
		 */
		do_action( 'login_footer' );

		?>
	</body>
	</html>
	<?php
