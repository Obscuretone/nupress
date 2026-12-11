<?php

// Register before wp-load.php to check what must already exist when plugins load.
$GLOBALS['wp_filter']['muplugins_loaded'][10][] = array(
	'function'      => static function () {
		if ( ! class_exists( 'WP_Sitemaps_Registry', false ) ) {
			throw new RuntimeException( 'The sitemap registry must be loaded before plugins.' );
		}
	},
	'accepted_args' => 0,
);

// Exercise the sitemap in this process while leaving the fixture site private.
$GLOBALS['wp_filter']['wp_sitemaps_enabled'][10][] = array(
	'function'      => '__return_true',
	'accepted_args' => 0,
);

require '/var/www/html/wp-load.php';

$providers = wp_get_sitemap_providers();
if ( array_keys( $providers ) !== array( 'posts', 'taxonomies', 'users' ) ) {
	throw new RuntimeException( 'The expected core sitemap providers are missing or out of order.' );
}

$fixture = get_page_by_path( 'defiant-baseline', OBJECT, 'post' );
if ( ! $fixture ) {
	throw new RuntimeException( 'The baseline post was not found.' );
}

$post_urls = array_column( $providers['posts']->get_url_list( 1, 'post' ), 'loc' );
if ( ! in_array( get_permalink( $fixture ), $post_urls, true ) ) {
	throw new RuntimeException( 'The sitemap provider did not list the published fixture.' );
}

$using_permalinks = false;
$request_query    = new WP_Query();
$sitemaps         = new WP_Sitemaps(
	static function () use ( &$using_permalinks ): bool {
		return $using_permalinks;
	},
	static function () use ( $request_query ): WP_Query {
		return $request_query;
	}
);
$sitemaps->register_sitemaps();
$posts_provider = $sitemaps->registry->get_provider( 'posts' );
if ( $sitemaps->index->get_index_url() !== home_url( '/?sitemap=index' )
	|| $posts_provider->get_sitemap_url( 'post', 1 ) !== home_url( '/?sitemap=posts&sitemap-subtype=post&paged=1' ) ) {
	throw new RuntimeException( 'Injected plain permalink behavior was ignored.' );
}

$using_permalinks = true;
if ( $sitemaps->index->get_index_url() !== home_url( '/wp-sitemap.xml' )
	|| $posts_provider->get_sitemap_url( 'post', 1 ) !== home_url( '/wp-sitemap-posts-post-1.xml' ) ) {
	throw new RuntimeException( 'Injected pretty permalink behavior was ignored.' );
}

$request_query->set( 'sitemap', 'unknown-provider' );
$global_is_404 = $GLOBALS['wp_query']->is_404();
$sitemaps->render_sitemaps();
if ( ! $request_query->is_404() || $global_is_404 !== $GLOBALS['wp_query']->is_404() ) {
	throw new RuntimeException( 'Sitemap 404 handling did not use the injected request query.' );
}

$registry       = new WP_Sitemaps_Registry();
$renderer       = new WP_Sitemaps_Renderer();
$index          = new WP_Sitemaps_Index( $registry );
$provider_calls = 0;
$custom_sitemap = new WP_Sitemaps(
	null,
	null,
	array( $registry, $renderer, $index ),
	static function ( callable $using_permalinks ) use ( &$provider_calls ): array {
		++$provider_calls;
		return array( 'posts' => new WP_Sitemaps_Posts( $using_permalinks ) );
	}
);
if ( $custom_sitemap->registry !== $registry || $custom_sitemap->renderer !== $renderer || $custom_sitemap->index !== $index || 0 !== $provider_calls ) {
	throw new RuntimeException( 'The sitemap server must retain injected components without creating providers eagerly.' );
}
$custom_sitemap->register_sitemaps();
if ( 1 !== $provider_calls || array_keys( $registry->get_providers() ) !== array( 'posts' ) ) {
	throw new RuntimeException( 'Provider registration must use the injected factory and registry.' );
}

$query_args = null;
$fake_query = new WP_Query();
$fake_query->max_num_pages = 7;
$custom_posts = new WP_Sitemaps_Posts(
	null,
	static function ( $args ) use ( &$query_args, $fake_query ): WP_Query {
		$query_args = $args;
		return $fake_query;
	}
);
if ( 7 !== $custom_posts->get_max_num_pages( 'post' ) || 'post' !== ( $query_args['post_type'] ?? null ) ) {
	throw new RuntimeException( 'The post sitemap must use the injected query and pass its query arguments.' );
}

echo "PASS sitemap class availability, provider order, and published fixture URL.\n";
echo "PASS sitemap URL and 404 logic use the injected dependencies.\n";
echo "PASS the sitemap server retains injected components and creates providers on registration.\n";
echo "PASS sitemap pagination uses the injected query factory.\n";
