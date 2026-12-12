<?php
/**
 * Constructs ZIP archive readers and writers.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Zip_Factory {
	public static function create_zip(): ZipArchive {
		return new ZipArchive();
	}

	public static function create_pclzip( $file ): PclZip {
		return new PclZip( $file );
	}
}
