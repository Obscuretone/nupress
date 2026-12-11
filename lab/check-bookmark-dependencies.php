<?php

require '/var/www/html/wp-load.php';

$database = new class() {
	public $links = 'fixture_links';
	public $query;

	public function prepare( $query, $id ) {
		$this->query = sprintf( $query, $id );
		return $this->query;
	}

	public function get_row( $query ) {
		return null;
	}
};

$current_link = null;
$bookmark = WP_Bookmark_Functions::get_bookmark( $database, $current_link, 2147483647 );
if ( null !== $bookmark || 'SELECT * FROM fixture_links WHERE link_id = 2147483647 LIMIT 1' !== $database->query ) {
	throw new RuntimeException( 'The bookmark query did not use the injected database.' );
}

$current_link = (object) array( 'link_id' => 42, 'link_target' => 'unsupported' );
$bookmark = WP_Bookmark_Functions::get_bookmark( $database, $current_link, 0 );
if ( $current_link !== $bookmark || '' !== $current_link->link_target ) {
	throw new RuntimeException( 'The bookmark lookup lost the injected current-link reference.' );
}

echo "PASS bookmark lookup uses the injected database and current link.\n";

$request = array( 'linkurl' => 'https://example.test/bookmark', 'name' => 'Explicit request' );
$default_link = WP_Admin_Bookmark_Functions::get_default_link_to_edit( $request );
if ( 'https://example.test/bookmark' !== $default_link->link_url || 'Explicit request' !== $default_link->link_name ) {
	throw new RuntimeException( 'The admin bookmark editor ignored the injected request parameters.' );
}

echo "PASS the admin bookmark editor uses the injected request data.\n";
