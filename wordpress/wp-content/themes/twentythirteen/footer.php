<?php
/**
 * The template for displaying the footer
 *
 * Contains footer content and the closing of the #main and #page div elements.
 *
 * @package WordPress
 * @subpackage Twenty_Thirteen
 * @since Twenty Thirteen 1.0
 */
?>

		</div><!-- #main -->
		<footer id="colophon" class="site-footer">
			<?php get_sidebar( 'main' ); ?>

			<div class="site-info">
				<?php
				/**
				 * Fires before the Twenty Thirteen footer text for footer customization.
				 *
				 * @since Twenty Thirteen 1.0
				 */
				do_action( 'twentythirteen_credits' );
				?>
				<?php
				if ( function_exists( 'the_privacy_policy_link' ) ) {
					the_privacy_policy_link( '', '<span role="separator" aria-hidden="true"></span>' );
				}
				?>
				<span class="imprint">
					<?php
					/* translators: %s: NuPress */
					printf( __( 'Proudly powered by %s', 'twentythirteen' ), 'NuPress' );
					?>
				</span>
			</div><!-- .site-info -->
		</footer><!-- #colophon -->
	</div><!-- #page -->

	<?php wp_footer(); ?>
</body>
</html>
