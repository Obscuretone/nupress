<?php
/**
 * Asynchronous upload attachment details.
 *
 * @package WordPress
 * @subpackage Administration
 */

?>
			<div class="media-item-wrapper">
				<div class="attachment-details">
					<?php
					if ( $thumb_url ) {
						echo '<img class="pinkynail" src="' . WP_Formatting_Functions::esc_url( $thumb_url[0] ) . '" alt="" />';
					}
					?>
					<div class="filename new">
						<span class="media-list-title word-wrap-break-word"><strong><?php echo WP_Formatting_Functions::esc_html( WP_Formatting_Functions::wp_html_excerpt( $title, 60, '&hellip;' ) ); ?></strong></span>
						<span class="media-list-subtitle word-wrap-break-word"><?php echo WP_Formatting_Functions::esc_html( WP_Formatting_Functions::wp_basename( $file ) ); ?></span>
						<div class="attachment-tools">
							<?php
							if ( WP_Capabilities_Functions::current_user_can( 'edit_post', $id ) ) {
								echo '<a class="edit-attachment" href="' . WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::get_edit_post_link( $id ) ) . '">' . _x( 'Edit', 'media item' ) . '</a>';
							} else {
								echo '<span class="edit-attachment">' . _x( 'Success', 'media item' ) . '</span>';
							}
							?>
							<span class="media-item-copy-container copy-to-clipboard-container edit-attachment">
								<button type="button" class="button button-small copy-attachment-url"
									data-clipboard-text="<?php echo WP_Formatting_Functions::esc_url( $file_url ); ?>"
								><?php _e( 'Copy URL to clipboard' ); ?></button>
								<span class="success hidden" aria-hidden="true"><?php _e( 'Copied!' ); ?></span>
							</span>
						</div>
					</div>
				</div>
			</div>
			<?php
