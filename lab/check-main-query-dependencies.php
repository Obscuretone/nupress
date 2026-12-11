<?php

require '/var/www/html/wp-load.php';

$fixture = get_post( 4 );
if ( ! ( $fixture instanceof WP_Post ) ) {
	throw new RuntimeException( 'The published lab fixture is missing.' );
}

$current_post = null;
$current_main = null;
$loop_post_id = null;
$loop_state   = array( 'id' => &$loop_post_id );
$global_post  = $GLOBALS['post'] ?? null;
$dependencies = _wp_query_dependencies();
$dependencies['post'] = static function & () use ( &$current_post ) {
	return $current_post;
};
$dependencies['main_query'] = static function & () use ( &$current_main ) {
	return $current_main;
};
$dependencies['post_loop'] = static function () use ( &$loop_state ) {
	return $loop_state;
};

$query = new WP_Query( '', $dependencies );
if ( $query->is_main_query() ) {
	throw new RuntimeException( 'The secondary query identified itself as the main query.' );
}

$current_main = $query;
$query->post = $fixture;
$query->reset_postdata();
if ( ! $query->is_main_query() || $current_post !== $fixture || $fixture->ID !== $loop_post_id ) {
	throw new RuntimeException( 'The query did not use its injected post loop state.' );
}

if ( $global_post !== ( $GLOBALS['post'] ?? null ) ) {
	throw new RuntimeException( 'The query changed the surrounding global post.' );
}

echo "PASS the main query and the post loop use their injected state.\n";
