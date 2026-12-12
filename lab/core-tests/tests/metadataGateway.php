<?php
/**
 * @group nupress
 * @group meta
 */
class Tests_Nupress_MetadataGateway extends WP_UnitTestCase {
	public function test_delete_all_by_value_invalidates_warmed_caches_for_matching_objects() {
		$first  = self::factory()->post->create();
		$second = self::factory()->post->create();
		$key    = 'nupress_metadata_fixture';
		$value  = array( 'value' => 0 );

		add_post_meta( $first, $key, $value );
		add_post_meta( $second, $key, $value );
		add_post_meta( $second, $key, 'keep' );

		$this->assertSame( array( $value ), get_post_meta( $first, $key ) );
		$this->assertSame( array( $value, 'keep' ), get_post_meta( $second, $key ) );
		$this->assertTrue( delete_metadata( 'post', 0, $key, $value, true ) );
		$this->assertSame( array(), get_post_meta( $first, $key ) );
		$this->assertSame( array( 'keep' ), get_post_meta( $second, $key ) );
	}
}
