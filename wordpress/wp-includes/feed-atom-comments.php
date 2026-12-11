<?php
/**
 * Atom Feed Template for displaying Atom Comments feed.
 *
 * @package WordPress
 */

header( 'Content-Type: ' . WP_Feed_Functions::feed_content_type( 'atom' ) . '; charset=' . WP_Option_Functions::get_option( 'blog_charset' ), true );
echo '<?xml version="1.0" encoding="' . WP_Option_Functions::get_option( 'blog_charset' ) . '" ?' . '>';

/** This action is documented in wp-includes/feed-rss2.php */
do_action( 'rss_tag_pre', 'atom-comments' );
?>
<feed
	xmlns="http://www.w3.org/2005/Atom"
	xml:lang="<?php WP_Feed_Functions::bloginfo_rss( 'language' ); ?>"
	<?php
		WP_Feed_Functions::wp_feed_namespaces( 'atom-comments' );

		/** This action is documented in wp-includes/feed-atom.php */
		do_action( 'atom_ns' );

		/**
		 * Fires inside the feed tag in the Atom comment feed.
		 *
		 * Consider using the {@see 'wp_feed_namespaces'} filter instead, which
		 * prevents duplicate `xmlns` attributes.
		 *
		 * @since 2.8.0
		 */
		do_action( 'atom_comments_ns' );
	?>
>
	<title type="text">
	<?php
	if ( WP_Query_Functions::is_singular() ) {
		/* translators: Comments feed title. %s: Post title. */
		printf( WP_Formatting_Functions::ent2ncr( __( 'Comments on %s' ) ), WP_Feed_Functions::get_the_title_rss() );
	} elseif ( WP_Query_Functions::is_search() ) {
		/* translators: Comments feed title. 1: Site title, 2: Search query. */
		printf( WP_Formatting_Functions::ent2ncr( __( 'Comments for %1$s searching on %2$s' ) ), WP_Feed_Functions::get_bloginfo_rss( 'name' ), WP_General_Template_Functions::get_search_query() );
	} else {
		/* translators: Comments feed title. %s: Site title. */
		printf( WP_Formatting_Functions::ent2ncr( __( 'Comments for %s' ) ), WP_Feed_Functions::get_wp_title_rss() );
	}
	?>
	</title>
	<subtitle type="text"><?php WP_Feed_Functions::bloginfo_rss( 'description' ); ?></subtitle>

	<updated><?php echo WP_Feed_Functions::get_feed_build_date( 'Y-m-d\TH:i:s\Z' ); ?></updated>

<?php if ( WP_Query_Functions::is_singular() ) : ?>
	<link rel="alternate" type="<?php WP_Feed_Functions::bloginfo_rss( 'html_type' ); ?>" href="<?php WP_Feed_Functions::comments_link_feed(); ?>" />
	<link rel="self" type="application/atom+xml" href="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_post_comments_feed_link( '', 'atom' ) ); ?>" />
	<id><?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_post_comments_feed_link( '', 'atom' ) ); ?></id>
<?php elseif ( WP_Query_Functions::is_search() ) : ?>
	<link rel="alternate" type="<?php WP_Feed_Functions::bloginfo_rss( 'html_type' ); ?>" href="<?php echo WP_Link_Template_Functions::home_url() . '?s=' . WP_General_Template_Functions::get_search_query(); ?>" />
	<link rel="self" type="application/atom+xml" href="<?php echo WP_Link_Template_Functions::get_search_comments_feed_link( '', 'atom' ); ?>" />
	<id><?php echo WP_Link_Template_Functions::get_search_comments_feed_link( '', 'atom' ); ?></id>
<?php else : ?>
	<link rel="alternate" type="<?php WP_Feed_Functions::bloginfo_rss( 'html_type' ); ?>" href="<?php WP_Feed_Functions::bloginfo_rss( 'url' ); ?>" />
	<link rel="self" type="application/atom+xml" href="<?php WP_Feed_Functions::bloginfo_rss( 'comments_atom_url' ); ?>" />
	<id><?php WP_Feed_Functions::bloginfo_rss( 'comments_atom_url' ); ?></id>
