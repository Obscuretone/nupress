<?php
/**
 * Atom Feed Template for displaying Atom Posts feed.
 *
 * @package WordPress
 */

// Don't load directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

header( 'Content-Type: ' . WP_Feed_Functions::feed_content_type( 'atom' ) . '; charset=' . WP_Option_Functions::get_option( 'blog_charset' ), true );
$more = 1;

echo '<?xml version="1.0" encoding="' . WP_Option_Functions::get_option( 'blog_charset' ) . '"?' . '>';

/** This action is documented in wp-includes/feed-rss2.php */
do_action( 'rss_tag_pre', 'atom' );
?>
<feed
	xmlns="http://www.w3.org/2005/Atom"
	xml:lang="<?php WP_Feed_Functions::bloginfo_rss( 'language' ); ?>"
	<?php
	WP_Feed_Functions::wp_feed_namespaces( 'atom' );

	/**
	 * Fires at end of the Atom feed root to add namespaces.
	 *
	 * Consider using the {@see 'wp_feed_namespaces'} filter instead, which prevents
	 * duplicate `xmlns` attributes.
	 *
	 * @since 2.0.0
	 */
	do_action( 'atom_ns' );
	?>
>
	<title type="text"><?php WP_Feed_Functions::wp_title_rss(); ?></title>
	<subtitle type="text"><?php WP_Feed_Functions::bloginfo_rss( 'description' ); ?></subtitle>

	<updated><?php echo WP_Feed_Functions::get_feed_build_date( 'Y-m-d\TH:i:s\Z' ); ?></updated>

	<link rel="alternate" type="<?php WP_Feed_Functions::bloginfo_rss( 'html_type' ); ?>" href="<?php WP_Feed_Functions::bloginfo_rss( 'url' ); ?>" />
	<id><?php WP_General_Template_Functions::bloginfo( 'atom_url' ); ?></id>
	<link rel="self" type="application/atom+xml" href="<?php WP_Feed_Functions::self_link(); ?>" />

	<?php
	/**
	 * Fires just before the first Atom feed entry.
	 *
	 * @since 2.0.0
	 */
	do_action( 'atom_head' );

	while ( WP_Query_Functions::have_posts() ) :
		WP_Query_Functions::the_post();
		?>
	<entry>
		<author>
			<name><?php WP_Author_Template_Functions::the_author(); ?></name>
			<?php
			$author_url = WP_Author_Template_Functions::get_the_author_meta( 'url' );
			if ( ! empty( $author_url ) ) :
				?>
				<uri><?php WP_Author_Template_Functions::the_author_meta( 'url' ); ?></uri>
				<?php
			endif;

			/**
			 * Fires at the end of each Atom feed author entry.
			 *
			 * @since 3.2.0
			 */
			do_action( 'atom_author' );
			?>
		</author>

		<title type="<?php WP_Feed_Functions::html_type_rss(); ?>"><![CDATA[<?php WP_Feed_Functions::the_title_rss(); ?>]]></title>
		<link rel="alternate" type="<?php WP_Feed_Functions::bloginfo_rss( 'html_type' ); ?>" href="<?php WP_Feed_Functions::the_permalink_rss(); ?>" />

		<id><?php WP_Post_Template_Functions::the_guid(); ?></id>
		<updated><?php echo WP_General_Template_Functions::get_post_modified_time( 'Y-m-d\TH:i:s\Z', true ); ?></updated>
		<published><?php echo WP_General_Template_Functions::get_post_time( 'Y-m-d\TH:i:s\Z', true ); ?></published>
		<?php WP_Feed_Functions::the_category_rss( 'atom' ); ?>

		<summary type="<?php WP_Feed_Functions::html_type_rss(); ?>"><![CDATA[<?php WP_Feed_Functions::the_excerpt_rss(); ?>]]></summary>

		<?php if ( ! WP_Option_Functions::get_option( 'rss_use_excerpt' ) ) : ?>
			<content type="<?php WP_Feed_Functions::html_type_rss(); ?>" xml:base="<?php WP_Feed_Functions::the_permalink_rss(); ?>"><![CDATA[<?php WP_Feed_Functions::the_content_feed( 'atom' ); ?>]]></content>
		<?php endif; ?>

		<?php
		WP_Feed_Functions::atom_enclosure();

		/**
		 * Fires at the end of each Atom feed item.
		 *
		 * @since 2.0.0
		 */
		do_action( 'atom_entry' );

		if ( WP_Comment_Template_Functions::get_comments_number() || WP_Comment_Template_Functions::comments_open() ) :
			?>
			<link rel="replies" type="<?php WP_Feed_Functions::bloginfo_rss( 'html_type' ); ?>" href="<?php WP_Feed_Functions::the_permalink_rss(); ?>#comments" thr:count="<?php echo WP_Comment_Template_Functions::get_comments_number(); ?>" />
			<link rel="replies" type="application/atom+xml" href="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_post_comments_feed_link( 0, 'atom' ) ); ?>" thr:count="<?php echo WP_Comment_Template_Functions::get_comments_number(); ?>" />
			<thr:total><?php echo WP_Comment_Template_Functions::get_comments_number(); ?></thr:total>
		<?php endif; ?>
	</entry>
	<?php endwhile; ?>
</feed>
