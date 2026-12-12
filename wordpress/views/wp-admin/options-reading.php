<?php
/**
 * Reading settings administration view.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>

<div class="wrap">
<h1><?php echo WP_Formatting_Functions::esc_html( $title ); ?></h1>

<form method="post" action="options.php">
<?php
WP_Admin_Plugin_Functions::settings_fields( 'reading' );

?>

<?php if ( ! $has_pages ) : ?>
<input name="show_on_front" type="hidden" value="posts" />
<table class="form-table" role="presentation">
<?php else : ?>
<?php $your_homepage_displays_title = __( 'Your homepage displays' ); ?>
<table class="form-table" role="presentation">
<tr>
<th scope="row"><?php echo WP_Formatting_Functions::esc_html( $your_homepage_displays_title ); ?></th>
<td id="front-static-pages"><fieldset>
	<legend class="screen-reader-text"><span><?php echo WP_Formatting_Functions::esc_html( $your_homepage_displays_title ); ?></span></legend>
	<p><label>
		<input name="show_on_front" type="radio" value="posts" <?php WP_General_Template_Functions::checked( 'posts', \get_option( 'show_on_front' ) ); ?> />
		<?php _e( 'Your latest posts' ); ?>
	</label>
	</p>
	<p><label>
		<input name="show_on_front" type="radio" value="page" <?php WP_General_Template_Functions::checked( 'page', \get_option( 'show_on_front' ) ); ?> />
		<?php
		printf(
			/* translators: %s: URL to Pages screen. */
			__( 'A <a href="%s">static page</a> (select below)' ),
			'edit.php?post_type=page'
		);
		?>
	</label>
	</p>
<ul>
	<li><label for="page_on_front">
	<?php
	printf(
		/* translators: %s: Select field to choose the front page. */
		__( 'Homepage: %s' ),
		WP_Post_Template_Functions::wp_dropdown_pages(
			array(
				'name'              => 'page_on_front',
				'echo'              => 0,
				'show_option_none'  => __( '&mdash; Select &mdash;' ),
				'option_none_value' => '0',
				'selected'          => \get_option( 'page_on_front' ),
			)
		)
	);
	?>
</label></li>
	<li><label for="page_for_posts">
	<?php
	printf(
		/* translators: %s: Select field to choose the page for posts. */
		__( 'Posts page: %s' ),
		WP_Post_Template_Functions::wp_dropdown_pages(
			array(
				'name'              => 'page_for_posts',
				'echo'              => 0,
				'show_option_none'  => __( '&mdash; Select &mdash;' ),
				'option_none_value' => '0',
				'selected'          => \get_option( 'page_for_posts' ),
			)
		)
	);
	?>
</label></li>
</ul>
	<?php
	if ( 'page' === \get_option( 'show_on_front' )
		&& \get_option( 'page_for_posts' ) === \get_option( 'page_on_front' )
	) :
		WP_Functions_Functions::wp_admin_notice(
			__( '<strong>Warning:</strong> these pages should not be the same!' ),
			array(
				'type'               => 'warning',
				'id'                 => 'front-page-warning',
				'additional_classes' => array( 'inline' ),
			)
		);
	endif;

	$privacy_policy_page = \get_option( 'wp_page_for_privacy_policy' );

	if ( $privacy_policy_page
		&& ( \get_option( 'page_for_posts' ) === $privacy_policy_page
			|| \get_option( 'page_on_front' ) === $privacy_policy_page )
	) :
		WP_Functions_Functions::wp_admin_notice(
			__( '<strong>Warning:</strong> these pages should not be the same as your Privacy Policy page!' ),
			array(
				'type'               => 'warning',
				'id'                 => 'privacy-policy-page-warning',
				'additional_classes' => array( 'inline' ),
			)
		);
	endif;
	?>
</fieldset></td>
</tr>
<?php endif; ?>
<tr>
<th scope="row"><label for="posts_per_page"><?php _e( 'Number of recent posts shown on archive pages' ); ?></label></th>
<td>
<input name="posts_per_page" type="number" step="1" min="1" id="posts_per_page" value="<?php WP_Option_Functions::form_option( 'posts_per_page' ); ?>" class="small-text" />
</td>
</tr>
<tr>
<th scope="row"><label for="posts_per_rss"><?php _e( 'Number of recent items shown in syndication feeds' ); ?></label></th>
<td><input name="posts_per_rss" type="number" step="1" min="1" id="posts_per_rss" value="<?php WP_Option_Functions::form_option( 'posts_per_rss' ); ?>" class="small-text" /></td>
</tr>

