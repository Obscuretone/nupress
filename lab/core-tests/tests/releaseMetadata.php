<?php

class Tests_Release_Metadata extends WP_UnitTestCase {
	public function test_reading_release_metadata_is_fresh_and_leaves_global_version_intact() {
		global $wp_version;

		$installed_version = $wp_version;
		$path = wp_tempnam( 'release-metadata' );

		try {
			file_put_contents(
				$path,
				'<?php $wp_version = "8.0"; $required_php_version = "8.1"; $required_mysql_version = "8.0";'
			);
			$release = _wp_read_release_metadata( $path );

			$this->assertSame( '8.0', $release['version'] );
			$this->assertSame( '8.1', $release['required_php_version'] );
			$this->assertSame( '8.0', $release['required_mysql_version'] );
			$this->assertNull( $release['locale'] );
			$this->assertNull( $release['required_php_extensions'] );

			file_put_contents(
				$path,
				'<?php $wp_version = "8.1"; $wp_local_package = "fr_FR"; $required_php_extensions = array( "json" );'
			);
			$release = _wp_read_release_metadata( $path );

			$this->assertSame( '8.1', $release['version'] );
			$this->assertSame( 'fr_FR', $release['locale'] );
			$this->assertSame( array( 'json' ), $release['required_php_extensions'] );
			$this->assertSame( $installed_version, $wp_version );
		} finally {
			unlink( $path );
		}
	}
}
