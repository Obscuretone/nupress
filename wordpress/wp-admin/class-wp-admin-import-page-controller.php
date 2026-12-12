<?php
/**
 * Handles the importer catalog and legacy importer aliases.
 *
 * @package WordPress
 * @subpackage Administration
 */

class WP_Admin_Import_Page_Controller {
	public function __construct( private Closure $get_importers ) {}

	public function redirect_importer( $invalid_importer, array $popular_importers ) {
		if ( ! empty( $invalid_importer ) && isset( $popular_importers[ $invalid_importer ] ) ) {
			$importer_id = $popular_importers[ $invalid_importer ]['importer-id'];
			if ( $importer_id !== $invalid_importer ) {
				return $importer_id;
			}
		}

		return null;
	}

	public function list_importers( array $popular_importers ) {
		$importers = ($this->get_importers)();

		// If a popular importer is not registered, create a dummy registration that links to the plugin installer.
		foreach ( $popular_importers as $pop_importer => $pop_data ) {
			if ( isset( $importers[ $pop_importer ] ) || isset( $importers[ $pop_data['importer-id'] ] ) ) {
				continue;
			}

			$importers[ $pop_data['importer-id'] ] = array(
				$pop_data['name'],
				$pop_data['description'],
				'install' => $pop_data['plugin-slug'],
			);
		}

		if ( ! empty( $importers ) ) {
			uasort( $importers, '_usort_by_first_member' );
		}

		return $importers;
	}
}
