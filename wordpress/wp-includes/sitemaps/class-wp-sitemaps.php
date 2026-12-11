<?php
/**
 * Sitemaps: WP_Sitemaps class
 *
 * This is the main class integrating all other classes.
 *
 * @package WordPress
 * @subpackage Sitemaps
 * @since 5.5.0
 */

/**
 * Class WP_Sitemaps.
 *
 * @since 5.5.0
 */
#[AllowDynamicProperties]
class WP_Sitemaps {
	/**
	 * The main index of supported sitemaps.
	 *
	 * @since 5.5.0
	 *
	 * @var WP_Sitemaps_Index
	 */
	public $index;

	/**
	 * The main registry of supported sitemaps.
	 *
	 * @since 5.5.0
	 *
	 * @var WP_Sitemaps_Registry
	 */
	public $registry;

	/**
	 * An instance of the renderer class.
	 *
	 * @since 5.5.0
	 *
	 * @var WP_Sitemaps_Renderer
	 */
	public $renderer;

	/** @var callable Supplies the current permalink mode. */
	private $using_permalinks;

	/** @var callable Supplies the active WP_Query. */
	private $current_query;

	/** @var callable Creates providers when the server registers them. */
	private $create_providers;

	/**
	 * WP_Sitemaps constructor.
	 *
	 * @since 5.5.0
	 * @param callable|null $using_permalinks Supplies the current permalink mode.
	 * @param callable|null $current_query    Supplies the active WP_Query.
	 * @param array|null    $components       The registry, renderer, and index, in that order.
	 * @param callable|null $create_providers Creates the providers keyed by name.
	 */
	public function __construct( ?callable $using_permalinks = null, ?callable $current_query = null, ?array $components = null, ?callable $create_providers = null ) {
		$this->using_permalinks = $using_permalinks ?? '_wp_sitemaps_using_permalinks';
		$this->current_query    = $current_query ?? '_wp_sitemaps_current_query';
		$this->create_providers = $create_providers ?? array( WP_Sitemaps_Factory::class, 'create_providers' );

		list( $this->registry, $this->renderer, $this->index ) = $components ?? WP_Sitemaps_Factory::create_components( $this->using_permalinks );
	}

	/**
	 * Initiates all sitemap functionality.
	 *
	 * If sitemaps are disabled, only the rewrite rules will be registered
	 * by this method, in order to properly send 404s.
	 *
	 * @since 5.5.0
	 */
	public function init() {
		// These will all fire on the init hook.
		$this->register_rewrites();

		WP_Plugin_Functions::add_action( 'template_redirect', array( $this, 'render_sitemaps' ) );

		if ( ! $this->sitemaps_enabled() ) {
			return;
		}

		$this->register_sitemaps();

		// Add additional action callbacks.
		\add_filter( 'robots_txt', array( $this, 'add_robots' ), 0, 2 );
	}

	/**
	 * Determines whether sitemaps are enabled or not.
	 *
	 * @since 5.5.0
	 *
	 * @return bool Whether sitemaps are enabled.
	 */
	public function sitemaps_enabled() {
		$is_enabled = (bool) \get_option( 'blog_public' );

		/**
		 * Filters whether XML Sitemaps are enabled or not.
		 *
		 * When XML Sitemaps are disabled via this filter, rewrite rules are still
		 * in place to ensure a 404 is returned.
		 *
		 * @see WP_Sitemaps::register_rewrites()
		 *
		 * @since 5.5.0
		 *
		 * @param bool $is_enabled Whether XML Sitemaps are enabled or not.
		 *                         Defaults to true for public sites.
		 */
		return (bool) apply_filters( 'wp_sitemaps_enabled', $is_enabled );
	}

	/**
	 * Registers and sets up the functionality for all supported sitemaps.
	 *
	 * @since 5.5.0
	 */
	public function register_sitemaps() {
		$providers = ( $this->create_providers )( $this->using_permalinks );

		/* @var WP_Sitemaps_Provider $provider */
		foreach ( $providers as $name => $provider ) {
			$this->registry->add_provider( $name, $provider );
		}
	}

	/**
	 * Registers sitemap rewrite tags and routing rules.
	 *
	 * @since 5.5.0
	 */
	public function register_rewrites() {
		// Add rewrite tags.
		\add_rewrite_tag( '%sitemap%', '([^?]+)' );
		\add_rewrite_tag( '%sitemap-subtype%', '([^?]+)' );

		// Register index route.
		\add_rewrite_rule( '^wp-sitemap\.xml$', 'index.php?sitemap=index', 'top' );

		// Register routes for providers.
		\add_rewrite_rule(
			'^wp-sitemap-([a-z]+?)-([a-z\d_-]+?)-(\d+?)\.xml$',
			'index.php?sitemap=$matches[1]&sitemap-subtype=$matches[2]&paged=$matches[3]',
			'top'
		);
		\add_rewrite_rule(
			'^wp-sitemap-([a-z]+?)-(\d+?)\.xml$',
			'index.php?sitemap=$matches[1]&paged=$matches[2]',
			'top'
		);
	}

