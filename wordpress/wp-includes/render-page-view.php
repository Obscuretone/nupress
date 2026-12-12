<?php
/**
 * Renders WordPress views for bootstrapped and standalone requests.
 *
 * @package WordPress
 */

/** @internal Renders a view with its named variables. */
function _wp_render_page_view( string $_view, array $_variables ): void {
	extract( $_variables, EXTR_SKIP | EXTR_REFS );
	require $_view;
}
