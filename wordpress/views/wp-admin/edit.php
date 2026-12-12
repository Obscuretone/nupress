<?php
/**
 * Posts and Pages list administration view.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="wrap">
<h1 class="wp-heading-inline">
<?php
echo WP_Formatting_Functions::esc_html( $post_type_object->labels->name );
?>
</h1>

<?php
if ( WP_Capabilities_Functions::current_user_can( $post_type_object->cap->create_posts ) ) {
	echo ' <a href="' . WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( $post_new_file ) ) . '" class="page-title-action">' . WP_Formatting_Functions::esc_html( $post_type_object->labels->add_new_item ) . '</a>';
}

if ( isset( $list_request['s'] ) && strlen( $list_request['s'] ) ) {
	echo '<span class="subtitle">';
	printf(
		/* translators: %s: Search query. */
		__( 'Search results for: %s' ),
		'<strong>' . WP_General_Template_Functions::get_search_query() . '</strong>'
	);
	echo '</span>';
}
?>

<hr class="wp-header-end">

<?php
// If we have a bulk message to issue:
$messages = array();
foreach ( $bulk_counts as $message => $count ) {
	if ( isset( $bulk_messages[ $post_type ][ $message ] ) ) {
		$messages[] = sprintf( $bulk_messages[ $post_type ][ $message ], \number_format_i18n( $count ) );
	} elseif ( isset( $bulk_messages['post'][ $message ] ) ) {
		$messages[] = sprintf( $bulk_messages['post'][ $message ], \number_format_i18n( $count ) );
	}

	if ( 'trashed' === $message && isset( $list_request['ids'] ) ) {
		$ids = preg_replace( '/[^0-9,]/', '', $list_request['ids'] );

		$messages[] = sprintf(
			'<a href="%1$s">%2$s</a>',
			WP_Formatting_Functions::esc_url( WP_Functions_Functions::wp_nonce_url( "edit.php?post_type=$post_type&doaction=undo&action=untrash&ids=$ids", 'bulk-posts' ) ),
			__( 'Undo' )
		);
	}

	if ( 'untrashed' === $message && isset( $list_request['ids'] ) ) {
		$ids = explode( ',', $list_request['ids'] );

		if ( 1 === count( $ids ) && WP_Capabilities_Functions::current_user_can( 'edit_post', $ids[0] ) ) {
			$messages[] = sprintf(
				'<a href="%1$s">%2$s</a>',
				WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_edit_post_link( $ids[0] ) ),
				WP_Formatting_Functions::esc_html( \get_post_type_object( WP_Post_Functions::get_post_type( $ids[0] ) )->labels->edit_item )
			);
		}
	}
}

if ( $messages ) {
	WP_Functions_Functions::wp_admin_notice(
		implode( ' ', $messages ),
		array(
			'id'                 => 'message',
			'additional_classes' => array( 'updated' ),
			'dismissible'        => true,
		)
	);
}
unset( $messages );

$clear_bulk_notice_args();
?>

<?php $wp_list_table->views(); ?>

<form id="posts-filter" method="get">

<?php $wp_list_table->search_box( $post_type_object->labels->search_items, 'post' ); ?>

<input type="hidden" name="post_status" class="post_status_page" value="<?php echo ! empty( $list_request['post_status'] ) ? WP_Formatting_Functions::esc_attr( $list_request['post_status'] ) : 'all'; ?>" />
<input type="hidden" name="post_type" class="post_type_page" value="<?php echo WP_Formatting_Functions::esc_attr( $post_type ); ?>" />

<?php if ( ! empty( $list_request['author'] ) ) { ?>
<input type="hidden" name="author" value="<?php echo WP_Formatting_Functions::esc_attr( $list_request['author'] ); ?>" />
<?php } ?>

<?php if ( ! empty( $list_request['show_sticky'] ) ) { ?>
<input type="hidden" name="show_sticky" value="1" />
<?php } ?>

<?php $wp_list_table->display(); ?>

</form>

<?php
if ( $wp_list_table->has_items() ) {
	$wp_list_table->inline_edit();
}
?>

<div id="ajax-response"></div>
<div class="clear"></div>
</div>

<?php
require_once ABSPATH . 'wp-admin/admin-footer.php';
