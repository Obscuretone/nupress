<?php
/**
 * Contains the post embed base template
 *
 * When a post is embedded in an iframe, this file is used to create the output
 * if the active theme does not include an embed.php template.
 *
 * @package WordPress
 * @subpackage oEmbed
 * @since 4.4.0
 */

WP_General_Template_Functions::get_header( 'embed' );

if ( WP_Query_Functions::have_posts() ) :
	while ( WP_Query_Functions::have_posts() ) :
		WP_Query_Functions::the_post();
		WP_General_Template_Functions::get_template_part( 'embed', 'content' );
	endwhile;
else :
	WP_General_Template_Functions::get_template_part( 'embed', '404' );
endif;

WP_General_Template_Functions::get_footer( 'embed' );
