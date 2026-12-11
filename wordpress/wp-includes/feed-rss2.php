<?php
/**
 * RSS2 Feed Template for displaying RSS2 Posts feed.
 *
 * @package WordPress
 */

header( 'Content-Type: ' . WP_Feed_Functions::feed_content_type( 'rss2' ) . '; charset=' . WP_Option_Functions::get_option( 'blog_charset' ), true );
$more = 1;

echo '<?xml version="1.0" encoding="' . WP_Option_Functions::get_option( 'blog_charset' ) . '"?' . '>';

/**
 * Fires between the xml and rss tags in a feed.
 *
 * @since 4.0.0
 *
 * @param string $context Type of feed. Possible values include 'rss2', 'rss2-comments',
 *                        'rdf', 'atom', and 'atom-comments'.
 */
do_action( 'rss_tag_pre', 'rss2' );
?>
<rss version="2.0"
	<?php
	WP_Feed_Functions::wp_feed_namespaces( 'rss2' );

	/**
	 * Fires at the end of the RSS root to add namespaces.
	 *
	 * Consider using the {@see 'wp_feed_namespaces'} filter instead, which prevents
	 * duplicate `xmlns` attributes.
	 *
	 * @since 2.0.0
	 */
	do_action( 'rss2_ns' );
	?>
>

<channel>
	<title><?php WP_Feed_Functions::wp_title_rss(); ?></title>
	<atom:link href="<?php WP_Feed_Functions::self_link(); ?>" rel="self" type="application/rss+xml" />
	<link><?php WP_Feed_Functions::bloginfo_rss( 'url' ); ?></link>
	<description><?php WP_Feed_Functions::bloginfo_rss( 'description' ); ?></description>
	<lastBuildDate><?php echo WP_Feed_Functions::get_feed_build_date( 'r' ); ?></lastBuildDate>
	<language><?php WP_Feed_Functions::bloginfo_rss( 'language' ); ?></language>
	<sy:updatePeriod>
	<?php
		$duration = 'hourly';

		/**
		 * Filters how often to update the RSS feed.
		 *
		 * @since 2.1.0
		 *
		 * @param string $duration The update period. Accepts 'hourly', 'daily', 'weekly', 'monthly',
		 *                         'yearly'. Default 'hourly'.
		 */
		echo apply_filters( 'rss_update_period', $duration );
	?>
	</sy:updatePeriod>
	<sy:updateFrequency>
	<?php
		$frequency = '1';

		/**
		 * Filters the RSS update frequency.
		 *
		 * @since 2.1.0
		 *
		 * @param string $frequency An integer passed as a string representing the frequency
		 *                          of RSS updates within the update period. Default '1'.
		 */
		echo apply_filters( 'rss_update_frequency', $frequency );
	?>
	</sy:updateFrequency>
	<?php
	/**
	 * Fires at the end of the RSS2 Feed Header.
	 *
	 * @since 2.0.0
	 */
	do_action( 'rss2_head' );

	while ( WP_Query_Functions::have_posts() ) :
		WP_Query_Functions::the_post();
		?>
	<item>
		<title><?php WP_Feed_Functions::the_title_rss(); ?></title>
		<link><?php WP_Feed_Functions::the_permalink_rss(); ?></link>
		<?php if ( WP_Comment_Template_Functions::get_comments_number() || WP_Comment_Template_Functions::comments_open() ) : ?>
			<comments><?php WP_Feed_Functions::comments_link_feed(); ?></comments>
		<?php endif; ?>

		<dc:creator><![CDATA[<?php WP_Author_Template_Functions::the_author(); ?>]]></dc:creator>
		<pubDate><?php echo WP_Functions_Functions::mysql2date( 'D, d M Y H:i:s +0000', WP_General_Template_Functions::get_post_time( 'Y-m-d H:i:s', true ), false ); ?></pubDate>
		<?php WP_Feed_Functions::the_category_rss( 'rss2' ); ?>
		<guid isPermaLink="false"><?php WP_Post_Template_Functions::the_guid(); ?></guid>

		<?php if ( WP_Option_Functions::get_option( 'rss_use_excerpt' ) ) : ?>
			<description><![CDATA[<?php WP_Feed_Functions::the_excerpt_rss(); ?>]]></description>
		<?php else : ?>
			<description><![CDATA[<?php WP_Feed_Functions::the_excerpt_rss(); ?>]]></description>
			<?php $content = WP_Feed_Functions::get_the_content_feed( 'rss2' ); ?>
			<?php if ( strlen( $content ) > 0 ) : ?>
				<content:encoded><![CDATA[<?php echo $content; ?>]]></content:encoded>
			<?php else : ?>
				<content:encoded><![CDATA[<?php WP_Feed_Functions::the_excerpt_rss(); ?>]]></content:encoded>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( WP_Comment_Template_Functions::get_comments_number() || WP_Comment_Template_Functions::comments_open() ) : ?>
			<wfw:commentRss><?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_post_comments_feed_link( null, 'rss2' ) ); ?></wfw:commentRss>
			<slash:comments><?php echo WP_Comment_Template_Functions::get_comments_number(); ?></slash:comments>
		<?php endif; ?>

		<?php WP_Feed_Functions::rss_enclosure(); ?>

		<?php
		/**
		 * Fires at the end of each RSS2 feed item.
		 *
		 * @since 2.0.0
		 */
		do_action( 'rss2_item' );
		?>
	</item>
	<?php endwhile; ?>
</channel>
</rss>
