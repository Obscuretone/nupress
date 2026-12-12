<?php
/**
 * OPML view for the Links feed.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo '<?xml version="1.0"?' . ">\n";
?>
<opml version="1.0">
	<head>
		<title>
		<?php echo $feed_title; ?>
		</title>
		<dateCreated><?php echo $created; ?> GMT</dateCreated>
		<?php echo $head; ?>
	</head>
	<body>
<?php
foreach ( $categories as $category ) :
	?>
<outline type="category" title="<?php echo WP_Formatting_Functions::esc_attr( $category['name'] ); ?>">
	<?php
	foreach ( $category['links'] as $link ) :
		$title    = $link['title'];
		$bookmark = $link['bookmark'];
		?>
<outline text="<?php echo WP_Formatting_Functions::esc_attr( $title ); ?>" type="link" xmlUrl="<?php echo WP_Formatting_Functions::esc_url( $bookmark->link_rss ); ?>" htmlUrl="<?php echo WP_Formatting_Functions::esc_url( $bookmark->link_url ); ?>" updated="
							<?php
							if ( '0000-00-00 00:00:00' !== $bookmark->link_updated ) {
								echo $bookmark->link_updated;
							}
							?>
" />
		<?php
	endforeach; // Links.
	?>
</outline>
	<?php
endforeach; // Categories.
?>
</body>
</opml>
