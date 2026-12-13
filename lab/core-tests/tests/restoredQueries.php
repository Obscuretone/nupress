<?php

class Tests_Nupress_Restored_Queries extends WP_UnitTestCase {
	private function restored_query( string $kind, string $class ): object {
		$encoded = trim( file_get_contents( __DIR__ . "/fixtures/stock-7.2-{$kind}.b64" ) );
		return unserialize( base64_decode( $encoded, true ), array( 'allowed_classes' => array( $class ) ) );
	}

	public function test_queries_serialized_by_wordpress_7_2_can_run_after_restoration() {
		$term_id = self::factory()->term->create( array( 'taxonomy' => 'category' ) );
		$term_query = $this->restored_query( 'term', WP_Term_Query::class );
		$terms = $term_query->query(
			array( 'taxonomy' => 'category', 'include' => array( $term_id ), 'hide_empty' => false, 'fields' => 'ids', 'cache_results' => false )
		);
		$this->assertSame( array( $term_id ), array_map( 'intval', $terms ) );

		if ( is_multisite() ) {
			$site_id = get_current_blog_id();
			$network_id = get_current_network_id();
			$site_query = $this->restored_query( 'site', WP_Site_Query::class );
			$network_query = $this->restored_query( 'network', WP_Network_Query::class );
			$sites = $site_query->query( array( 'site__in' => array( $site_id ), 'fields' => 'ids', 'cache_results' => false ) );
			$networks = $network_query->query( array( 'network__in' => array( $network_id ), 'fields' => 'ids', 'cache_results' => false ) );
			$this->assertSame( array( $site_id ), array_map( 'intval', $sites ) );
			$this->assertSame( array( $network_id ), array_map( 'intval', $networks ) );
		}
	}
}
