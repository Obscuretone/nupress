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
	<div id="sidebar" role="complementary">
		<ul>
			<?php
			/* Widgetized sidebar, if you have the plugin installed. */
			if ( ! function_exists( 'dynamic_sidebar' ) || ! WP_Widgets_Functions::dynamic_sidebar() ) :
				?>
			<li>
				<?php WP_General_Template_Functions::get_search_form(); ?>
			</li>

			<!-- Author information is disabled per default. Uncomment and fill in your details if you want to use it.
			<li><h2><?php _e( 'Author' ); ?></h2>
			<p>A little something about you, the author. Nothing lengthy, just an overview.</p>
			</li>
			-->

				<?php
				if ( WP_Query_Functions::is_404() || WP_Query_Functions::is_category() || WP_Query_Functions::is_day() || WP_Query_Functions::is_month() ||
				WP_Query_Functions::is_year() || WP_Query_Functions::is_search() || WP_Query_Functions::is_paged() ) :
					?>
			<li>

					<?php if ( WP_Query_Functions::is_404() ) : /* If this is a 404 page */ ?>
			<?php elseif ( WP_Query_Functions::is_category() ) : /* If this is a category archive */ ?>
				<p>
				<?php
					printf(
						/* translators: %s: Category name. */
						__( 'You are currently browsing the archives for the %s category.' ),
						WP_General_Template_Functions::single_cat_title( '', false )
					);
				?>
				</p>

			<?php elseif ( WP_Query_Functions::is_day() ) : /* If this is a daily archive */ ?>
				<p>
				<?php
					printf(
						/* translators: 1: Site link, 2: Archive date. */
						__( 'You are currently browsing the %1$s blog archives for the day %2$s.' ),
						sprintf( '<a href="%1$s/">%2$s</a>', WP_General_Template_Functions::get_bloginfo( 'url' ), WP_General_Template_Functions::get_bloginfo( 'name' ) ),
						/* translators: Daily archives date format. See https://www.php.net/manual/datetime.format.php */
						WP_General_Template_Functions::get_the_time( __( 'l, F jS, Y' ) )
					);
				?>
				</p>

			<?php elseif ( WP_Query_Functions::is_month() ) : /* If this is a monthly archive */ ?>
				<p>
				<?php
					printf(
						/* translators: 1: Site link, 2: Archive month. */
						__( 'You are currently browsing the %1$s blog archives for %2$s.' ),
						sprintf( '<a href="%1$s/">%2$s</a>', WP_General_Template_Functions::get_bloginfo( 'url' ), WP_General_Template_Functions::get_bloginfo( 'name' ) ),
						/* translators: Monthly archives date format. See https://www.php.net/manual/datetime.format.php */
						WP_General_Template_Functions::get_the_time( __( 'F, Y' ) )
					);
				?>
				</p>

			<?php elseif ( WP_Query_Functions::is_year() ) : /* If this is a yearly archive */ ?>
				<p>
				<?php
					printf(
						/* translators: 1: Site link, 2: Archive year. */
						__( 'You are currently browsing the %1$s blog archives for the year %2$s.' ),
						sprintf( '<a href="%1$s/">%2$s</a>', WP_General_Template_Functions::get_bloginfo( 'url' ), WP_General_Template_Functions::get_bloginfo( 'name' ) ),
						WP_General_Template_Functions::get_the_time( 'Y' )
					);
				?>
				</p>

			<?php elseif ( WP_Query_Functions::is_search() ) : /* If this is a search result */ ?>
				<p>
				<?php
					printf(
						/* translators: 1: Site link, 2: Search query. */
						__( 'You have searched the %1$s blog archives for <strong>&#8216;%2$s&#8217;</strong>. If you are unable to find anything in these search results, you can try one of these links.' ),
						sprintf( '<a href="%1$s/">%2$s</a>', WP_General_Template_Functions::get_bloginfo( 'url' ), WP_General_Template_Functions::get_bloginfo( 'name' ) ),
						WP_Formatting_Functions::esc_html( WP_General_Template_Functions::get_search_query() )
					);
				?>
				</p>

			<?php elseif ( isset( $_GET['paged'] ) && ! empty( $_GET['paged'] ) ) : /* If this set is paginated */ ?>
				<p>
				<?php
					printf(
						/* translators: %s: Site link. */
						__( 'You are currently browsing the %s blog archives.' ),
						sprintf( '<a href="%1$s/">%2$s</a>', WP_General_Template_Functions::get_bloginfo( 'url' ), WP_General_Template_Functions::get_bloginfo( 'name' ) )
					);
				?>
				</p>

			<?php endif; ?>

			</li>
			<?php endif; ?>
		</ul>
		<ul role="navigation">
				<?php WP_Post_Template_Functions::wp_list_pages( 'title_li=<h2>' . __( 'Pages' ) . '</h2>' ); ?>

			<li><h2><?php _e( 'Archives' ); ?></h2>
				<ul>
				<?php WP_General_Template_Functions::wp_get_archives( array( 'type' => 'monthly' ) ); ?>
				</ul>
			</li>

				<?php
				WP_Category_Template_Functions::wp_list_categories(
					array(
						'show_count' => 1,
						'title_li'   => '<h2>' . __( 'Categories' ) . '</h2>',
					)
				);
				?>
		</ul>
		<ul>
				<?php if ( WP_Query_Functions::is_home() || WP_Query_Functions::is_page() ) { /* If this is the frontpage */ ?>
					<?php WP_Bookmark_Template_Functions::wp_list_bookmarks(); ?>

				<li><h2><?php _e( 'Meta' ); ?></h2>
				<ul>
					<?php WP_General_Template_Functions::wp_register(); ?>
					<li><?php WP_General_Template_Functions::wp_loginout(); ?></li>
					<?php WP_General_Template_Functions::wp_meta(); ?>
				</ul>
				</li>
			<?php } ?>

			<?php endif; /* ! dynamic_sidebar() */ ?>
		</ul>
	</div>
