<?php
/**
 * Users list administration view.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

		?>

		<?php
		if ( isset( $errors ) && WP_Load_Functions::is_wp_error( $errors ) ) :
			$error_message = '';
			foreach ( $errors->get_error_messages() as $err ) {
				$error_message .= "<li>$err</li>\n";
			}
			WP_Functions_Functions::wp_admin_notice(
				'<ul>' . $error_message . '</ul>',
				array(
					'additional_classes' => array( 'error' ),
				)
			);
		endif;

		if ( ! empty( $messages ) ) {
			foreach ( $messages as $msg ) {
				echo $msg;
			}
		}
		?>

		<div class="wrap">
		<h1 class="wp-heading-inline">
			<?php echo WP_Formatting_Functions::esc_html( $title ); ?>
		</h1>

		<?php
		if ( WP_Capabilities_Functions::current_user_can( 'create_users' ) ) {
			printf(
				'<a href="%1$s" class="page-title-action">%2$s</a>',
				WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'user-new.php' ) ),
				esc_html__( 'Add User' )
			);
		} elseif ( WP_Load_Functions::is_multisite() && WP_Capabilities_Functions::current_user_can( 'promote_users' ) ) {
			printf(
				'<a href="%1$s" class="page-title-action">%2$s</a>',
				WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::admin_url( 'user-new.php' ) ),
				esc_html__( 'Add Existing User' )
			);
		}

		if ( strlen( $usersearch ) ) {
			echo '<span class="subtitle">';
			printf(
				/* translators: %s: Search query. */
				__( 'Search results for: %s' ),
				'<strong>' . WP_Formatting_Functions::esc_html( $usersearch ) . '</strong>'
			);
			echo '</span>';
		}
		?>

		<hr class="wp-header-end">

		<?php $wp_list_table->views(); ?>

		<form method="get">

		<?php $wp_list_table->search_box( __( 'Search Users' ), 'user' ); ?>

		<?php if ( ! empty( $role_filter ) ) { ?>
			<input type="hidden" name="role" value="<?php echo WP_Formatting_Functions::esc_attr( $role_filter ); ?>" />
		<?php } ?>

		<?php $wp_list_table->display(); ?>

		</form>

		<div class="clear"></div>
		</div><!-- .wrap -->
		<?php
