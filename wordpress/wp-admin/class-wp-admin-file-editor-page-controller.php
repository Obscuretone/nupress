<?php
/**
 * Handles fallback submissions from the theme and plugin file editors.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_File_Editor_Page_Controller {
	public function __construct(
		private Closure $edit_file,
		private Closure $check_referer
	) {}

	public function save( #[\SensitiveParameter] array &$post, Closure $nonce_action ): array {
		$edit_result = ($this->edit_file)( WP_Formatting_Functions::wp_unslash( $post ) );
		if ( ! WP_Load_Functions::is_wp_error( $edit_result ) ) {
			return array( null, null );
		}

		$posted_content = null;
		if ( ($this->check_referer)( $nonce_action(), 'nonce', false ) && isset( $post['newcontent'] ) ) {
			$posted_content = WP_Formatting_Functions::wp_unslash( $post['newcontent'] );
		}

		return array( $edit_result, $posted_content );
	}
}
