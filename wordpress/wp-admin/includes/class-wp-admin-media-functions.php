<?php
/**
 * Implements functions declared in media.php.
 *
 * @package WordPress
 */

class WP_Admin_Media_Functions {
	/** @see media_upload_tabs() */
	public static function media_upload_tabs() {
		$_default_tabs = array(
			'type'     => __( 'From Computer' ), // Handler action suffix => tab text.
			'type_url' => __( 'From URL' ),
			'gallery'  => __( 'Gallery' ),
			'library'  => __( 'Media Library' ),
		);

		/**
		 * Filters the available tabs in the legacy (pre-3.5.0) media popup.
		 *
		 * @since 2.5.0
		 *
		 * @param string[] $_default_tabs An array of media tabs.
		 */
		return apply_filters( 'media_upload_tabs', $_default_tabs );
	}

	/** @see update_gallery_tab() */
	public static function update_gallery_tab( $tabs ) {
		global $wpdb;

		if ( ! isset( $_REQUEST['post_id'] ) ) {
			unset( $tabs['gallery'] );
			return $tabs;
		}

		$post_id = (int) $_REQUEST['post_id'];

		if ( $post_id ) {
			$attachments = (int) $wpdb->get_var( $wpdb->prepare( "SELECT count(*) FROM $wpdb->posts WHERE post_type = 'attachment' AND post_status != 'trash' AND post_parent = %d", $post_id ) );
		}

		if ( empty( $attachments ) ) {
			unset( $tabs['gallery'] );
			return $tabs;
		}

		/* translators: %s: Number of attachments. */
		$tabs['gallery'] = sprintf( __( 'Gallery (%s)' ), "<span id='attachments-count'>$attachments</span>" );

		return $tabs;
	}

	/** @see the_media_upload_tabs() */
	public static function the_media_upload_tabs() {
		global $redir_tab;
		$tabs    = media_upload_tabs();
		$default = 'type';

		if ( ! empty( $tabs ) ) {
			echo "<ul id='sidemenu'>\n";

			if ( isset( $redir_tab ) && array_key_exists( $redir_tab, $tabs ) ) {
				$current = $redir_tab;
			} elseif ( isset( $_GET['tab'] ) && array_key_exists( $_GET['tab'], $tabs ) ) {
				$current = $_GET['tab'];
			} else {
				/** This filter is documented in wp-admin/media-upload.php */
				$current = apply_filters( 'media_upload_default_tab', $default );
			}

			foreach ( $tabs as $callback => $text ) {
				$class = '';

				if ( $current === $callback ) {
					$class = " class='current'";
				}

				$href = add_query_arg(
					array(
						'tab'            => $callback,
						's'              => false,
						'paged'          => false,
						'post_mime_type' => false,
						'm'              => false,
					)
				);
				$link = "<a href='" . esc_url( $href ) . "'$class>$text</a>";
				echo "\t<li id='" . esc_attr( "tab-$callback" ) . "'>$link</li>\n";
			}

			echo "</ul>\n";
		}
	}

	/** @see get_image_send_to_editor() */
	public static function get_image_send_to_editor( $id, $caption, $title, $align, $url = '', $rel = false, $size = 'medium', $alt = '' ) {

		$html = get_image_tag( $id, $alt, '', $align, $size );

		if ( $rel ) {
			if ( is_string( $rel ) ) {
				$rel = ' rel="' . esc_attr( $rel ) . '"';
			} else {
				$rel = ' rel="attachment wp-att-' . (int) $id . '"';
			}
		} else {
			$rel = '';
		}

		if ( $url ) {
			$html = '<a href="' . esc_url( $url ) . '"' . $rel . '>' . $html . '</a>';
		}

		/**
		 * Filters the image HTML markup to send to the editor when inserting an image.
		 *
		 * @since 2.5.0
		 * @since 5.6.0 The `$rel` parameter was added.
		 *
		 * @param string       $html    The image HTML markup to send.
		 * @param int          $id      The attachment ID.
		 * @param string       $caption The image caption.
		 * @param string       $title   The image title.
		 * @param string       $align   The image alignment.
		 * @param string       $url     The image source URL.
		 * @param string|int[] $size    Requested image size. Can be any registered image size name, or
		 *                              an array of width and height values in pixels (in that order).
		 * @param string       $alt     The image alternative, or alt, text.
		 * @param string       $rel     The image rel attribute.
		 */
		$html = apply_filters( 'image_send_to_editor', $html, $id, $caption, $title, $align, $url, $size, $alt, $rel );

		return $html;
	}

	/** @see image_add_caption() */
	public static function image_add_caption( $html, $id, $caption, $title, $align, $url, $size, $alt = '' ) {

		/**
		 * Filters the caption text.
		 *
		 * Note: If the caption text is empty, the caption shortcode will not be appended
		 * to the image HTML when inserted into the editor.
		 *
		 * Passing an empty value also prevents the {@see 'image_add_caption_shortcode'}
		 * Filters from being evaluated at the end of image_add_caption().
		 *
		 * @since 4.1.0
		 *
		 * @param string $caption The original caption text.
		 * @param int    $id      The attachment ID.
		 */
		$caption = apply_filters( 'image_add_caption_text', $caption, $id );

		/**
		 * Filters whether to disable captions.
		 *
		 * Prevents image captions from being appended to image HTML when inserted into the editor.
		 *
		 * @since 2.6.0
		 *
		 * @param bool $bool Whether to disable appending captions. Returning true from the filter
		 *                   will disable captions. Default empty string.
		 */
		if ( empty( $caption ) || apply_filters( 'disable_captions', '' ) ) {
			return $html;
		}

		$id = ( 0 < (int) $id ) ? 'attachment_' . $id : '';

		if ( ! preg_match( '/width=["\']([0-9]+)/', $html, $matches ) ) {
			return $html;
		}

		$width = $matches[1];

		$caption = str_replace( array( "\r\n", "\r" ), "\n", $caption );
		$caption = preg_replace_callback( '/<[a-zA-Z0-9]+(?: [^<>]+>)*/', '_cleanup_image_add_caption', $caption );

		// Convert any remaining line breaks to <br />.
		$caption = preg_replace( '/[ \n\t]*\n[ \t]*/', '<br />', $caption );

		$html = preg_replace( '/(class=["\'][^\'"]*)align(none|left|right|center)\s?/', '$1', $html );
		if ( empty( $align ) ) {
			$align = 'none';
		}

		$shcode = '[caption id="' . $id . '" align="align' . $align . '" width="' . $width . '"]' . $html . ' ' . $caption . '[/caption]';

		/**
		 * Filters the image HTML markup including the caption shortcode.
		 *
		 * @since 2.6.0
		 *
		 * @param string $shcode The image HTML markup with caption shortcode.
		 * @param string $html   The image HTML markup.
		 */
		return apply_filters( 'image_add_caption_shortcode', $shcode, $html );
	}

	/** @see _cleanup_image_add_caption() */
	public static function _cleanup_image_add_caption( $matches ) {
		// Remove any line breaks from inside the tags.
		return preg_replace( '/[\r\n\t]+/', ' ', $matches[0] );
	}

	/** @see media_send_to_editor() */
	public static function media_send_to_editor( $html ) {
		wp_print_inline_script_tag(
			sprintf(
				'( window.dialogArguments || opener || parent || top ).send_to_editor( %s );',
				wp_json_encode( $html, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES )
			)
		);
		exit;
	}