<?php endif; ?>
<?php
	/**
	 * Fires at the end of the Atom comment feed header.
	 *
	 * @since 2.8.0
	 */
	do_action( 'comments_atom_head' );
?>
<?php
while ( WP_Query_Functions::have_comments() ) :
	WP_Query_Functions::the_comment();
	$comment_post = WP_Post_Functions::get_post( $comment->comment_post_ID );
	/**
	 * @global WP_Post $post Global post object.
	 */
	$GLOBALS['post'] = $comment_post;
	?>
	<entry>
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
		<link rel="alternate" href="<?php WP_Feed_Functions::comment_link(); ?>" type="<?php WP_Feed_Functions::bloginfo_rss( 'html_type' ); ?>" />

		<author>
			<name><?php WP_Feed_Functions::comment_author_rss(); ?></name>
			<?php
			if ( WP_Comment_Template_Functions::get_comment_author_url() ) {
				echo '<uri>' . WP_Comment_Template_Functions::get_comment_author_url() . '</uri>';
			}
			?>

		</author>

		<id><?php WP_Feed_Functions::comment_guid(); ?></id>
		<updated><?php echo WP_Functions_Functions::mysql2date( 'Y-m-d\TH:i:s\Z', WP_Comment_Template_Functions::get_comment_time( 'Y-m-d H:i:s', true, false ), false ); ?></updated>
		<published><?php echo WP_Functions_Functions::mysql2date( 'Y-m-d\TH:i:s\Z', WP_Comment_Template_Functions::get_comment_time( 'Y-m-d H:i:s', true, false ), false ); ?></published>

		<?php if ( WP_Post_Template_Functions::post_password_required( $comment_post ) ) : ?>
			<content type="html" xml:base="<?php WP_Feed_Functions::comment_link(); ?>"><![CDATA[<?php echo WP_Post_Template_Functions::get_the_password_form(); ?>]]></content>
		<?php else : ?>
			<content type="html" xml:base="<?php WP_Feed_Functions::comment_link(); ?>"><![CDATA[<?php WP_Comment_Template_Functions::comment_text(); ?>]]></content>
		<?php endif; // End if post_password_required(). ?>

		<?php
		// Return comment threading information (https://www.ietf.org/rfc/rfc4685.txt).
		if ( '0' === $comment->comment_parent ) : // This comment is top-level.
			?>
			<thr:in-reply-to ref="<?php WP_Post_Template_Functions::the_guid(); ?>" href="<?php WP_Feed_Functions::the_permalink_rss(); ?>" type="<?php WP_Feed_Functions::bloginfo_rss( 'html_type' ); ?>" />
			<?php
		else : // This comment is in reply to another comment.
			$parent_comment = WP_Comment_Functions::get_comment( $comment->comment_parent );
			/*
			 * The rel attribute below and the id tag above should be GUIDs,
			 * but WP doesn't create them for comments (unlike posts).
			 * Either way, it's more important that they both use the same system.
			 */
			?>
			<thr:in-reply-to ref="<?php WP_Feed_Functions::comment_guid( $parent_comment ); ?>" href="<?php echo WP_Comment_Template_Functions::get_comment_link( $parent_comment ); ?>" type="<?php WP_Feed_Functions::bloginfo_rss( 'html_type' ); ?>" />
			<?php
		endif;

		/**
		 * Fires at the end of each Atom comment feed item.
		 *
		 * @since 2.2.0
		 *
		 * @param int $comment_id      ID of the current comment.
		 * @param int $comment_post_id ID of the post the current comment is connected to.
		 */
		do_action( 'comment_atom_entry', $comment->comment_ID, $comment_post->ID );
		?>
	</entry>
	<?php
endwhile;
?>
</feed>
