<?php
/**
 * Users delete confirmation.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
		<form method="post" name="updateusers" id="updateusers" class="delete-and-reassign-users-form">
		<?php WP_Functions_Functions::wp_nonce_field( 'delete-users' ); ?>
		<?php echo $referer; ?>

		<div class="wrap">
		<h1><?php _e( 'Delete Users' ); ?></h1>

		<?php
		if ( isset( $_REQUEST['error'] ) ) :
			WP_Functions_Functions::wp_admin_notice(
				'<strong>' . __( 'Error:' ) . '</strong> ' . __( 'Please select an option.' ),
				array(
					'additional_classes' => array( 'error' ),
				)
			);
		endif;
		?>

		<?php if ( 1 === count( $all_user_ids ) ) : ?>
			<p><?php _e( 'You have specified this user for deletion:' ); ?></p>
		<?php else : ?>
			<p><?php _e( 'You have specified these users for deletion:' ); ?></p>
		<?php endif; ?>

		<ul>
		<?php
		/**
		 * @global wpdb $wpdb WordPress database abstraction object.
		 */
		global $wpdb;

		$go_delete          = 0;
		$users_have_content = false;

		foreach ( $all_user_ids as $id ) {
			$user = get_userdata( $id );

			if ( $id === $current_user->ID ) {
				echo '<li>';
				printf(
					/* translators: 1: User ID, 2: User login. */
					__( 'ID #%1$s: %2$s <strong>The current user will not be deleted.</strong>' ),
					$id,
					WP_Formatting_Functions::esc_html( $user->user_login )
				);
				echo "</li>\n";
			} else {
				echo '<li>';
				printf(
					'<input type="hidden" name="users[]" value="%s" />',
					WP_Formatting_Functions::esc_attr( $id )
				);

				$user_has_content = WP_User_Deletion_Transaction::has_content( $wpdb, $id );

				if ( ! $user_has_content ) {
					?>
					<input type="hidden" name="delete_option[<?php echo WP_Formatting_Functions::esc_attr( $id ); ?>]" value="delete" required />
					<p>
					<?php
					printf(
						/* translators: 1: User login. 2: User ID */
						__( '%1$s (ID #%2$s): This user does not have any content.' ),
						'<strong>' . WP_Formatting_Functions::esc_html( $user->user_login ) . '</strong>',
						$id
					);
					?>
					</p>
					<?php
				} else {
					?>
					<fieldset>
					<legend>
					<?php
					printf(
						/* translators: 1: User login, 2: User ID. */
						__( '%1$s (ID #%2$s): What should be done with the content owned by this user?' ),
						'<strong>' . WP_Formatting_Functions::esc_html( $user->user_login ) . '</strong>',
						$id
					);
					?>
					</legend>

					<ul>
						<li>
							<input type="radio" id="delete_option_<?php echo WP_Formatting_Functions::esc_attr( $id ); ?>" name="delete_option[<?php echo WP_Formatting_Functions::esc_attr( $id ); ?>]" value="delete" required />
							<label for="delete_option_<?php echo WP_Formatting_Functions::esc_attr( $id ); ?>"><?php _e( 'Delete all content.' ); ?></label>
						</li>
						<li>
							<input type="radio" id="reassign_option_<?php echo WP_Formatting_Functions::esc_attr( $id ); ?>" name="delete_option[<?php echo WP_Formatting_Functions::esc_attr( $id ); ?>]" value="reassign" required />
							<label for="reassign_option_<?php echo WP_Formatting_Functions::esc_attr( $id ); ?>"><?php _e( 'Attribute all content to another user.' ); ?></label>

							<label for="reassign_user_<?php echo WP_Formatting_Functions::esc_attr( $id ); ?>" class="screen-reader-text"><?php _e( 'Select a user to attribute the content to.' ); ?></label>
							<?php
							WP_User_Functions::wp_dropdown_users(
								array(
									'show_option_none'  => __( 'Select a user' ),
									'option_none_value' => '',
									'name'              => 'reassign_user[' . $id . ']',
									'id'                => 'reassign_user_' . $id,
									'exclude'           => $user_ids,
									'show'              => 'display_name_with_login',
								)
							);
							?>
						</li>
					</ul>
					</fieldset>
					<?php
					$users_have_content = true;
				}

				echo "</li>\n";

				++$go_delete;
			}
		}
		?>
		</ul>

		<?php
		if ( $go_delete ) :
			/**
			 * Fires at the end of the delete users form prior to the confirm button.
			 *
			 * @since 4.0.0
			 * @since 4.5.0 The `$user_ids` parameter was added.
			 *
			 * @param WP_User $current_user WP_User object for the current user.
			 * @param int[]   $user_ids     Array of IDs for users being deleted.
			 */
			do_action( 'delete_user_form', $current_user, $user_ids );
			?>
			<input type="hidden" name="action" value="dodelete" />
			<?php WP_Admin_Template_Functions::submit_button( __( 'Confirm Deletion' ), 'primary' ); ?>

		<?php else : ?>

			<p><?php _e( 'There are no valid users selected for deletion.' ); ?></p>

		<?php endif; ?>
		</div><!-- .wrap -->
		</form><!-- #updateusers -->
