<?php
/**
 * @package WordPress
 * @subpackage Theme_Compat
 * @deprecated 3.0.0
 *
 * This file is here for backward compatibility with old themes and will be removed in a future version
 */
WP_Functions_Functions::_deprecated_file(
	/* translators: %s: Template name. */
	sprintf( __( 'Theme without %s' ), basename( __FILE__ ) ),
	'3.0.0',
	null,
	/* translators: %s: Template name. */
	sprintf( __( 'Please include a %s template in your theme.' ), basename( __FILE__ ) )
);

// Do not delete these lines.
if ( ! empty( $_SERVER['SCRIPT_FILENAME'] ) && 'comments.php' === basename( $_SERVER['SCRIPT_FILENAME'] ) ) {
	die( 'Please do not load this page directly. Thanks!' );
}

if ( WP_Post_Template_Functions::post_password_required() ) { ?>
		<p class="nocomments"><?php _e( 'This post is password protected. Enter the password to view comments.' ); ?></p>
	<?php
	return;
}
?>

<!-- You can start editing here. -->

<?php if ( WP_Query_Functions::have_comments() ) : ?>
	<h3 id="comments">
		<?php
		if ( '1' === WP_Comment_Template_Functions::get_comments_number() ) {
			printf(
				/* translators: %s: Post title. */
				__( 'One response to %s' ),
				'&#8220;' . WP_Post_Template_Functions::get_the_title() . '&#8221;'
			);
		} else {
			printf(
				/* translators: 1: Number of comments, 2: Post title. */
				_n( '%1$s response to %2$s', '%1$s responses to %2$s', WP_Comment_Template_Functions::get_comments_number() ),
				WP_Functions_Functions::number_format_i18n( WP_Comment_Template_Functions::get_comments_number() ),
				'&#8220;' . WP_Post_Template_Functions::get_the_title() . '&#8221;'
			);
		}
		?>
	</h3>

	<div class="navigation">
		<div class="alignleft"><?php WP_Link_Template_Functions::previous_comments_link(); ?></div>
		<div class="alignright"><?php WP_Link_Template_Functions::next_comments_link(); ?></div>
	</div>

	<ol class="commentlist">
	<?php WP_Comment_Template_Functions::wp_list_comments(); ?>
	</ol>

	<div class="navigation">
		<div class="alignleft"><?php WP_Link_Template_Functions::previous_comments_link(); ?></div>
		<div class="alignright"><?php WP_Link_Template_Functions::next_comments_link(); ?></div>
	</div>
<?php else : // This is displayed if there are no comments so far. ?>

	<?php if ( WP_Comment_Template_Functions::comments_open() ) : ?>
		<!-- If comments are open, but there are no comments. -->

	<?php else : // Comments are closed. ?>
		<!-- If comments are closed. -->
		<p class="nocomments"><?php _e( 'Comments are closed.' ); ?></p>

	<?php endif; ?>
<?php endif; ?>

<?php WP_Comment_Template_Functions::comment_form(); ?>