<?php $rss_use_excerpt_title = __( 'For each post in a feed, include' ); ?>
<tr>
<th scope="row"><?php echo WP_Formatting_Functions::esc_html( $rss_use_excerpt_title ); ?> </th>
<td><fieldset aria-describedby="rss-use-excerpt-description">
	<legend class="screen-reader-text"><?php echo WP_Formatting_Functions::esc_html( $rss_use_excerpt_title ); ?></legend>
	<input id="rss-use-full-text" name="rss_use_excerpt" type="radio" value="0" <?php WP_General_Template_Functions::checked( 0, \get_option( 'rss_use_excerpt' ) ); ?> />
	<label for="rss-use-full-text"><?php _e( 'Full text' ); ?></label><br />
	<input id="rss-use-excerpt" name="rss_use_excerpt" type="radio" value="1" <?php WP_General_Template_Functions::checked( 1, \get_option( 'rss_use_excerpt' ) ); ?> />
	<label for="rss-use-excerpt"><?php _e( 'Excerpt' ); ?></label>
	<p class="description" id="rss-use-excerpt-description">
		<?php
		printf(
			/* translators: %s: Documentation URL. */
			__( 'Your theme determines how content is displayed in browsers. <a href="%s">Learn more about feeds</a>.' ),
			__( 'https://developer.wordpress.org/advanced-administration/wordpress/feeds/' )
		);
		?>
	</p>
</fieldset></td>
</tr>

<?php
$blog_privacy_selector_title = $has_action_blog_privacy_selector ? __( 'Site visibility' ) : __( 'Search engine visibility' );
$fieldset_aria_describedby   = $has_action_blog_privacy_selector ? ' aria-describedby="option-site-visibility-description"' : '';
?>
<tr class="option-site-visibility">
<th scope="row"><?php echo WP_Formatting_Functions::esc_html( $blog_privacy_selector_title ); ?> </th>
<td><fieldset<?php echo $fieldset_aria_describedby; ?>>
	<legend class="screen-reader-text"><span><?php echo WP_Formatting_Functions::esc_html( $blog_privacy_selector_title ); ?></span></legend>
<?php if ( $has_action_blog_privacy_selector ) : ?>
	<input id="blog-public" type="radio" name="blog_public" value="1" <?php WP_General_Template_Functions::checked( '1', \get_option( 'blog_public' ) ); ?> />
	<label for="blog-public"><?php _e( 'Allow search engines to index this site' ); ?></label><br />
	<input id="blog-norobots" type="radio" name="blog_public" value="0" <?php WP_General_Template_Functions::checked( '0', \get_option( 'blog_public' ) ); ?> />
	<label for="blog-norobots"><?php _e( 'Discourage search engines from indexing this site' ); ?></label>
	<p id="option-site-visibility-description" class="description"><?php _e( 'Note: Neither of these options blocks access to your site &mdash; it is up to search engines to honor your request.' ); ?></p>
	<?php
	/**
	 * Enables the legacy 'Site visibility' privacy options.
	 *
	 * By default the privacy options form displays a single checkbox to 'discourage' search
	 * engines from indexing the site. Hooking to this action serves a dual purpose:
	 *
	 * 1. Disable the single checkbox in favor of a multiple-choice list of radio buttons.
	 * 2. Open the door to adding additional radio button choices to the list.
	 *
	 * Hooking to this action also converts the 'Search engine visibility' heading to the more
	 * open-ended 'Site visibility' heading.
	 *
	 * @since 2.1.0
	 */
	do_action( 'blog_privacy_selector' );
	?>
<?php else : ?>
	<input name="blog_public" type="checkbox" id="blog_public" aria-describedby="option-site-visibility" value="0" <?php WP_General_Template_Functions::checked( '0', \get_option( 'blog_public' ) ); ?> />
	<label for="blog_public"><?php _e( 'Discourage search engines from indexing this site' ); ?></label>
	<p id="option-site-visibility-description" class="description"><?php _e( 'It is up to search engines to honor this request.' ); ?></p>
<?php endif; ?>
</fieldset></td>
</tr>

<?php \do_settings_fields( 'reading', 'default' ); ?>
</table>

<?php \do_settings_sections( 'reading' ); ?>

<?php WP_Admin_Template_Functions::submit_button(); ?>
</form>
</div>
<?php require_once ABSPATH . 'wp-admin/admin-footer.php'; ?>
