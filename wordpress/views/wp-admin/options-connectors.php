<?php
/**
 * Connectors administration view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

		?>
	<style>
		/* Critical styles to prevent layout shifts - inlined for immediate application */

		#wpwrap {
			overflow-y: auto;
		}
		body.js {
			background: #fff;
		}

		/* Reset wp-admin padding */
		body.js #wpcontent {
			padding-inline-start: 0;
		}
		body.js #wpbody-content {
			padding-bottom: 0;
		}

		/* Hide legacy admin elements */
		body.js #wpbody-content > div:not(#options-connectors-wp-admin-app):not(#screen-meta) {
			display: none;
		}
		body.js #wpfooter {
			display: none;
		}

		/* Accessibility regions */
		.a11y-speak-region {
			inset-inline-start: -1px;
			top: -1px;
		}

		/* Admin menu indicators */
		ul#adminmenu a.wp-has-current-submenu::after,
		ul#adminmenu > li.current > a.current::after {
			border-inline-end-color: #fff;
		}

		/* Media frame fix */
		.media-frame select.attachment-filters:last-of-type {
			width: auto;
			max-width: 100%;
		}

		/* Responsive overflow fix for #wpwrap */
		@media (min-width: 782px) {
			#wpwrap {
				overflow-y: initial;
			}
		}
	</style>
	<div class="wrap hide-if-js">
		<h1 class="wp-heading-inline"><?php echo WP_Formatting_Functions::esc_html( $page_title ); ?></h1>
		<?php
			WP_Functions_Functions::wp_admin_notice(
				__( 'This screen requires JavaScript. Enable JavaScript in your browser settings and reload the page.' ),
				array( 'type' => 'error' )
			);
			?>
	</div>
	<?php
		// Core's pre-CSS Modules Boot layout uses this class for viewport sizing.
		// Remove it when the minimum supported WordPress version includes the Boot
		// changes from Gutenberg #81756.
		?>
	<div id="options-connectors-wp-admin-app" class="boot-layout-container"></div>
	<?php
