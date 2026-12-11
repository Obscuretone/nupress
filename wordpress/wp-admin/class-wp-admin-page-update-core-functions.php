<?php
/**
 * Implements functions declared in update-core.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Update_Core_Functions {
	/** @see list_core_update() */
	public static function list_core_update( $update ) {
		global $wp_local_package, $wpdb;
		static $first_pass = true;

		$wp_version     = wp_get_wp_version();
		$version_string = sprintf( '%s&ndash;%s', $update->current, get_locale() );

		if ( 'en_US' === $update->locale && 'en_US' === get_locale() ) {
			$version_string = $update->current;
		} elseif ( 'en_US' === $update->locale && $update->packages->partial && $wp_version === $update->partial_version ) {
			$updates = get_core_updates();
			if ( $updates && 1 === count( $updates ) ) {
				// If the only available update is a partial builds, it doesn't need a language-specific version string.
				$version_string = $update->current;
			}
		} elseif ( 'en_US' === $update->locale && 'en_US' !== get_locale() ) {
			$version_string = sprintf( '%s&ndash;%s', $update->current, $update->locale );
		}

		$current = false;
		if ( ! isset( $update->response ) || 'latest' === $update->response ) {
			$current = true;
		}

		$message       = '';
		$form_action   = 'update-core.php?action=do-core-upgrade';
		$php_version   = PHP_VERSION;
		$mysql_version = $wpdb->db_version();
		$show_buttons  = true;

		// Nightly build versions have two hyphens and a commit number.
		if ( preg_match( '/-\w+-\d+/', $update->current ) ) {
			// Retrieve the major version number.
			preg_match( '/^\d+.\d+/', $update->current, $update_major );
			/* translators: %s: WordPress version. */
			$submit = sprintf( __( 'Update to latest %s nightly' ), $update_major[0] );
		} else {
			/* translators: %s: WordPress version. */
			$submit = sprintf( __( 'Update to version %s' ), $version_string );
		}

		if ( 'development' === $update->response ) {
			$message = __( 'You can update to the latest nightly build manually:' );
		} else {
			if ( $current ) {
				/* translators: %s: WordPress version. */
				$submit      = sprintf( __( 'Re-install version %s' ), $version_string );
				$form_action = 'update-core.php?action=do-core-reinstall';
			} else {
				$php_compat = version_compare( $php_version, $update->php_version, '>=' );
				if ( file_exists( WP_CONTENT_DIR . '/db.php' ) && empty( $wpdb->is_mysql ) ) {
					$mysql_compat = true;
				} else {
					$mysql_compat = version_compare( $mysql_version, $update->mysql_version, '>=' );
				}

				$version_url = sprintf(
					/* translators: %s: WordPress version. */
					esc_url( __( 'https://wordpress.org/documentation/wordpress-version/version-%s/' ) ),
					sanitize_title( $update->current )
				);

				$php_update_message = '</p><p>' . sprintf(
					/* translators: %s: URL to Update PHP page. */
					__( '<a href="%s">Learn more about updating PHP</a>.' ),
					esc_url( wp_get_update_php_url() )
				);

				$annotation = wp_get_update_php_annotation();

				if ( $annotation ) {
					$php_update_message .= '</p><p><em>' . $annotation . '</em>';
				}

				if ( ! $mysql_compat && ! $php_compat ) {
					$message = sprintf(
						/* translators: 1: URL to WordPress release notes, 2: WordPress version number, 3: Minimum required PHP version number, 4: Minimum required MySQL version number, 5: Current PHP version number, 6: Current MySQL version number. */
						__( 'You cannot update because <a href="%1$s">WordPress %2$s</a> requires PHP version %3$s or higher and MySQL version %4$s or higher. You are running PHP version %5$s and MySQL version %6$s.' ),
						$version_url,
						$update->current,
						$update->php_version,
						$update->mysql_version,
						$php_version,
						$mysql_version
					) . $php_update_message;
				} elseif ( ! $php_compat ) {
					$message = sprintf(
						/* translators: 1: URL to WordPress release notes, 2: WordPress version number, 3: Minimum required PHP version number, 4: Current PHP version number. */
						__( 'You cannot update because <a href="%1$s">WordPress %2$s</a> requires PHP version %3$s or higher. You are running version %4$s.' ),
						$version_url,
						$update->current,
						$update->php_version,
						$php_version
					) . $php_update_message;
				} elseif ( ! $mysql_compat ) {
					$message = sprintf(
						/* translators: 1: URL to WordPress release notes, 2: WordPress version number, 3: Minimum required MySQL version number, 4: Current MySQL version number. */
						__( 'You cannot update because <a href="%1$s">WordPress %2$s</a> requires MySQL version %3$s or higher. You are running version %4$s.' ),
						$version_url,
						$update->current,
						$update->mysql_version,
						$mysql_version
					);
				} else {
					$message = sprintf(
						/* translators: 1: Installed WordPress version number, 2: URL to WordPress release notes, 3: New WordPress version number, including locale if necessary. */
						__( 'You can update from WordPress %1$s to <a href="%2$s">WordPress %3$s</a> manually:' ),
						$wp_version,
						$version_url,
						$version_string
					);
				}

				if ( ! $mysql_compat || ! $php_compat ) {
					$show_buttons = false;
				}
			}
		}

		echo '<p>';
		echo $message;
		echo '</p>';

		echo '<form method="post" action="' . esc_url( $form_action ) . '" name="upgrade" class="upgrade">';
		wp_nonce_field( 'upgrade-core' );

		echo '<p>';
		echo '<input name="version" value="' . esc_attr( $update->current ) . '" type="hidden" />';
		echo '<input name="locale" value="' . esc_attr( $update->locale ) . '" type="hidden" />';
		if ( $show_buttons ) {
			if ( $first_pass ) {
				submit_button( $submit, $current ? '' : 'primary regular', 'upgrade', false );
				$first_pass = false;
			} else {
				submit_button( $submit, '', 'upgrade', false );
			}
		}
		if ( 'en_US' !== $update->locale ) {
			if ( ! isset( $update->dismissed ) || ! $update->dismissed ) {
				submit_button( __( 'Hide this update' ), '', 'dismiss', false );
			} else {
				submit_button( __( 'Bring back this update' ), '', 'undismiss', false );
			}
		}
		echo '</p>';

		if ( 'en_US' !== $update->locale && ( ! isset( $wp_local_package ) || $wp_local_package !== $update->locale ) ) {
			echo '<p class="hint">' . __( 'This localized version contains both the translation and various other localization fixes.' ) . '</p>';
		} elseif ( 'en_US' === $update->locale && 'en_US' !== get_locale() && ( ! $update->packages->partial && $wp_version === $update->partial_version ) ) {
			// Partial builds don't need language-specific warnings.
			echo '<p class="hint">' . sprintf(
				/* translators: %s: WordPress version. */
				__( 'You are about to install WordPress %s <strong>in English (US)</strong>. There is a chance this update will break your translation. You may prefer to wait for the localized version to be released.' ),
				'development' !== $update->response ? $update->current : ''
			) . '</p>';
		}

		echo '</form>';
	}

	/** @see dismissed_updates() */
	public static function dismissed_updates() {
		$dismissed = get_core_updates(
			array(
				'dismissed' => true,
				'available' => false,
			)
		);

		if ( $dismissed ) {
			$show_text = esc_js( __( 'Show hidden updates' ) );
			$hide_text = esc_js( __( 'Hide hidden updates' ) );
			?>
		<script>
			jQuery( function( $ ) {
				$( '#show-dismissed' ).on( 'click', function() {
					var isExpanded = ( 'true' === $( this ).attr( 'aria-expanded' ) );

					if ( isExpanded ) {
						$( this ).text( '<?php echo $show_text; ?>' ).attr( 'aria-expanded', 'false' );
					} else {
						$( this ).text( '<?php echo $hide_text; ?>' ).attr( 'aria-expanded', 'true' );
					}

					$( '#dismissed-updates' ).toggle( 'fast' );
				});
			});
		</script>
		<?php
			echo '<p class="hide-if-no-js"><button type="button" class="button" id="show-dismissed" aria-expanded="false">' . __( 'Show hidden updates' ) . '</button></p>';
			echo '<ul id="dismissed-updates" class="core-updates dismissed">';
			foreach ( (array) $dismissed as $update ) {
				echo '<li>';
				list_core_update( $update );
				echo '</li>';
			}
			echo '</ul>';
		}
	}

	/** @see list_theme_updates() */
	public static function list_theme_updates() {
		$themes = get_theme_updates();
		if ( empty( $themes ) ) {
			echo '<h2>' . __( 'Themes' ) . '</h2>';
			echo '<p>' . __( 'Your themes are all up to date.' ) . '</p>';
			return;
		}

		$form_action = 'update-core.php?action=do-theme-upgrade';

		$themes_count = count( $themes );
		?>
<h2>
	<?php
		printf(
			'%s <span class="count">(%d)</span>',
			__( 'Themes' ),
			number_format_i18n( $themes_count )
		);
		?>
</h2>
<p><?php _e( 'The following themes have new versions available. Check the ones you want to update and then click &#8220;Update Themes&#8221;.' ); ?></p>
<p>
	<?php
		printf(
			/* translators: %s: Link to documentation on child themes. */
			__( '<strong>Please Note:</strong> Any customizations you have made to theme files will be lost. Please consider using <a href="%s">child themes</a> for modifications.' ),
			__( 'https://developer.wordpress.org/themes/advanced-topics/child-themes/' )
		);
		?>
</p>
<form method="post" action="<?php echo esc_url( $form_action ); ?>" name="upgrade-themes" class="upgrade">
	<?php wp_nonce_field( 'upgrade-core' ); ?>
<p><input id="upgrade-themes" class="button" type="submit" value="<?php esc_attr_e( 'Update Themes' ); ?>" name="upgrade" /></p>
<table class="widefat updates-table" id="update-themes-table">
	<thead>
	<tr>
		<td class="manage-column check-column"><input type="checkbox" id="themes-select-all" /></td>
		<td class="manage-column"><label for="themes-select-all"><?php _e( 'Select All' ); ?></label></td>
	</tr>
	</thead>

	<tbody class="plugins">
	<?php
		$auto_updates = array();
		if ( wp_is_auto_update_enabled_for_type( 'theme' ) ) {
			$auto_updates       = (array) get_site_option( 'auto_update_themes', array() );
			$auto_update_notice = ' | ' . wp_get_auto_update_message();
		}

		foreach ( $themes as $stylesheet => $theme ) {
			$requires_wp  = $theme->update['requires'] ?? null;
			$requires_php = $theme->update['requires_php'] ?? null;

			$compatible_wp  = is_wp_version_compatible( $requires_wp );
			$compatible_php = is_php_version_compatible( $requires_php );

			$compat = '';

			if ( ! $compatible_wp && ! $compatible_php ) {
				$compat .= '<br />' . __( 'This update does not work with your versions of WordPress and PHP.' ) . '&nbsp;';
				if ( current_user_can( 'update_core' ) && current_user_can( 'update_php' ) ) {
					$compat .= sprintf(
						/* translators: 1: URL to WordPress Updates screen, 2: URL to Update PHP page. */
						__( '<a href="%1$s">Please update WordPress</a>, and then <a href="%2$s">learn more about updating PHP</a>.' ),
						esc_url( self_admin_url( 'update-core.php' ) ),
						esc_url( wp_get_update_php_url() )
					);

					$annotation = wp_get_update_php_annotation();

					if ( $annotation ) {
						$compat .= '</p><p><em>' . $annotation . '</em>';
					}
				} elseif ( current_user_can( 'update_core' ) ) {
					$compat .= sprintf(
						/* translators: %s: URL to WordPress Updates screen. */
						__( '<a href="%s">Please update WordPress</a>.' ),
						esc_url( self_admin_url( 'update-core.php' ) )
					);
				} elseif ( current_user_can( 'update_php' ) ) {
					$compat .= sprintf(
						/* translators: %s: URL to Update PHP page. */
						__( '<a href="%s">Learn more about updating PHP</a>.' ),
						esc_url( wp_get_update_php_url() )
					);

					$annotation = wp_get_update_php_annotation();

					if ( $annotation ) {
						$compat .= '</p><p><em>' . $annotation . '</em>';
					}
				}
			} elseif ( ! $compatible_wp ) {
				$compat .= '<br />' . __( 'This update does not work with your version of WordPress.' ) . '&nbsp;';
				if ( current_user_can( 'update_core' ) ) {
					$compat .= sprintf(
						/* translators: %s: URL to WordPress Updates screen. */
						__( '<a href="%s">Please update WordPress</a>.' ),
						esc_url( self_admin_url( 'update-core.php' ) )
					);
				}
			} elseif ( ! $compatible_php ) {
				$compat .= '<br />' . __( 'This update does not work with your version of PHP.' ) . '&nbsp;';
				if ( current_user_can( 'update_php' ) ) {
					$compat .= sprintf(
						/* translators: %s: URL to Update PHP page. */
						__( '<a href="%s">Learn more about updating PHP</a>.' ),
						esc_url( wp_get_update_php_url() )
					);

					$annotation = wp_get_update_php_annotation();

					if ( $annotation ) {
						$compat .= '</p><p><em>' . $annotation . '</em>';
					}
				}
			}

			$checkbox_id = 'checkbox_' . md5( $theme->get( 'Name' ) );
			?>
	<tr>
		<td class="check-column">
			<?php if ( $compatible_wp && $compatible_php ) : ?>
				<input type="checkbox" name="checked[]" id="<?php echo $checkbox_id; ?>" value="<?php echo esc_attr( $stylesheet ); ?>" />
				<label for="<?php echo $checkbox_id; ?>">
					<span class="screen-reader-text">
					<?php
						/* translators: Hidden accessibility text. %s: Theme name. */
						printf( __( 'Select %s' ), $theme->display( 'Name' ) );
						?>
					</span>
				</label>
			<?php endif; ?>
		</td>
		<td class="plugin-title"><p>
			<img src="<?php echo esc_url( $theme->get_screenshot() . '?ver=' . $theme->version ); ?>" width="85" height="64" class="updates-table-screenshot" alt="" />
			<strong><?php echo $theme->display( 'Name' ); ?></strong>
			<?php
				printf(
					/* translators: 1: Theme version, 2: New version. */
					__( 'You have version %1$s installed. Update to %2$s.' ),
					$theme->display( 'Version' ),
					$theme->update['new_version']
				);

				echo ' ' . $compat;

				if ( in_array( $stylesheet, $auto_updates, true ) ) {
					echo $auto_update_notice;
				}
				?>
		</p></td>
	</tr>
			<?php
		}
		?>
	</tbody>

	<tfoot>
	<tr>
		<td class="manage-column check-column"><input type="checkbox" id="themes-select-all-2" /></td>
		<td class="manage-column"><label for="themes-select-all-2"><?php _e( 'Select All' ); ?></label></td>
	</tr>
	</tfoot>
</table>
<p><input id="upgrade-themes-2" class="button" type="submit" value="<?php esc_attr_e( 'Update Themes' ); ?>" name="upgrade" /></p>
</form>
	<?php
	}

	/** @see list_translation_updates() */
	public static function list_translation_updates() {
		$translation_updates = wp_get_translation_update_data();
		if ( ! $translation_updates ) {
			if ( 'en_US' !== get_locale() ) {
				echo '<h2>' . __( 'Translations' ) . '</h2>';
				echo '<p>' . __( 'Your translations are all up to date.' ) . '</p>';
			}
			return;
		}

		$form_action   = 'update-core.php?action=do-translation-upgrade';
		$updates_count = count( $translation_updates );
		$all_checked   = ! in_array( false, wp_list_pluck( $translation_updates, 'checked' ), true );
		?>
	<h2>
	<?php
		printf(
			'%s <span class="count">(%s)</span>',
			__( 'Translations' ),
			number_format_i18n( $updates_count )
		);
		?>
	</h2>
	<form method="post" action="<?php echo esc_url( $form_action ); ?>" name="upgrade-translations" class="upgrade">
		<p><?php _e( 'The following translation updates are available. Leave any translation updates unchecked if you want to install them later, then click &#8220;Update Translations&#8221;.' ); ?></p>
		<p><?php _e( 'Translation updates you leave unchecked will remain available until you select them.' ); ?></p>
		<?php wp_nonce_field( 'upgrade-translations' ); ?>
		<p><input id="upgrade-translations" class="button" type="submit" value="<?php esc_attr_e( 'Update Translations' ); ?>" name="upgrade" /></p>
		<table class="widefat updates-table" id="update-translations-table">
			<thead>
			<tr>
				<td class="manage-column check-column"><input type="checkbox" id="translations-select-all" <?php checked( $all_checked ); ?> /></td>
				<td class="manage-column"><label for="translations-select-all"><?php _e( 'Select All' ); ?></label></td>
			</tr>
			</thead>

			<tbody class="plugins">
			<?php foreach ( $translation_updates as $translation_update ) : ?>
				<?php $checkbox_id = 'checkbox_' . md5( $translation_update['id'] ); ?>
				<tr>
					<td class="check-column">
						<input type="hidden" name="translations[]" value="<?php echo esc_attr( $translation_update['id'] ); ?>" />
						<input type="checkbox" name="checked[]" id="<?php echo esc_attr( $checkbox_id ); ?>" value="<?php echo esc_attr( $translation_update['id'] ); ?>" <?php checked( $translation_update['checked'] ); ?> />
						<label for="<?php echo esc_attr( $checkbox_id ); ?>">
							<span class="screen-reader-text">
							<?php
								printf(
									/* translators: 1: Project name, 2: Language name or locale. */
									esc_html__( 'Select the translation update for %1$s in %2$s' ),
									esc_html( $translation_update['name'] ),
									esc_html( $translation_update['language'] )
								);
								?>
							</span>
						</label>
					</td>
					<td class="plugin-title"><p>
						<strong><?php echo esc_html( $translation_update['name'] ); ?></strong>
						<?php
							printf(
								/* translators: 1: Language name or locale, 2: Version number. */
								esc_html__( '%1$s translation is available for version %2$s.' ),
								esc_html( $translation_update['language'] ),
								esc_html( $translation_update['version'] )
							);

							if ( $translation_update['deferred'] ) {
								echo ' ';
								esc_html_e( 'This translation update will remain available until you select it.' );
							}
							?>
					</p></td>
				</tr>
			<?php endforeach; ?>
			</tbody>

			<tfoot>
			<tr>
				<td class="manage-column check-column"><input type="checkbox" id="translations-select-all-2" <?php checked( $all_checked ); ?> /></td>
				<td class="manage-column"><label for="translations-select-all-2"><?php _e( 'Select All' ); ?></label></td>
			</tr>
			</tfoot>
		</table>
		<p><input id="upgrade-translations-2" class="button" type="submit" value="<?php esc_attr_e( 'Update Translations' ); ?>" name="upgrade" /></p>
	</form>
	<?php
	}

	/** @see do_dismiss_core_update() */
	public static function do_dismiss_core_update() {
		$version = $_POST['version'] ?? false;
		$locale  = $_POST['locale'] ?? 'en_US';
		$update  = find_core_update( $version, $locale );
		if ( ! $update ) {
			return;
		}
		dismiss_core_update( $update );
		wp_redirect( wp_nonce_url( 'update-core.php?action=upgrade-core', 'upgrade-core' ) );
		exit;
	}

	/** @see do_undismiss_core_update() */
	public static function do_undismiss_core_update() {
		$version = $_POST['version'] ?? false;
		$locale  = $_POST['locale'] ?? 'en_US';
		$update  = find_core_update( $version, $locale );
		if ( ! $update ) {
			return;
		}
		undismiss_core_update( $version, $locale );
		wp_redirect( wp_nonce_url( 'update-core.php?action=upgrade-core', 'upgrade-core' ) );
		exit;
	}
}
