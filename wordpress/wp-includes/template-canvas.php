<?php
/**
 * Template canvas file to render the current 'wp_template'.
 *
 * @package WordPress
 */

/*
 * Get the template HTML.
 * This needs to run before <head> so that blocks can add scripts and styles in wp_head().
 */
$template_html = WP_Block_Template_Functions::get_the_block_template_html();
?><!DOCTYPE html>
<html <?php WP_General_Template_Functions::language_attributes(); ?>>
<head>
	<meta charset="<?php WP_General_Template_Functions::bloginfo( 'charset' ); ?>" />
	<?php WP_General_Template_Functions::wp_head(); ?>
</head>

<body <?php WP_Post_Template_Functions::body_class(); ?>>
<?php WP_General_Template_Functions::wp_body_open(); ?>

<?php echo $template_html; ?>

<?php WP_General_Template_Functions::wp_footer(); ?>
</body>
</html>
