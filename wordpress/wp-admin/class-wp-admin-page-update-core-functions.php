<?php
/**
 * Implements functions declared in update-core.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Update_Core_Functions {
	/** @see list_core_update() */
	public static function list_core_update( &$wp_local_package, &$wpdb, $update ) {
		static $first_pass = true;

		$wp_version     = WP_Functions_Functions::wp_get_wp_version();
		$version_string = sprintf( '%s&ndash;%s', $update->current, \get_locale() );

		if ( 'en_US' === $update->locale && 'en_US' === \get_locale() ) {
			$version_string = $update->current;
		} elseif ( 'en_US' === $update->locale && $update->packages->partial && $wp_version === $update->partial_version ) {
			$updates = WP_Admin_Update_Functions::get_core_updates();
			if ( $updates && 1 === count( $updates ) ) {
				// If the only available update is a partial builds, it doesn't need a language-specific version string.
				$version_string = $update->current;
			}
		} elseif ( 'en_US' === $update->locale && 'en_US' !== \get_locale() ) {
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
			$submit = sprintf( __( 'Replace NuPress with the latest WordPress %s nightly' ), $update_major[0] );
		} else {
			/* translators: %s: WordPress version. */
			$submit = sprintf( __( 'Replace NuPress with WordPress %s' ), $version_string );
		}

		if ( 'development' === $update->response ) {
			$message = __( 'You can download the latest upstream WordPress nightly build:' );
		} else {
			if ( $current ) {
				/* translators: %s: WordPress version. */
				$submit      = sprintf( __( 'Replace NuPress with WordPress %s' ), $version_string );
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
					WP_Formatting_Functions::esc_url( __( 'https://wordpress.org/documentation/wordpress-version/version-%s/' ) ),
					WP_Formatting_Functions::sanitize_title( $update->current )
				);

				$php_update_message = '</p><p>' . sprintf(
					/* translators: %s: URL to Update PHP page. */
					__( '<a href="%s">Learn more about updating PHP</a>.' ),
					WP_Formatting_Functions::esc_url( WP_Functions_Functions::wp_get_update_php_url() )
				);

				$annotation = WP_Functions_Functions::wp_get_update_php_annotation();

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
						__( 'This NuPress installation is based on WordPress %1$s. <a href="%2$s">WordPress %3$s</a> is available upstream.' ),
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

		echo '<form method="post" action="' . WP_Formatting_Functions::esc_url( $form_action ) . '" name="upgrade" class="upgrade">';
		WP_Functions_Functions::wp_nonce_field( 'upgrade-core' );

		echo '<p>';
		echo '<input name="version" value="' . WP_Formatting_Functions::esc_attr( $update->current ) . '" type="hidden" />';
		echo '<input name="locale" value="' . WP_Formatting_Functions::esc_attr( $update->locale ) . '" type="hidden" />';
		if ( $show_buttons ) {
			if ( $first_pass ) {
				WP_Admin_Template_Functions::submit_button( $submit, $current ? '' : 'primary regular', 'upgrade', false );
				$first_pass = false;
			} else {
				WP_Admin_Template_Functions::submit_button( $submit, '', 'upgrade', false );
			}
		}
		if ( 'en_US' !== $update->locale ) {
			if ( ! isset( $update->dismissed ) || ! $update->dismissed ) {
				WP_Admin_Template_Functions::submit_button( __( 'Hide this update' ), '', 'dismiss', false );
			} else {
				WP_Admin_Template_Functions::submit_button( __( 'Bring back this update' ), '', 'undismiss', false );
			}
		}
		echo '</p>';

		if ( 'en_US' !== $update->locale && ( ! isset( $wp_local_package ) || $wp_local_package !== $update->locale ) ) {
			echo '<p class="hint">' . __( 'This localized version contains both the translation and various other localization fixes.' ) . '</p>';
		} elseif ( 'en_US' === $update->locale && 'en_US' !== \get_locale() && ( ! $update->packages->partial && $wp_version === $update->partial_version ) ) {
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
		$dismissed = WP_Admin_Update_Functions::get_core_updates(
			array(
				'dismissed' => true,
				'available' => false,
			)
		);

		if ( $dismissed ) {
			$show_text = WP_Formatting_Functions::esc_js( __( 'Show hidden updates' ) );
			$hide_text = WP_Formatting_Functions::esc_js( __( 'Hide hidden updates' ) );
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
				\list_core_update( $update );
				echo '</li>';
			}
			echo '</ul>';
		}
	}

	/** @see list_theme_updates() */
	public static function list_theme_updates() {
		$themes = WP_Admin_Update_Functions::get_theme_updates();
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
			\number_format_i18n( $themes_count )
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
<form method="post" action="<?php echo WP_Formatting_Functions::esc_url( $form_action ); ?>" name="upgrade-themes" class="upgrade">
	<?php WP_Functions_Functions::wp_nonce_field( 'upgrade-core' ); ?>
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
		if ( WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( 'theme' ) ) {
			$auto_updates       = (array) WP_Option_Functions::get_site_option( 'auto_update_themes', array() );
			$auto_update_notice = ' | ' . WP_Admin_Update_Functions::wp_get_auto_update_message();
		}

		foreach ( $themes as $stylesheet => $theme ) {
			$requires_wp  = $theme->update['requires'] ?? null;
			$requires_php = $theme->update['requires_php'] ?? null;

			$compatible_wp  = \is_wp_version_compatible( $requires_wp );
			$compatible_php = WP_Functions_Functions::is_php_version_compatible( $requires_php );

			$compat = '';

			if ( ! $compatible_wp && ! $compatible_php ) {
				$compat .= '<br />' . __( 'This update does not work with your versions of WordPress and PHP.' ) . '&nbsp;';
				if ( WP_Capabilities_Functions::current_user_can( 'update_core' ) && WP_Capabilities_Functions::current_user_can( 'update_php' ) ) {
					$compat .= sprintf(
						/* translators: 1: URL to WordPress Updates screen, 2: URL to Update PHP page. */
						__( '<a href="%1$s">Please update WordPress</a>, and then <a href="%2$s">learn more about updating PHP</a>.' ),
						WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::self_admin_url( 'update-core.php' ) ),
						WP_Formatting_Functions::esc_url( WP_Functions_Functions::wp_get_update_php_url() )
					);

					$annotation = WP_Functions_Functions::wp_get_update_php_annotation();

					if ( $annotation ) {
						$compat .= '</p><p><em>' . $annotation . '</em>';
					}
				} elseif ( WP_Capabilities_Functions::current_user_can( 'update_core' ) ) {
					$compat .= sprintf(
						/* translators: %s: URL to WordPress Updates screen. */
						__( '<a href="%s">Please update WordPress</a>.' ),
						WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::self_admin_url( 'update-core.php' ) )
					);
				} elseif ( WP_Capabilities_Functions::current_user_can( 'update_php' ) ) {
					$compat .= sprintf(
						/* translators: %s: URL to Update PHP page. */
						__( '<a href="%s">Learn more about updating PHP</a>.' ),
						WP_Formatting_Functions::esc_url( WP_Functions_Functions::wp_get_update_php_url() )
					);

					$annotation = WP_Functions_Functions::wp_get_update_php_annotation();

					if ( $annotation ) {
						$compat .= '</p><p><em>' . $annotation . '</em>';
					}
				}
			} elseif ( ! $compatible_wp ) {
				$compat .= '<br />' . __( 'This update does not work with your version of WordPress.' ) . '&nbsp;';
				if ( WP_Capabilities_Functions::current_user_can( 'update_core' ) ) {
					$compat .= sprintf(
						/* translators: %s: URL to WordPress Updates screen. */
						__( '<a href="%s">Please update WordPress</a>.' ),
						WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::self_admin_url( 'update-core.php' ) )
					);
				}
			} elseif ( ! $compatible_php ) {
				$compat .= '<br />' . __( 'This update does not work with your version of PHP.' ) . '&nbsp;';
				if ( WP_Capabilities_Functions::current_user_can( 'update_php' ) ) {
					$compat .= sprintf(
						/* translators: %s: URL to Update PHP page. */
						__( '<a href="%s">Learn more about updating PHP</a>.' ),
						WP_Formatting_Functions::esc_url( WP_Functions_Functions::wp_get_update_php_url() )
					);

					$annotation = WP_Functions_Functions::wp_get_update_php_annotation();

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
				<input type="checkbox" name="checked[]" id="<?php echo $checkbox_id; ?>" value="<?php echo WP_Formatting_Functions::esc_attr( $stylesheet ); ?>" />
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
			<img src="<?php echo WP_Formatting_Functions::esc_url( $theme->get_screenshot() . '?ver=' . $theme->version ); ?>" width="85" height="64" class="updates-table-screenshot" alt="" />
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
		$translation_updates = WP_Admin_Update_Functions::wp_get_translation_update_data();
		if ( ! $translation_updates ) {
			if ( 'en_US' !== \get_locale() ) {
				echo '<h2>' . __( 'Translations' ) . '</h2>';
				echo '<p>' . __( 'Your translations are all up to date.' ) . '</p>';
			}
			return;
		}

		$form_action   = 'update-core.php?action=do-translation-upgrade';
		$updates_count = count( $translation_updates );
		$all_checked   = ! in_array( false, WP_Functions_Functions::wp_list_pluck( $translation_updates, 'checked' ), true );
		?>
	<h2>
	<?php
		printf(
			'%s <span class="count">(%s)</span>',
			__( 'Translations' ),
			\number_format_i18n( $updates_count )
		);
		?>
	</h2>
	<form method="post" action="<?php echo WP_Formatting_Functions::esc_url( $form_action ); ?>" name="upgrade-translations" class="upgrade">
		<p><?php _e( 'The following translation updates are available. Leave any translation updates unchecked if you want to install them later, then click &#8220;Update Translations&#8221;.' ); ?></p>
		<p><?php _e( 'Translation updates you leave unchecked will remain available until you select them.' ); ?></p>
		<?php WP_Functions_Functions::wp_nonce_field( 'upgrade-translations' ); ?>
		<p><input id="upgrade-translations" class="button" type="submit" value="<?php esc_attr_e( 'Update Translations' ); ?>" name="upgrade" /></p>
		<table class="widefat updates-table" id="update-translations-table">
			<thead>
			<tr>
				<td class="manage-column check-column"><input type="checkbox" id="translations-select-all" <?php WP_General_Template_Functions::checked( $all_checked ); ?> /></td>
				<td class="manage-column"><label for="translations-select-all"><?php _e( 'Select All' ); ?></label></td>
			</tr>
			</thead>

			<tbody class="plugins">
			<?php foreach ( $translation_updates as $translation_update ) : ?>
				<?php $checkbox_id = 'checkbox_' . md5( $translation_update['id'] ); ?>
				<tr>
					<td class="check-column">
						<input type="hidden" name="translations[]" value="<?php echo WP_Formatting_Functions::esc_attr( $translation_update['id'] ); ?>" />
						<input type="checkbox" name="checked[]" id="<?php echo WP_Formatting_Functions::esc_attr( $checkbox_id ); ?>" value="<?php echo WP_Formatting_Functions::esc_attr( $translation_update['id'] ); ?>" <?php WP_General_Template_Functions::checked( $translation_update['checked'] ); ?> />
						<label for="<?php echo WP_Formatting_Functions::esc_attr( $checkbox_id ); ?>">
							<span class="screen-reader-text">
							<?php
								printf(
									/* translators: 1: Project name, 2: Language name or locale. */
									esc_html__( 'Select the translation update for %1$s in %2$s' ),
									WP_Formatting_Functions::esc_html( $translation_update['name'] ),
									WP_Formatting_Functions::esc_html( $translation_update['language'] )
								);
								?>
							</span>
						</label>
					</td>
					<td class="plugin-title"><p>
						<strong><?php echo WP_Formatting_Functions::esc_html( $translation_update['name'] ); ?></strong>
						<?php
							printf(
								/* translators: 1: Language name or locale, 2: Version number. */
								esc_html__( '%1$s translation is available for version %2$s.' ),
								WP_Formatting_Functions::esc_html( $translation_update['language'] ),
								WP_Formatting_Functions::esc_html( $translation_update['version'] )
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
				<td class="manage-column check-column"><input type="checkbox" id="translations-select-all-2" <?php WP_General_Template_Functions::checked( $all_checked ); ?> /></td>
				<td class="manage-column"><label for="translations-select-all-2"><?php _e( 'Select All' ); ?></label></td>
			</tr>
			</tfoot>
		</table>
		<p><input id="upgrade-translations-2" class="button" type="submit" value="<?php esc_attr_e( 'Update Translations' ); ?>" name="upgrade" /></p>
	</form>
	<?php
	}

	/** @see do_dismiss_core_update() */
	public static function do_dismiss_core_update( &$request_post ) {
		$version = $request_post['version'] ?? false;
		$locale  = $request_post['locale'] ?? 'en_US';
		$update  = WP_Admin_Update_Functions::find_core_update( $version, $locale );
		if ( ! $update ) {
			return;
		}
		WP_Admin_Update_Functions::dismiss_core_update( $update );
		wp_redirect( WP_Functions_Functions::wp_nonce_url( 'update-core.php?action=upgrade-core', 'upgrade-core' ) );
		exit;
	}

	/** @see do_undismiss_core_update() */
	public static function do_undismiss_core_update( &$request_post ) {
		$version = $request_post['version'] ?? false;
		$locale  = $request_post['locale'] ?? 'en_US';
		$update  = WP_Admin_Update_Functions::find_core_update( $version, $locale );
		if ( ! $update ) {
			return;
		}
		WP_Admin_Update_Functions::undismiss_core_update( $version, $locale );
		wp_redirect( WP_Functions_Functions::wp_nonce_url( 'update-core.php?action=upgrade-core', 'upgrade-core' ) );
		exit;
	}

	/** @see core_upgrade_preamble() */
	public static function core_upgrade_preamble() {
		$updates = WP_Admin_Update_Functions::get_core_updates();

		$wp_version = WP_Functions_Functions::wp_get_wp_version();

		$is_development_version = preg_match( '/alpha|beta|RC/', $wp_version );

		if ( isset( $updates[0]->version ) && version_compare( $updates[0]->version, $wp_version, '>' ) ) {
			echo '<h2 class="response">';
			_e( 'A newer upstream WordPress release is available.' );
			echo '</h2>';

			$message = sprintf(
				/* translators: 1: Documentation on WordPress backups, 2: Documentation on updating WordPress. */
				__( '<strong>Important:</strong> Before updating, please <a href="%1$s">back up your database and files</a>. For help with updates, visit the <a href="%2$s">Updating WordPress</a> documentation page.' ),
				__( 'https://developer.wordpress.org/advanced-administration/security/backup/' ),
				__( 'https://wordpress.org/documentation/article/updating-wordpress/' )
			);
			WP_Functions_Functions::wp_admin_notice(
				$message,
				array(
					'type'               => 'warning',
					'additional_classes' => array( 'inline' ),
				)
			);
		} elseif ( $is_development_version ) {
			echo '<h2 class="response">' . __( 'This NuPress build uses a development version of WordPress as its base.' ) . '</h2>';
		} else {
			echo '<h2 class="response">' . __( 'Upstream WordPress releases' ) . '</h2>';
		}

		echo '<ul class="core-updates">';
		foreach ( (array) $updates as $update ) {
			echo '<li>';
			\list_core_update( $update );
			echo '</li>';
		}
		echo '</ul>';

		// Don't show the maintenance mode notice when we are only showing a single re-install option.
		if ( $updates && ( count( $updates ) > 1 || 'latest' !== $updates[0]->response ) ) {
			echo '<p>' . __( 'While your site is being updated, it will be in maintenance mode. As soon as your updates are complete, this mode will be deactivated.' ) . '</p>';
		} elseif ( ! $updates ) {
			list( $normalized_version ) = explode( '-', $wp_version );
			echo '<p>' . sprintf(
				/* translators: 1: URL to About screen, 2: WordPress version. */
				__( '<a href="%1$s">About NuPress and its WordPress %2$s base</a>.' ),
				WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::self_admin_url( 'about.php' ) ),
				$normalized_version
			) . '</p>';
		}

		WP_Admin_Page_Update_Core_Functions::dismissed_updates();
	}

	/** @see core_auto_updates_settings() */
	public static function core_auto_updates_settings( &$request_get, ?callable $create_automatic_updater = null ) {
		$create_automatic_updater ??= array( WP_Upgrader_Factory::class, 'create_automatic_updater' );

		if ( isset( $request_get['core-major-auto-updates-saved'] ) ) {
			if ( 'enabled' === $request_get['core-major-auto-updates-saved'] ) {
				$notice_text = __( 'Automatic core updates from WordPress.org are enabled. These updates can replace NuPress with WordPress.' );
				WP_Functions_Functions::wp_admin_notice(
					$notice_text,
					array(
						'type'        => 'success',
						'dismissible' => true,
					)
				);
			} elseif ( 'disabled' === $request_get['core-major-auto-updates-saved'] ) {
				$notice_text = __( 'Automatic core updates are now limited to upstream WordPress maintenance and security releases.' );
				WP_Functions_Functions::wp_admin_notice(
					$notice_text,
					array(
						'type'        => 'success',
						'dismissible' => true,
					)
				);
			}
		}

		WP_Upgrader_Factory::load_legacy_classes();
		$updater = $create_automatic_updater();

		// Defaults:
		$upgrade_dev   = WP_Option_Functions::get_site_option( 'auto_update_core_dev', 'enabled' ) === 'enabled';
		$upgrade_minor = WP_Option_Functions::get_site_option( 'auto_update_core_minor', 'enabled' ) === 'enabled';
		$upgrade_major = WP_Option_Functions::get_site_option( 'auto_update_core_major', 'unset' ) === 'enabled';

		$can_set_update_option = true;
		// WP_AUTO_UPDATE_CORE = true (all), 'beta', 'rc', 'development', 'branch-development', 'minor', false.
		if ( defined( 'WP_AUTO_UPDATE_CORE' ) ) {
			if ( false === WP_AUTO_UPDATE_CORE ) {
				// Defaults to turned off, unless a filter allows it.
				$upgrade_dev   = false;
				$upgrade_minor = false;
				$upgrade_major = false;
			} elseif ( true === WP_AUTO_UPDATE_CORE
				|| in_array( WP_AUTO_UPDATE_CORE, array( 'beta', 'rc', 'development', 'branch-development' ), true )
			) {
				// ALL updates for core.
				$upgrade_dev   = true;
				$upgrade_minor = true;
				$upgrade_major = true;
			} elseif ( 'minor' === WP_AUTO_UPDATE_CORE ) {
				// Only minor updates for core.
				$upgrade_dev   = false;
				$upgrade_minor = true;
				$upgrade_major = false;
			}

			// The UI is overridden by the `WP_AUTO_UPDATE_CORE` constant.
			$can_set_update_option = false;
		}

		if ( $updater->is_disabled() ) {
			$upgrade_dev   = false;
			$upgrade_minor = false;
			$upgrade_major = false;

			/*
			 * The UI is overridden by the `AUTOMATIC_UPDATER_DISABLED` constant
			 * or the `automatic_updater_disabled` filter,
			 * or by `wp_is_file_mod_allowed( 'automatic_updater' )`.
			 * See `WP_Automatic_Updater::is_disabled()`.
			 */
			$can_set_update_option = false;
		}

		// Is the UI overridden by a plugin using the `allow_major_auto_core_updates` filter?
		if ( \has_filter( 'allow_major_auto_core_updates' ) ) {
			$can_set_update_option = false;
		}

		/** This filter is documented in wp-admin/includes/class-core-upgrader.php */
		$upgrade_dev = apply_filters( 'allow_dev_auto_core_updates', $upgrade_dev );
		/** This filter is documented in wp-admin/includes/class-core-upgrader.php */
		$upgrade_minor = apply_filters( 'allow_minor_auto_core_updates', $upgrade_minor );
		/** This filter is documented in wp-admin/includes/class-core-upgrader.php */
		$upgrade_major = apply_filters( 'allow_major_auto_core_updates', $upgrade_major );

		$auto_update_settings = array(
			'dev'   => $upgrade_dev,
			'minor' => $upgrade_minor,
			'major' => $upgrade_major,
		);

		if ( $upgrade_major ) {
			$wp_version = WP_Functions_Functions::wp_get_wp_version();
			$updates    = WP_Admin_Update_Functions::get_core_updates();

			if ( isset( $updates[0]->version ) && version_compare( $updates[0]->version, $wp_version, '>' ) ) {
				echo '<p>' . WP_Admin_Update_Functions::wp_get_auto_update_message() . '</p>';
			}
		}

		$action_url = WP_Link_Template_Functions::self_admin_url( 'update-core.php?action=core-major-auto-updates-settings' );
		?>

	<p class="auto-update-status">
		<?php

			if ( $updater->is_vcs_checkout( ABSPATH ) ) {
				_e( 'This site appears to be under version control. Automatic updates are disabled.' );
			} elseif ( $upgrade_major ) {
				_e( 'Automatic core updates on this site can replace NuPress with new releases of WordPress.' );

				if ( $can_set_update_option ) {
					echo '<br />';
					printf(
						'<a href="%s" class="core-auto-update-settings-link core-auto-update-settings-link-disable">%s</a>',
						WP_Functions_Functions::wp_nonce_url( \add_query_arg( 'value', 'disable', $action_url ), 'core-major-auto-updates-nonce' ),
						__( 'Switch to automatic updates for maintenance and security releases only.' )
					);
				}
			} elseif ( $upgrade_minor ) {
				_e( 'Automatic core updates on this site are limited to upstream WordPress maintenance and security releases.' );

				if ( $can_set_update_option ) {
					echo '<br />';
					printf(
						'<a href="%s" class="core-auto-update-settings-link core-auto-update-settings-link-enable">%s</a>',
						WP_Functions_Functions::wp_nonce_url( \add_query_arg( 'value', 'enable', $action_url ), 'core-major-auto-updates-nonce' ),
						__( 'Enable automatic updates for all new versions of WordPress.' )
					);
				}
			} else {
				_e( 'This site will not receive automatic updates for new versions of WordPress.' );
			}
			?>
	</p>

	<?php
		/**
		 * Fires after the major core auto-update settings.
		 *
		 * @since 5.6.0
		 *
		 * @param array $auto_update_settings {
		 *     Array of core auto-update settings.
		 *
		 *     @type bool $dev   Whether to enable automatic updates for development versions.
		 *     @type bool $minor Whether to enable minor automatic core updates.
		 *     @type bool $major Whether to enable major automatic core updates.
		 * }
		 */
		do_action( 'after_core_auto_updates_settings', $auto_update_settings );
	}

	/** @see list_plugin_updates() */
	public static function list_plugin_updates() {
		$wp_version     = WP_Functions_Functions::wp_get_wp_version();
		$cur_wp_version = preg_replace( '/-.*$/', '', $wp_version );

		WP_Admin_Plugin_Install_Functions::register_legacy_functions();
		$plugins = WP_Admin_Update_Functions::get_plugin_updates();
		if ( empty( $plugins ) ) {
			echo '<h2>' . __( 'Plugins' ) . '</h2>';
			echo '<p>' . __( 'Your plugins are all up to date.' ) . '</p>';
			return;
		}
		$form_action = 'update-core.php?action=do-plugin-upgrade';

		$core_updates = WP_Admin_Update_Functions::get_core_updates();
		if ( ! isset( $core_updates[0]->response ) || 'latest' === $core_updates[0]->response || 'development' === $core_updates[0]->response || version_compare( $core_updates[0]->current, $cur_wp_version, '=' ) ) {
			$core_update_version = false;
		} else {
			$core_update_version = $core_updates[0]->current;
		}

		$plugins_count = count( $plugins );
		?>
<h2>
	<?php
		printf(
			'%s <span class="count">(%d)</span>',
			__( 'Plugins' ),
			\number_format_i18n( $plugins_count )
		);
		?>
</h2>
<p><?php _e( 'The following plugins have new versions available. Check the ones you want to update and then click &#8220;Update Plugins&#8221;.' ); ?></p>
<form method="post" action="<?php echo WP_Formatting_Functions::esc_url( $form_action ); ?>" name="upgrade-plugins" class="upgrade">
	<?php WP_Functions_Functions::wp_nonce_field( 'upgrade-core' ); ?>
<p><input id="upgrade-plugins" class="button" type="submit" value="<?php esc_attr_e( 'Update Plugins' ); ?>" name="upgrade" /></p>
<table class="widefat updates-table" id="update-plugins-table">
	<thead>
	<tr>
		<td class="manage-column check-column"><input type="checkbox" id="plugins-select-all" /></td>
		<td class="manage-column"><label for="plugins-select-all"><?php _e( 'Select All' ); ?></label></td>
	</tr>
	</thead>

	<tbody class="plugins">
	<?php

		$auto_updates = array();
		if ( WP_Admin_Update_Functions::wp_is_auto_update_enabled_for_type( 'plugin' ) ) {
			$auto_updates       = (array) WP_Option_Functions::get_site_option( 'auto_update_plugins', array() );
			$auto_update_notice = ' | ' . WP_Admin_Update_Functions::wp_get_auto_update_message();
		}

		foreach ( (array) $plugins as $plugin_file => $plugin_data ) {
			$plugin_data = (object) WP_Admin_Plugin_Functions::_get_plugin_data_markup_translate( $plugin_file, (array) $plugin_data, false, true );

			$icon            = '<span class="dashicons dashicons-admin-plugins"></span>';
			$preferred_icons = array( 'svg', '2x', '1x', 'default' );
			foreach ( $preferred_icons as $preferred_icon ) {
				if ( ! empty( $plugin_data->update->icons[ $preferred_icon ] ) ) {
					$icon = '<img src="' . WP_Formatting_Functions::esc_url( $plugin_data->update->icons[ $preferred_icon ] ) . '" alt="" class="plugin-icon" />';
					break;
				}
			}

			// Get plugin compat for running version of WordPress.
			if ( isset( $plugin_data->update->tested ) && version_compare( $plugin_data->update->tested, $cur_wp_version, '>=' ) ) {
				/* translators: %s: WordPress version. */
				$compat = '<br />' . sprintf( __( 'Compatibility with WordPress %s: Yes (according to its author)' ), $cur_wp_version );
			} else {
				/* translators: %s: WordPress version. */
				$compat = '<br />' . sprintf( __( 'Compatibility with WordPress %s: Not tested' ), $cur_wp_version );
			}
			// Get plugin compat for updated version of WordPress.
			if ( $core_update_version ) {
				if ( isset( $plugin_data->update->tested ) && version_compare( $plugin_data->update->tested, $core_update_version, '>=' ) ) {
					/* translators: %s: WordPress version. */
					$compat .= '<br />' . sprintf( __( 'Compatibility with WordPress %s: Yes (according to its author)' ), $core_update_version );
				} else {
					/* translators: %s: WordPress version. */
					$compat .= '<br />' . sprintf( __( 'Compatibility with WordPress %s: Not tested' ), $core_update_version );
				}
			}

			$requires_php   = $plugin_data->update->requires_php ?? null;
			$compatible_php = WP_Functions_Functions::is_php_version_compatible( $requires_php );

			if ( ! $compatible_php && WP_Capabilities_Functions::current_user_can( 'update_php' ) ) {
				$compat .= '<br />' . __( 'This update does not work with your version of PHP.' ) . '&nbsp;';
				$compat .= sprintf(
					/* translators: %s: URL to Update PHP page. */
					__( '<a href="%s">Learn more about updating PHP</a>.' ),
					WP_Formatting_Functions::esc_url( WP_Functions_Functions::wp_get_update_php_url() )
				);

				$annotation = WP_Functions_Functions::wp_get_update_php_annotation();

				if ( $annotation ) {
					$compat .= '</p><p><em>' . $annotation . '</em>';
				}
			}

			// Get the upgrade notice for the new plugin version.
			if ( isset( $plugin_data->update->upgrade_notice ) ) {
				$upgrade_notice = '<br />' . strip_tags( $plugin_data->update->upgrade_notice );
			} else {
				$upgrade_notice = '';
			}

			$details_url = WP_Link_Template_Functions::self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . $plugin_data->update->slug . '&section=changelog&TB_iframe=true&width=640&height=662' );
			$details     = sprintf(
				'<a href="%1$s" class="thickbox open-plugin-details-modal" aria-label="%2$s">%3$s</a>',
				WP_Formatting_Functions::esc_url( $details_url ),
				/* translators: 1: Plugin name, 2: Version number. */
				WP_Formatting_Functions::esc_attr( sprintf( __( 'View %1$s version %2$s details' ), $plugin_data->Name, $plugin_data->update->new_version ) ),
				/* translators: %s: Plugin version. */
				sprintf( __( 'View version %s details.' ), $plugin_data->update->new_version )
			);

			$checkbox_id = 'checkbox_' . md5( $plugin_file );
			?>
	<tr>
		<td class="check-column">
			<?php if ( $compatible_php ) : ?>
				<input type="checkbox" name="checked[]" id="<?php echo $checkbox_id; ?>" value="<?php echo WP_Formatting_Functions::esc_attr( $plugin_file ); ?>" />
				<label for="<?php echo $checkbox_id; ?>">
					<span class="screen-reader-text">
					<?php
						/* translators: Hidden accessibility text. %s: Plugin name. */
						printf( __( 'Select %s' ), $plugin_data->Name );
						?>
					</span>
				</label>
			<?php endif; ?>
		</td>
		<td class="plugin-title"><p>
			<?php echo $icon; ?>
			<strong><?php echo $plugin_data->Name; ?></strong>
			<?php
				printf(
					/* translators: 1: Plugin version, 2: New version. */
					__( 'You have version %1$s installed. Update to %2$s.' ),
					$plugin_data->Version,
					$plugin_data->update->new_version
				);

				echo ' ' . $details . $compat;

				if ( in_array( $plugin_file, $auto_updates, true ) ) {
					echo $auto_update_notice;
				}

				echo $upgrade_notice;
				?>
		</p></td>
	</tr>
			<?php
		}
		?>
	</tbody>

	<tfoot>
	<tr>
		<td class="manage-column check-column"><input type="checkbox" id="plugins-select-all-2" /></td>
		<td class="manage-column"><label for="plugins-select-all-2"><?php _e( 'Select All' ); ?></label></td>
	</tr>
	</tfoot>
</table>
<p><input id="upgrade-plugins-2" class="button" type="submit" value="<?php esc_attr_e( 'Update Plugins' ); ?>" name="upgrade" /></p>
</form>
	<?php
	}

	/** @see do_core_upgrade() */
	public static function do_core_upgrade( &$wp_filesystem, &$request_post, $reinstall = false, ?callable $create_core_upgrader = null ) {
		$create_core_upgrader ??= array( WP_Upgrader_Factory::class, 'create_core_upgrader' );

		WP_Upgrader_Factory::load_legacy_classes();

		if ( $reinstall ) {
			$url = 'update-core.php?action=do-core-reinstall';
		} else {
			$url = 'update-core.php?action=do-core-upgrade';
		}
		$url = WP_Functions_Functions::wp_nonce_url( $url, 'upgrade-core' );

		$version = $request_post['version'] ?? false;
		$locale  = $request_post['locale'] ?? 'en_US';
		$update  = WP_Admin_Update_Functions::find_core_update( $version, $locale );
		if ( ! $update ) {
			return;
		}

		/*
		 * Allow relaxed file ownership writes for User-initiated upgrades when the API specifies
		 * that it's safe to do so. This only happens when there are no new files to create.
		 */
		$allow_relaxed_file_ownership = ! $reinstall && isset( $update->new_files ) && ! $update->new_files;

		?>
	<div class="wrap">
	<h1><?php _e( 'Update WordPress' ); ?></h1>
	<?php

		$credentials = \request_filesystem_credentials( $url, '', false, ABSPATH, array( 'version', 'locale' ), $allow_relaxed_file_ownership );
		if ( false === $credentials ) {
			echo '</div>';
			return;
		}

		if ( ! \WP_Filesystem( $credentials, ABSPATH, $allow_relaxed_file_ownership ) ) {
			// Failed to connect. Error and request again.
			\request_filesystem_credentials( $url, '', true, ABSPATH, array( 'version', 'locale' ), $allow_relaxed_file_ownership );
			echo '</div>';
			return;
		}

		if ( $wp_filesystem->errors->has_errors() ) {
			foreach ( $wp_filesystem->errors->get_error_messages() as $message ) {
				WP_Admin_Misc_Functions::show_message( $message );
			}
			echo '</div>';
			return;
		}

		if ( $reinstall ) {
			$update->response = 'reinstall';
		}

		\add_filter( 'update_feedback', 'show_message' );

		$upgrader = $create_core_upgrader( null );
		$result   = $upgrader->upgrade(
			$update,
			array(
				'allow_relaxed_file_ownership' => $allow_relaxed_file_ownership,
			)
		);

		if ( WP_Load_Functions::is_wp_error( $result ) ) {
			WP_Admin_Misc_Functions::show_message( $result );
			if ( 'up_to_date' !== $result->get_error_code() && 'locked' !== $result->get_error_code() ) {
				WP_Admin_Misc_Functions::show_message( __( 'Installation failed.' ) );
			}
			echo '</div>';
			return;
		}

		WP_Admin_Misc_Functions::show_message( __( 'WordPress updated successfully.' ) );
		WP_Admin_Misc_Functions::show_message(
			'<span class="hide-if-no-js">' . sprintf(
				/* translators: 1: WordPress version, 2: URL to About screen. */
				__( 'Welcome to WordPress %1$s. You will be redirected to the About WordPress screen. If not, click <a href="%2$s">here</a>.' ),
				$result,
				WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::self_admin_url( 'about.php?updated' ) )
			) . '</span>'
		);
		WP_Admin_Misc_Functions::show_message(
			'<span class="hide-if-js">' . sprintf(
				/* translators: 1: WordPress version, 2: URL to About screen. */
				__( 'Welcome to WordPress %1$s. <a href="%2$s">Learn more</a>.' ),
				$result,
				WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::self_admin_url( 'about.php?updated' ) )
			) . '</span>'
		);
		?>
	</div>
	<script>
	window.location = '<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::self_admin_url( 'about.php?updated' ) ); ?>';
	</script>
	<?php
	}
}
