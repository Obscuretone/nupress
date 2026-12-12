<?php
/**
 * Runs the database upgrade and prepares its continuation.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Database_Upgrade_Page_Controller {
	public function __construct( private Closure $upgrade ) {}

	public function run(): void {
		($this->upgrade)();
	}

	public function prepare_step( int $step, array &$query, &$goback, &$backto, &$upgrade_output ): void {
		switch ( $step ) {
			case 0:
				$goback = \wp_get_referer();
				if ( $goback ) {
					$goback = WP_Formatting_Functions::sanitize_url( $goback );
					$goback = urlencode( $goback );
				}
				break;
			case 1:
				ob_start();
				$this->run();
				$upgrade_output = ob_get_clean();

				$backto = ! empty( $query['backto'] ) ? WP_Formatting_Functions::wp_unslash( urldecode( $query['backto'] ) ) : \__get_option( 'home' ) . '/';
				$backto = WP_Formatting_Functions::esc_url( $backto );
				$backto = wp_validate_redirect( $backto, \__get_option( 'home' ) . '/' );
				break;
		}
	}
}
