<?php
/**
 * @package WordPress
 * @subpackage Theme_Compat
 * @deprecated 3.0.0
 *
 * This file is here for backward compatibility with old themes and will be removed in a future version.
 */
WP_Functions_Functions::_deprecated_file(
	/* translators: %s: Template name. */
	sprintf( __( 'Theme without %s' ), basename( __FILE__ ) ),
	'3.0.0',
	null,
	/* translators: %s: Template name. */
	sprintf( __( 'Please include a %s template in your theme.' ), basename( __FILE__ ) )
);
?>
<!DOCTYPE html>
<html <?php WP_General_Template_Functions::language_attributes(); ?>>
<head>
<link rel="profile" href="https://gmpg.org/xfn/11" />
<meta http-equiv="Content-Type" content="<?php WP_General_Template_Functions::bloginfo( 'html_type' ); ?>; charset=<?php WP_General_Template_Functions::bloginfo( 'charset' ); ?>" />

<title><?php echo WP_General_Template_Functions::wp_get_document_title(); ?></title>

<link rel="stylesheet" href="<?php WP_General_Template_Functions::bloginfo( 'stylesheet_url' ); ?>" media="screen" />
<link rel="pingback" href="<?php WP_General_Template_Functions::bloginfo( 'pingback_url' ); ?>" />

<?php if ( file_exists( WP_Theme_Functions::get_stylesheet_directory() . '/images/kubrickbgwide.jpg' ) ) { ?>
<style media="screen">

	<?php
	// Checks to see whether it needs a sidebar.
	if ( empty( $withcomments ) && ! WP_Query_Functions::is_single() ) {
		?>
	#page { background: url("<?php WP_General_Template_Functions::bloginfo( 'stylesheet_directory' ); ?>/images/kubrickbg-<?php WP_General_Template_Functions::bloginfo( 'text_direction' ); ?>.jpg") repeat-y top; border: none; }
<?php } else { // No sidebar. ?>
	#page { background: url("<?php WP_General_Template_Functions::bloginfo( 'stylesheet_directory' ); ?>/images/kubrickbgwide.jpg") repeat-y top; border: none; }
<?php } ?>

</style>
<?php } ?>

<?php
if ( WP_Query_Functions::is_singular() ) {
	WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'comment-reply' );
}
?>

<?php WP_General_Template_Functions::wp_head(); ?>
</head>
<body <?php WP_Post_Template_Functions::body_class(); ?>>
<div id="page">

<div id="header" role="banner">
	<div id="headerimg">
		<h1><a href="<?php echo WP_Link_Template_Functions::home_url(); ?>/"><?php WP_General_Template_Functions::bloginfo( 'name' ); ?></a></h1>
		<div class="description"><?php WP_General_Template_Functions::bloginfo( 'description' ); ?></div>
	</div>
</div>
<hr />