	/**
	 * Renders sitemap templates based on rewrite rules.
	 *
	 * @since 5.5.0
	 */
	public function render_sitemaps() {
		/*
		 * Bail early if this isn't a sitemap route.
		 *
		 * This runs on every front-end request, so it comes before any
		 * sanitizing. The raw query vars are tested here, matching
		 * WP::handle_404(), which exempts sitemap requests from its own 404 on
		 * the same basis. Testing the sanitized values instead would let a
		 * request that handle_404() exempted fall through both, leaving it a 200.
		 */
		$current_query = $this->current_query;
		if ( ! $current_query()->get( 'sitemap' ) ) {
			return;
		}

		$sitemap        = WP_Formatting_Functions::sanitize_text_field( $current_query()->get( 'sitemap' ) );
		$object_subtype = WP_Formatting_Functions::sanitize_text_field( $current_query()->get( 'sitemap-subtype' ) );
		$paged          = WP_Load_Functions::absint( $current_query()->get( 'paged' ) );

		// Force a 404 and bail early if the route did not survive sanitizing.
		if ( ! $sitemap ) {
			$this->send_404();
			return;
		}

		if ( ! $this->sitemaps_enabled() ) {
			$this->send_404();
			return;
		}

		// Render the index.
		if ( 'index' === $sitemap ) {
			$sitemap_list = $this->index->get_sitemap_list();

			$this->renderer->render_index( $sitemap_list );
			exit;
		}

		$provider = $this->registry->get_provider( $sitemap );

		// Force a 404 and bail early if the requested provider is not registered.
		if ( ! $provider ) {
			$this->send_404();
			return;
		}

		if ( empty( $paged ) ) {
			$paged = 1;
		}

		// Force a 404 and bail early if the sub-type query variable is set to an invalid value.
		if ( $object_subtype && ! array_key_exists( $object_subtype, $provider->get_object_subtypes() ) ) {
			$this->send_404();
			return;
		}

		$url_list = $provider->get_url_list( $paged, $object_subtype );

		// Force a 404 and bail early if the requested page is out of range.
		if ( $paged > $provider->get_max_num_pages( $object_subtype ) ) {
			$this->send_404();
			return;
		}

		$this->renderer->render_sitemap( $url_list );
		if ( ! defined( 'WP_RUN_CORE_TESTS' ) || ! WP_RUN_CORE_TESTS ) {
			exit;
		}
	}

	/**
	 * Sends a 404 for a sitemap route that cannot be served.
	 *
	 * WP::handle_404() exempts sitemap requests, so every sitemap 404 is issued
	 * here instead. That includes the no-cache headers handle_404() sends with
	 * its own 404, so an intermediary does not retain a 404 for a route that
	 * becomes valid once the site has more content.
	 *
	 * @since 7.1.1
	 *
	 */
	private function send_404(): void {
		( $this->current_query )()->set_404();
		WP_Functions_Functions::status_header( 404 );
		WP_Functions_Functions::nocache_headers();
	}

	/**
	 * Redirects a URL to the wp-sitemap.xml
	 *
	 * @since 5.5.0
	 * @deprecated 6.7.0 Deprecated in favor of {@see WP_Rewrite::rewrite_rules()}
	 *
	 * @param bool     $bypass Pass-through of the pre_handle_404 filter value.
	 * @param WP_Query $query  The WP_Query object.
	 * @return bool Bypass value.
	 */
	public function redirect_sitemapxml( $bypass, $query ) {
		WP_Functions_Functions::_deprecated_function( __FUNCTION__, '6.7.0' );

		// If a plugin has already utilized the pre_handle_404 function, return without action to avoid conflicts.
		if ( $bypass ) {
			return $bypass;
		}

		// 'pagename' is for most permalink types, name is for when the %postname% is used as a top-level field.
		if ( 'sitemap-xml' === $query->get( 'pagename' )
			|| 'sitemap-xml' === $query->get( 'name' )
		) {
			wp_safe_redirect( $this->index->get_index_url() );
			exit();
		}

		return $bypass;
	}

	/**
	 * Adds the sitemap index to robots.txt.
	 *
	 * @since 5.5.0
	 *
	 * @param string $output    robots.txt output.
	 * @param bool   $is_public Whether the site is public.
	 * @return string The robots.txt output.
	 */
	public function add_robots( $output, $is_public ) {
		if ( $is_public ) {
			$output .= "\nSitemap: " . WP_Formatting_Functions::esc_url( $this->index->get_index_url() ) . "\n";
		}

		return $output;
	}
}