	/** @see media_handle_upload() */
	public static function media_handle_upload( $file_id, $post_id, $post_data = array(), $overrides = array( 'test_form' => false ) ) {
		$time = current_time( 'mysql' );
		$post = get_post( $post_id );

		if ( $post ) {
			// The post date doesn't usually matter for pages, so don't backdate this upload.
			if ( 'page' !== $post->post_type && substr( $post->post_date, 0, 4 ) > 0 ) {
				$time = $post->post_date;
			}
		}

		$file = wp_handle_upload( $_FILES[ $file_id ], $overrides, $time );

		if ( isset( $file['error'] ) ) {
			return new WP_Error( 'upload_error', $file['error'] );
		}

		$name = $_FILES[ $file_id ]['name'];
		$ext  = pathinfo( $name, PATHINFO_EXTENSION );
		$name = wp_basename( $name, ".$ext" );

		$url     = $file['url'];
		$type    = $file['type'];
		$file    = $file['file'];
		$title   = sanitize_text_field( $name );
		$content = '';
		$excerpt = '';
		$alt     = '';

		if ( preg_match( '#^audio#', $type ) ) {
			$meta = wp_read_audio_metadata( $file );

			if ( ! empty( $meta['title'] ) ) {
				$title = $meta['title'];
			}

			if ( ! empty( $title ) ) {

				if ( ! empty( $meta['album'] ) && ! empty( $meta['artist'] ) ) {
					/* translators: 1: Audio track title, 2: Album title, 3: Artist name. */
					$content .= sprintf( __( '"%1$s" from %2$s by %3$s.' ), $title, $meta['album'], $meta['artist'] );
				} elseif ( ! empty( $meta['album'] ) ) {
					/* translators: 1: Audio track title, 2: Album title. */
					$content .= sprintf( __( '"%1$s" from %2$s.' ), $title, $meta['album'] );
				} elseif ( ! empty( $meta['artist'] ) ) {
					/* translators: 1: Audio track title, 2: Artist name. */
					$content .= sprintf( __( '"%1$s" by %2$s.' ), $title, $meta['artist'] );
				} else {
					/* translators: %s: Audio track title. */
					$content .= sprintf( __( '"%s".' ), $title );
				}
			} elseif ( ! empty( $meta['album'] ) ) {

				if ( ! empty( $meta['artist'] ) ) {
					/* translators: 1: Audio album title, 2: Artist name. */
					$content .= sprintf( __( '%1$s by %2$s.' ), $meta['album'], $meta['artist'] );
				} else {
					$content .= $meta['album'] . '.';
				}
			} elseif ( ! empty( $meta['artist'] ) ) {

				$content .= $meta['artist'] . '.';

			}

			if ( ! empty( $meta['year'] ) ) {
				/* translators: Audio file track information. %d: Year of audio track release. */
				$content .= ' ' . sprintf( __( 'Released: %d.' ), $meta['year'] );
			}

			if ( ! empty( $meta['track_number'] ) ) {
				$track_number = explode( '/', $meta['track_number'] );

				if ( is_numeric( $track_number[0] ) ) {
					if ( isset( $track_number[1] ) && is_numeric( $track_number[1] ) ) {
						$content .= ' ' . sprintf(
							/* translators: Audio file track information. 1: Audio track number, 2: Total audio tracks. */
							__( 'Track %1$s of %2$s.' ),
							number_format_i18n( $track_number[0] ),
							number_format_i18n( $track_number[1] )
						);
					} else {
						$content .= ' ' . sprintf(
							/* translators: Audio file track information. %s: Audio track number. */
							__( 'Track %s.' ),
							number_format_i18n( $track_number[0] )
						);
					}
				}
			}

			if ( ! empty( $meta['genre'] ) ) {
				/* translators: Audio file genre information. %s: Audio genre name. */
				$content .= ' ' . sprintf( __( 'Genre: %s.' ), $meta['genre'] );
			}

			// Use image exif/iptc data for title and caption defaults if possible.
		} elseif ( str_starts_with( $type, 'image/' ) ) {
			$image_meta = wp_read_image_metadata( $file );

			if ( $image_meta ) {
				if ( trim( $image_meta['title'] ) && ! is_numeric( sanitize_title( $image_meta['title'] ) ) ) {
					$title = $image_meta['title'];
				}

				if ( trim( $image_meta['caption'] ) ) {
					$excerpt = $image_meta['caption'];
				}

				if ( trim( $image_meta['alt'] ) ) {
					$alt = $image_meta['alt'];
				}
			}
		}

		// Construct the attachment array.
		$attachment = array_merge(
			array(
				'post_mime_type' => $type,
				'guid'           => $url,
				'post_parent'    => $post_id,
				'post_title'     => $title,
				'post_content'   => $content,
				'post_excerpt'   => $excerpt,
			),
			$post_data
		);

		// This should never be set as it would then overwrite an existing attachment.
		unset( $attachment['ID'] );

		// Save the data.
		$attachment_id = wp_insert_attachment( $attachment, $file, $post_id, true );

		if ( trim( $alt ) ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
		}

		if ( ! is_wp_error( $attachment_id ) ) {
			/*
			 * Set a custom header with the attachment_id.
			 * Used by the browser/client to resume creating image sub-sizes after a PHP fatal error.
			 */
			if ( ! headers_sent() ) {
				header( 'X-WP-Upload-Attachment-ID: ' . $attachment_id );
			}

			/*
			 * The image sub-sizes are created during wp_generate_attachment_metadata().
			 * This is generally slow and may cause timeouts or out of memory errors.
			 */
			wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $file ) );
		}

		return $attachment_id;
	}

	/** @see media_handle_sideload() */
	public static function media_handle_sideload( $file_array, $post_id = 0, $desc = null, $post_data = array() ) {
		$overrides = array( 'test_form' => false );

		if ( isset( $post_data['post_date'] ) && substr( $post_data['post_date'], 0, 4 ) > 0 ) {
			$time = $post_data['post_date'];
		} else {
			$post = get_post( $post_id );
			if ( $post && substr( $post->post_date, 0, 4 ) > 0 ) {
				$time = $post->post_date;
			} else {
				$time = current_time( 'mysql' );
			}
		}

		$file = wp_handle_sideload( $file_array, $overrides, $time );

		if ( isset( $file['error'] ) ) {
			return new WP_Error( 'upload_error', $file['error'] );
		}

		$url     = $file['url'];
		$type    = $file['type'];
		$file    = $file['file'];
		$title   = preg_replace( '/\.[^.]+$/', '', wp_basename( $file ) );
		$content = '';
		$alt     = '';

		// Use image exif/iptc data for title and caption defaults if possible.
		$image_meta = wp_read_image_metadata( $file );

		if ( $image_meta ) {
			if ( trim( $image_meta['title'] ) && ! is_numeric( sanitize_title( $image_meta['title'] ) ) ) {
				$title = $image_meta['title'];
			}

			if ( trim( $image_meta['caption'] ) ) {
				$content = $image_meta['caption'];
			}
			if ( trim( $image_meta['alt'] ) ) {
				$alt = $image_meta['alt'];
			}
		}

		if ( isset( $desc ) ) {
			$title = $desc;
		}

		// Construct the attachment array.
		$attachment = array_merge(
			array(
				'post_mime_type' => $type,
				'guid'           => $url,
				'post_parent'    => $post_id,
				'post_title'     => $title,
				'post_content'   => $content,
			),
			$post_data
		);

		// This should never be set as it would then overwrite an existing attachment.
		unset( $attachment['ID'] );

		// Save the attachment metadata.
		$attachment_id = wp_insert_attachment( $attachment, $file, $post_id, true );

		if ( trim( $alt ) ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
		}

		if ( ! is_wp_error( $attachment_id ) ) {
			wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $file ) );
		}

		return $attachment_id;
	}

	/** @see media_buttons() */
	public static function media_buttons( $editor_id = 'content' ) {
		static $instance = 0;
		++$instance;

		$post = get_post();

		if ( ! $post && ! empty( $GLOBALS['post_ID'] ) ) {
			$post = $GLOBALS['post_ID'];
		}

		wp_enqueue_media( array( 'post' => $post ) );

		$img = '<span class="wp-media-buttons-icon" aria-hidden="true"></span> ';

		$id_attribute = 1 === $instance ? ' id="insert-media-button"' : '';

		printf(
			'<button type="button"%s class="button insert-media add_media" data-editor="%s" aria-haspopup="dialog" aria-controls="wp-media-modal">%s</button>',
			$id_attribute,
			esc_attr( $editor_id ),
			$img . __( 'Add Media' )
		);

		/**
		 * Filters the legacy (pre-3.5.0) media buttons.
		 *
		 * Use {@see 'media_buttons'} action instead.
		 *
		 * @since 2.5.0
		 * @deprecated 3.5.0 Use {@see 'media_buttons'} action instead.
		 *
		 * @param string $string Media buttons context. Default empty.
		 */
		$legacy_filter = apply_filters_deprecated( 'media_buttons_context', array( '' ), '3.5.0', 'media_buttons' );

		if ( $legacy_filter ) {
			// #WP22559. Close <a> if a plugin started by closing <a> to open their own <a> tag.
			if ( 0 === stripos( trim( $legacy_filter ), '</a>' ) ) {
				$legacy_filter .= '</a>';
			}
			echo $legacy_filter;
		}
	}

	/** @see get_upload_iframe_src() */
	public static function get_upload_iframe_src( $type = null, $post_id = null, $tab = null ) {
		global $post_ID;

		if ( empty( $post_id ) ) {
			$post_id = $post_ID;
		}

		$upload_iframe_src = add_query_arg( 'post_id', (int) $post_id, admin_url( 'media-upload.php' ) );

		if ( $type && 'media' !== $type ) {
			$upload_iframe_src = add_query_arg( 'type', $type, $upload_iframe_src );
		}

		if ( ! empty( $tab ) ) {
			$upload_iframe_src = add_query_arg( 'tab', $tab, $upload_iframe_src );
		}

		/**
		 * Filters the upload iframe source URL for a specific media type.
		 *
		 * The dynamic portion of the hook name, `$type`, refers to the type
		 * of media uploaded.
		 *
		 * Possible hook names include:
		 *
		 *  - `image_upload_iframe_src`
		 *  - `media_upload_iframe_src`
		 *
		 * @since 3.0.0
		 *
		 * @param string $upload_iframe_src The upload iframe source URL.
		 */
		$upload_iframe_src = apply_filters( "{$type}_upload_iframe_src", $upload_iframe_src );

		return add_query_arg( 'TB_iframe', true, $upload_iframe_src );
	}

	/** @see media_upload_form_handler() */
	public static function media_upload_form_handler() {
		check_admin_referer( 'media-form' );

		$errors = null;

		if ( isset( $_POST['send'] ) ) {
			$send_id = (int) array_key_first( $_POST['send'] );
		}

		if ( ! empty( $_POST['attachments'] ) ) {
			foreach ( $_POST['attachments'] as $attachment_id => $attachment ) {
				$post  = get_post( $attachment_id, ARRAY_A );
				$_post = $post;

				if ( ! current_user_can( 'edit_post', $attachment_id ) ) {
					continue;
				}

				if ( isset( $attachment['post_content'] ) ) {
					$post['post_content'] = $attachment['post_content'];
				}

				if ( isset( $attachment['post_title'] ) ) {
					$post['post_title'] = $attachment['post_title'];
				}

				if ( isset( $attachment['post_excerpt'] ) ) {
					$post['post_excerpt'] = $attachment['post_excerpt'];
				}

				if ( isset( $attachment['menu_order'] ) ) {
					$post['menu_order'] = $attachment['menu_order'];
				}

				if ( isset( $send_id ) && $attachment_id === $send_id ) {
					if ( isset( $attachment['post_parent'] ) ) {
						$post['post_parent'] = $attachment['post_parent'];
					}
				}

				/**
				 * Filters the attachment fields to be saved.
				 *
				 * @since 2.5.0
				 *
				 * @see wp_get_attachment_metadata()
				 *
				 * @param array $post       An array of post data.
				 * @param array $attachment An array of attachment metadata.
				 */
				$post = apply_filters( 'attachment_fields_to_save', $post, $attachment );

				if ( isset( $attachment['image_alt'] ) ) {
					$image_alt = wp_unslash( $attachment['image_alt'] );

					if ( get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) !== $image_alt ) {
						$image_alt = wp_strip_all_tags( $image_alt, true );

						// update_post_meta() expects slashed.
						update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( $image_alt ) );
					}
				}

				if ( isset( $post['errors'] ) ) {
					$errors[ $attachment_id ] = $post['errors'];
					unset( $post['errors'] );
				}

				if ( $post != $_post ) {
					wp_update_post( $post );
				}

				foreach ( get_attachment_taxonomies( $post ) as $t ) {
					if ( isset( $attachment[ $t ] ) ) {
						wp_set_object_terms( $attachment_id, array_map( 'trim', preg_split( '/,+/', $attachment[ $t ] ) ), $t, false );
					}
				}
			}
		}

		if ( isset( $_POST['insert-gallery'] ) || isset( $_POST['update-gallery'] ) ) {
			wp_print_inline_script_tag(
				<<<'JS'
				( window.dialogArguments || opener || parent || top ).tb_remove();
			JS
			);

			exit;
		}

		if ( isset( $send_id ) ) {
			$attachment = wp_unslash( $_POST['attachments'][ $send_id ] );
			$html       = $attachment['post_title'] ?? '';

			if ( ! empty( $attachment['url'] ) ) {
				$rel = '';

				if ( str_contains( $attachment['url'], 'attachment_id' ) || get_attachment_link( $send_id ) === $attachment['url'] ) {
					$rel = " rel='attachment wp-att-" . esc_attr( $send_id ) . "'";
				}

				$html = "<a href='{$attachment['url']}'$rel>$html</a>";
			}

			/**
			 * Filters the HTML markup for a media item sent to the editor.
			 *
			 * @since 2.5.0
			 *
			 * @see wp_get_attachment_metadata()
			 *
			 * @param string $html       HTML markup for a media item sent to the editor.
			 * @param int    $send_id    The first key from the $_POST['send'] data.
			 * @param array  $attachment Array of attachment metadata.
			 */
			$html = apply_filters( 'media_send_to_editor', $html, $send_id, $attachment );

			media_send_to_editor( $html );
		}

		return $errors;
	}

	/** @see wp_media_upload_handler() */
	public static function wp_media_upload_handler() {
		$errors = array();
		$id     = 0;

		if ( isset( $_POST['html-upload'] ) && ! empty( $_FILES ) ) {
			check_admin_referer( 'media-form' );
			// Upload File button was clicked.
			$id = media_handle_upload( 'async-upload', $_REQUEST['post_id'] );
			unset( $_FILES );

			if ( is_wp_error( $id ) ) {
				$errors['upload_error'] = $id;
				$id                     = false;
			}
		}

		if ( ! empty( $_POST['insertonlybutton'] ) ) {
			$src = $_POST['src'];

			if ( ! empty( $src ) && ! strpos( $src, '://' ) ) {
				$src = "http://$src";
			}

			if ( isset( $_POST['media_type'] ) && 'image' !== $_POST['media_type'] ) {
				$title = esc_html( wp_unslash( $_POST['title'] ) );
				if ( empty( $title ) ) {
					$title = esc_html( wp_basename( $src ) );
				}

				if ( $title && $src ) {
					$html = "<a href='" . esc_url( $src ) . "'>$title</a>";
				}

				$type = 'file';
				$ext  = preg_replace( '/^.+?\.([^.]+)$/', '$1', $src );

				if ( $ext ) {
					$ext_type = wp_ext2type( $ext );
					if ( 'audio' === $ext_type || 'video' === $ext_type ) {
						$type = $ext_type;
					}
				}

				/**
				 * Filters the URL sent to the editor for a specific media type.
				 *
				 * The dynamic portion of the hook name, `$type`, refers to the type
				 * of media being sent.
				 *
				 * Possible hook names include:
				 *
				 *  - `audio_send_to_editor_url`
				 *  - `file_send_to_editor_url`
				 *  - `video_send_to_editor_url`
				 *
				 * @since 3.3.0
				 *
				 * @param string $html  HTML markup sent to the editor.
				 * @param string $src   Media source URL.
				 * @param string $title Media title.
				 */
				$html = apply_filters( "{$type}_send_to_editor_url", $html, sanitize_url( $src ), $title );
			} else {
				$align = '';
				$alt   = esc_attr( wp_unslash( $_POST['alt'] ) );

				if ( isset( $_POST['align'] ) ) {
					$align = esc_attr( wp_unslash( $_POST['align'] ) );
					$class = " class='align$align'";
				}

				if ( ! empty( $src ) ) {
					$html = "<img src='" . esc_url( $src ) . "' alt='$alt'$class />";
				}

				/**
				 * Filters the image URL sent to the editor.
				 *
				 * @since 2.8.0
				 *
				 * @param string $html  HTML markup sent to the editor for an image.
				 * @param string $src   Image source URL.
				 * @param string $alt   Image alternate, or alt, text.
				 * @param string $align The image alignment. Default 'alignnone'. Possible values include
				 *                      'alignleft', 'aligncenter', 'alignright', 'alignnone'.
				 */
				$html = apply_filters( 'image_send_to_editor_url', $html, sanitize_url( $src ), $alt, $align );
			}

			media_send_to_editor( $html );
		}

		if ( isset( $_POST['save'] ) ) {
			$errors['upload_notice'] = __( 'Saved.' );
			wp_enqueue_script( 'admin-gallery' );

			return wp_iframe( 'media_upload_gallery_form', $errors );

		} elseif ( ! empty( $_POST ) ) {
			$return = media_upload_form_handler();

			if ( is_string( $return ) ) {
				return $return;
			}

			if ( is_array( $return ) ) {
				$errors = $return;
			}
		}

		if ( isset( $_GET['tab'] ) && 'type_url' === $_GET['tab'] ) {
			$type = 'image';

			if ( isset( $_GET['type'] ) && in_array( $_GET['type'], array( 'video', 'audio', 'file' ), true ) ) {
				$type = $_GET['type'];
			}

			return wp_iframe( 'media_upload_type_url_form', $type, $errors, $id );
		}

		return wp_iframe( 'media_upload_type_form', 'image', $errors, $id );
	}

	/** @see media_sideload_image() */
	public static function media_sideload_image( $file, $post_id = 0, $desc = null, $return_type = 'html' ) {
		if ( ! empty( $file ) ) {

			$allowed_extensions = array( 'jpg', 'jpeg', 'jpe', 'png', 'gif', 'webp' );

			/**
			 * Filters the list of allowed file extensions when sideloading an image from a URL.
			 *
			 * The default allowed extensions are:
			 *
			 *  - `jpg`
			 *  - `jpeg`
			 *  - `jpe`
			 *  - `png`
			 *  - `gif`
			 *  - `webp`
			 *
			 * @since 5.6.0
			 * @since 5.8.0 Added 'webp' to the default list of allowed file extensions.
			 *
			 * @param string[] $allowed_extensions Array of allowed file extensions.
			 * @param string   $file               The URL of the image to download.
			 */
			$allowed_extensions = apply_filters( 'image_sideload_extensions', $allowed_extensions, $file );
			$allowed_extensions = array_map( 'preg_quote', $allowed_extensions );

			// Set variables for storage, fix file filename for query strings.
			preg_match( '/[^\?]+\.(' . implode( '|', $allowed_extensions ) . ')\b/i', $file, $matches );

			if ( ! $matches ) {
				return new WP_Error( 'image_sideload_failed', __( 'Invalid image URL.' ) );
			}

			$file_array         = array();
			$file_array['name'] = wp_basename( $matches[0] );

			// Download file to temp location.
			$file_array['tmp_name'] = download_url( $file );

			// If error storing temporarily, return the error.
			if ( is_wp_error( $file_array['tmp_name'] ) ) {
				return $file_array['tmp_name'];
			}

			// Do the validation and storage stuff.
			$id = media_handle_sideload( $file_array, $post_id, $desc );

			// If error storing permanently, unlink.
			if ( is_wp_error( $id ) ) {
				@unlink( $file_array['tmp_name'] );
				return $id;
			}

			// Store the original attachment source in meta.
			add_post_meta( $id, '_source_url', $file );

			// If attachment ID was requested, return it.
			if ( 'id' === $return_type ) {
				return $id;
			}

			$src = wp_get_attachment_url( $id );
		}

		// Finally, check to make sure the file has been saved, then return the HTML.
		if ( ! empty( $src ) ) {
			if ( 'src' === $return_type ) {
				return $src;
			}

			$alt  = isset( $desc ) ? esc_attr( $desc ) : '';
			$html = "<img src='$src' alt='$alt' />";

			return $html;
		} else {
			return new WP_Error( 'image_sideload_failed' );
		}
	}

	/** @see media_upload_gallery() */
	public static function media_upload_gallery() {
		$errors = array();

		if ( ! empty( $_POST ) ) {
			$return = media_upload_form_handler();

			if ( is_string( $return ) ) {
				return $return;
			}

			if ( is_array( $return ) ) {
				$errors = $return;
			}
		}

		wp_enqueue_script( 'admin-gallery' );
		return wp_iframe( 'media_upload_gallery_form', $errors );
	}

	/** @see media_upload_library() */
	public static function media_upload_library() {
		$errors = array();

		if ( ! empty( $_POST ) ) {
			$return = media_upload_form_handler();

			if ( is_string( $return ) ) {
				return $return;
			}
			if ( is_array( $return ) ) {
				$errors = $return;
			}
		}

		return wp_iframe( 'media_upload_library_form', $errors );
	}

	/** @see image_align_input_fields() */
	public static function image_align_input_fields( $post, $checked = '' ) {

		if ( empty( $checked ) ) {
			$checked = get_user_setting( 'align', 'none' );
		}

		$alignments = array(
			'none'   => __( 'None' ),
			'left'   => __( 'Left' ),
			'center' => __( 'Center' ),
			'right'  => __( 'Right' ),
		);

		if ( ! array_key_exists( (string) $checked, $alignments ) ) {
			$checked = 'none';
		}

		$output = array();

		foreach ( $alignments as $name => $label ) {
			$name     = esc_attr( $name );
			$output[] = "<input type='radio' name='attachments[{$post->ID}][align]' id='image-align-{$name}-{$post->ID}' value='$name'" .
				( $checked === $name ? " checked='checked'" : '' ) .
				" /><label for='image-align-{$name}-{$post->ID}' class='align image-align-{$name}-label'>$label</label>";
		}

		return implode( "\n", $output );
	}

	/** @see image_size_input_fields() */
	public static function image_size_input_fields( $post, $check = '' ) {
		/**
		 * Filters the names and labels of the default image sizes.
		 *
		 * @since 3.3.0
		 *
		 * @param string[] $size_names Array of image size labels keyed by their name. Default values
		 *                             include 'Thumbnail', 'Medium', 'Large', and 'Full Size'.
		 */
		$size_names = apply_filters(
			'image_size_names_choose',
			array(
				'thumbnail' => __( 'Thumbnail' ),
				'medium'    => __( 'Medium' ),
				'large'     => __( 'Large' ),
				'full'      => __( 'Full Size' ),
			)
		);

		if ( empty( $check ) ) {
			$check = get_user_setting( 'imgsize', 'medium' );
		}

		$output = array();

		foreach ( $size_names as $size => $label ) {
			$downsize = image_downsize( $post->ID, $size );
			$checked  = '';

			// Is this size selectable?
			$enabled = ( $downsize[3] || 'full' === $size );
			$css_id  = "image-size-{$size}-{$post->ID}";

			// If this size is the default but that's not available, don't select it.
			if ( $size === $check ) {
				if ( $enabled ) {
					$checked = " checked='checked'";
				} else {
					$check = '';
				}
			} elseif ( ! $check && $enabled && 'thumbnail' !== $size ) {
				/*
				 * If $check is not enabled, default to the first available size
				 * that's bigger than a thumbnail.
				 */
				$check   = $size;
				$checked = " checked='checked'";
			}

			$html = "<div class='image-size-item'><input type='radio' " . disabled( $enabled, false, false ) . "name='attachments[$post->ID][image-size]' id='{$css_id}' value='{$size}'$checked />";

			$html .= "<label for='{$css_id}'>$label</label>";

			// Only show the dimensions if that choice is available.
			if ( $enabled ) {
				$html .= " <label for='{$css_id}' class='help'>" . sprintf( '(%d&nbsp;&times;&nbsp;%d)', $downsize[1], $downsize[2] ) . '</label>';
			}
			$html .= '</div>';

			$output[] = $html;
		}

		return array(
			'label' => __( 'Size' ),
			'input' => 'html',
			'html'  => implode( "\n", $output ),
		);
	}

	/** @see image_link_input_fields() */
	public static function image_link_input_fields( $post, $url_type = '' ) {

		$file = wp_get_attachment_url( $post->ID );
		$link = get_attachment_link( $post->ID );

		if ( empty( $url_type ) ) {
			$url_type = get_user_setting( 'urlbutton', 'post' );
		}

		$url = '';

		if ( 'file' === $url_type ) {
			$url = $file;
		} elseif ( 'post' === $url_type ) {
			$url = $link;
		}

		return "
	<input type='text' class='text urlfield' name='attachments[$post->ID][url]' value='" . esc_attr( $url ) . "' /><br />
	<button type='button' class='button urlnone' data-link-url=''>" . __( 'None' ) . "</button>
	<button type='button' class='button urlfile' data-link-url='" . esc_url( $file ) . "'>" . __( 'File URL' ) . "</button>
	<button type='button' class='button urlpost' data-link-url='" . esc_url( $link ) . "'>" . __( 'Attachment Post URL' ) . '</button>
';
	}

	/** @see wp_caption_input_textarea() */
	public static function wp_caption_input_textarea( $edit_post ) {
		// Post data is already escaped.
		$name = "attachments[{$edit_post->ID}][post_excerpt]";

		return '<textarea name="' . $name . '" id="' . $name . '">' . $edit_post->post_excerpt . '</textarea>';
	}

	/** @see image_attachment_fields_to_edit() */
	public static function image_attachment_fields_to_edit( $form_fields, $post ) {
		return $form_fields;
	}

	/** @see media_single_attachment_fields_to_edit() */
	public static function media_single_attachment_fields_to_edit( $form_fields, $post ) {
		unset( $form_fields['url'], $form_fields['align'], $form_fields['image-size'] );
		return $form_fields;
	}

	/** @see media_post_single_attachment_fields_to_edit() */
	public static function media_post_single_attachment_fields_to_edit( $form_fields, $post ) {
		unset( $form_fields['image_url'] );
		return $form_fields;
	}

	/** @see image_media_send_to_editor() */
	public static function image_media_send_to_editor( $html, $attachment_id, $attachment ) {
		$post = get_post( $attachment_id );

		if ( str_starts_with( $post->post_mime_type, 'image' ) ) {
			$url   = $attachment['url'];
			$align = ! empty( $attachment['align'] ) ? $attachment['align'] : 'none';
			$size  = ! empty( $attachment['image-size'] ) ? $attachment['image-size'] : 'medium';
			$alt   = ! empty( $attachment['image_alt'] ) ? $attachment['image_alt'] : '';
			$rel   = ( str_contains( $url, 'attachment_id' ) || get_attachment_link( $attachment_id ) === $url );

			return get_image_send_to_editor( $attachment_id, $attachment['post_excerpt'], $attachment['post_title'], $align, $url, $rel, $size, $alt );
		}

		return $html;
	}

	/** @see get_attachment_fields_to_edit() */
	public static function get_attachment_fields_to_edit( $post, $errors = null ) {
		if ( is_int( $post ) ) {
			$post = get_post( $post );
		}

		if ( is_array( $post ) ) {
			$post = new WP_Post( (object) $post );
		}

		$image_url = wp_get_attachment_url( $post->ID );

		$edit_post = sanitize_post( $post, 'edit' );

		$form_fields = array(
			'post_title'   => array(
				'label' => __( 'Title' ),
				'value' => $edit_post->post_title,
			),
			'image_alt'    => array(),
			'post_excerpt' => array(
				'label' => __( 'Caption' ),
				'input' => 'html',
				'html'  => wp_caption_input_textarea( $edit_post ),
			),
			'post_content' => array(
				'label' => __( 'Description' ),
				'value' => $edit_post->post_content,
				'input' => 'textarea',
			),
			'url'          => array(
				'label' => __( 'Link URL' ),
				'input' => 'html',
				'html'  => image_link_input_fields( $post, get_option( 'image_default_link_type' ) ),
				'helps' => __( 'Enter a link URL or click above for presets.' ),
			),
			'menu_order'   => array(
				'label' => __( 'Order' ),
				'value' => $edit_post->menu_order,
			),
			'image_url'    => array(
				'label' => __( 'File URL' ),
				'input' => 'html',
				'html'  => "<input type='text' class='text urlfield' readonly='readonly' name='attachments[$post->ID][url]' value='" . esc_attr( $image_url ) . "' /><br />",
				'value' => wp_get_attachment_url( $post->ID ),
				'helps' => __( 'Location of the uploaded file.' ),
			),
		);

		foreach ( get_attachment_taxonomies( $post ) as $taxonomy ) {
			$t = (array) get_taxonomy( $taxonomy );

			if ( ! $t['public'] || ! $t['show_ui'] ) {
				continue;
			}

			if ( empty( $t['label'] ) ) {
				$t['label'] = $taxonomy;
			}

			if ( empty( $t['args'] ) ) {
				$t['args'] = array();
			}

			$terms = get_object_term_cache( $post->ID, $taxonomy );

			if ( false === $terms ) {
				$terms = wp_get_object_terms( $post->ID, $taxonomy, $t['args'] );
			}

			$values = array();

			foreach ( $terms as $term ) {
				$values[] = $term->slug;
			}

			$t['value'] = implode( ', ', $values );

			$form_fields[ $taxonomy ] = $t;
		}

		/*
		 * Merge default fields with their errors, so any key passed with the error
		 * (e.g. 'error', 'helps', 'value') will replace the default.
		 * The recursive merge is easily traversed with array casting:
		 * foreach ( (array) $things as $thing )
		 */
		$form_fields = array_merge_recursive( $form_fields, (array) $errors );

		// This was formerly in image_attachment_fields_to_edit().
		if ( str_starts_with( $post->post_mime_type, 'image' ) ) {
			$alt = get_post_meta( $post->ID, '_wp_attachment_image_alt', true );

			if ( empty( $alt ) ) {
				$alt = '';
			}

			$form_fields['post_title']['required'] = true;

			$form_fields['image_alt'] = array(
				'value' => $alt,
				'label' => __( 'Alternative Text' ),
				'helps' => __( 'Alt text for the image, e.g. &#8220;The Mona Lisa&#8221;' ),
			);

			$form_fields['align'] = array(
				'label' => __( 'Alignment' ),
				'input' => 'html',
				'html'  => image_align_input_fields( $post, get_option( 'image_default_align' ) ),
			);

			$form_fields['image-size'] = image_size_input_fields( $post, get_option( 'image_default_size', 'medium' ) );

		} else {
			unset( $form_fields['image_alt'] );
		}

		/**
		 * Filters the attachment fields to edit.
		 *
		 * @since 2.5.0
		 *
		 * @param array   $form_fields An array of attachment form fields.
		 * @param WP_Post $post        The WP_Post attachment object.
		 */
		$form_fields = apply_filters( 'attachment_fields_to_edit', $form_fields, $post );

		return $form_fields;
	}

	/** @see get_media_items() */
	public static function get_media_items( $post_id, $errors ) {
		$attachments = array();

		if ( $post_id ) {
			$post = get_post( $post_id );

			if ( $post && 'attachment' === $post->post_type ) {
				$attachments = array( $post->ID => $post );
			} else {
				$attachments = get_children(
					array(
						'post_parent' => $post_id,
						'post_type'   => 'attachment',
						'orderby'     => 'menu_order ASC, ID',
						'order'       => 'DESC',
					)
				);
			}
		} else {
			if ( is_array( $GLOBALS['wp_the_query']->posts ) ) {
				foreach ( $GLOBALS['wp_the_query']->posts as $attachment ) {
					$attachments[ $attachment->ID ] = $attachment;
				}
			}
		}

		$output = '';
		foreach ( (array) $attachments as $id => $attachment ) {
			if ( 'trash' === $attachment->post_status ) {
				continue;
			}

			$item = get_media_item( $id, array( 'errors' => $errors[ $id ] ?? null ) );

			if ( $item ) {
				$output .= "\n<div id='media-item-$id' class='media-item child-of-$attachment->post_parent preloaded'><div class='progress hidden'><div class='bar'></div></div><div id='media-upload-error-$id' class='hidden'></div><div class='filename hidden'></div>$item\n</div>";
			}
		}

		return $output;
	}

	/** @see get_media_item() */
	public static function get_media_item( $attachment_id, $args = null ) {
		global $redir_tab;

		$thumb_url     = false;
		$attachment_id = (int) $attachment_id;

		if ( $attachment_id ) {
			$thumb_url = wp_get_attachment_image_src( $attachment_id, 'thumbnail', true );

			if ( $thumb_url ) {
				$thumb_url = $thumb_url[0];
			}
		}

		$post            = get_post( $attachment_id );
		$current_post_id = ! empty( $_GET['post_id'] ) ? (int) $_GET['post_id'] : 0;

		$default_args = array(
			'errors'     => null,
			'send'       => $current_post_id ? post_type_supports( get_post_type( $current_post_id ), 'editor' ) : true,
			'delete'     => true,
			'toggle'     => true,
			'show_title' => true,
		);

		$parsed_args = wp_parse_args( $args, $default_args );

		/**
		 * Filters the arguments used to retrieve an image for the edit image form.
		 *
		 * @since 3.1.0
		 *
		 * @see get_media_item
		 *
		 * @param array $parsed_args An array of arguments.
		 */
		$parsed_args = apply_filters( 'get_media_item_args', $parsed_args );

		$toggle_on  = __( 'Show' );
		$toggle_off = __( 'Hide' );

		$file     = get_attached_file( $post->ID );
		$filename = esc_html( wp_basename( $file ) );
		$title    = esc_attr( $post->post_title );

		$post_mime_types = get_post_mime_types();
		$matched_types   = wp_match_mime_types( array_keys( $post_mime_types ), $post->post_mime_type );
		$type            = array_key_first( $matched_types ) ?? '';
		$type_html       = "<input type='hidden' id='type-of-$attachment_id' value='" . esc_attr( $type ) . "' />";

		$form_fields = get_attachment_fields_to_edit( $post, $parsed_args['errors'] );

		if ( $parsed_args['toggle'] ) {
			$class        = empty( $parsed_args['errors'] ) ? 'startclosed' : 'startopen';
			$toggle_links = "
		<a class='toggle describe-toggle-on' href='#'>$toggle_on</a>
		<a class='toggle describe-toggle-off' href='#'>$toggle_off</a>";
		} else {
			$class        = '';
			$toggle_links = '';
		}

		$display_title = ( ! empty( $title ) ) ? $title : $filename; // $title shouldn't ever be empty, but just in case.
		$display_title = $parsed_args['show_title'] ? "<div class='filename new'><span class='title'>" . wp_html_excerpt( $display_title, 60, '&hellip;' ) . '</span></div>' : '';

		$gallery = ( ( isset( $_REQUEST['tab'] ) && 'gallery' === $_REQUEST['tab'] ) || ( isset( $redir_tab ) && 'gallery' === $redir_tab ) );
		$order   = '';

		foreach ( $form_fields as $key => $val ) {
			if ( 'menu_order' === $key ) {
				if ( $gallery ) {
					$order = "<div class='menu_order'> <input class='menu_order_input' type='text' id='attachments[$attachment_id][menu_order]' name='attachments[$attachment_id][menu_order]' value='" . esc_attr( $val['value'] ) . "' /></div>";
				} else {
					$order = "<input type='hidden' name='attachments[$attachment_id][menu_order]' value='" . esc_attr( $val['value'] ) . "' />";
				}

				unset( $form_fields['menu_order'] );
				break;
			}
		}

		$media_dims = '';
		$meta       = wp_get_attachment_metadata( $post->ID );

		if ( isset( $meta['width'], $meta['height'] ) ) {
			/* translators: 1: A number of pixels wide, 2: A number of pixels tall. */
			$media_dims .= "<span id='media-dims-$post->ID'>" . sprintf( __( '%1$s by %2$s pixels' ), $meta['width'], $meta['height'] ) . '</span>';
		}

		/**
		 * Filters the media metadata.
		 *
		 * @since 2.5.0
		 *
		 * @param string  $media_dims The HTML markup containing the media dimensions.
		 * @param WP_Post $post       The WP_Post attachment object.
		 */
		$media_dims = apply_filters( 'media_meta', $media_dims, $post );

		$image_edit_button = '';

		if ( wp_attachment_is_image( $post->ID ) && wp_image_editor_supports( array( 'mime_type' => $post->post_mime_type ) ) ) {
			$nonce             = wp_create_nonce( "image_editor-$post->ID" );
			$image_edit_button = "<input type='button' id='imgedit-open-btn-$post->ID' onclick='imageEdit.open( $post->ID, \"$nonce\" )' class='button' value='" . esc_attr__( 'Edit Image' ) . "' /> <span class='spinner'></span>";
		}

		$attachment_url = get_permalink( $attachment_id );

		$item = "
		$type_html
		$toggle_links
		$order
		$display_title
		<table class='slidetoggle describe $class'>
			<thead class='media-item-info' id='media-head-$post->ID'>
			<tr>
			<td class='A1B1' id='thumbnail-head-$post->ID'>
			<p><a href='$attachment_url' target='_blank'><img class='thumbnail' src='$thumb_url' alt='' /></a></p>
			<p>$image_edit_button</p>
			</td>
			<td>
			<p><strong>" . __( 'File name:' ) . "</strong> $filename</p>
			<p><strong>" . __( 'File type:' ) . "</strong> $post->post_mime_type</p>
			<p><strong>" . __( 'Upload date:' ) . '</strong> ' . mysql2date( __( 'F j, Y' ), $post->post_date ) . '</p>';

		if ( ! empty( $media_dims ) ) {
			$item .= '<p><strong>' . __( 'Dimensions:' ) . "</strong> $media_dims</p>\n";
		}

		$item .= "</td></tr>\n";

		$item .= "
		</thead>
		<tbody>
		<tr><td colspan='2' class='imgedit-response' id='imgedit-response-$post->ID'></td></tr>\n
		<tr><td style='display:none' colspan='2' class='image-editor' id='image-editor-$post->ID'></td></tr>\n
		<tr><td colspan='2'><p class='media-types media-types-required-info'>" .
				wp_required_field_message() .
			"</p></td></tr>\n";

		$defaults = array(
			'input'      => 'text',
			'required'   => false,
			'value'      => '',
			'extra_rows' => array(),
		);

		if ( $parsed_args['send'] ) {
			$parsed_args['send'] = get_submit_button( __( 'Insert into Post' ), '', "send[$attachment_id]", false );
		}

		$delete = empty( $parsed_args['delete'] ) ? '' : $parsed_args['delete'];
		if ( $delete && current_user_can( 'delete_post', $attachment_id ) ) {
			if ( ! EMPTY_TRASH_DAYS ) {
				$delete = "<a href='" . wp_nonce_url( "post.php?action=delete&amp;post=$attachment_id", 'delete-post_' . $attachment_id ) . "' id='del[$attachment_id]' class='delete-permanently'>" . __( 'Delete Permanently' ) . '</a>';
			} elseif ( ! MEDIA_TRASH ) {
				$delete = "<a href='#' class='del-link' onclick=\"document.getElementById('del_attachment_$attachment_id').style.display='block';return false;\">" . __( 'Delete' ) . "</a>
				<div id='del_attachment_$attachment_id' class='del-attachment' style='display:none;'>" .
					/* translators: %s: File name. */
					'<p>' . sprintf( __( 'You are about to delete %s.' ), '<strong>' . $filename . '</strong>' ) . "</p>
				<a href='" . wp_nonce_url( "post.php?action=delete&amp;post=$attachment_id", 'delete-post_' . $attachment_id ) . "' id='del[$attachment_id]' class='button'>" . __( 'Continue' ) . "</a>
				<a href='#' class='button' onclick=\"this.parentNode.style.display='none';return false;\">" . __( 'Cancel' ) . '</a>
				</div>';
			} else {
				$delete = "<a href='" . wp_nonce_url( "post.php?action=trash&amp;post=$attachment_id", 'trash-post_' . $attachment_id ) . "' id='del[$attachment_id]' class='delete'>" . __( 'Move to Trash' ) . "</a>
			<a href='" . wp_nonce_url( "post.php?action=untrash&amp;post=$attachment_id", 'untrash-post_' . $attachment_id ) . "' id='undo[$attachment_id]' class='undo hidden'>" . __( 'Undo' ) . '</a>';
			}
		} else {
			$delete = '';
		}

		$thumbnail       = '';
		$calling_post_id = 0;

		if ( isset( $_GET['post_id'] ) ) {
			$calling_post_id = absint( $_GET['post_id'] );
		} elseif ( ! empty( $_POST ) ) { // Like for async-upload where $_GET['post_id'] isn't set.
			$calling_post_id = $post->post_parent;
		}

		if ( 'image' === $type && $calling_post_id
			&& current_theme_supports( 'post-thumbnails', get_post_type( $calling_post_id ) )
			&& post_type_supports( get_post_type( $calling_post_id ), 'thumbnail' )
			&& get_post_thumbnail_id( $calling_post_id ) !== $attachment_id
		) {

			$calling_post             = get_post( $calling_post_id );
			$calling_post_type_object = get_post_type_object( $calling_post->post_type );

			$ajax_nonce = wp_create_nonce( "set_post_thumbnail-$calling_post_id" );
			$thumbnail  = "<a class='wp-post-thumbnail' id='wp-post-thumbnail-" . $attachment_id . "' href='#' onclick='WPSetAsThumbnail(\"$attachment_id\", \"$ajax_nonce\");return false;'>" . esc_html( $calling_post_type_object->labels->use_featured_image ) . '</a>';
		}

		if ( ( $parsed_args['send'] || $thumbnail || $delete ) && ! isset( $form_fields['buttons'] ) ) {
			$form_fields['buttons'] = array( 'tr' => "\t\t<tr class='submit'><td></td><td class='savesend'>" . $parsed_args['send'] . " $thumbnail $delete</td></tr>\n" );
		}

		$hidden_fields = array();

		foreach ( $form_fields as $id => $field ) {
			if ( '_' === $id[0] ) {
				continue;
			}

			if ( ! empty( $field['tr'] ) ) {
				$item .= $field['tr'];
				continue;
			}

			$field = array_merge( $defaults, $field );
			$name  = "attachments[$attachment_id][$id]";

			if ( 'hidden' === $field['input'] ) {
				$hidden_fields[ $name ] = $field['value'];
				continue;
			}

			$required      = $field['required'] ? ' ' . wp_required_field_indicator() : '';
			$required_attr = $field['required'] ? ' required' : '';
			$class         = $id;
			$class        .= $field['required'] ? ' form-required' : '';

			$item .= "\t\t<tr class='$class'>\n\t\t\t<th scope='row' class='label'><label for='$name'><span class='alignleft'>{$field['label']}{$required}</span><br class='clear' /></label></th>\n\t\t\t<td class='field'>";

			if ( ! empty( $field[ $field['input'] ] ) ) {
				$item .= $field[ $field['input'] ];
			} elseif ( 'textarea' === $field['input'] ) {
				if ( 'post_content' === $id && user_can_richedit() ) {
					// Sanitize_post() skips the post_content when user_can_richedit.
					$field['value'] = htmlspecialchars( $field['value'], ENT_QUOTES );
				}
				// Post_excerpt is already escaped by sanitize_post() in get_attachment_fields_to_edit().
				$item .= "<textarea id='$name' name='$name'{$required_attr}>" . $field['value'] . '</textarea>';
			} else {
				$item .= "<input type='text' class='text' id='$name' name='$name' value='" . esc_attr( $field['value'] ) . "'{$required_attr} />";
			}

			if ( ! empty( $field['helps'] ) ) {
				$item .= "<p class='help'>" . implode( "</p>\n<p class='help'>", array_unique( (array) $field['helps'] ) ) . '</p>';
			}
			$item .= "</td>\n\t\t</tr>\n";

			$extra_rows = array();

			if ( ! empty( $field['errors'] ) ) {
				foreach ( array_unique( (array) $field['errors'] ) as $error ) {
					$extra_rows['error'][] = $error;
				}
			}

			if ( ! empty( $field['extra_rows'] ) ) {
				foreach ( $field['extra_rows'] as $class => $rows ) {
					foreach ( (array) $rows as $html ) {
						$extra_rows[ $class ][] = $html;
					}
				}
			}

			foreach ( $extra_rows as $class => $rows ) {
				foreach ( $rows as $html ) {
					$item .= "\t\t<tr><td></td><td class='$class'>$html</td></tr>\n";
				}
			}
		}

		if ( ! empty( $form_fields['_final'] ) ) {
			$item .= "\t\t<tr class='final'><td colspan='2'>{$form_fields['_final']}</td></tr>\n";
		}

		$item .= "\t</tbody>\n";
		$item .= "\t</table>\n";

		foreach ( $hidden_fields as $name => $value ) {
			$item .= "\t<input type='hidden' name='$name' id='$name' value='" . esc_attr( $value ) . "' />\n";
		}

		if ( $post->post_parent < 1 && isset( $_REQUEST['post_id'] ) ) {
			$parent      = (int) $_REQUEST['post_id'];
			$parent_name = "attachments[$attachment_id][post_parent]";
			$item       .= "\t<input type='hidden' name='$parent_name' id='$parent_name' value='$parent' />\n";
		}

		return $item;
	}

	/** @see get_compat_media_markup() */
	public static function get_compat_media_markup( $attachment_id, $args = null ) {
		$post = get_post( $attachment_id );

		$default_args = array(
			'errors'   => null,
			'in_modal' => false,
		);

		$user_can_edit = current_user_can( 'edit_post', $attachment_id );

		$args = wp_parse_args( $args, $default_args );

		/** This filter is documented in wp-admin/includes/media.php */
		$args = apply_filters( 'get_media_item_args', $args );

		$form_fields = array();

		if ( $args['in_modal'] ) {
			foreach ( get_attachment_taxonomies( $post ) as $taxonomy ) {
				$t = (array) get_taxonomy( $taxonomy );

				if ( ! $t['public'] || ! $t['show_ui'] ) {
					continue;
				}

				if ( empty( $t['label'] ) ) {
					$t['label'] = $taxonomy;
				}

				if ( empty( $t['args'] ) ) {
					$t['args'] = array();
				}

				$terms = get_object_term_cache( $post->ID, $taxonomy );

				if ( false === $terms ) {
					$terms = wp_get_object_terms( $post->ID, $taxonomy, $t['args'] );
				}

				$values = array();

				foreach ( $terms as $term ) {
					$values[] = $term->slug;
				}

				$t['value']    = implode( ', ', $values );
				$t['taxonomy'] = true;

				$form_fields[ $taxonomy ] = $t;
			}
		}

		/*
		 * Merge default fields with their errors, so any key passed with the error
		 * (e.g. 'error', 'helps', 'value') will replace the default.
		 * The recursive merge is easily traversed with array casting:
		 * foreach ( (array) $things as $thing )
		 */
		$form_fields = array_merge_recursive( $form_fields, (array) $args['errors'] );

		/** This filter is documented in wp-admin/includes/media.php */
		$form_fields = apply_filters( 'attachment_fields_to_edit', $form_fields, $post );

		unset(
			$form_fields['image-size'],
			$form_fields['align'],
			$form_fields['image_alt'],
			$form_fields['post_title'],
			$form_fields['post_excerpt'],
			$form_fields['post_content'],
			$form_fields['url'],
			$form_fields['menu_order'],
			$form_fields['image_url']
		);

		/** This filter is documented in wp-admin/includes/media.php */
		$media_meta = apply_filters( 'media_meta', '', $post );

		$defaults = array(
			'input'         => 'text',
			'required'      => false,
			'value'         => '',
			'extra_rows'    => array(),
			'show_in_edit'  => true,
			'show_in_modal' => true,
		);

		$hidden_fields = array();

		$item = '';

		foreach ( $form_fields as $id => $field ) {
			if ( '_' === $id[0] ) {
				continue;
			}

			$name    = "attachments[$attachment_id][$id]";
			$id_attr = "attachments-$attachment_id-$id";

			if ( ! empty( $field['tr'] ) ) {
				$item .= $field['tr'];
				continue;
			}

			$field = array_merge( $defaults, $field );

			if ( ( ! $field['show_in_edit'] && ! $args['in_modal'] ) || ( ! $field['show_in_modal'] && $args['in_modal'] ) ) {
				continue;
			}

			if ( 'hidden' === $field['input'] ) {
				$hidden_fields[ $name ] = $field['value'];
				continue;
			}

			$readonly      = ! $user_can_edit && ! empty( $field['taxonomy'] ) ? " readonly='readonly' " : '';
			$required      = $field['required'] ? ' ' . wp_required_field_indicator() : '';
			$required_attr = $field['required'] ? ' required' : '';
			$class         = 'compat-field-' . $id;
			$class        .= $field['required'] ? ' form-required' : '';

			$item .= "\t\t<tr class='$class'>";
			$item .= "\t\t\t<th scope='row' class='label'><label for='$id_attr'><span class='alignleft'>{$field['label']}</span>$required<br class='clear' /></label>";
			$item .= "</th>\n\t\t\t<td class='field'>";

			if ( ! empty( $field[ $field['input'] ] ) ) {
				$item .= $field[ $field['input'] ];
			} elseif ( 'textarea' === $field['input'] ) {
				if ( 'post_content' === $id && user_can_richedit() ) {
					// sanitize_post() skips the post_content when user_can_richedit.
					$field['value'] = htmlspecialchars( $field['value'], ENT_QUOTES );
				}
				$item .= "<textarea id='$id_attr' name='$name'{$required_attr}>" . $field['value'] . '</textarea>';
			} else {
				$item .= "<input type='text' class='text' id='$id_attr' name='$name' value='" . esc_attr( $field['value'] ) . "' $readonly{$required_attr} />";
			}

			if ( ! empty( $field['helps'] ) ) {
				$item .= "<p class='help'>" . implode( "</p>\n<p class='help'>", array_unique( (array) $field['helps'] ) ) . '</p>';
			}

			$item .= "</td>\n\t\t</tr>\n";

			$extra_rows = array();

			if ( ! empty( $field['errors'] ) ) {
				foreach ( array_unique( (array) $field['errors'] ) as $error ) {
					$extra_rows['error'][] = $error;
				}
			}

			if ( ! empty( $field['extra_rows'] ) ) {
				foreach ( $field['extra_rows'] as $class => $rows ) {
					foreach ( (array) $rows as $html ) {
						$extra_rows[ $class ][] = $html;
					}
				}
			}

			foreach ( $extra_rows as $class => $rows ) {
				foreach ( $rows as $html ) {
					$item .= "\t\t<tr><td></td><td class='$class'>$html</td></tr>\n";
				}
			}
		}

		if ( ! empty( $form_fields['_final'] ) ) {
			$item .= "\t\t<tr class='final'><td colspan='2'>{$form_fields['_final']}</td></tr>\n";
		}

		if ( $item ) {
			$item = '<p class="media-types media-types-required-info">' .
				wp_required_field_message() .
				'</p>' .
				'<table class="compat-attachment-fields">' . $item . '</table>';
		}

		foreach ( $hidden_fields as $hidden_field => $value ) {
			$item .= '<input type="hidden" name="' . esc_attr( $hidden_field ) . '" value="' . esc_attr( $value ) . '" />' . "\n";
		}

		if ( $item ) {
			$item = '<input type="hidden" name="attachments[' . $attachment_id . '][menu_order]" value="' . esc_attr( $post->menu_order ) . '" />' . $item;
		}

		return array(
			'item' => $item,
			'meta' => $media_meta,
		);
	}

	/** @see media_upload_header() */
	public static function media_upload_header() {
		$post_id = isset( $_REQUEST['post_id'] ) ? (int) $_REQUEST['post_id'] : 0;

		wp_print_inline_script_tag(
			sprintf( 'var post_id = %s;', wp_json_encode( $post_id, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) )
		);

		if ( empty( $_GET['chromeless'] ) ) {
			echo '<div id="media-upload-header">';
			the_media_upload_tabs();
			echo '</div>';
		}
	}

	/** @see wp_media_insert_url_form() */
	public static function wp_media_insert_url_form( $default_view = 'image' ) {
		/** This filter is documented in wp-admin/includes/media.php */
		if ( ! apply_filters( 'disable_captions', '' ) ) {
			$caption = '
		<tr class="image-only">
			<th scope="row" class="label">
				<label for="caption"><span class="alignleft">' . __( 'Image Caption' ) . '</span></label>
			</th>
			<td class="field"><textarea id="caption" name="caption"></textarea></td>
		</tr>';
		} else {
			$caption = '';
		}

		$default_align = get_option( 'image_default_align' );

		if ( empty( $default_align ) ) {
			$default_align = 'none';
		}

		if ( 'image' === $default_view ) {
			$view        = 'image-only';
			$table_class = '';
		} else {
			$view        = 'not-image';
			$table_class = $view;
		}

		return '
	<p class="media-types"><label><input type="radio" name="media_type" value="image" id="image-only"' . checked( 'image-only', $view, false ) . ' /> ' . __( 'Image' ) . '</label> &nbsp; &nbsp; <label><input type="radio" name="media_type" value="generic" id="not-image"' . checked( 'not-image', $view, false ) . ' /> ' . __( 'Audio, Video, or Other File' ) . '</label></p>
	<p class="media-types media-types-required-info">' .
			wp_required_field_message() .
		'</p>
	<table class="describe ' . $table_class . '"><tbody>
		<tr>
			<th scope="row" class="label" style="width:130px;">
				<label for="src"><span class="alignleft">' . __( 'URL' ) . '</span> ' . wp_required_field_indicator() . '</label>
				<span class="alignright" id="status_img"></span>
			</th>
			<td class="field"><input id="src" name="src" value="" type="text" required onblur="addExtImage.getImageData()" /></td>
		</tr>

		<tr>
			<th scope="row" class="label">
				<label for="title"><span class="alignleft">' . __( 'Title' ) . '</span> ' . wp_required_field_indicator() . '</label>
			</th>
			<td class="field"><input id="title" name="title" value="" type="text" required /></td>
		</tr>

		<tr class="not-image"><td></td><td><p class="help">' . __( 'Link text, e.g. &#8220;Ransom Demands (PDF)&#8221;' ) . '</p></td></tr>

		<tr class="image-only">
			<th scope="row" class="label">
				<label for="alt"><span class="alignleft">' . __( 'Alternative Text' ) . '</span> ' . wp_required_field_indicator() . '</label>
			</th>
			<td class="field"><input id="alt" name="alt" value="" type="text" required />
			<p class="help">' . __( 'Alt text for the image, e.g. &#8220;The Mona Lisa&#8221;' ) . '</p></td>
		</tr>
		' . $caption . '
		<tr class="align image-only">
			<th scope="row" class="label"><p><label for="align">' . __( 'Alignment' ) . '</label></p></th>
			<td class="field">
				<input name="align" id="align-none" value="none" onclick="addExtImage.align=\'align\'+this.value" type="radio"' . ( 'none' === $default_align ? ' checked="checked"' : '' ) . ' />
				<label for="align-none" class="align image-align-none-label">' . __( 'None' ) . '</label>
				<input name="align" id="align-left" value="left" onclick="addExtImage.align=\'align\'+this.value" type="radio"' . ( 'left' === $default_align ? ' checked="checked"' : '' ) . ' />
				<label for="align-left" class="align image-align-left-label">' . __( 'Left' ) . '</label>
				<input name="align" id="align-center" value="center" onclick="addExtImage.align=\'align\'+this.value" type="radio"' . ( 'center' === $default_align ? ' checked="checked"' : '' ) . ' />
				<label for="align-center" class="align image-align-center-label">' . __( 'Center' ) . '</label>
				<input name="align" id="align-right" value="right" onclick="addExtImage.align=\'align\'+this.value" type="radio"' . ( 'right' === $default_align ? ' checked="checked"' : '' ) . ' />
				<label for="align-right" class="align image-align-right-label">' . __( 'Right' ) . '</label>
			</td>
		</tr>

		<tr class="image-only">
			<th scope="row" class="label">
				<label for="url"><span class="alignleft">' . __( 'Link Image To:' ) . '</span></label>
			</th>
			<td class="field"><input id="url" name="url" value="" type="text" /><br />

			<button type="button" class="button" value="" onclick="document.forms[0].url.value=null">' . __( 'None' ) . '</button>
			<button type="button" class="button" value="" onclick="document.forms[0].url.value=document.forms[0].src.value">' . __( 'Link to image' ) . '</button>
			<p class="help">' . __( 'Enter a link URL or click above for presets.' ) . '</p></td>
		</tr>
		<tr class="image-only">
			<td></td>
			<td>
				<input type="button" class="button" id="go_button" style="color:#bbb;" onclick="addExtImage.insert()" value="' . esc_attr__( 'Insert into Post' ) . '" />
			</td>
		</tr>
		<tr class="not-image">
			<td></td>
			<td>
				' . get_submit_button( __( 'Insert into Post' ), '', 'insertonlybutton', false ) . '
			</td>
		</tr>
	</tbody></table>';
	}

	/** @see media_upload_text_after() */
	public static function media_upload_text_after() {}

	/** @see multisite_over_quota_message() */
	public static function multisite_over_quota_message() {
		echo '<p>' . sprintf(
			/* translators: %s: Allowed space allocation. */
			__( 'Sorry, you have used your space allocation of %s. Please delete some files to upload more files.' ),
			size_format( get_space_allowed() * MB_IN_BYTES )
		) . '</p>';
	}

	/** @see wp_add_id3_tag_data() */
	public static function wp_add_id3_tag_data( &$metadata, $data ) {
		foreach ( array( 'id3v2', 'id3v1' ) as $version ) {
			if ( ! empty( $data[ $version ]['comments'] ) ) {
				foreach ( $data[ $version ]['comments'] as $key => $list ) {
					if ( 'length' !== $key && ! empty( $list ) ) {
						$metadata[ $key ] = is_array( $list ) ? wp_kses_post_deep( reset( $list ) ) : wp_kses_post( $list );
						// Fix bug in byte stream analysis.
						if ( 'terms_of_use' === $key && str_starts_with( $metadata[ $key ], 'yright notice.' ) ) {
							$metadata[ $key ] = 'Cop' . $metadata[ $key ];
						}
					}
				}
				break;
			}
		}

		if ( ! empty( $data['id3v2']['APIC'] ) ) {
			$image = reset( $data['id3v2']['APIC'] );
			if ( ! empty( $image['data'] ) ) {
				$metadata['image'] = array(
					'data'   => $image['data'],
					'mime'   => $image['image_mime'],
					'width'  => $image['image_width'],
					'height' => $image['image_height'],
				);
			}
		} elseif ( ! empty( $data['comments']['picture'] ) ) {
			$image = reset( $data['comments']['picture'] );
			if ( ! empty( $image['data'] ) ) {
				$metadata['image'] = array(
					'data' => $image['data'],
					'mime' => $image['image_mime'],
				);
			}
		}
	}

	/** @see wp_get_media_creation_timestamp() */
	public static function wp_get_media_creation_timestamp( $metadata ) {
		$creation_date = false;

		if ( empty( $metadata['fileformat'] ) ) {
			return $creation_date;
		}

		switch ( $metadata['fileformat'] ) {
			case 'asf':
				if ( isset( $metadata['asf']['file_properties_object']['creation_date_unix'] ) ) {
					$creation_date = (int) $metadata['asf']['file_properties_object']['creation_date_unix'];
				}
				break;

			case 'matroska':
			case 'webm':
				if ( isset( $metadata['matroska']['comments']['creation_time'][0] ) ) {
					$creation_date = strtotime( $metadata['matroska']['comments']['creation_time'][0] );
				} elseif ( isset( $metadata['matroska']['info'][0]['DateUTC_unix'] ) ) {
					$creation_date = (int) $metadata['matroska']['info'][0]['DateUTC_unix'];
				}
				break;

			case 'quicktime':
			case 'mp4':
				if ( isset( $metadata['quicktime']['moov']['subatoms'][0]['creation_time_unix'] ) ) {
					$creation_date = (int) $metadata['quicktime']['moov']['subatoms'][0]['creation_time_unix'];
				}
				break;
		}

		return $creation_date;
	}

	/** @see wp_media_attach_action() */
	public static function wp_media_attach_action( $parent_id, $action = 'attach' ) {
		global $wpdb;

		if ( ! $parent_id ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $parent_id ) ) {
			wp_die( __( 'Sorry, you are not allowed to edit this post.' ) );
		}

		$ids = array();

		foreach ( (array) $_REQUEST['media'] as $attachment_id ) {
			$attachment_id = (int) $attachment_id;

			if ( ! current_user_can( 'edit_post', $attachment_id ) ) {
				continue;
			}

			$ids[] = $attachment_id;
		}

		if ( ! empty( $ids ) ) {
			$ids_string = implode( ',', $ids );

			if ( 'attach' === $action ) {
				$result = $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->posts SET post_parent = %d WHERE post_type = 'attachment' AND ID IN ( $ids_string )", $parent_id ) );
			} else {
				$result = $wpdb->query( "UPDATE $wpdb->posts SET post_parent = 0 WHERE post_type = 'attachment' AND ID IN ( $ids_string )" );
			}
		}

		if ( isset( $result ) ) {
			foreach ( $ids as $attachment_id ) {
				/**
				 * Fires when media is attached or detached from a post.
				 *
				 * @since 5.5.0
				 *
				 * @param string $action        Attach/detach action. Accepts 'attach' or 'detach'.
				 * @param int    $attachment_id The attachment ID.
				 * @param int    $parent_id     Attachment parent ID.
				 */
				do_action( 'wp_media_attach_action', $action, $attachment_id, $parent_id );

				clean_attachment_cache( $attachment_id );
			}

			$location = 'upload.php';
			$referer  = wp_get_referer();

			if ( $referer ) {
				if ( str_contains( $referer, 'upload.php' ) ) {
					$location = remove_query_arg( array( 'attached', 'detach' ), $referer );
				}
			}

			$key      = 'attach' === $action ? 'attached' : 'detach';
			$location = add_query_arg( array( $key => $result ), $location );

			wp_redirect( $location );
			exit;
		}
	}
}
