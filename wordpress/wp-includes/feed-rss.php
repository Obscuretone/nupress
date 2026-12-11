<?php
/**
 * RSS 0.92 Feed Template for displaying RSS 0.92 Posts feed.
 *
 * @package WordPress
 */

header( 'Content-Type: ' . WP_Feed_Functions::feed_content_type( 'rss' ) . '; charset=' . WP_Option_Functions::get_option( 'blog_charset' ), true );
$more = 1;

echo '<?xml version="1.0" encoding="' . WP_Option_Functions::get_option( 'blog_charset' ) . '"?' . '>'; ?>
<rss version="0.92">
<channel>
	<title><?php WP_Feed_Functions::wp_title_rss(); ?></title>
	<link><?php WP_Feed_Functions::bloginfo_rss( 'url' ); ?></link>
	<description><?php WP_Feed_Functions::bloginfo_rss( 'description' ); ?></description>
	<lastBuildDate><?php echo WP_Feed_Functions::get_feed_build_date( 'D, d M Y H:i:s +0000' ); ?></lastBuildDate>
	<docs>http://backend.userland.com/rss092</docs>
	<language><?php WP_Feed_Functions::bloginfo_rss( 'language' ); ?></language>
	<?php
	/**
	 * Fires at the end of the RSS Feed Header.
	 *
	 * @since 2.0.0
	 */
	do_action( 'rss_head' );
	?>

<?php
while ( WP_Query_Functions::have_posts() ) :
	WP_Query_Functions::the_post();
	?>
	<item>
		<title><?php WP_Feed_Functions::the_title_rss(); ?></title>
		<description><![CDATA[<?php WP_Feed_Functions::the_excerpt_rss(); ?>]]></description>
		<link><?php WP_Feed_Functions::the_permalink_rss(); ?></link>
		<?php
		/**
		 * Fires at the end of each RSS feed item.
		 *
		 * @since 2.0.0
		 */
		do_action( 'rss_item' );
		?>
	</item>
<?php endwhile; ?>
</channel>
</rss>
