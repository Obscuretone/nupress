<?php
/**
 * RSS2 Feed Template for displaying RSS2 Comments feed.
 *
 * @package WordPress
 */

header( 'Content-Type: ' . WP_Feed_Functions::feed_content_type( 'rss2' ) . '; charset=' . WP_Option_Functions::get_option( 'blog_charset' ), true );

echo '<?xml version="1.0" encoding="' . WP_Option_Functions::get_option( 'blog_charset' ) . '"?' . '>';

/** This action is documented in wp-includes/feed-rss2.php */
do_action( 'rss_tag_pre', 'rss2-comments' );
?>
<rss version="2.0"
	<?php
	WP_Feed_Functions::wp_feed_namespaces( 'rss2-comments' );

	/** This action is documented in wp-includes/feed-rss2.php */
	do_action( 'rss2_ns' );
	?>

	<?php
	/**
	 * Fires at the end of the RSS root to add namespaces.
	 *
	 * Consider using the {@see 'wp_feed_namespaces'} filter instead, which
	 * prevents duplicate `xmlns` attributes.
	 *
	 * @since 2.8.0
	 */
	do_action( 'rss2_comments_ns' );
	?>
>
<channel>
	<title>
	<?php
	if ( WP_Query_Functions::is_singular() ) {
		/* translators: Comments feed title. %s: Post title. */
		printf( WP_Formatting_Functions::ent2ncr( __( 'Comments on: %s' ) ), WP_Feed_Functions::get_the_title_rss() );
	} elseif ( WP_Query_Functions::is_search() ) {
		/* translators: Comments feed title. 1: Site title, 2: Search query. */
		printf( WP_Formatting_Functions::ent2ncr( __( 'Comments for %1$s searching on %2$s' ) ), WP_Feed_Functions::get_bloginfo_rss( 'name' ), WP_General_Template_Functions::get_search_query() );
	} else {
		/* translators: Comments feed title. %s: Site title. */
		printf( WP_Formatting_Functions::ent2ncr( __( 'Comments for %s' ) ), WP_Feed_Functions::get_wp_title_rss() );
	}
	?>
	</title>
	<atom:link href="<?php WP_Feed_Functions::self_link(); ?>" rel="self" type="application/rss+xml" />
	<link><?php ( WP_Query_Functions::is_single() ) ? WP_Feed_Functions::the_permalink_rss() : WP_Feed_Functions::bloginfo_rss( 'url' ); ?></link>
	<description><?php WP_Feed_Functions::bloginfo_rss( 'description' ); ?></description>
	<lastBuildDate><?php echo WP_Feed_Functions::get_feed_build_date( 'r' ); ?></lastBuildDate>
	<sy:updatePeriod>
	<?php
		/** This filter is documented in wp-includes/feed-rss2.php */
		echo apply_filters( 'rss_update_period', 'hourly' );
	?>
	</sy:updatePeriod>
	<sy:updateFrequency>
	<?php
		/** This filter is documented in wp-includes/feed-rss2.php */
		echo apply_filters( 'rss_update_frequency', '1' );
	?>
	</sy:updateFrequency>
	<?php
	/**
	 * Fires at the end of the RSS2 comment feed header.
	 *
	 * @since 2.3.0
	 */
	do_action( 'commentsrss2_head' );

	while ( WP_Query_Functions::have_comments() ) :
		WP_Query_Functions::the_comment();
		$comment_post = WP_Post_Functions::get_post( $comment->comment_post_ID );
		/**
		 * @global WP_Post $post Global post object.
		 */
		$GLOBALS['post'] = $comment_post;
		?>
	<item>
		<title>
		<?php
		if ( ! WP_Query_Functions::is_singular() ) {
			$title = WP_Post_Template_Functions::get_the_title( $comment_post->ID );
			/** This filter is documented in wp-includes/feed.php */
			$title = apply_filters( 'the_title_rss', $title );
			/* translators: Individual comment title. 1: Post title, 2: Comment author name. */
			printf( WP_Formatting_Functions::ent2ncr( __( 'Comment on %1$s by %2$s' ) ), $title, WP_Feed_Functions::get_comment_author_rss() );
		} else {
			/* translators: Comment author title. %s: Comment author name. */
			printf( WP_Formatting_Functions::ent2ncr( __( 'By: %s' ) ), WP_Feed_Functions::get_comment_author_rss() );
		}
		?>
		</title>
		<link><?php WP_Feed_Functions::comment_link(); ?></link>

		<dc:creator><![CDATA[<?php echo WP_Feed_Functions::get_comment_author_rss(); ?>]]></dc:creator>
		<pubDate><?php echo WP_Functions_Functions::mysql2date( 'D, d M Y H:i:s +0000', WP_Comment_Template_Functions::get_comment_time( 'Y-m-d H:i:s', true, false ), false ); ?></pubDate>
		<guid isPermaLink="false"><?php WP_Feed_Functions::comment_guid(); ?></guid>

		<?php if ( WP_Post_Template_Functions::post_password_required( $comment_post ) ) : ?>
			<description><?php echo WP_Formatting_Functions::ent2ncr( __( 'Protected Comments: Please enter your password to view comments.' ) ); ?></description>
			<content:encoded><![CDATA[<?php echo WP_Post_Template_Functions::get_the_password_form(); ?>]]></content:encoded>
		<?php else : ?>
			<description><![CDATA[<?php WP_Feed_Functions::comment_text_rss(); ?>]]></description>
			<content:encoded><![CDATA[<?php WP_Comment_Template_Functions::comment_text(); ?>]]></content:encoded>
		<?php endif; // End if post_password_required(). ?>

		<?php
		/**
		 * Fires at the end of each RSS2 comment feed item.
		 *
		 * @since 2.1.0
		 *
		 * @param int $comment_id      The ID of the comment being displayed.
		 * @param int $comment_post_id The ID of the post the comment is connected to.
		 */
		do_action( 'commentrss2_item', $comment->comment_ID, $comment_post->ID );
		?>
	</item>
	<?php endwhile; ?>
</channel>
</rss>
