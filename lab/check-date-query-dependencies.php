<?php

require '/var/www/html/wp-load.php';

$database = (object) array(
	'posts'    => 'injected_posts',
	'comments' => 'injected_comments',
	'users'    => 'injected_users',
	'blogs'    => 'injected_blogs',
);

$query = new WP_Date_Query( array(), 'post_date', static function & () use ( &$database ) {
	return $database;
} );

if ( 'injected_posts.post_date' !== $query->validate_column( 'post_date' ) ) {
	throw new RuntimeException( 'The date query ignored the injected database.' );
}

$database = (object) array(
	'posts'    => 'replacement_posts',
	'comments' => 'replacement_comments',
	'users'    => 'replacement_users',
	'blogs'    => 'replacement_blogs',
);

if ( 'replacement_posts.post_date' !== $query->validate_column( 'post_date' ) ) {
	throw new RuntimeException( 'The date query did not use the active injected database.' );
}

echo "PASS date query table names come from the active injected database.\n";
