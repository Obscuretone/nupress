<?php
/**
 * Implements functions declared in media.php.
 *
 * @package WordPress
 */

class WP_Media_Functions {
	/** @see wp_get_additional_image_sizes() */
	public static function wp_get_additional_image_sizes() {
		global $_wp_additional_image_sizes;

		if ( ! $_wp_additional_image_sizes ) {
			$_wp_additional_image_sizes = array();
		}

		return $_wp_additional_image_sizes;
	}

	/** @see image_constrain_size_for_editor() */
	public static function image_constrain_size_for_editor( $width, $height, $size = 'medium', $context = null ) {
		global $content_width;

		$_wp_additional_image_sizes = WP_Media_Functions::wp_get_additional_image_sizes();

		if ( ! $context ) {
			$context = WP_Load_Functions::is_admin() ? 'edit' : 'display';
		}

		if ( is_array( $size ) ) {
			$max_width  = $size[0];
			$max_height = $size[1];
		} elseif ( 'thumb' === $size || 'thumbnail' === $size ) {
			$max_width  = (int) WP_Option_Functions::get_option( 'thumbnail_size_w' );
			$max_height = (int) WP_Option_Functions::get_option( 'thumbnail_size_h' );
			// Last chance thumbnail size defaults.
			if ( ! $max_width && ! $max_height ) {
				$max_width  = 128;
				$max_height = 96;
			}
		} elseif ( 'medium' === $size ) {
			$max_width  = (int) WP_Option_Functions::get_option( 'medium_size_w' );
			$max_height = (int) WP_Option_Functions::get_option( 'medium_size_h' );

		} elseif ( 'medium_large' === $size ) {
			$max_width  = (int) WP_Option_Functions::get_option( 'medium_large_size_w' );
			$max_height = (int) WP_Option_Functions::get_option( 'medium_large_size_h' );

			if ( (int) $content_width > 0 ) {
				$max_width = min( (int) $content_width, $max_width );
			}
		} elseif ( 'large' === $size ) {
			/*
			 * We're inserting a large size image into the editor. If it's a really
			 * big image we'll scale it down to fit reasonably within the editor
			 * itself, and within the theme's content width if it's known. The user
			 * can resize it in the editor if they wish.
			 */
			$max_width  = (int) WP_Option_Functions::get_option( 'large_size_w' );
			$max_height = (int) WP_Option_Functions::get_option( 'large_size_h' );

			if ( (int) $content_width > 0 ) {
				$max_width = min( (int) $content_width, $max_width );
			}
		} elseif ( ( is_string( $size ) || is_int( $size ) ) && isset( $_wp_additional_image_sizes[ $size ] ) ) {
			$max_width  = (int) $_wp_additional_image_sizes[ $size ]['width'];
			$max_height = (int) $_wp_additional_image_sizes[ $size ]['height'];
			// Only in admin. Assume that theme authors know what they're doing.
			if ( (int) $content_width > 0 && 'edit' === $context ) {
				$max_width = min( (int) $content_width, $max_width );
			}
		} else { // $size === 'full' has no constraint.
			$max_width  = $width;
			$max_height = $height;
		}

		/**
		 * Filters the maximum image size dimensions for the editor.
		 *
		 * @since 2.5.0
		 *
		 * @param int[]        $max_image_size {
		 *     An array of width and height values.
		 *
		 *     @type int $0 The maximum width in pixels.
		 *     @type int $1 The maximum height in pixels.
		 * }
		 * @param string|int[] $size     Requested image size. Can be any registered image size name, or
		 *                               an array of width and height values in pixels (in that order).
		 * @param string       $context  The context the image is being resized for.
		 *                               Possible values are 'display' (like in a theme)
		 *                               or 'edit' (like inserting into an editor).
		 */
		list( $max_width, $max_height ) = apply_filters( 'editor_max_image_size', array( $max_width, $max_height ), $size, $context );

		return WP_Media_Functions::wp_constrain_dimensions( $width, $height, $max_width, $max_height );
	}

	/** @see image_hwstring() */
	public static function image_hwstring( $width, $height ) {
		$out = '';
		if ( $width ) {
			$out .= 'width="' . (int) $width . '" ';
		}
		if ( $height ) {
			$out .= 'height="' . (int) $height . '" ';
		}
		return $out;
	}

	/** @see image_downsize() */
	public static function image_downsize( $id, $size = 'medium' ) {
		$is_image = WP_Post_Functions::wp_attachment_is_image( $id );

		/**
		 * Filters whether to preempt the output of image_downsize().
		 *
		 * Returning a truthy value from the filter will effectively short-circuit
		 * down-sizing the image, returning that value instead.
		 *
		 * @since 2.5.0
		 *
		 * @param bool|array   $downsize Whether to short-circuit the image downsize.
		 * @param int          $id       Attachment ID for image.
		 * @param string|int[] $size     Requested image size. Can be any registered image size name, or
		 *                               an array of width and height values in pixels (in that order).
		 */
		$out = apply_filters( 'image_downsize', false, $id, $size );

		if ( $out ) {
			return $out;
		}

		$img_url          = WP_Post_Functions::wp_get_attachment_url( $id );
		$meta             = WP_Post_Functions::wp_get_attachment_metadata( $id );
		$width            = 0;
		$height           = 0;
		$is_intermediate  = false;
		$img_url_basename = WP_Formatting_Functions::wp_basename( $img_url );

		/*
		 * If the file isn't an image, attempt to replace its URL with a rendered image from its meta.
		 * Otherwise, a non-image type could be returned.
		 */
		if ( ! $is_image ) {
			if ( ! empty( $meta['sizes']['full'] ) ) {
				$img_url          = str_replace( $img_url_basename, $meta['sizes']['full']['file'], $img_url );
				$img_url_basename = $meta['sizes']['full']['file'];
				$width            = $meta['sizes']['full']['width'];
				$height           = $meta['sizes']['full']['height'];
			} else {
				return false;
			}
		}

		// Try for a new style intermediate size.
		$intermediate = WP_Media_Functions::image_get_intermediate_size( $id, $size );

		if ( $intermediate ) {
			$img_url         = str_replace( $img_url_basename, $intermediate['file'], $img_url );
			$width           = $intermediate['width'];
			$height          = $intermediate['height'];
			$is_intermediate = true;
		} elseif ( 'thumbnail' === $size && ! empty( $meta['thumb'] ) && is_string( $meta['thumb'] ) ) {
			// Fall back to the old thumbnail.
			$imagefile = WP_Post_Functions::get_attached_file( $id );
			$thumbfile = str_replace( WP_Formatting_Functions::wp_basename( $imagefile ), WP_Formatting_Functions::wp_basename( $meta['thumb'] ), $imagefile );

			if ( file_exists( $thumbfile ) ) {
				$info = WP_Media_Functions::wp_getimagesize( $thumbfile );

				if ( $info ) {
					$img_url         = str_replace( $img_url_basename, WP_Formatting_Functions::wp_basename( $thumbfile ), $img_url );
					$width           = $info[0];
					$height          = $info[1];
					$is_intermediate = true;
				}
			}
		}

		if ( ! $width && ! $height && isset( $meta['width'], $meta['height'] ) ) {
			// Any other type: use the real image.
			$width  = $meta['width'];
			$height = $meta['height'];
		}

		if ( $img_url ) {
			// We have the actual image size, but might need to further constrain it if content_width is narrower.
			list( $width, $height ) = WP_Media_Functions::image_constrain_size_for_editor( $width, $height, $size );

			return array( $img_url, $width, $height, $is_intermediate );
		}

		return false;
	}

	/** @see add_image_size() */
	public static function add_image_size( $name, $width = 0, $height = 0, $crop = false ) {
		global $_wp_additional_image_sizes;

		$_wp_additional_image_sizes[ $name ] = array(
			'width'  => WP_Load_Functions::absint( $width ),
			'height' => WP_Load_Functions::absint( $height ),
			'crop'   => $crop,
		);
	}

	/** @see has_image_size() */
	public static function has_image_size( $name ) {
		$sizes = WP_Media_Functions::wp_get_additional_image_sizes();
		return isset( $sizes[ $name ] );
	}

	/** @see remove_image_size() */
	public static function remove_image_size( $name ) {
		global $_wp_additional_image_sizes;

		if ( isset( $_wp_additional_image_sizes[ $name ] ) ) {
			unset( $_wp_additional_image_sizes[ $name ] );
			return true;
		}

		return false;
	}

	/** @see set_post_thumbnail_size() */
	public static function set_post_thumbnail_size( $width = 0, $height = 0, $crop = false ) {
		WP_Media_Functions::add_image_size( 'post-thumbnail', $width, $height, $crop );
	}

	/** @see get_image_tag() */
	public static function get_image_tag( $id, $alt, $title, $align, $size = 'medium' ) {

		list( $img_src, $width, $height ) = WP_Media_Functions::image_downsize( $id, $size );
		$hwstring                         = WP_Media_Functions::image_hwstring( $width, $height );

		$title = $title ? 'title="' . WP_Formatting_Functions::esc_attr( $title ) . '" ' : '';

		$size_class = is_array( $size ) ? implode( 'x', $size ) : $size;
		$class      = 'align' . WP_Formatting_Functions::esc_attr( $align ) . ' size-' . WP_Formatting_Functions::esc_attr( $size_class ) . ' wp-image-' . $id;

		/**
		 * Filters the value of the attachment's image tag class attribute.
		 *
		 * @since 2.6.0
		 *
		 * @param string       $class CSS class name or space-separated list of classes.
		 * @param int          $id    Attachment ID.
		 * @param string       $align Part of the class name for aligning the image.
		 * @param string|int[] $size  Requested image size. Can be any registered image size name, or
		 *                            an array of width and height values in pixels (in that order).
		 */
		$class = apply_filters( 'get_image_tag_class', $class, $id, $align, $size );

		$html = '<img src="' . WP_Formatting_Functions::esc_url( $img_src ) . '" alt="' . WP_Formatting_Functions::esc_attr( $alt ) . '" ' . $title . $hwstring . 'class="' . $class . '" />';

		/**
		 * Filters the HTML content for the image tag.
		 *
		 * @since 2.6.0
		 *
		 * @param string       $html  HTML content for the image.
		 * @param int          $id    Attachment ID.
		 * @param string       $alt   Image description for the alt attribute.
		 * @param string       $title Image description for the title attribute.
		 * @param string       $align Part of the class name for aligning the image.
		 * @param string|int[] $size  Requested image size. Can be any registered image size name, or
		 *                            an array of width and height values in pixels (in that order).
		 */
		return apply_filters( 'get_image_tag', $html, $id, $alt, $title, $align, $size );
	}

	/** @see wp_constrain_dimensions() */
	public static function wp_constrain_dimensions( $current_width, $current_height, $max_width = 0, $max_height = 0 ) {
		if ( ! $max_width && ! $max_height ) {
			return array( $current_width, $current_height );
		}

		$width_ratio  = 1.0;
		$height_ratio = 1.0;
		$did_width    = false;
		$did_height   = false;

		if ( $max_width > 0 && $current_width > 0 && $current_width > $max_width ) {
			$width_ratio = $max_width / $current_width;
			$did_width   = true;
		}

		if ( $max_height > 0 && $current_height > 0 && $current_height > $max_height ) {
			$height_ratio = $max_height / $current_height;
			$did_height   = true;
		}

		// Calculate the larger/smaller ratios.
		$smaller_ratio = min( $width_ratio, $height_ratio );
		$larger_ratio  = max( $width_ratio, $height_ratio );

		if ( (int) round( $current_width * $larger_ratio ) > $max_width || (int) round( $current_height * $larger_ratio ) > $max_height ) {
			// The larger ratio is too big. It would result in an overflow.
			$ratio = $smaller_ratio;
		} else {
			// The larger ratio fits, and is likely to be a more "snug" fit.
			$ratio = $larger_ratio;
		}

		// Very small dimensions may result in 0, 1 should be the minimum.
		$w = max( 1, (int) round( $current_width * $ratio ) );
		$h = max( 1, (int) round( $current_height * $ratio ) );

		/*
		 * Sometimes, due to rounding, we'll end up with a result like this:
		 * 465x700 in a 177x177 box is 117x176... a pixel short.
		 * We also have issues with recursive calls resulting in an ever-changing result.
		 * Constraining to the result of a constraint should yield the original result.
		 * Thus we look for dimensions that are one pixel shy of the max value and bump them up.
		 */

		// Note: $did_width means it is possible $smaller_ratio == $width_ratio.
		if ( $did_width && $w === $max_width - 1 ) {
			$w = $max_width; // Round it up.
		}

		// Note: $did_height means it is possible $smaller_ratio == $height_ratio.
		if ( $did_height && $h === $max_height - 1 ) {
			$h = $max_height; // Round it up.
		}

		/**
		 * Filters dimensions to constrain down-sampled images to.
		 *
		 * @since 4.1.0
		 *
		 * @param int[] $dimensions     {
		 *     An array of width and height values.
		 *
		 *     @type int $0 The width in pixels.
		 *     @type int $1 The height in pixels.
		 * }
		 * @param int   $current_width  The current width of the image.
		 * @param int   $current_height The current height of the image.
		 * @param int   $max_width      The maximum width permitted.
		 * @param int   $max_height     The maximum height permitted.
		 */
		return apply_filters( 'wp_constrain_dimensions', array( $w, $h ), $current_width, $current_height, $max_width, $max_height );
	}

	/** @see image_resize_dimensions() */
	public static function image_resize_dimensions( $orig_w, $orig_h, $dest_w, $dest_h, $crop = false ) {

		if ( $orig_w <= 0 || $orig_h <= 0 ) {
			return false;
		}
		// At least one of $dest_w or $dest_h must be specific.
		if ( $dest_w <= 0 && $dest_h <= 0 ) {
			return false;
		}

		/**
		 * Filters whether to preempt calculating the image resize dimensions.
		 *
		 * Returning a non-null value from the filter will effectively short-circuit
		 * image_resize_dimensions(), returning that value instead.
		 *
		 * @since 3.4.0
		 *
		 * @param null|mixed $null   Whether to preempt output of the resize dimensions.
		 * @param int        $orig_w Original width in pixels.
		 * @param int        $orig_h Original height in pixels.
		 * @param int        $dest_w New width in pixels.
		 * @param int        $dest_h New height in pixels.
		 * @param bool|array $crop   Whether to crop image to specified width and height or resize.
		 *                           An array can specify positioning of the crop area. Default false.
		 */
		$output = apply_filters( 'image_resize_dimensions', null, $orig_w, $orig_h, $dest_w, $dest_h, $crop );

		if ( null !== $output ) {
			return $output;
		}

		// Stop if the destination size is larger than the original image dimensions.
		if ( empty( $dest_h ) ) {
			if ( $orig_w < $dest_w ) {
				return false;
			}
		} elseif ( empty( $dest_w ) ) {
			if ( $orig_h < $dest_h ) {
				return false;
			}
		} else {
			if ( $orig_w < $dest_w && $orig_h < $dest_h ) {
				return false;
			}
		}

		if ( $crop ) {
			/*
			 * Crop the largest possible portion of the original image that we can size to $dest_w x $dest_h.
			 * Note that the requested crop dimensions are used as a maximum bounding box for the original image.
			 * If the original image's width or height is less than the requested width or height
			 * only the greater one will be cropped.
			 * For example when the original image is 600x300, and the requested crop dimensions are 400x400,
			 * the resulting image will be 400x300.
			 */
			$aspect_ratio = $orig_w / $orig_h;
			$new_w        = min( $dest_w, $orig_w );
			$new_h        = min( $dest_h, $orig_h );

			if ( ! $new_w ) {
				$new_w = (int) round( $new_h * $aspect_ratio );
			}

			if ( ! $new_h ) {
				$new_h = (int) round( $new_w / $aspect_ratio );
			}

			$size_ratio = max( $new_w / $orig_w, $new_h / $orig_h );

			$crop_w = round( $new_w / $size_ratio );
			$crop_h = round( $new_h / $size_ratio );

			if ( ! is_array( $crop ) || count( $crop ) !== 2 ) {
				$crop = array( 'center', 'center' );
			}

			list( $x, $y ) = $crop;

			if ( 'left' === $x ) {
				$s_x = 0;
			} elseif ( 'right' === $x ) {
				$s_x = $orig_w - $crop_w;
			} else {
				$s_x = floor( ( $orig_w - $crop_w ) / 2 );
			}

			if ( 'top' === $y ) {
				$s_y = 0;
			} elseif ( 'bottom' === $y ) {
				$s_y = $orig_h - $crop_h;
			} else {
				$s_y = floor( ( $orig_h - $crop_h ) / 2 );
			}
		} else {
			// Resize using $dest_w x $dest_h as a maximum bounding box.
			$crop_w = $orig_w;
			$crop_h = $orig_h;

			$s_x = 0;
			$s_y = 0;

			list( $new_w, $new_h ) = WP_Media_Functions::wp_constrain_dimensions( $orig_w, $orig_h, $dest_w, $dest_h );
		}

		if ( WP_Functions_Functions::wp_fuzzy_number_match( $new_w, $orig_w ) && WP_Functions_Functions::wp_fuzzy_number_match( $new_h, $orig_h ) ) {
			// The new size has virtually the same dimensions as the original image.

			/**
			 * Filters whether to proceed with making an image sub-size with identical dimensions
			 * with the original/source image. Differences of 1px may be due to rounding and are ignored.
			 *
			 * @since 5.3.0
			 *
			 * @param bool $proceed The filtered value.
			 * @param int  $orig_w  Original image width.
			 * @param int  $orig_h  Original image height.
			 */
			$proceed = (bool) apply_filters( 'wp_image_resize_identical_dimensions', false, $orig_w, $orig_h );

			if ( ! $proceed ) {
				return false;
			}
		}

		/*
		 * The return array matches the parameters to imagecopyresampled().
		 * int dst_x, int dst_y, int src_x, int src_y, int dst_w, int dst_h, int src_w, int src_h
		 */
		return array( 0, 0, (int) $s_x, (int) $s_y, (int) $new_w, (int) $new_h, (int) $crop_w, (int) $crop_h );
	}

	/** @see image_make_intermediate_size() */
	public static function image_make_intermediate_size( $file, $width, $height, $crop = false ) {
		if ( $width || $height ) {
			$editor = WP_Media_Functions::wp_get_image_editor( $file );

			if ( WP_Load_Functions::is_wp_error( $editor ) || WP_Load_Functions::is_wp_error( $editor->resize( $width, $height, $crop ) ) ) {
				return false;
			}

			$resized_file = $editor->save();

			if ( ! WP_Load_Functions::is_wp_error( $resized_file ) && $resized_file ) {
				unset( $resized_file['path'] );
				return $resized_file;
			}
		}
		return false;
	}

	/** @see wp_image_matches_ratio() */
	public static function wp_image_matches_ratio( $source_width, $source_height, $target_width, $target_height ) {
		/*
		 * To test for varying crops, we constrain the dimensions of the larger image
		 * to the dimensions of the smaller image and see if they match.
		 */
		if ( $source_width > $target_width ) {
			$constrained_size = WP_Media_Functions::wp_constrain_dimensions( $source_width, $source_height, $target_width );
			$expected_size    = array( $target_width, $target_height );
		} else {
			$constrained_size = WP_Media_Functions::wp_constrain_dimensions( $target_width, $target_height, $source_width );
			$expected_size    = array( $source_width, $source_height );
		}

		// If the image dimensions are within 1px of the expected size, we consider it a match.
		$matched = ( WP_Functions_Functions::wp_fuzzy_number_match( $constrained_size[0], $expected_size[0] ) && WP_Functions_Functions::wp_fuzzy_number_match( $constrained_size[1], $expected_size[1] ) );

		return $matched;
	}

	/** @see image_get_intermediate_size() */
	public static function image_get_intermediate_size( $post_id, $size = 'thumbnail' ) {
		$imagedata = WP_Post_Functions::wp_get_attachment_metadata( $post_id );

		if ( ! $size || ! is_array( $imagedata ) || empty( $imagedata['sizes'] ) ) {
			return false;
		}

		$data = array();

		// Find the best match when '$size' is an array.
		if ( is_array( $size ) ) {
			$candidates = array();

			if ( ! isset( $imagedata['file'] ) && isset( $imagedata['sizes']['full'] ) ) {
				$imagedata['height'] = $imagedata['sizes']['full']['height'];
				$imagedata['width']  = $imagedata['sizes']['full']['width'];
			}

			foreach ( $imagedata['sizes'] as $_size => $data ) {
				// If there's an exact match to an existing image size, short circuit.
				if ( (int) $data['width'] === (int) $size[0] && (int) $data['height'] === (int) $size[1] ) {
					$candidates[ $data['width'] * $data['height'] ] = $data;
					break;
				}

				// If it's not an exact match, consider larger sizes with the same aspect ratio.
				if ( $data['width'] >= $size[0] && $data['height'] >= $size[1] ) {
					// If '0' is passed to either size, we test ratios against the original file.
					if ( 0 === $size[0] || 0 === $size[1] ) {
						$same_ratio = WP_Media_Functions::wp_image_matches_ratio( $data['width'], $data['height'], $imagedata['width'], $imagedata['height'] );
					} else {
						$same_ratio = WP_Media_Functions::wp_image_matches_ratio( $data['width'], $data['height'], $size[0], $size[1] );
					}

					if ( $same_ratio ) {
						$candidates[ $data['width'] * $data['height'] ] = $data;
					}
				}
			}

			if ( ! empty( $candidates ) ) {
				// Sort the array by size if we have more than one candidate.
				if ( 1 < count( $candidates ) ) {
					ksort( $candidates );
				}

				$data = array_shift( $candidates );
			} elseif ( ! empty( $imagedata['sizes']['thumbnail'] )
				&& $size[0] <= $imagedata['sizes']['thumbnail']['width']
				&& $size[1] <= $imagedata['sizes']['thumbnail']['width']
			) {
				/*
				 * When the size requested is smaller than the thumbnail dimensions, we
				 * fall back to the thumbnail size to maintain backward compatibility with
				 * pre-4.6 versions of WordPress.
				 */
				$data = $imagedata['sizes']['thumbnail'];
			} else {
				return false;
			}

			// Constrain the width and height attributes to the requested values.
			list( $data['width'], $data['height'] ) = WP_Media_Functions::image_constrain_size_for_editor( $data['width'], $data['height'], $size );

		} elseif ( ! empty( $imagedata['sizes'][ $size ] ) ) {
			$data = $imagedata['sizes'][ $size ];
		}

		// If we still don't have a match at this point, return false.
		if ( empty( $data ) ) {
			return false;
		}

		// Include the full filesystem path of the intermediate file.
		if ( empty( $data['path'] ) && ! empty( $data['file'] ) && ! empty( $imagedata['file'] ) ) {
			$file_url     = WP_Post_Functions::wp_get_attachment_url( $post_id );
			$data['path'] = WP_Functions_Functions::path_join( dirname( $imagedata['file'] ), $data['file'] );
			$data['url']  = WP_Functions_Functions::path_join( dirname( $file_url ), $data['file'] );
		}

		/**
		 * Filters the output of image_get_intermediate_size()
		 *
		 * @since 4.4.0
		 *
		 * @see image_get_intermediate_size()
		 *
		 * @param array        $data    Array of file relative path, width, and height on success. May also include
		 *                              file absolute path and URL.
		 * @param int          $post_id The ID of the image attachment.
		 * @param string|int[] $size    Requested image size. Can be any registered image size name, or
		 *                              an array of width and height values in pixels (in that order).
		 */
		return apply_filters( 'image_get_intermediate_size', $data, $post_id, $size );
	}

	/** @see get_intermediate_image_sizes() */
	public static function get_intermediate_image_sizes() {
		$default_sizes    = array( 'thumbnail', 'medium', 'medium_large', 'large' );
		$additional_sizes = WP_Media_Functions::wp_get_additional_image_sizes();

		if ( ! empty( $additional_sizes ) ) {
			$default_sizes = array_merge( $default_sizes, array_keys( $additional_sizes ) );
		}

		/**
		 * Filters the list of intermediate image sizes.
		 *
		 * @since 2.5.0
		 *
		 * @param string[] $default_sizes An array of intermediate image size names. Defaults
		 *                                are 'thumbnail', 'medium', 'medium_large', 'large'.
		 */
		return apply_filters( 'intermediate_image_sizes', $default_sizes );
	}

	/** @see wp_get_registered_image_subsizes() */
	public static function wp_get_registered_image_subsizes(): array {
		$additional_sizes = WP_Media_Functions::wp_get_additional_image_sizes();
		$all_sizes        = array();

		foreach ( WP_Media_Functions::get_intermediate_image_sizes() as $size_name ) {
			$size_data = array(
				'width'  => 0,
				'height' => 0,
				'crop'   => false,
			);

			if ( isset( $additional_sizes[ $size_name ]['width'] ) ) {
				// For sizes added by plugins and themes.
				$size_data['width'] = (int) $additional_sizes[ $size_name ]['width'];
			} else {
				// For default sizes set in options.
				$size_data['width'] = (int) WP_Option_Functions::get_option( "{$size_name}_size_w" );
			}

			if ( isset( $additional_sizes[ $size_name ]['height'] ) ) {
				$size_data['height'] = (int) $additional_sizes[ $size_name ]['height'];
			} else {
				$size_data['height'] = (int) WP_Option_Functions::get_option( "{$size_name}_size_h" );
			}

			if ( empty( $size_data['width'] ) && empty( $size_data['height'] ) ) {
				// This size isn't set.
				continue;
			}

			if ( isset( $additional_sizes[ $size_name ]['crop'] ) ) {
				$size_data['crop'] = $additional_sizes[ $size_name ]['crop'];
			} else {
				$size_data['crop'] = WP_Option_Functions::get_option( "{$size_name}_crop" );
			}

			if ( ! is_array( $size_data['crop'] ) || empty( $size_data['crop'] ) ) {
				$size_data['crop'] = (bool) $size_data['crop'];
			}

			$all_sizes[ $size_name ] = $size_data;
		}

		return $all_sizes;
	}

	/** @see wp_get_image_encode_quality() */
	public static function wp_get_image_encode_quality( string $mime_type, array $size = array(), ?int $default_quality = null ): int {
		if ( null === $default_quality ) {
			// Mirror WP_Image_Editor::get_default_quality(): WebP defaults to 86, everything else to 82.
			$default_quality = ( 'image/webp' === $mime_type ) ? 86 : 82;
		}

		/** This filter is documented in wp-includes/class-wp-image-editor.php */
		$quality = apply_filters( 'wp_editor_set_quality', $default_quality, $mime_type, $size );

		if ( 'image/jpeg' === $mime_type ) {
			/** This filter is documented in wp-includes/class-wp-image-editor.php */
			$quality = apply_filters( 'jpeg_quality', $quality, 'image_resize' );
		}

		if ( ! is_numeric( $quality ) ) {
			$quality = $default_quality;
		} else {
			$quality = (int) $quality;
		}

		// Reset out-of-range values to the default, matching WP_Image_Editor::set_quality().
		if ( $quality < 0 || $quality > 100 ) {
			$quality = $default_quality;
		}

		// Allow 0, but squash to 1, matching WP_Image_Editor::set_quality().
		if ( 0 === $quality ) {
			$quality = 1;
		}

		return $quality;
	}

	/** @see wp_get_attachment_image_src() */
	public static function wp_get_attachment_image_src( $attachment_id, $size = 'thumbnail', $icon = false ) {
		// Get a thumbnail or intermediate image if there is one.
		$image = WP_Media_Functions::image_downsize( $attachment_id, $size );
		if ( ! $image ) {
			$src    = false;
			$width  = 0;
			$height = 0;

			if ( $icon ) {
				$src = WP_Post_Functions::wp_mime_type_icon( $attachment_id, '.svg' );

				if ( $src ) {
					/** This filter is documented in wp-includes/post.php */
					$icon_dir = apply_filters( 'icon_dir', ABSPATH . WPINC . '/images/media' );

					$src_file = $icon_dir . '/' . WP_Formatting_Functions::wp_basename( $src );

					$image_size = WP_Media_Functions::wp_getimagesize( $src_file );
					if ( is_array( $image_size ) ) {
						$width  = $image_size[0];
						$height = $image_size[1];
					}

					$ext = strtolower( substr( $src_file, -4 ) );

					if ( '.svg' === $ext ) {
						// SVG does not have true dimensions, so this assigns width and height directly.
						$width  = 48;
						$height = 64;
					} else {
						$image_size = WP_Media_Functions::wp_getimagesize( $src_file );
						if ( is_array( $image_size ) ) {
							$width  = $image_size[0];
							$height = $image_size[1];
						}
					}
				}
			}

			if ( $src && $width && $height ) {
				$image = array( $src, $width, $height, false );
			}
		}
		/**
		 * Filters the attachment image source result.
		 *
		 * @since 4.3.0
		 *
		 * @param array|false  $image         {
		 *     Array of image data, or boolean false if no image is available.
		 *
		 *     @type string $0 Image source URL.
		 *     @type int    $1 Image width in pixels.
		 *     @type int    $2 Image height in pixels.
		 *     @type bool   $3 Whether the image is a resized image.
		 * }
		 * @param int          $attachment_id Image attachment ID.
		 * @param string|int[] $size          Requested image size. Can be any registered image size name, or
		 *                                    an array of width and height values in pixels (in that order).
		 * @param bool         $icon          Whether the image should be treated as an icon.
		 */
		$source = apply_filters( 'wp_get_attachment_image_src', $image, $attachment_id, $size, $icon );
		if ( is_array( $source ) && isset( $source[0] ) && is_string( $source[0] ) ) {
			return array(
				$source[0],
				(int) ( $source[1] ?? 0 ),
				(int) ( $source[2] ?? 0 ),
				(bool) ( $source[3] ?? false ),
			);
		}
		return false;
	}

	/** @see wp_get_attachment_image() */
	public static function wp_get_attachment_image( $attachment_id, $size = 'thumbnail', $icon = false, $attr = '' ) {
		$html  = '';
		$image = WP_Media_Functions::wp_get_attachment_image_src( $attachment_id, $size, $icon );

		if ( $image ) {
			list( $src, $width, $height ) = $image;

			$attachment = WP_Post_Functions::get_post( $attachment_id );
			$size_class = $size;

			if ( is_array( $size_class ) ) {
				$size_class = implode( 'x', $size_class );
			}

			$default_attr = array(
				'src'   => $src,
				'class' => "attachment-$size_class size-$size_class",
				'alt'   => trim( strip_tags( WP_Post_Functions::get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) ),
			);

			/**
			 * Filters the context in which wp_get_attachment_image() is used.
			 *
			 * @since 6.3.0
			 *
			 * @param string $context The context. Default 'wp_get_attachment_image'.
			 */
			$context = apply_filters( 'wp_get_attachment_image_context', 'wp_get_attachment_image' );

			$attr = WP_Functions_Functions::wp_parse_args( $attr, $default_attr );

			// Ensure that the `$width` doesn't overwrite an already valid user-provided width.
			if ( ! isset( $attr['width'] ) || ! is_numeric( $attr['width'] ) ) {
				$attr['width'] = $width;
			}

			// Ensure that the `$height` doesn't overwrite an already valid user-provided height.
			if ( ! isset( $attr['height'] ) || ! is_numeric( $attr['height'] ) ) {
				$attr['height'] = $height;
			}

			$loading_optimization_attr = WP_Media_Functions::wp_get_loading_optimization_attributes(
				'img',
				$attr,
				$context
			);

			// Add loading optimization attributes if not available.
			$attr = array_merge( $attr, $loading_optimization_attr );

			// Omit the `decoding` attribute if the value is invalid according to the spec.
			if ( empty( $attr['decoding'] ) || ! in_array( $attr['decoding'], array( 'async', 'sync', 'auto' ), true ) ) {
				unset( $attr['decoding'] );
			}

			/*
			 * If the default value of `lazy` for the `loading` attribute is overridden
			 * to omit the attribute for this image, ensure it is not included.
			 */
			if ( isset( $attr['loading'] ) && ! $attr['loading'] ) {
				unset( $attr['loading'] );
			}

			// If the `fetchpriority` attribute is overridden and set to false or an empty string.
			if ( isset( $attr['fetchpriority'] ) && ! $attr['fetchpriority'] ) {
				unset( $attr['fetchpriority'] );
			}

			// Generate 'srcset' and 'sizes' if not already present.
			if ( empty( $attr['srcset'] ) ) {
				$image_meta = WP_Post_Functions::wp_get_attachment_metadata( $attachment_id );

				if ( is_array( $image_meta ) ) {
					$size_array = array( WP_Load_Functions::absint( $width ), WP_Load_Functions::absint( $height ) );
					$srcset     = WP_Media_Functions::wp_calculate_image_srcset( $size_array, $src, $image_meta, $attachment_id );
					$sizes      = WP_Media_Functions::wp_calculate_image_sizes( $size_array, $src, $image_meta, $attachment_id );

					if ( $srcset && ( $sizes || ! empty( $attr['sizes'] ) ) ) {
						$attr['srcset'] = $srcset;

						if ( empty( $attr['sizes'] ) ) {
							$attr['sizes'] = $sizes;
						}
					}
				}
			}

			/** This filter is documented in wp-includes/media.php */
			$add_auto_sizes = apply_filters( 'wp_img_tag_add_auto_sizes', true );

			// Adds 'auto' to the sizes attribute if applicable.
			if (
				$add_auto_sizes &&
				isset( $attr['loading'] ) &&
				'lazy' === $attr['loading'] &&
				isset( $attr['sizes'] ) &&
				! WP_Media_Functions::wp_sizes_attribute_includes_valid_auto( $attr['sizes'] )
			) {
				$attr['sizes'] = 'auto, ' . $attr['sizes'];
			}

			/**
			 * Filters the list of attachment image attributes.
			 *
			 * @since 2.8.0
			 * @since 6.8.2 The `$attr` array includes `width` and `height` attributes.
			 *
			 * @param string[]     $attr       Array of attribute values for the image markup, keyed by attribute name.
			 *                                 See wp_get_attachment_image().
			 * @param WP_Post|null $attachment Image attachment post, or null if no post is found.
			 * @param string|int[] $size       Requested image size. Can be any registered image size name, or
			 *                                 an array of width and height values in pixels (in that order).
			 */
			$attr = apply_filters( 'wp_get_attachment_image_attributes', $attr, $attachment, $size );

			if ( isset( $attr['width'] ) && is_numeric( $attr['width'] ) ) {
				$width = WP_Load_Functions::absint( $attr['width'] );
			}
			if ( isset( $attr['height'] ) && is_numeric( $attr['height'] ) ) {
				$height = WP_Load_Functions::absint( $attr['height'] );
			}
			unset( $attr['width'], $attr['height'] );

			$attr     = array_map( 'esc_attr', $attr );
			$hwstring = WP_Media_Functions::image_hwstring( $width, $height );
			$html     = rtrim( "<img $hwstring" );

			foreach ( $attr as $name => $value ) {
				$html .= " $name=" . '"' . $value . '"';
			}

			$html .= ' />';
		}

		/**
		 * Filters the HTML img element representing an image attachment.
		 *
		 * @since 5.6.0
		 *
		 * @param string       $html          HTML img element or empty string on failure.
		 * @param int          $attachment_id Image attachment ID.
		 * @param string|int[] $size          Requested image size. Can be any registered image size name, or
		 *                                    an array of width and height values in pixels (in that order).
		 * @param bool         $icon          Whether the image should be treated as an icon.
		 * @param string[]     $attr          Array of attribute values for the image markup, keyed by attribute name.
		 *                                    See wp_get_attachment_image().
		 */
		return apply_filters( 'wp_get_attachment_image', $html, $attachment_id, $size, $icon, $attr );
	}

	/** @see wp_get_attachment_image_url() */
	public static function wp_get_attachment_image_url( $attachment_id, $size = 'thumbnail', $icon = false ) {
		$image = WP_Media_Functions::wp_get_attachment_image_src( $attachment_id, $size, $icon );
		return $image[0] ?? false;
	}

	/** @see _wp_get_attachment_relative_path() */
	public static function _wp_get_attachment_relative_path( $file ) {
		$dirname = dirname( $file );

		if ( '.' === $dirname ) {
			return '';
		}

		if ( str_contains( $dirname, 'wp-content/uploads' ) ) {
			// Get the directory name relative to the upload directory (back compat for pre-2.7 uploads).
			$dirname = substr( $dirname, strpos( $dirname, 'wp-content/uploads' ) + 18 );
			$dirname = ltrim( $dirname, '/' );
		}

		return $dirname;
	}

	/** @see _wp_get_image_size_from_meta() */
	public static function _wp_get_image_size_from_meta( $size_name, $image_meta ) {
		if ( 'full' === $size_name ) {
			return array(
				WP_Load_Functions::absint( $image_meta['width'] ),
				WP_Load_Functions::absint( $image_meta['height'] ),
			);
		} elseif ( ! empty( $image_meta['sizes'][ $size_name ] ) ) {
			return array(
				WP_Load_Functions::absint( $image_meta['sizes'][ $size_name ]['width'] ),
				WP_Load_Functions::absint( $image_meta['sizes'][ $size_name ]['height'] ),
			);
		}

		return false;
	}

	/** @see wp_get_attachment_image_srcset() */
	public static function wp_get_attachment_image_srcset( $attachment_id, $size = 'medium', $image_meta = null ) {
		$image = WP_Media_Functions::wp_get_attachment_image_src( $attachment_id, $size );

		if ( ! $image ) {
			return false;
		}

		if ( ! is_array( $image_meta ) ) {
			$image_meta = WP_Post_Functions::wp_get_attachment_metadata( $attachment_id );
		}

		$image_src  = $image[0];
		$size_array = array(
			WP_Load_Functions::absint( $image[1] ),
			WP_Load_Functions::absint( $image[2] ),
		);

		return WP_Media_Functions::wp_calculate_image_srcset( $size_array, $image_src, $image_meta, $attachment_id );
	}

	/** @see wp_calculate_image_srcset() */
	public static function wp_calculate_image_srcset( $size_array, $image_src, $image_meta, $attachment_id = 0 ) {
		/**
		 * Pre-filters the image meta to be able to fix inconsistencies in the stored data.
		 *
		 * @since 4.5.0
		 *
		 * @param array  $image_meta    The image meta data as returned by 'wp_get_attachment_metadata()'.
		 * @param int[]  $size_array    {
		 *     An array of requested width and height values.
		 *
		 *     @type int $0 The width in pixels.
		 *     @type int $1 The height in pixels.
		 * }
		 * @param string $image_src     The 'src' of the image.
		 * @param int    $attachment_id The image attachment ID or 0 if not supplied.
		 */
		$image_meta = apply_filters( 'wp_calculate_image_srcset_meta', $image_meta, $size_array, $image_src, $attachment_id );

		if ( empty( $image_meta['sizes'] ) || ! isset( $image_meta['file'] ) || strlen( $image_meta['file'] ) < 4 ) {
			return false;
		}

		$image_sizes = $image_meta['sizes'];

		// Get the width and height of the image.
		$image_width  = (int) $size_array[0];
		$image_height = (int) $size_array[1];

		// Bail early if error/no width.
		if ( $image_width < 1 ) {
			return false;
		}

		$image_basename = WP_Formatting_Functions::wp_basename( $image_meta['file'] );

		/*
		 * WordPress flattens animated GIFs into one frame when generating intermediate sizes.
		 * To avoid hiding animation in user content, if src is a full size GIF, a srcset attribute is not generated.
		 * If src is an intermediate size GIF, the full size is excluded from srcset to keep a flattened GIF from becoming animated.
		 */
		if ( ! isset( $image_sizes['thumbnail']['mime-type'] ) || 'image/gif' !== $image_sizes['thumbnail']['mime-type'] ) {
			$image_sizes[] = array(
				'width'  => $image_meta['width'],
				'height' => $image_meta['height'],
				'file'   => $image_basename,
			);
		} elseif ( str_contains( $image_src, $image_meta['file'] ) ) {
			return false;
		}

		// Retrieve the uploads sub-directory from the full size image.
		$dirname = WP_Media_Functions::_wp_get_attachment_relative_path( $image_meta['file'] );

		if ( $dirname ) {
			$dirname = WP_Formatting_Functions::trailingslashit( $dirname );
		}

		$upload_dir    = WP_Functions_Functions::wp_get_upload_dir();
		$image_baseurl = WP_Formatting_Functions::trailingslashit( $upload_dir['baseurl'] ) . $dirname;

		/*
		 * If currently on HTTPS, prefer HTTPS URLs when we know they're supported by the domain
		 * (which is to say, when they share the domain name of the current request).
		 */
		if ( WP_Load_Functions::is_ssl() && ! str_starts_with( $image_baseurl, 'https' ) ) {
			/*
			 * Since the `Host:` header might contain a port, it should
			 * be compared against the image URL using the same port.
			 */
			$parsed = parse_url( $image_baseurl );
			$domain = $parsed['host'] ?? '';

			if ( isset( $parsed['port'] ) ) {
				$domain .= ':' . $parsed['port'];
			}

			if ( $_SERVER['HTTP_HOST'] === $domain ) {
				$image_baseurl = WP_Link_Template_Functions::set_url_scheme( $image_baseurl, 'https' );
			}
		}

		/*
		 * Images that have been edited in WordPress after being uploaded will
		 * contain a unique hash. Look for that hash and use it later to filter
		 * out images that are leftovers from previous versions.
		 */
		$image_edited = preg_match( '/-e[0-9]{13}/', WP_Formatting_Functions::wp_basename( $image_src ), $image_edit_hash );

		/**
		 * Filters the maximum image width to be included in a 'srcset' attribute.
		 *
		 * @since 4.4.0
		 *
		 * @param int   $max_width  The maximum image width to be included in the 'srcset'. Default '2048'.
		 * @param int[] $size_array {
		 *     An array of requested width and height values.
		 *
		 *     @type int $0 The width in pixels.
		 *     @type int $1 The height in pixels.
		 * }
		 */
		$max_srcset_image_width = apply_filters( 'max_srcset_image_width', 2048, $size_array );

		// Array to hold URL candidates.
		$sources = array();

		/**
		 * To make sure the ID matches our image src, we will check to see if any sizes in our attachment
		 * meta match our $image_src. If no matches are found we don't return a srcset to avoid serving
		 * an incorrect image. See #35045.
		 */
		$src_matched = false;

		/*
		 * Loop through available images. Only use images that are resized
		 * versions of the same edit.
		 */
		foreach ( $image_sizes as $image ) {
			$is_src = false;

			// Check if image meta isn't corrupted.
			if ( ! is_array( $image ) ) {
				continue;
			}

			// If the file name is part of the `src`, we've confirmed a match.
			if ( ! $src_matched && str_contains( $image_src, $dirname . $image['file'] ) ) {
				$src_matched = true;
				$is_src      = true;
			}

			// Filter out images that are from previous edits.
			if ( $image_edited && ! strpos( $image['file'], $image_edit_hash[0] ) ) {
				continue;
			}

			/*
			 * Filters out images that are wider than '$max_srcset_image_width' unless
			 * that file is in the 'src' attribute.
			 */
			if ( $max_srcset_image_width && $image['width'] > $max_srcset_image_width && ! $is_src ) {
				continue;
			}

			// If the image dimensions are within 1px of the expected size, use it.
			if ( WP_Media_Functions::wp_image_matches_ratio( $image_width, $image_height, $image['width'], $image['height'] ) ) {
				// Add the URL, descriptor, and value to the sources array to be returned.
				$source = array(
					'url'        => $image_baseurl . $image['file'],
					'descriptor' => 'w',
					'value'      => $image['width'],
				);

				// The 'src' image has to be the first in the 'srcset', because of a bug in iOS8. See #35030.
				if ( $is_src ) {
					$sources = array( $image['width'] => $source ) + $sources;
				} else {
					$sources[ $image['width'] ] = $source;
				}
			}
		}

		/**
		 * Filters an image's 'srcset' sources.
		 *
		 * @since 4.4.0
		 *
		 * @param array  $sources {
		 *     One or more arrays of source data to include in the 'srcset'.
		 *
		 *     @type array $width {
		 *         @type string $url        The URL of an image source.
		 *         @type string $descriptor The descriptor type used in the image candidate string,
		 *                                  either 'w' or 'x'.
		 *         @type int    $value      The source width if paired with a 'w' descriptor, or a
		 *                                  pixel density value if paired with an 'x' descriptor.
		 *     }
		 * }
		 * @param array  $size_array {
		 *     An array of requested width and height values.
		 *
		 *     @type int $0 The width in pixels.
		 *     @type int $1 The height in pixels.
		 * }
		 * @param string $image_src     The 'src' of the image.
		 * @param array  $image_meta    The image meta data as returned by 'wp_get_attachment_metadata()'.
		 * @param int    $attachment_id Image attachment ID or 0.
		 */
		$sources = apply_filters( 'wp_calculate_image_srcset', $sources, $size_array, $image_src, $image_meta, $attachment_id );

		// Only return a 'srcset' value if there is more than one source.
		if ( ! $src_matched || ! is_array( $sources ) || count( $sources ) < 2 ) {
			return false;
		}

		$srcset = '';

		foreach ( $sources as $source ) {
			$srcset .= str_replace( ' ', '%20', $source['url'] ) . ' ' . $source['value'] . $source['descriptor'] . ', ';
		}

		return rtrim( $srcset, ', ' );
	}

	/** @see wp_get_attachment_image_sizes() */
	public static function wp_get_attachment_image_sizes( $attachment_id, $size = 'medium', $image_meta = null ) {
		$image = WP_Media_Functions::wp_get_attachment_image_src( $attachment_id, $size );

		if ( ! $image ) {
			return false;
		}

		if ( ! is_array( $image_meta ) ) {
			$image_meta = WP_Post_Functions::wp_get_attachment_metadata( $attachment_id );
		}

		$image_src  = $image[0];
		$size_array = array(
			WP_Load_Functions::absint( $image[1] ),
			WP_Load_Functions::absint( $image[2] ),
		);

		return WP_Media_Functions::wp_calculate_image_sizes( $size_array, $image_src, $image_meta, $attachment_id );
	}

	/** @see wp_calculate_image_sizes() */
	public static function wp_calculate_image_sizes( $size, $image_src = null, $image_meta = null, $attachment_id = 0 ) {
		$width = 0;

		if ( is_array( $size ) ) {
			$width = WP_Load_Functions::absint( $size[0] );
		} elseif ( is_string( $size ) ) {
			if ( ! $image_meta && $attachment_id ) {
				$image_meta = WP_Post_Functions::wp_get_attachment_metadata( $attachment_id );
			}

			if ( is_array( $image_meta ) ) {
				$size_array = WP_Media_Functions::_wp_get_image_size_from_meta( $size, $image_meta );
				if ( $size_array ) {
					$width = WP_Load_Functions::absint( $size_array[0] );
				}
			}
		}

		if ( ! $width ) {
			return false;
		}

		// Setup the default 'sizes' attribute.
		$sizes = sprintf( '(max-width: %1$dpx) 100vw, %1$dpx', $width );

		/**
		 * Filters the output of wp_calculate_image_sizes().
		 *
		 * @since 4.4.0
		 *
		 * @param string       $sizes         A source size value for use in a 'sizes' attribute.
		 * @param string|int[] $size          Requested image size. Can be any registered image size name, or
		 *                                    an array of width and height values in pixels (in that order).
		 * @param string|null  $image_src     The URL to the image file or null.
		 * @param array|null   $image_meta    The image meta data as returned by wp_get_attachment_metadata() or null.
		 * @param int          $attachment_id Image attachment ID of the original image or 0.
		 */
		return apply_filters( 'wp_calculate_image_sizes', $sizes, $size, $image_src, $image_meta, $attachment_id );
	}

	/** @see wp_image_file_matches_image_meta() */
	public static function wp_image_file_matches_image_meta( $image_location, $image_meta, $attachment_id = 0 ) {
		$match = false;

		// Ensure the $image_meta is valid.
		if ( isset( $image_meta['file'] ) && strlen( $image_meta['file'] ) > 4 ) {
			// Remove query args in image URI.
			list( $image_location ) = explode( '?', $image_location );

			// Check if the relative image path from the image meta is at the end of $image_location.
			if ( strrpos( $image_location, $image_meta['file'] ) === strlen( $image_location ) - strlen( $image_meta['file'] ) ) {
				$match = true;
			} else {
				// Retrieve the uploads sub-directory from the full size image.
				$dirname = WP_Media_Functions::_wp_get_attachment_relative_path( $image_meta['file'] );

				if ( $dirname ) {
					$dirname = WP_Formatting_Functions::trailingslashit( $dirname );
				}

				if ( ! empty( $image_meta['original_image'] ) ) {
					$relative_path = $dirname . $image_meta['original_image'];

					if ( strrpos( $image_location, $relative_path ) === strlen( $image_location ) - strlen( $relative_path ) ) {
						$match = true;
					}
				}

				if ( ! $match && ! empty( $image_meta['sizes'] ) ) {
					foreach ( $image_meta['sizes'] as $image_size_data ) {
						$relative_path = $dirname . $image_size_data['file'];

						if ( strrpos( $image_location, $relative_path ) === strlen( $image_location ) - strlen( $relative_path ) ) {
							$match = true;
							break;
						}
					}
				}
			}
		}

		/**
		 * Filters whether an image path or URI matches image meta.
		 *
		 * @since 5.5.0
		 *
		 * @param bool   $match          Whether the image relative path from the image meta
		 *                               matches the end of the URI or path to the image file.
		 * @param string $image_location Full path or URI to the tested image file.
		 * @param array  $image_meta     The image meta data as returned by 'wp_get_attachment_metadata()'.
		 * @param int    $attachment_id  The image attachment ID or 0 if not supplied.
		 */
		return apply_filters( 'wp_image_file_matches_image_meta', $match, $image_location, $image_meta, $attachment_id );
	}

	/** @see wp_image_src_get_dimensions() */
	public static function wp_image_src_get_dimensions( $image_src, $image_meta, $attachment_id = 0 ) {
		$dimensions = false;

		// Is it a full size image?
		if (
			isset( $image_meta['file'] ) &&
			str_contains( $image_src, WP_Formatting_Functions::wp_basename( $image_meta['file'] ) )
		) {
			$dimensions = array(
				(int) $image_meta['width'],
				(int) $image_meta['height'],
			);
		}

		if ( ! $dimensions && ! empty( $image_meta['sizes'] ) ) {
			$src_filename = WP_Formatting_Functions::wp_basename( $image_src );

			foreach ( $image_meta['sizes'] as $image_size_data ) {
				if ( $src_filename === $image_size_data['file'] ) {
					$dimensions = array(
						(int) $image_size_data['width'],
						(int) $image_size_data['height'],
					);

					break;
				}
			}
		}

		/**
		 * Filters the wp_image_src_get_dimensions() value.
		 *
		 * @since 5.7.0
		 *
		 * @param array|false $dimensions    Array with first element being the width
		 *                                   and second element being the height, or
		 *                                   false if dimensions could not be determined.
		 * @param string      $image_src     The image source file.
		 * @param array       $image_meta    The image meta data as returned by
		 *                                   'wp_get_attachment_metadata()'.
		 * @param int         $attachment_id The image attachment ID. Default 0.
		 */
		return apply_filters( 'wp_image_src_get_dimensions', $dimensions, $image_src, $image_meta, $attachment_id );
	}

	/** @see wp_image_add_srcset_and_sizes() */
	public static function wp_image_add_srcset_and_sizes( $image, $image_meta, $attachment_id ) {
		// Ensure the image meta exists.
		if ( empty( $image_meta['sizes'] ) ) {
			return $image;
		}

		$image_src         = preg_match( '/src="([^"]+)"/', $image, $match_src ) ? $match_src[1] : '';
		list( $image_src ) = explode( '?', $image_src );

		// Return early if we couldn't get the image source.
		if ( ! $image_src ) {
			return $image;
		}

		// Bail early if an image has been inserted and later edited.
		if ( isset( $image_meta['file'] ) && preg_match( '/-e[0-9]{13}/', $image_meta['file'], $img_edit_hash )
			&& ! str_contains( WP_Formatting_Functions::wp_basename( $image_src ), $img_edit_hash[0] )
		) {
			return $image;
		}

		$width  = preg_match( '/ width="([0-9]+)"/', $image, $match_width ) ? (int) $match_width[1] : 0;
		$height = preg_match( '/ height="([0-9]+)"/', $image, $match_height ) ? (int) $match_height[1] : 0;

		if ( $width && $height ) {
			$size_array = array( $width, $height );
		} else {
			$size_array = WP_Media_Functions::wp_image_src_get_dimensions( $image_src, $image_meta, $attachment_id );
			if ( ! $size_array ) {
				return $image;
			}
		}

		$srcset = WP_Media_Functions::wp_calculate_image_srcset( $size_array, $image_src, $image_meta, $attachment_id );

		if ( $srcset ) {
			// Check if there is already a 'sizes' attribute.
			$sizes = strpos( $image, ' sizes=' );

			if ( ! $sizes ) {
				$sizes = WP_Media_Functions::wp_calculate_image_sizes( $size_array, $image_src, $image_meta, $attachment_id );
			}
		}

		if ( $srcset && $sizes ) {
			// Format the 'srcset' and 'sizes' string and escape attributes.
			$attr = sprintf( ' srcset="%s"', WP_Formatting_Functions::esc_attr( $srcset ) );

			if ( is_string( $sizes ) ) {
				$attr .= sprintf( ' sizes="%s"', WP_Formatting_Functions::esc_attr( $sizes ) );
			}

			// Add the srcset and sizes attributes to the image markup.
			return preg_replace( '/<img ([^>]+?)[\/ ]*>/', '<img $1' . $attr . ' />', $image );
		}

		return $image;
	}

	/** @see wp_lazy_loading_enabled() */
	public static function wp_lazy_loading_enabled( $tag_name, $context ) {
		/*
		 * By default add to all 'img' and 'iframe' tags.
		 * See https://html.spec.whatwg.org/multipage/embedded-content.html#attr-img-loading
		 * See https://html.spec.whatwg.org/multipage/iframe-embed-object.html#attr-iframe-loading
		 */
		$default = ( 'img' === $tag_name || 'iframe' === $tag_name );

		/**
		 * Filters whether to add the `loading` attribute to the specified tag in the specified context.
		 *
		 * @since 5.5.0
		 *
		 * @param bool   $default  Default value.
		 * @param string $tag_name The tag name.
		 * @param string $context  Additional context, like the current filter name
		 *                         or the function name from where this was called.
		 */
		return (bool) apply_filters( 'wp_lazy_loading_enabled', $default, $tag_name, $context );
	}

	/** @see wp_filter_content_tags() */
	public static function wp_filter_content_tags( $content, $context = null ) {
		if ( null === $context ) {
			$context = WP_Plugin_Functions::current_filter();
		}

		$add_iframe_loading_attr = WP_Media_Functions::wp_lazy_loading_enabled( 'iframe', $context );

		if ( ! preg_match_all( '/<(img|iframe)\s[^>]+>/', $content, $matches, PREG_SET_ORDER ) ) {
			return $content;
		}

		// List of the unique `img` tags found in $content.
		$images = array();

		// List of the unique `iframe` tags found in $content.
		$iframes = array();

		foreach ( $matches as $match ) {
			list( $tag, $tag_name ) = $match;

			switch ( $tag_name ) {
				case 'img':
					if ( preg_match( '/wp-image-([0-9]+)/i', $tag, $class_id ) ) {
						$attachment_id = WP_Load_Functions::absint( $class_id[1] );

						if ( $attachment_id ) {
							/*
							 * If exactly the same image tag is used more than once, overwrite it.
							 * All identical tags will be replaced later with 'str_replace()'.
							 */
							$images[ $tag ] = $attachment_id;
							break;
						}
					}
					$images[ $tag ] = 0;
					break;
				case 'iframe':
					$iframes[ $tag ] = 0;
					break;
			}
		}

		// Reduce the array to unique attachment IDs.
		$attachment_ids = array_unique( array_filter( array_values( $images ) ) );

		if ( count( $attachment_ids ) > 1 ) {
			/*
			 * Warm the object cache with post and meta information for all found
			 * images to avoid making individual database calls.
			 */
			WP_Post_Functions::_prime_post_caches( $attachment_ids, false, true );
		}

		// Iterate through the matches in order of occurrence as it is relevant for whether or not to lazy-load.
		foreach ( $matches as $match ) {
			// Filter an image match.
			if ( isset( $images[ $match[0] ] ) ) {
				$filtered_image = $match[0];
				$attachment_id  = $images[ $match[0] ];

				// Add 'width' and 'height' attributes if applicable.
				if ( $attachment_id > 0 && ! str_contains( $filtered_image, ' width=' ) && ! str_contains( $filtered_image, ' height=' ) ) {
					$filtered_image = WP_Media_Functions::wp_img_tag_add_width_and_height_attr( $filtered_image, $context, $attachment_id );
				}

				// Add 'srcset' and 'sizes' attributes if applicable.
				if ( $attachment_id > 0 && ! str_contains( $filtered_image, ' srcset=' ) ) {
					$filtered_image = WP_Media_Functions::wp_img_tag_add_srcset_and_sizes_attr( $filtered_image, $context, $attachment_id );
				}

				// Add loading optimization attributes if applicable.
				$filtered_image = WP_Media_Functions::wp_img_tag_add_loading_optimization_attrs( $filtered_image, $context );

				// Adds 'auto' to the sizes attribute if applicable.
				$filtered_image = WP_Media_Functions::wp_img_tag_add_auto_sizes( $filtered_image );

				/**
				 * Filters an img tag within the content for a given context.
				 *
				 * @since 6.0.0
				 *
				 * @param string $filtered_image Full img tag with attributes that will replace the source img tag.
				 * @param string $context        Additional context, like the current filter name or the function name from where this was called.
				 * @param int    $attachment_id  The image attachment ID. May be 0 in case the image is not an attachment.
				 */
				$filtered_image = apply_filters( 'wp_content_img_tag', $filtered_image, $context, $attachment_id );

				if ( $filtered_image !== $match[0] ) {
					$content = str_replace( $match[0], $filtered_image, $content );
				}

				/*
				 * Unset image lookup to not run the same logic again unnecessarily if the same image tag is used more than
				 * once in the same blob of content.
				 */
				unset( $images[ $match[0] ] );
			}

			// Filter an iframe match.
			if ( isset( $iframes[ $match[0] ] ) ) {
				$filtered_iframe = $match[0];

				// Add 'loading' attribute if applicable.
				if ( $add_iframe_loading_attr && ! str_contains( $filtered_iframe, ' loading=' ) ) {
					$filtered_iframe = WP_Media_Functions::wp_iframe_tag_add_loading_attr( $filtered_iframe, $context );
				}

				if ( $filtered_iframe !== $match[0] ) {
					$content = str_replace( $match[0], $filtered_iframe, $content );
				}

				/*
				 * Unset iframe lookup to not run the same logic again unnecessarily if the same iframe tag is used more
				 * than once in the same blob of content.
				 */
				unset( $iframes[ $match[0] ] );
			}
		}

		return $content;
	}

	/** @see wp_img_tag_add_auto_sizes() */
	public static function wp_img_tag_add_auto_sizes( string $image ): string {
		/**
		 * Filters whether auto-sizes for lazy loaded images is enabled.
		 *
		 * @since 6.7.1
		 *
		 * @param bool $enabled Whether auto-sizes for lazy loaded images is enabled.
		 */
		if ( ! apply_filters( 'wp_img_tag_add_auto_sizes', true ) ) {
			return $image;
		}

		$processor = new WP_HTML_Tag_Processor( $image );

		// Bail if there is no IMG tag.
		if ( ! $processor->next_tag( array( 'tag_name' => 'IMG' ) ) ) {
			return $image;
		}

		// Bail early if the image is not lazy-loaded.
		$loading = $processor->get_attribute( 'loading' );
		if ( ! is_string( $loading ) || 'lazy' !== strtolower( trim( $loading, " \t\f\r\n" ) ) ) {
			return $image;
		}

		/*
		 * Bail early if the image doesn't have a width attribute.
		 * Per WordPress Core itself, lazy-loaded images should always have a width attribute.
		 * However, it is possible that lazy-loading could be added by a plugin, where we don't have that guarantee.
		 * As such, it still makes sense to ensure presence of a width attribute here in order to use `sizes=auto`.
		 */
		$width = $processor->get_attribute( 'width' );
		if ( ! is_string( $width ) || '' === $width ) {
			return $image;
		}

		$sizes = $processor->get_attribute( 'sizes' );

		// Bail early if the image is not responsive.
		if ( ! is_string( $sizes ) ) {
			return $image;
		}

		// Don't add 'auto' to the sizes attribute if it already exists.
		if ( WP_Media_Functions::wp_sizes_attribute_includes_valid_auto( $sizes ) ) {
			return $image;
		}

		$processor->set_attribute( 'sizes', "auto, $sizes" );
		return $processor->get_updated_html();
	}

	/** @see wp_sizes_attribute_includes_valid_auto() */
	public static function wp_sizes_attribute_includes_valid_auto( string $sizes_attr ): bool {
		list( $first_size ) = explode( ',', $sizes_attr, 2 );
		return 'auto' === strtolower( trim( $first_size, " \t\f\r\n" ) );
	}

	/** @see wp_enqueue_img_auto_sizes_contain_css_fix() */
	public static function wp_enqueue_img_auto_sizes_contain_css_fix(): void {
		// Back-compat for plugins that disable functionality by unhooking this action.
		$priority = WP_Plugin_Functions::has_action( 'wp_head', 'wp_print_auto_sizes_contain_css_fix' );
		if ( false === $priority ) {
			return;
		}
		WP_Plugin_Functions::remove_action( 'wp_head', 'wp_print_auto_sizes_contain_css_fix', $priority );

		/** This filter is documented in wp-includes/media.php */
		$add_auto_sizes = apply_filters( 'wp_img_tag_add_auto_sizes', true );
		if ( ! $add_auto_sizes ) {
			return;
		}

		$handle = 'wp-img-auto-sizes-contain';
		WP_Functions_Wp_Styles_Functions::wp_register_style( $handle, false );
		WP_Functions_Wp_Styles_Functions::wp_add_inline_style( $handle, 'img:is([sizes=auto i],[sizes^="auto," i]){contain-intrinsic-size:3000px 1500px}' );

		// Make sure inline style is printed first since it was previously printed at wp_head priority 1 and this preserves the CSS cascade.
		array_unshift( WP_Functions_Wp_Styles_Functions::wp_styles()->queue, $handle );
	}

	/** @see wp_img_tag_add_loading_optimization_attrs() */
	public static function wp_img_tag_add_loading_optimization_attrs( $image, $context ) {
		$src               = preg_match( '/ src=["\']?([^"\']*)/i', $image, $matche_src ) ? $matche_src[1] : null;
		$width             = preg_match( '/ width=["\']([0-9]+)["\']/', $image, $match_width ) ? (int) $match_width[1] : null;
		$height            = preg_match( '/ height=["\']([0-9]+)["\']/', $image, $match_height ) ? (int) $match_height[1] : null;
		$loading_val       = preg_match( '/ loading=["\']([A-Za-z]+)["\']/', $image, $match_loading ) ? $match_loading[1] : null;
		$fetchpriority_val = preg_match( '/ fetchpriority=["\']([A-Za-z]+)["\']/', $image, $match_fetchpriority ) ? $match_fetchpriority[1] : null;
		$decoding_val      = preg_match( '/ decoding=["\']([A-Za-z]+)["\']/', $image, $match_decoding ) ? $match_decoding[1] : null;

		/*
		 * Get loading optimization attributes to use.
		 * This must occur before the conditional check below so that even images
		 * that are ineligible for being lazy-loaded are considered.
		 */
		$optimization_attrs = WP_Media_Functions::wp_get_loading_optimization_attributes(
			'img',
			array(
				'src'           => $src,
				'width'         => $width,
				'height'        => $height,
				'loading'       => $loading_val,
				'fetchpriority' => $fetchpriority_val,
				'decoding'      => $decoding_val,
			),
			$context
		);

		// Images should have source for the loading optimization attributes to be added.
		if ( ! str_contains( $image, ' src="' ) ) {
			return $image;
		}

		if ( empty( $decoding_val ) ) {
			/**
			 * Filters the `decoding` attribute value to add to an image. Default 'async'.
			 *
			 * Returning a falsey value will omit the attribute.
			 *
			 * @since 6.1.0
			 *
			 * @param string|false|null $value   The `decoding` attribute value. Returning a falsey value
			 *                                   will result in the attribute being omitted for the image.
			 *                                   Otherwise, it may be: 'async', 'sync', or 'auto'. Defaults to false.
			 * @param string            $image   The HTML `img` tag to be filtered.
			 * @param string            $context Additional context about how the function was called
			 *                                   or where the img tag is.
			 */
			$filtered_decoding_attr = apply_filters(
				'wp_img_tag_add_decoding_attr',
				$optimization_attrs['decoding'] ?? false,
				$image,
				$context
			);

			// Validate the values after filtering.
			if ( isset( $optimization_attrs['decoding'] ) && ! $filtered_decoding_attr ) {
				// Unset `decoding` attribute if `$filtered_decoding_attr` is set to `false`.
				unset( $optimization_attrs['decoding'] );
			} elseif ( in_array( $filtered_decoding_attr, array( 'async', 'sync', 'auto' ), true ) ) {
				$optimization_attrs['decoding'] = $filtered_decoding_attr;
			}

			if ( ! empty( $optimization_attrs['decoding'] ) ) {
				$image = str_replace( '<img', '<img decoding="' . WP_Formatting_Functions::esc_attr( $optimization_attrs['decoding'] ) . '"', $image );
			}
		}

		// Images should have dimension attributes for the 'loading' and 'fetchpriority' attributes to be added.
		if ( ! str_contains( $image, ' width="' ) || ! str_contains( $image, ' height="' ) ) {
			return $image;
		}

		// Retained for backward compatibility.
		$loading_attrs_enabled = WP_Media_Functions::wp_lazy_loading_enabled( 'img', $context );

		if ( empty( $loading_val ) && $loading_attrs_enabled ) {
			/**
			 * Filters the `loading` attribute value to add to an image. Default 'lazy'.
			 *
			 * Returning `false` or an empty string will not add the attribute.
			 * Returning `true` will add the default value.
			 *
			 * @since 5.5.0
			 *
			 * @param string|bool $value   The `loading` attribute value. Returning a falsey value will result in
			 *                             the attribute being omitted for the image.
			 * @param string      $image   The HTML `img` tag to be filtered.
			 * @param string      $context Additional context about how the function was called or where the img tag is.
			 */
			$filtered_loading_attr = apply_filters(
				'wp_img_tag_add_loading_attr',
				$optimization_attrs['loading'] ?? false,
				$image,
				$context
			);

			// Validate the values after filtering.
			if ( isset( $optimization_attrs['loading'] ) && ! $filtered_loading_attr ) {
				// Unset `loading` attributes if `$filtered_loading_attr` is set to `false`.
				unset( $optimization_attrs['loading'] );
			} elseif ( in_array( $filtered_loading_attr, array( 'lazy', 'eager' ), true ) ) {
				/*
				 * If the filter changed the loading attribute to "lazy" when a fetchpriority attribute
				 * with value "high" is already present, trigger a warning since those two attribute
				 * values should be mutually exclusive.
				 *
				 * The same warning is present in `wp_get_loading_optimization_attributes()`, and here it
				 * is only intended for the specific scenario where the above filtered caused the problem.
				 */
				if ( isset( $optimization_attrs['fetchpriority'] ) && 'high' === $optimization_attrs['fetchpriority'] &&
					( $optimization_attrs['loading'] ?? false ) !== $filtered_loading_attr &&
					'lazy' === $filtered_loading_attr
				) {
					WP_Functions_Functions::_doing_it_wrong(
						'wp_img_tag_add_loading_optimization_attrs',
						__( 'An image should not be lazy-loaded and marked as high priority at the same time.' ),
						'6.3.0'
					);
				}

				// The filtered value will still be respected.
				$optimization_attrs['loading'] = $filtered_loading_attr;
			}

			if ( ! empty( $optimization_attrs['loading'] ) ) {
				$image = str_replace( '<img', '<img loading="' . WP_Formatting_Functions::esc_attr( $optimization_attrs['loading'] ) . '"', $image );
			}
		}

		if ( empty( $fetchpriority_val ) && ! empty( $optimization_attrs['fetchpriority'] ) ) {
			$image = str_replace( '<img', '<img fetchpriority="' . WP_Formatting_Functions::esc_attr( $optimization_attrs['fetchpriority'] ) . '"', $image );
		}

		return $image;
	}

	/** @see wp_img_tag_add_width_and_height_attr() */
	public static function wp_img_tag_add_width_and_height_attr( $image, $context, $attachment_id ) {
		$image_src         = preg_match( '/src="([^"]+)"/', $image, $match_src ) ? $match_src[1] : '';
		list( $image_src ) = explode( '?', $image_src );

		// Return early if we couldn't get the image source.
		if ( ! $image_src ) {
			return $image;
		}

		/**
		 * Filters whether to add the missing `width` and `height` HTML attributes to the img tag. Default `true`.
		 *
		 * Returning anything else than `true` will not add the attributes.
		 *
		 * @since 5.5.0
		 *
		 * @param bool   $value         The filtered value, defaults to `true`.
		 * @param string $image         The HTML `img` tag where the attribute should be added.
		 * @param string $context       Additional context about how the function was called or where the img tag is.
		 * @param int    $attachment_id The image attachment ID.
		 */
		$add = apply_filters( 'wp_img_tag_add_width_and_height_attr', true, $image, $context, $attachment_id );

		if ( true === $add ) {
			$image_meta = WP_Post_Functions::wp_get_attachment_metadata( $attachment_id );
			$size_array = WP_Media_Functions::wp_image_src_get_dimensions( $image_src, $image_meta, $attachment_id );

			if ( $size_array && $size_array[0] && $size_array[1] ) {
				// If the width is enforced through style (e.g. in an inline image), calculate the dimension attributes.
				$style_width = preg_match( '/style="width:\s*(\d+)px;"/', $image, $match_width ) ? (int) $match_width[1] : 0;
				if ( $style_width ) {
					$size_array[1] = (int) round( $size_array[1] * $style_width / $size_array[0] );
					$size_array[0] = $style_width;
				}

				$hw = trim( WP_Media_Functions::image_hwstring( $size_array[0], $size_array[1] ) );
				return str_replace( '<img', "<img {$hw}", $image );
			}
		}

		return $image;
	}

	/** @see wp_img_tag_add_srcset_and_sizes_attr() */
	public static function wp_img_tag_add_srcset_and_sizes_attr( $image, $context, $attachment_id ) {
		/**
		 * Filters whether to add the `srcset` and `sizes` HTML attributes to the img tag. Default `true`.
		 *
		 * Returning anything else than `true` will not add the attributes.
		 *
		 * @since 5.5.0
		 *
		 * @param bool   $value         The filtered value, defaults to `true`.
		 * @param string $image         The HTML `img` tag where the attribute should be added.
		 * @param string $context       Additional context about how the function was called or where the img tag is.
		 * @param int    $attachment_id The image attachment ID.
		 */
		$add = apply_filters( 'wp_img_tag_add_srcset_and_sizes_attr', true, $image, $context, $attachment_id );

		if ( true === $add ) {
			$image_meta = WP_Post_Functions::wp_get_attachment_metadata( $attachment_id );
			return WP_Media_Functions::wp_image_add_srcset_and_sizes( $image, $image_meta, $attachment_id );
		}

		return $image;
	}

	/** @see wp_iframe_tag_add_loading_attr() */
	public static function wp_iframe_tag_add_loading_attr( $iframe, $context ) {
		/*
		 * Get loading attribute value to use. This must occur before the conditional check below so that even iframes that
		 * are ineligible for being lazy-loaded are considered.
		 */
		$optimization_attrs = WP_Media_Functions::wp_get_loading_optimization_attributes(
			'iframe',
			array(
				/*
				 * The concrete values for width and height are not important here for now
				 * since fetchpriority is not yet supported for iframes.
				 * TODO: Use WP_HTML_Tag_Processor to extract actual values once support is
				 * added.
				 */
				'width'   => str_contains( $iframe, ' width="' ) ? 100 : null,
				'height'  => str_contains( $iframe, ' height="' ) ? 100 : null,
				// This function is never called when a 'loading' attribute is already present.
				'loading' => null,
			),
			$context
		);

		// Iframes should have source and dimension attributes for the `loading` attribute to be added.
		if ( ! str_contains( $iframe, ' src="' ) || ! str_contains( $iframe, ' width="' ) || ! str_contains( $iframe, ' height="' ) ) {
			return $iframe;
		}

		$value = $optimization_attrs['loading'] ?? false;

		/**
		 * Filters the `loading` attribute value to add to an iframe. Default 'lazy'.
		 *
		 * Returning `false` or an empty string will not add the attribute.
		 * Returning `true` will add the default value.
		 *
		 * @since 5.7.0
		 *
		 * @param string|bool $value   The `loading` attribute value. Returning a falsey value will result in
		 *                             the attribute being omitted for the iframe.
		 * @param string      $iframe  The HTML `iframe` tag to be filtered.
		 * @param string      $context Additional context about how the function was called or where the iframe tag is.
		 */
		$value = apply_filters( 'wp_iframe_tag_add_loading_attr', $value, $iframe, $context );

		if ( $value ) {
			if ( ! in_array( $value, array( 'lazy', 'eager' ), true ) ) {
				$value = 'lazy';
			}

			return str_replace( '<iframe', '<iframe loading="' . WP_Formatting_Functions::esc_attr( $value ) . '"', $iframe );
		}

		return $iframe;
	}

	/** @see _wp_post_thumbnail_class_filter() */
	public static function _wp_post_thumbnail_class_filter( $attr ) {
		$attr['class'] .= ' wp-post-image';
		return $attr;
	}

	/** @see _wp_post_thumbnail_class_filter_add() */
	public static function _wp_post_thumbnail_class_filter_add( $attr ) {
		WP_Plugin_Functions::add_filter( 'wp_get_attachment_image_attributes', '_wp_post_thumbnail_class_filter' );
	}

	/** @see _wp_post_thumbnail_class_filter_remove() */
	public static function _wp_post_thumbnail_class_filter_remove( $attr ) {
		WP_Plugin_Functions::remove_filter( 'wp_get_attachment_image_attributes', '_wp_post_thumbnail_class_filter' );
	}

	/** @see _wp_post_thumbnail_context_filter() */
	public static function _wp_post_thumbnail_context_filter( $context ) {
		return 'the_post_thumbnail';
	}

	/** @see _wp_post_thumbnail_context_filter_add() */
	public static function _wp_post_thumbnail_context_filter_add() {
		WP_Plugin_Functions::add_filter( 'wp_get_attachment_image_context', '_wp_post_thumbnail_context_filter' );
	}

	/** @see _wp_post_thumbnail_context_filter_remove() */
	public static function _wp_post_thumbnail_context_filter_remove() {
		WP_Plugin_Functions::remove_filter( 'wp_get_attachment_image_context', '_wp_post_thumbnail_context_filter' );
	}

	/** @see img_caption_shortcode() */
	public static function img_caption_shortcode( $attr, $content = '' ) {
		// New-style shortcode with the caption inside the shortcode with the link and image tags.
		if ( ! isset( $attr['caption'] ) ) {
			if ( preg_match( '#((?:<a [^>]+>\s*)?<img [^>]+>(?:\s*</a>)?)(.*)#is', $content, $matches ) ) {
				$content         = $matches[1];
				$attr['caption'] = trim( $matches[2] );
			}
		} elseif ( str_contains( $attr['caption'], '<' ) ) {
			$attr['caption'] = WP_Kses_Functions::wp_kses( $attr['caption'], 'post' );
		}

		/**
		 * Filters the default caption shortcode output.
		 *
		 * If the filtered output isn't empty, it will be used instead of generating
		 * the default caption template.
		 *
		 * @since 2.6.0
		 *
		 * @see img_caption_shortcode()
		 *
		 * @param string $output  The caption output. Default empty.
		 * @param array  $attr    Attributes of the caption shortcode.
		 * @param string $content The image element, possibly wrapped in a hyperlink.
		 */
		$output = apply_filters( 'img_caption_shortcode', '', $attr, $content );

		if ( ! empty( $output ) ) {
			return $output;
		}

		/**
		 * @var array{
		 *     id: string,
		 *     caption_id: string,
		 *     align: string,
		 *     width: string,
		 *     caption: string,
		 *     class: string,
		 * } $atts
		 */
		$atts = WP_Shortcodes_Functions::shortcode_atts(
			array(
				'id'         => '',
				'caption_id' => '',
				'align'      => 'alignnone',
				'width'      => '',
				'caption'    => '',
				'class'      => '',
			),
			$attr,
			'caption'
		);

		$atts['width'] = (int) $atts['width'];

		if ( $atts['width'] < 1 || empty( $atts['caption'] ) ) {
			return $content;
		}

		$id               = '';
		$caption_id       = '';
		$describedby      = '';
		$unique_id_value  = '';
		$caption_id_value = '';

		if ( $atts['id'] ) {
			$atts['id']      = WP_Formatting_Functions::sanitize_html_class( $atts['id'] );
			$unique_id_value = (string) preg_replace( '/-1$/', '', WP_Functions_Functions::wp_unique_prefixed_id( $atts['id'] . '-' ) );
			$id              = 'id="' . WP_Formatting_Functions::esc_attr( $unique_id_value ) . '" ';
		}

		if ( $atts['caption_id'] ) {
			// User explicitly provided a caption_id - make it unique.
			$atts['caption_id'] = WP_Formatting_Functions::sanitize_html_class( $atts['caption_id'] );
			$caption_id_value   = preg_replace( '/-1$/', '', WP_Functions_Functions::wp_unique_prefixed_id( $atts['caption_id'] . '-' ) );
		} elseif ( $unique_id_value ) {
			// Derive from the already-unique figure ID - guaranteed unique, no need for second call.
			$caption_id_value = 'caption-' . str_replace( '_', '-', $unique_id_value );
		}

		if ( $caption_id_value ) {
			$caption_id  = 'id="' . WP_Formatting_Functions::esc_attr( $caption_id_value ) . '" ';
			$describedby = 'aria-describedby="' . WP_Formatting_Functions::esc_attr( $caption_id_value ) . '" ';
		}

		$class = trim( 'wp-caption ' . $atts['align'] . ' ' . $atts['class'] );

		$html5 = WP_Theme_Functions::current_theme_supports( 'html5', 'caption' );
		// HTML5 captions never added the extra 10px to the image width.
		$width = $html5 ? $atts['width'] : ( 10 + $atts['width'] );

		/**
		 * Filters the width of an image's caption.
		 *
		 * By default, the caption is 10 pixels greater than the width of the image,
		 * to prevent post content from running up against a floated image.
		 *
		 * @since 3.7.0
		 *
		 * @see img_caption_shortcode()
		 *
		 * @param int    $width    Width of the caption in pixels. To remove this inline style,
		 *                         return zero.
		 * @param array  $atts     Attributes of the caption shortcode.
		 * @param string $content  The image element, possibly wrapped in a hyperlink.
		 */
		$caption_width = apply_filters( 'img_caption_shortcode_width', $width, $atts, $content );

		$style = '';

		if ( $caption_width ) {
			$style = 'style="width: ' . (int) $caption_width . 'px" ';
		}

		if ( $html5 ) {
			$html = sprintf(
				'<figure %s%s%sclass="%s">%s%s</figure>',
				$id,
				$describedby,
				$style,
				WP_Formatting_Functions::esc_attr( $class ),
				WP_Shortcodes_Functions::do_shortcode( $content ),
				sprintf(
					'<figcaption %sclass="wp-caption-text">%s</figcaption>',
					$caption_id,
					$atts['caption']
				)
			);
		} else {
			$html = sprintf(
				'<div %s%sclass="%s">%s%s</div>',
				$id,
				$style,
				WP_Formatting_Functions::esc_attr( $class ),
				str_replace( '<img ', '<img ' . $describedby, WP_Shortcodes_Functions::do_shortcode( $content ) ),
				sprintf(
					'<p %sclass="wp-caption-text">%s</p>',
					$caption_id,
					$atts['caption']
				)
			);
		}

		return $html;
	}

	/** @see gallery_shortcode() */
	public static function gallery_shortcode( $attr ) {
		$post = WP_Post_Functions::get_post();

		static $instance = 0;
		++$instance;

		if ( ! empty( $attr['ids'] ) ) {
			// 'ids' is explicitly ordered, unless you specify otherwise.
			if ( empty( $attr['orderby'] ) ) {
				$attr['orderby'] = 'post__in';
			}
			$attr['include'] = $attr['ids'];
		}

		/**
		 * Filters the default gallery shortcode output.
		 *
		 * If the filtered output isn't empty, it will be used instead of generating
		 * the default gallery template.
		 *
		 * @since 2.5.0
		 * @since 4.2.0 The `$instance` parameter was added.
		 *
		 * @see gallery_shortcode()
		 *
		 * @param string $output   The gallery output. Default empty.
		 * @param array  $attr     Attributes of the gallery shortcode.
		 * @param int    $instance Unique numeric ID of this gallery shortcode instance.
		 */
		$output = apply_filters( 'post_gallery', '', $attr, $instance );

		if ( ! empty( $output ) ) {
			return $output;
		}

		$html5 = WP_Theme_Functions::current_theme_supports( 'html5', 'gallery' );
		$atts  = WP_Shortcodes_Functions::shortcode_atts(
			array(
				'order'      => 'ASC',
				'orderby'    => 'menu_order ID',
				'id'         => $post ? $post->ID : 0,
				'itemtag'    => $html5 ? 'figure' : 'dl',
				'icontag'    => $html5 ? 'div' : 'dt',
				'captiontag' => $html5 ? 'figcaption' : 'dd',
				'columns'    => 3,
				'size'       => 'thumbnail',
				'include'    => '',
				'exclude'    => '',
				'link'       => '',
			),
			$attr,
			'gallery'
		);

		$id = (int) $atts['id'];

		if ( ! empty( $atts['include'] ) ) {
			$_attachments = WP_Post_Functions::get_posts(
				array(
					'include'        => $atts['include'],
					'post_status'    => 'inherit',
					'post_type'      => 'attachment',
					'post_mime_type' => 'image',
					'order'          => $atts['order'],
					'orderby'        => $atts['orderby'],
				)
			);

			$attachments = array();
			foreach ( $_attachments as $key => $val ) {
				$attachments[ $val->ID ] = $_attachments[ $key ];
			}
		} elseif ( ! empty( $atts['exclude'] ) ) {
			$post_parent_id = $id;
			$attachments    = WP_Post_Functions::get_children(
				array(
					'post_parent'    => $id,
					'exclude'        => $atts['exclude'],
					'post_status'    => 'inherit',
					'post_type'      => 'attachment',
					'post_mime_type' => 'image',
					'order'          => $atts['order'],
					'orderby'        => $atts['orderby'],
				)
			);
		} else {
			$post_parent_id = $id;
			$attachments    = WP_Post_Functions::get_children(
				array(
					'post_parent'    => $id,
					'post_status'    => 'inherit',
					'post_type'      => 'attachment',
					'post_mime_type' => 'image',
					'order'          => $atts['order'],
					'orderby'        => $atts['orderby'],
				)
			);
		}

		if ( ! empty( $post_parent_id ) ) {
			$post_parent = WP_Post_Functions::get_post( $post_parent_id );

			// Terminate the shortcode execution if the user cannot read the post or it is password-protected.
			if ( ! WP_Post_Functions::is_post_publicly_viewable( $post_parent->ID ) && ! WP_Capabilities_Functions::current_user_can( 'read_post', $post_parent->ID )
				|| WP_Post_Template_Functions::post_password_required( $post_parent )
			) {
				return '';
			}
		}

		if ( empty( $attachments ) ) {
			return '';
		}

		if ( WP_Query_Functions::is_feed() ) {
			$output = "\n";
			foreach ( $attachments as $att_id => $attachment ) {
				if ( ! empty( $atts['link'] ) ) {
					if ( 'none' === $atts['link'] ) {
						$output .= WP_Media_Functions::wp_get_attachment_image( $att_id, $atts['size'], false, $attr );
					} else {
						$output .= WP_Post_Template_Functions::wp_get_attachment_link( $att_id, $atts['size'], false );
					}
				} else {
					$output .= WP_Post_Template_Functions::wp_get_attachment_link( $att_id, $atts['size'], true );
				}
				$output .= "\n";
			}
			return $output;
		}

		$itemtag    = WP_Formatting_Functions::tag_escape( $atts['itemtag'] );
		$captiontag = WP_Formatting_Functions::tag_escape( $atts['captiontag'] );
		$icontag    = WP_Formatting_Functions::tag_escape( $atts['icontag'] );
		$valid_tags = WP_Kses_Functions::wp_kses_allowed_html( 'post' );
		if ( ! isset( $valid_tags[ $itemtag ] ) ) {
			$itemtag = 'dl';
		}
		if ( ! isset( $valid_tags[ $captiontag ] ) ) {
			$captiontag = 'dd';
		}
		if ( ! isset( $valid_tags[ $icontag ] ) ) {
			$icontag = 'dt';
		}

		$columns   = (int) $atts['columns'];
		$itemwidth = $columns > 0 ? floor( 100 / $columns ) : 100;
		$float     = WP_L10n_Functions::is_rtl() ? 'right' : 'left';

		$selector = "gallery-{$instance}";

		$gallery_style = '';

		/**
		 * Filters whether to print default gallery styles.
		 *
		 * @since 3.1.0
		 * @since 3.9.0 Set the default to false when the theme supports HTML5 galleries.
		 *
		 * @param bool $print Whether to print default gallery styles.
		 *                    Defaults to false if the theme supports HTML5 galleries.
		 *                    Otherwise, defaults to true.
		 */
		if ( apply_filters( 'use_default_gallery_style', ! $html5 ) ) {
			$gallery_style = "
		<style>
			#{$selector} {
				margin: auto;
			}
			#{$selector} .gallery-item {
				float: {$float};
				margin-top: 10px;
				text-align: center;
				width: {$itemwidth}%;
			}
			#{$selector} img {
				border: 2px solid #cfcfcf;
			}
			#{$selector} .gallery-caption {
				margin-left: 0;
			}
			/* see gallery_shortcode() in wp-includes/media.php */
		</style>\n\t\t";
		}

		$size_class  = WP_Formatting_Functions::sanitize_html_class( is_array( $atts['size'] ) ? implode( 'x', $atts['size'] ) : $atts['size'] );
		$gallery_div = "<div id='$selector' class='gallery galleryid-{$id} gallery-columns-{$columns} gallery-size-{$size_class}'>";

		/**
		 * Filters the gallery shortcode's default CSS styles and opening HTML div container.
		 *
		 * To remove the CSS entirely, use the `use_default_gallery_style` filter instead:
		 *
		 *     add_filter( 'use_default_gallery_style', '__return_false' );
		 *
		 * @since 2.5.0
		 * @since 3.1.0 Added classes for number of columns and size to opening div.
		 * @since 5.3.0 Removed the `type` attribute for `style` tags when the theme
		 *              supports HTML5 style, and changed the quotes from single to
		 *              double for other themes.
		 * @since 7.0.0 Removed the `type` attribute for any theme.
		 *
		 * @param string $gallery_style Default CSS styles and opening HTML div container
		 *                              for the gallery shortcode output.
		 */
		$output = apply_filters( 'gallery_style', $gallery_style . $gallery_div );

		$i = 0;

		foreach ( $attachments as $id => $attachment ) {

			$attr = ( trim( $attachment->post_excerpt ) ) ? array( 'aria-describedby' => "$selector-$id" ) : '';

			if ( ! empty( $atts['link'] ) && 'file' === $atts['link'] ) {
				$image_output = WP_Post_Template_Functions::wp_get_attachment_link( $id, $atts['size'], false, false, false, $attr );
			} elseif ( ! empty( $atts['link'] ) && 'none' === $atts['link'] ) {
				$image_output = WP_Media_Functions::wp_get_attachment_image( $id, $atts['size'], false, $attr );
			} else {
				$image_output = WP_Post_Template_Functions::wp_get_attachment_link( $id, $atts['size'], true, false, false, $attr );
			}

			$image_meta = WP_Post_Functions::wp_get_attachment_metadata( $id );

			$orientation = '';

			if ( isset( $image_meta['height'], $image_meta['width'] ) ) {
				$orientation = ( $image_meta['height'] > $image_meta['width'] ) ? 'portrait' : 'landscape';
			}

			$output .= "<{$itemtag} class='gallery-item'>";
			$output .= "
			<{$icontag} class='gallery-icon {$orientation}'>
				$image_output
			</{$icontag}>";

			if ( $captiontag && trim( $attachment->post_excerpt ) ) {
				$output .= "
				<{$captiontag} class='wp-caption-text gallery-caption' id='$selector-$id'>
				" . WP_Formatting_Functions::wptexturize( $attachment->post_excerpt ) . "
				</{$captiontag}>";
			}

			$output .= "</{$itemtag}>";

			if ( ! $html5 && $columns > 0 && 0 === ++$i % $columns ) {
				$output .= '<br style="clear: both" />';
			}
		}

		if ( ! $html5 && $columns > 0 && 0 !== $i % $columns ) {
			$output .= "
			<br style='clear: both' />";
		}

		$output .= "
		</div>\n";

		return $output;
	}

	/** @see wp_playlist_scripts() */
	public static function wp_playlist_scripts( $type ) {
		WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'wp-mediaelement' );
		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'wp-playlist' );
		WP_Plugin_Functions::add_action( 'wp_footer', 'wp_underscore_playlist_templates', 0 );
		WP_Plugin_Functions::add_action( 'admin_footer', 'wp_underscore_playlist_templates', 0 );
	}

	/** @see wp_mediaelement_fallback() */
	public static function wp_mediaelement_fallback( $url ) {
		/**
		 * Filters the MediaElement fallback output for no-JS.
		 *
		 * @since 3.6.0
		 *
		 * @param string $output Fallback output for no-JS.
		 * @param string $url    Media file URL.
		 */
		return apply_filters( 'wp_mediaelement_fallback', sprintf( '<a href="%1$s">%1$s</a>', WP_Formatting_Functions::esc_url( $url ) ), $url );
	}

	/** @see wp_get_audio_extensions() */
	public static function wp_get_audio_extensions() {
		/**
		 * Filters the list of supported audio formats.
		 *
		 * @since 3.6.0
		 *
		 * @param string[] $extensions An array of supported audio formats. Defaults are
		 *                            'mp3', 'ogg', 'flac', 'm4a', 'wav'.
		 */
		return apply_filters( 'wp_audio_extensions', array( 'mp3', 'ogg', 'flac', 'm4a', 'wav' ) );
	}

	/** @see wp_get_attachment_id3_keys() */
	public static function wp_get_attachment_id3_keys( $attachment, $context = 'display' ) {
		$fields = array(
			'artist' => __( 'Artist' ),
			'album'  => __( 'Album' ),
		);

		if ( 'display' === $context ) {
			$fields['genre']            = __( 'Genre' );
			$fields['year']             = __( 'Year' );
			$fields['length_formatted'] = _x( 'Length', 'video or audio' );
		} elseif ( 'js' === $context ) {
			$fields['bitrate']      = __( 'Bitrate' );
			$fields['bitrate_mode'] = __( 'Bitrate Mode' );
		}

		/**
		 * Filters the editable list of keys to look up data from an attachment's metadata.
		 *
		 * @since 3.9.0
		 *
		 * @param array   $fields     Key/value pairs of field keys to labels.
		 * @param WP_Post $attachment Attachment object.
		 * @param string  $context    The context. Accepts 'edit', 'display'. Default 'display'.
		 */
		return apply_filters( 'wp_get_attachment_id3_keys', $fields, $attachment, $context );
	}

	/** @see wp_audio_shortcode() */
	public static function wp_audio_shortcode( $attr, $content = '' ) {
		$post_id = WP_Post_Functions::get_post() ? WP_Post_Template_Functions::get_the_ID() : 0;

		static $instance = 0;
		++$instance;

		/**
		 * Filters the default audio shortcode output.
		 *
		 * If the filtered output isn't empty, it will be used instead of generating the default audio template.
		 *
		 * @since 3.6.0
		 *
		 * @param string $html     Empty variable to be replaced with shortcode markup.
		 * @param array  $attr     Attributes of the shortcode. See {@see wp_audio_shortcode()}.
		 * @param string $content  Shortcode content.
		 * @param int    $instance Unique numeric ID of this audio shortcode instance.
		 */
		$override = apply_filters( 'wp_audio_shortcode_override', '', $attr, $content, $instance );

		if ( '' !== $override ) {
			return $override;
		}

		$audio = null;

		$default_types = WP_Media_Functions::wp_get_audio_extensions();
		$defaults_atts = array(
			'src'      => '',
			'loop'     => '',
			'autoplay' => '',
			'muted'    => 'false',
			'preload'  => 'none',
			'class'    => 'wp-audio-shortcode',
			'style'    => 'width: 100%;',
		);
		foreach ( $default_types as $type ) {
			$defaults_atts[ $type ] = '';
		}

		$atts = WP_Shortcodes_Functions::shortcode_atts( $defaults_atts, $attr, 'audio' );

		$primary = false;
		if ( ! empty( $atts['src'] ) ) {
			$type = WP_Functions_Functions::wp_check_filetype( $atts['src'], WP_Functions_Functions::wp_get_mime_types() );

			if ( ! in_array( strtolower( $type['ext'] ), $default_types, true ) ) {
				return sprintf( '<a class="wp-embedded-audio" href="%s">%s</a>', WP_Formatting_Functions::esc_url( $atts['src'] ), WP_Formatting_Functions::esc_html( $atts['src'] ) );
			}

			$primary = true;
			array_unshift( $default_types, 'src' );
		} else {
			foreach ( $default_types as $ext ) {
				if ( ! empty( $atts[ $ext ] ) ) {
					$type = WP_Functions_Functions::wp_check_filetype( $atts[ $ext ], WP_Functions_Functions::wp_get_mime_types() );

					if ( strtolower( $type['ext'] ) === $ext ) {
						$primary = true;
					}
				}
			}
		}

		if ( ! $primary ) {
			$audios = WP_Media_Functions::get_attached_media( 'audio', $post_id );

			if ( empty( $audios ) ) {
				return null;
			}

			$audio       = reset( $audios );
			$atts['src'] = WP_Post_Functions::wp_get_attachment_url( $audio->ID );

			if ( empty( $atts['src'] ) ) {
				return null;
			}

			array_unshift( $default_types, 'src' );
		}

		/**
		 * Filters the media library used for the audio shortcode.
		 *
		 * @since 3.6.0
		 *
		 * @param string $library Media library used for the audio shortcode.
		 */
		$library = apply_filters( 'wp_audio_shortcode_library', 'mediaelement' );

		if ( 'mediaelement' === $library && WP_Plugin_Functions::did_action( 'init' ) ) {
			WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'wp-mediaelement' );
			WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'wp-mediaelement' );
		}

		/**
		 * Filters the class attribute for the audio shortcode output container.
		 *
		 * @since 3.6.0
		 * @since 4.9.0 The `$atts` parameter was added.
		 *
		 * @param string $class CSS class or list of space-separated classes.
		 * @param array  $atts  Array of audio shortcode attributes.
		 */
		$atts['class'] = apply_filters( 'wp_audio_shortcode_class', $atts['class'], $atts );

		$html_atts = array(
			'class'    => $atts['class'],
			'id'       => sprintf( 'audio-%d-%d', $post_id, $instance ),
			'loop'     => WP_Functions_Functions::wp_validate_boolean( $atts['loop'] ),
			'autoplay' => WP_Functions_Functions::wp_validate_boolean( $atts['autoplay'] ),
			'muted'    => WP_Functions_Functions::wp_validate_boolean( $atts['muted'] ),
			'preload'  => $atts['preload'],
			'style'    => $atts['style'],
		);

		// These ones should just be omitted altogether if they are blank.
		foreach ( array( 'loop', 'autoplay', 'preload', 'muted' ) as $a ) {
			if ( empty( $html_atts[ $a ] ) ) {
				unset( $html_atts[ $a ] );
			}
		}

		$attr_strings = array();

		foreach ( $html_atts as $attribute_name => $attribute_value ) {
			if ( in_array( $attribute_name, array( 'loop', 'autoplay', 'muted' ), true ) && true === $attribute_value ) {
				// Add boolean attributes without a value.
				$attr_strings[] = WP_Formatting_Functions::esc_attr( $attribute_name );
			} elseif ( 'preload' === $attribute_name && ! empty( $attribute_value ) ) {
				// Handle the preload attribute with specific allowed values.
				$allowed_preload_values = array( 'none', 'metadata', 'auto' );
				if ( in_array( $attribute_value, $allowed_preload_values, true ) ) {
					$attr_strings[] = sprintf( '%s="%s"', WP_Formatting_Functions::esc_attr( $attribute_name ), WP_Formatting_Functions::esc_attr( $attribute_value ) );
				}
			} else {
				// For other attributes, include the value.
				$attr_strings[] = sprintf( '%s="%s"', WP_Formatting_Functions::esc_attr( $attribute_name ), WP_Formatting_Functions::esc_attr( $attribute_value ) );
			}
		}

		$html    = sprintf( '<audio %s controls="controls">', implode( ' ', $attr_strings ) );
		$fileurl = '';
		$source  = '<source type="%s" src="%s" />';

		foreach ( $default_types as $fallback ) {
			if ( ! empty( $atts[ $fallback ] ) ) {
				if ( empty( $fileurl ) ) {
					$fileurl = $atts[ $fallback ];
				}

				$type  = WP_Functions_Functions::wp_check_filetype( $atts[ $fallback ], WP_Functions_Functions::wp_get_mime_types() );
				$url   = WP_Functions_Functions::add_query_arg( '_', $instance, $atts[ $fallback ] );
				$html .= sprintf( $source, $type['type'], WP_Formatting_Functions::esc_url( $url ) );
			}
		}

		if ( 'mediaelement' === $library ) {
			$html .= WP_Media_Functions::wp_mediaelement_fallback( $fileurl );
		}

		$html .= '</audio>';

		/**
		 * Filters the audio shortcode output.
		 *
		 * @since 3.6.0
		 *
		 * @param string $html    Audio shortcode HTML output.
		 * @param array  $atts    Array of audio shortcode attributes.
		 * @param string $audio   Audio file.
		 * @param int    $post_id Post ID.
		 * @param string $library Media library used for the audio shortcode.
		 */
		return apply_filters( 'wp_audio_shortcode', $html, $atts, $audio, $post_id, $library );
	}

	/** @see wp_get_video_extensions() */
	public static function wp_get_video_extensions() {
		/**
		 * Filters the list of supported video formats.
		 *
		 * @since 3.6.0
		 *
		 * @param string[] $extensions An array of supported video formats. Defaults are
		 *                             'mp4', 'm4v', 'webm', 'ogv', 'flv'.
		 */
		return apply_filters( 'wp_video_extensions', array( 'mp4', 'm4v', 'webm', 'ogv', 'flv' ) );
	}

	/** @see wp_video_shortcode() */
	public static function wp_video_shortcode( $attr, $content = '' ) {
		global $content_width;
		$post_id = WP_Post_Functions::get_post() ? WP_Post_Template_Functions::get_the_ID() : 0;

		static $instance = 0;
		++$instance;

		/**
		 * Filters the default video shortcode output.
		 *
		 * If the filtered output isn't empty, it will be used instead of generating
		 * the default video template.
		 *
		 * @since 3.6.0
		 *
		 * @see wp_video_shortcode()
		 *
		 * @param string $html     Empty variable to be replaced with shortcode markup.
		 * @param array  $attr     Attributes of the shortcode. See {@see wp_video_shortcode()}.
		 * @param string $content  Video shortcode content.
		 * @param int    $instance Unique numeric ID of this video shortcode instance.
		 */
		$override = apply_filters( 'wp_video_shortcode_override', '', $attr, $content, $instance );

		if ( '' !== $override ) {
			return $override;
		}

		$video = null;

		$default_types = WP_Media_Functions::wp_get_video_extensions();
		$defaults_atts = array(
			'src'      => '',
			'poster'   => '',
			'loop'     => '',
			'autoplay' => '',
			'muted'    => 'false',
			'preload'  => 'metadata',
			'width'    => 640,
			'height'   => 360,
			'class'    => 'wp-video-shortcode',
		);

		foreach ( $default_types as $type ) {
			$defaults_atts[ $type ] = '';
		}

		$atts = WP_Shortcodes_Functions::shortcode_atts( $defaults_atts, $attr, 'video' );

		if ( WP_Load_Functions::is_admin() ) {
			// Shrink the video so it isn't huge in the admin.
			if ( $atts['width'] > $defaults_atts['width'] ) {
				$atts['height'] = round( ( $atts['height'] * $defaults_atts['width'] ) / $atts['width'] );
				$atts['width']  = $defaults_atts['width'];
			}
		} else {
			// If the video is bigger than the theme.
			if ( ! empty( $content_width ) && $atts['width'] > $content_width ) {
				$atts['height'] = round( ( $atts['height'] * $content_width ) / $atts['width'] );
				$atts['width']  = $content_width;
			}
		}

		$is_vimeo      = false;
		$is_youtube    = false;
		$yt_pattern    = '#^https?://(?:www\.)?(?:youtube\.com/watch|youtu\.be/)#';
		$vimeo_pattern = '#^https?://(.+\.)?vimeo\.com/.*#';

		$primary = false;
		if ( ! empty( $atts['src'] ) ) {
			$is_vimeo   = ( preg_match( $vimeo_pattern, $atts['src'] ) );
			$is_youtube = ( preg_match( $yt_pattern, $atts['src'] ) );

			if ( ! $is_youtube && ! $is_vimeo ) {
				$type = WP_Functions_Functions::wp_check_filetype( $atts['src'], WP_Functions_Functions::wp_get_mime_types() );

				if ( ! in_array( strtolower( $type['ext'] ), $default_types, true ) ) {
					return sprintf( '<a class="wp-embedded-video" href="%s">%s</a>', WP_Formatting_Functions::esc_url( $atts['src'] ), WP_Formatting_Functions::esc_html( $atts['src'] ) );
				}
			}

			if ( $is_vimeo ) {
				WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'mediaelement-vimeo' );
			}

			$primary = true;
			array_unshift( $default_types, 'src' );
		} else {
			foreach ( $default_types as $ext ) {
				if ( ! empty( $atts[ $ext ] ) ) {
					$type = WP_Functions_Functions::wp_check_filetype( $atts[ $ext ], WP_Functions_Functions::wp_get_mime_types() );
					if ( strtolower( $type['ext'] ) === $ext ) {
						$primary = true;
					}
				}
			}
		}

		if ( ! $primary ) {
			$videos = WP_Media_Functions::get_attached_media( 'video', $post_id );
			if ( empty( $videos ) ) {
				return null;
			}

			$video       = reset( $videos );
			$atts['src'] = WP_Post_Functions::wp_get_attachment_url( $video->ID );
			if ( empty( $atts['src'] ) ) {
				return null;
			}

			array_unshift( $default_types, 'src' );
		}

		/**
		 * Filters the media library used for the video shortcode.
		 *
		 * @since 3.6.0
		 *
		 * @param string $library Media library used for the video shortcode.
		 */
		$library = apply_filters( 'wp_video_shortcode_library', 'mediaelement' );
		if ( 'mediaelement' === $library && WP_Plugin_Functions::did_action( 'init' ) ) {
			WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'wp-mediaelement' );
			WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'wp-mediaelement' );
			WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'mediaelement-vimeo' );
		}

		/*
		 * MediaElement.js has issues with some URL formats for Vimeo and YouTube,
		 * so update the URL to prevent the ME.js player from breaking.
		 */
		if ( 'mediaelement' === $library ) {
			if ( $is_youtube ) {
				// Remove `feature` query arg and force SSL - see #40866.
				$atts['src'] = WP_Functions_Functions::remove_query_arg( 'feature', $atts['src'] );
				$atts['src'] = WP_Link_Template_Functions::set_url_scheme( $atts['src'], 'https' );
			} elseif ( $is_vimeo ) {
				// Remove all query arguments and force SSL - see #40866.
				$parsed_vimeo_url = WP_HTTP_Functions::wp_parse_url( $atts['src'] );
				$vimeo_src        = 'https://' . $parsed_vimeo_url['host'] . $parsed_vimeo_url['path'];

				// Add loop param for mejs bug - see #40977, not needed after #39686.
				$loop        = $atts['loop'] ? '1' : '0';
				$atts['src'] = WP_Functions_Functions::add_query_arg( 'loop', $loop, $vimeo_src );
			}
		}

		/**
		 * Filters the class attribute for the video shortcode output container.
		 *
		 * @since 3.6.0
		 * @since 4.9.0 The `$atts` parameter was added.
		 *
		 * @param string $class CSS class or list of space-separated classes.
		 * @param array  $atts  Array of video shortcode attributes.
		 */
		$atts['class'] = apply_filters( 'wp_video_shortcode_class', $atts['class'], $atts );

		$html_atts = array(
			'class'    => $atts['class'],
			'id'       => sprintf( 'video-%d-%d', $post_id, $instance ),
			'width'    => WP_Load_Functions::absint( $atts['width'] ),
			'height'   => WP_Load_Functions::absint( $atts['height'] ),
			'poster'   => WP_Formatting_Functions::esc_url( $atts['poster'] ),
			'loop'     => WP_Functions_Functions::wp_validate_boolean( $atts['loop'] ),
			'autoplay' => WP_Functions_Functions::wp_validate_boolean( $atts['autoplay'] ),
			'muted'    => WP_Functions_Functions::wp_validate_boolean( $atts['muted'] ),
			'preload'  => $atts['preload'],
		);

		// These ones should just be omitted altogether if they are blank.
		foreach ( array( 'poster', 'loop', 'autoplay', 'preload', 'muted' ) as $a ) {
			if ( empty( $html_atts[ $a ] ) ) {
				unset( $html_atts[ $a ] );
			}
		}

		$attr_strings = array();
		foreach ( $html_atts as $attribute_name => $attribute_value ) {
			if ( in_array( $attribute_name, array( 'loop', 'autoplay', 'muted' ), true ) && true === $attribute_value ) {
				// Add boolean attributes without their value for true.
				$attr_strings[] = WP_Formatting_Functions::esc_attr( $attribute_name );
			} elseif ( 'preload' === $attribute_name && ! empty( $attribute_value ) ) {
				// Handle the preload attribute with specific allowed values.
				$allowed_preload_values = array( 'none', 'metadata', 'auto' );
				if ( in_array( $attribute_value, $allowed_preload_values, true ) ) {
					$attr_strings[] = sprintf( '%s="%s"', WP_Formatting_Functions::esc_attr( $attribute_name ), WP_Formatting_Functions::esc_attr( $attribute_value ) );
				}
			} elseif ( ! empty( $attribute_value ) ) {
				// For non-boolean attributes, add them with their value.
				$attr_strings[] = sprintf( '%s="%s"', WP_Formatting_Functions::esc_attr( $attribute_name ), WP_Formatting_Functions::esc_attr( $attribute_value ) );
			}
		}

		$html    = sprintf( '<video %s controls="controls">', implode( ' ', $attr_strings ) );
		$fileurl = '';
		$source  = '<source type="%s" src="%s" />';

		foreach ( $default_types as $fallback ) {
			if ( ! empty( $atts[ $fallback ] ) ) {
				if ( empty( $fileurl ) ) {
					$fileurl = $atts[ $fallback ];
				}
				if ( 'src' === $fallback && $is_youtube ) {
					$type = array( 'type' => 'video/youtube' );
				} elseif ( 'src' === $fallback && $is_vimeo ) {
					$type = array( 'type' => 'video/vimeo' );
				} else {
					$type = WP_Functions_Functions::wp_check_filetype( $atts[ $fallback ], WP_Functions_Functions::wp_get_mime_types() );
				}
				$url   = WP_Functions_Functions::add_query_arg( '_', $instance, $atts[ $fallback ] );
				$html .= sprintf( $source, $type['type'], WP_Formatting_Functions::esc_url( $url ) );
			}
		}

		if ( ! empty( $content ) ) {
			if ( str_contains( $content, "\n" ) ) {
				$content = str_replace( array( "\r\n", "\n", "\t" ), '', $content );
			}
			$html .= trim( $content );
		}

		if ( 'mediaelement' === $library ) {
			$html .= WP_Media_Functions::wp_mediaelement_fallback( $fileurl );
		}
		$html .= '</video>';

		$width_rule = '';
		if ( ! empty( $atts['width'] ) ) {
			$width_rule = sprintf( 'width: %dpx;', $atts['width'] );
		}
		$output = sprintf( '<div style="%s" class="wp-video">%s</div>', $width_rule, $html );

		/**
		 * Filters the output of the video shortcode.
		 *
		 * @since 3.6.0
		 *
		 * @param string $output  Video shortcode HTML output.
		 * @param array  $atts    Array of video shortcode attributes.
		 * @param string $video   Video file.
		 * @param int    $post_id Post ID.
		 * @param string $library Media library used for the video shortcode.
		 */
		return apply_filters( 'wp_video_shortcode', $output, $atts, $video, $post_id, $library );
	}

	/** @see get_previous_image_link() */
	public static function get_previous_image_link( $size = 'thumbnail', $text = false ) {
		return WP_Media_Functions::get_adjacent_image_link( true, $size, $text );
	}

	/** @see previous_image_link() */
	public static function previous_image_link( $size = 'thumbnail', $text = false ) {
		echo WP_Media_Functions::get_previous_image_link( $size, $text );
	}

	/** @see get_next_image_link() */
	public static function get_next_image_link( $size = 'thumbnail', $text = false ) {
		return WP_Media_Functions::get_adjacent_image_link( false, $size, $text );
	}

	/** @see next_image_link() */
	public static function next_image_link( $size = 'thumbnail', $text = false ) {
		echo WP_Media_Functions::get_next_image_link( $size, $text );
	}

	/** @see get_adjacent_image_link() */
	public static function get_adjacent_image_link( $prev = true, $size = 'thumbnail', $text = false ) {
		$post        = WP_Post_Functions::get_post();
		$attachments = array_values(
			WP_Post_Functions::get_children(
				array(
					'post_parent'    => $post->post_parent,
					'post_status'    => 'inherit',
					'post_type'      => 'attachment',
					'post_mime_type' => 'image',
					'order'          => 'ASC',
					'orderby'        => 'menu_order ID',
				)
			)
		);

		foreach ( $attachments as $k => $attachment ) {
			if ( (int) $attachment->ID === (int) $post->ID ) {
				break;
			}
		}

		$output        = '';
		$attachment_id = 0;

		if ( $attachments ) {
			$k = $prev ? $k - 1 : $k + 1;

			if ( isset( $attachments[ $k ] ) ) {
				$attachment_id = $attachments[ $k ]->ID;
				$attr          = array( 'alt' => WP_Post_Template_Functions::get_the_title( $attachment_id ) );
				$output        = WP_Post_Template_Functions::wp_get_attachment_link( $attachment_id, $size, true, false, $text, $attr );
			}
		}

		$adjacent = $prev ? 'previous' : 'next';

		/**
		 * Filters the adjacent image link.
		 *
		 * The dynamic portion of the hook name, `$adjacent`, refers to the type of adjacency,
		 * either 'next', or 'previous'.
		 *
		 * Possible hook names include:
		 *
		 *  - `next_image_link`
		 *  - `previous_image_link`
		 *
		 * @since 3.5.0
		 *
		 * @param string       $output        Adjacent image HTML markup.
		 * @param int          $attachment_id Attachment ID
		 * @param string|int[] $size          Requested image size. Can be any registered image size name, or
		 *                                    an array of width and height values in pixels (in that order).
		 * @param string       $text          Link text.
		 */
		return apply_filters( "{$adjacent}_image_link", $output, $attachment_id, $size, $text );
	}

	/** @see adjacent_image_link() */
	public static function adjacent_image_link( $prev = true, $size = 'thumbnail', $text = false ) {
		echo WP_Media_Functions::get_adjacent_image_link( $prev, $size, $text );
	}

	/** @see get_attachment_taxonomies() */
	public static function get_attachment_taxonomies( $attachment, $output = 'names' ) {
		if ( is_int( $attachment ) ) {
			$attachment = WP_Post_Functions::get_post( $attachment );
		} elseif ( is_array( $attachment ) ) {
			$attachment = (object) $attachment;
		}

		if ( ! is_object( $attachment ) ) {
			return array();
		}

		$file     = WP_Post_Functions::get_attached_file( $attachment->ID );
		$filename = WP_Formatting_Functions::wp_basename( $file );

		$objects = array( 'attachment' );

		if ( str_contains( $filename, '.' ) ) {
			$objects[] = 'attachment:' . substr( $filename, strrpos( $filename, '.' ) + 1 );
		}

		if ( ! empty( $attachment->post_mime_type ) ) {
			$objects[] = 'attachment:' . $attachment->post_mime_type;

			if ( str_contains( $attachment->post_mime_type, '/' ) ) {
				foreach ( explode( '/', $attachment->post_mime_type ) as $token ) {
					if ( ! empty( $token ) ) {
						$objects[] = "attachment:$token";
					}
				}
			}
		}

		$taxonomies = array();

		foreach ( $objects as $object ) {
			$taxes = WP_Taxonomy_Functions::get_object_taxonomies( $object, $output );

			if ( $taxes ) {
				$taxonomies = array_merge( $taxonomies, $taxes );
			}
		}

		if ( 'names' === $output ) {
			/** @var non-falsy-string[] $taxonomies */
			$unique_taxonomies = array_values( array_unique( $taxonomies ) );
			$taxonomies        = $unique_taxonomies;
		}

		return $taxonomies;
	}

	/** @see get_taxonomies_for_attachments() */
	public static function get_taxonomies_for_attachments( $output = 'names' ) {
		$taxonomies = array();

		foreach ( WP_Taxonomy_Functions::get_taxonomies( array(), 'objects' ) as $taxonomy ) {
			foreach ( $taxonomy->object_type as $object_type ) {
				if ( 'attachment' === $object_type || str_starts_with( $object_type, 'attachment:' ) ) {
					if ( 'names' === $output ) {
						$taxonomies[] = $taxonomy->name;
					} else {
						$taxonomies[ $taxonomy->name ] = $taxonomy;
					}
					break;
				}
			}
		}

		return $taxonomies;
	}

	/** @see is_gd_image() */
	public static function is_gd_image( $image ) {
		if ( $image instanceof GdImage // @phpstan-ignore class.notFound (Only available with PHP8+.)
			|| is_resource( $image ) && 'gd' === get_resource_type( $image )
		) {
			return true;
		}

		return false;
	}

	/** @see wp_imagecreatetruecolor() */
	public static function wp_imagecreatetruecolor( $width, $height ) {
		$img = imagecreatetruecolor( $width, $height );

		if ( WP_Media_Functions::is_gd_image( $img )
			&& function_exists( 'imagealphablending' ) && function_exists( 'imagesavealpha' )
		) {
			imagealphablending( $img, false );
			imagesavealpha( $img, true );
		}

		return $img;
	}

	/** @see wp_expand_dimensions() */
	public static function wp_expand_dimensions( $example_width, $example_height, $max_width, $max_height ) {
		$example_width  = (int) $example_width;
		$example_height = (int) $example_height;
		$max_width      = (int) $max_width;
		$max_height     = (int) $max_height;

		return WP_Media_Functions::wp_constrain_dimensions( $example_width * 1000000, $example_height * 1000000, $max_width, $max_height );
	}

	/** @see wp_max_upload_size() */
	public static function wp_max_upload_size() {
		$u_bytes = WP_Load_Functions::wp_convert_hr_to_bytes( ini_get( 'upload_max_filesize' ) );
		$p_bytes = WP_Load_Functions::wp_convert_hr_to_bytes( ini_get( 'post_max_size' ) );

		/**
		 * Filters the maximum upload size allowed in php.ini.
		 *
		 * @since 2.5.0
		 *
		 * @param int $size    Max upload size limit in bytes.
		 * @param int $u_bytes Maximum upload filesize in bytes.
		 * @param int $p_bytes Maximum size of POST data in bytes.
		 */
		return apply_filters( 'upload_size_limit', min( $u_bytes, $p_bytes ), $u_bytes, $p_bytes );
	}

	/** @see wp_get_image_editor() */
	public static function wp_get_image_editor( $path, $args = array() ) {
		$args['path'] = $path;

		// If the mime type is not set in args, try to extract and set it from the file.
		if ( ! isset( $args['mime_type'] ) ) {
			$file_info = WP_Functions_Functions::wp_check_filetype( $args['path'] );

			/*
			 * If $file_info['type'] is false, then we let the editor attempt to
			 * figure out the file type, rather than forcing a failure based on extension.
			 */
			if ( isset( $file_info ) && $file_info['type'] ) {
				$args['mime_type'] = $file_info['type'];
			}
		}

		// Check and set the output mime type mapped to the input type.
		if ( isset( $args['mime_type'] ) ) {
			$output_format = WP_Media_Functions::wp_get_image_editor_output_format( $path, $args['mime_type'] );
			if ( isset( $output_format[ $args['mime_type'] ] ) ) {
				$args['output_mime_type'] = $output_format[ $args['mime_type'] ];
			}
		}

		$implementation = WP_Media_Functions::_wp_image_editor_choose( $args );

		if ( $implementation ) {
			$editor = new $implementation( $path );
			$loaded = $editor->load();

			if ( WP_Load_Functions::is_wp_error( $loaded ) ) {
				return $loaded;
			}

			return $editor;
		}

		return new WP_Error( 'image_no_editor', __( 'No editor could be selected.' ) );
	}

	/** @see wp_image_editor_supports() */
	public static function wp_image_editor_supports( $args = array() ) {
		return (bool) WP_Media_Functions::_wp_image_editor_choose( $args );
	}

	/** @see wp_plupload_default_settings() */
	public static function wp_plupload_default_settings() {
		$wp_scripts = WP_Functions_Wp_Scripts_Functions::wp_scripts();

		$data = $wp_scripts->get_data( 'wp-plupload', 'data' );
		if ( $data && str_contains( $data, '_wpPluploadSettings' ) ) {
			return;
		}

		$max_upload_size    = WP_Media_Functions::wp_max_upload_size();
		$allowed_extensions = array_keys( WP_Functions_Functions::get_allowed_mime_types() );
		$extensions         = array();
		foreach ( $allowed_extensions as $extension ) {
			$extensions = array_merge( $extensions, explode( '|', $extension ) );
		}

		/*
		 * Since 4.9 the `runtimes` setting is hardcoded in our version of Plupload to `html5,html4`,
		 * and the `flash_swf_url` and `silverlight_xap_url` are not used.
		 */
		$defaults = array(
			'file_data_name' => 'async-upload', // Key passed to $_FILE.
			'url'            => WP_Link_Template_Functions::admin_url( 'async-upload.php', 'relative' ),
			'filters'        => array(
				'max_file_size' => $max_upload_size . 'b',
				'mime_types'    => array( array( 'extensions' => implode( ',', $extensions ) ) ),
			),
		);

		/*
		 * Currently only iOS Safari supports multiple files uploading,
		 * but iOS 7.x has a bug that prevents uploading of videos when enabled.
		 * See #29602.
		 */
		if ( WP_Vars_Functions::wp_is_mobile()
			&& str_contains( $_SERVER['HTTP_USER_AGENT'], 'OS 7_' )
			&& str_contains( $_SERVER['HTTP_USER_AGENT'], 'like Mac OS X' )
		) {
			$defaults['multi_selection'] = false;
		}

		// Check if WebP images can be edited.
		if ( ! WP_Media_Functions::wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			$defaults['webp_upload_error'] = true;
		}

		// Check if AVIF images can be edited.
		if ( ! WP_Media_Functions::wp_image_editor_supports( array( 'mime_type' => 'image/avif' ) ) ) {
			$defaults['avif_upload_error'] = true;
		}

		// Check if HEIC images can be edited.
		if ( ! WP_Media_Functions::wp_image_editor_supports( array( 'mime_type' => 'image/heic' ) ) ) {
			$defaults['heic_upload_error'] = true;
		}

		/**
		 * Filters the Plupload default settings.
		 *
		 * @since 3.4.0
		 *
		 * @param array $defaults Default Plupload settings array.
		 */
		$defaults = apply_filters( 'plupload_default_settings', $defaults );

		$params = array(
			'action' => 'upload-attachment',
		);

		/**
		 * Filters the Plupload default parameters.
		 *
		 * @since 3.4.0
		 *
		 * @param array $params Default Plupload parameters array.
		 */
		$params = apply_filters( 'plupload_default_params', $params );

		$params['_wpnonce'] = wp_create_nonce( 'media-form' );

		$defaults['multipart_params'] = $params;

		$settings = array(
			'defaults'      => $defaults,
			'browser'       => array(
				'mobile'    => WP_Vars_Functions::wp_is_mobile(),
				'supported' => WP_Functions_Functions::_device_can_upload(),
			),
			'limitExceeded' => WP_Load_Functions::is_multisite() && ! WP_MS_Functions_Functions::is_upload_space_available(),
		);

		$script = 'var _wpPluploadSettings = ' . WP_Functions_Functions::wp_json_encode( $settings, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) . ';';

		if ( $data ) {
			$script = "$data\n$script";
		}

		$wp_scripts->add_data( 'wp-plupload', 'data', $script );
	}

	/** @see wp_prepare_attachment_for_js() */
	public static function wp_prepare_attachment_for_js( $attachment ) {
		$attachment = WP_Post_Functions::get_post( $attachment );

		if ( ! $attachment ) {
			return null;
		}

		if ( 'attachment' !== $attachment->post_type ) {
			return null;
		}

		$meta = WP_Post_Functions::wp_get_attachment_metadata( $attachment->ID );
		if ( str_contains( $attachment->post_mime_type, '/' ) ) {
			list( $type, $subtype ) = explode( '/', $attachment->post_mime_type );
		} else {
			list( $type, $subtype ) = array( $attachment->post_mime_type, '' );
		}

		$attachment_url = WP_Post_Functions::wp_get_attachment_url( $attachment->ID );
		$base_url       = str_replace( WP_Formatting_Functions::wp_basename( $attachment_url ), '', $attachment_url );

		$response = array(
			'id'            => $attachment->ID,
			'title'         => $attachment->post_title,
			'filename'      => WP_Formatting_Functions::wp_basename( WP_Post_Functions::get_attached_file( $attachment->ID ) ),
			'url'           => WP_Formatting_Functions::esc_url_raw( $attachment_url ),
			'link'          => WP_Link_Template_Functions::get_attachment_link( $attachment->ID ),
			'alt'           => WP_Post_Functions::get_post_meta( $attachment->ID, '_wp_attachment_image_alt', true ),
			'author'        => $attachment->post_author,
			'description'   => $attachment->post_content,
			'caption'       => $attachment->post_excerpt,
			'name'          => $attachment->post_name,
			'status'        => $attachment->post_status,
			'uploadedTo'    => $attachment->post_parent,
			'date'          => strtotime( $attachment->post_date_gmt ) * 1000,
			'modified'      => strtotime( $attachment->post_modified_gmt ) * 1000,
			'menuOrder'     => $attachment->menu_order,
			'mime'          => $attachment->post_mime_type,
			'type'          => $type,
			'subtype'       => $subtype,
			'icon'          => WP_Post_Functions::wp_mime_type_icon( $attachment->ID, '.svg' ),
			'dateFormatted' => WP_Functions_Functions::mysql2date( __( 'F j, Y' ), $attachment->post_date ),
			'nonces'        => array(
				'update' => false,
				'delete' => false,
				'edit'   => false,
			),
			'editLink'      => false,
			'meta'          => false,
		);

		$author = new WP_User( $attachment->post_author );

		if ( $author->exists() ) {
			$author_name            = $author->display_name ? $author->display_name : $author->nickname;
			$response['authorName'] = html_entity_decode( $author_name, ENT_QUOTES, WP_General_Template_Functions::get_bloginfo( 'charset' ) );
			$response['authorLink'] = WP_Link_Template_Functions::get_edit_user_link( $author->ID );
		} else {
			$response['authorName'] = __( '(no author)' );
		}

		if ( $attachment->post_parent ) {
			$post_parent = WP_Post_Functions::get_post( $attachment->post_parent );
			if ( $post_parent && WP_Capabilities_Functions::current_user_can( 'read_post', $attachment->post_parent ) ) {
				$response['uploadedToTitle'] = $post_parent->post_title ? $post_parent->post_title : __( '(no title)' );
				$response['uploadedToLink']  = WP_Link_Template_Functions::get_edit_post_link( $attachment->post_parent, 'raw' );
			}
		}

		$attached_file = WP_Post_Functions::get_attached_file( $attachment->ID );

		if ( isset( $meta['filesize'] ) && is_numeric( $meta['filesize'] ) && (int) $meta['filesize'] > 0 ) {
			$bytes = (int) $meta['filesize'];
		} elseif ( is_string( $attached_file ) && '' !== $attached_file && is_readable( $attached_file ) ) {
			$bytes = WP_Functions_Functions::wp_filesize( $attached_file );
		} else {
			$bytes = '';
		}

		if ( $bytes ) {
			$response['filesizeInBytes']       = $bytes;
			$response['filesizeHumanReadable'] = WP_Functions_Functions::size_format( $bytes );
		}

		$context             = WP_Post_Functions::get_post_meta( $attachment->ID, '_wp_attachment_context', true );
		$response['context'] = ( $context ) ? $context : '';

		if ( WP_Capabilities_Functions::current_user_can( 'edit_post', $attachment->ID ) ) {
			$response['nonces']['update'] = wp_create_nonce( 'update-post_' . $attachment->ID );
			$response['nonces']['edit']   = wp_create_nonce( 'image_editor-' . $attachment->ID );
			$response['editLink']         = WP_Link_Template_Functions::get_edit_post_link( $attachment->ID, 'raw' );
		}

		if ( WP_Capabilities_Functions::current_user_can( 'delete_post', $attachment->ID ) ) {
			$response['nonces']['delete'] = wp_create_nonce( 'delete-post_' . $attachment->ID );
		}

		if ( $meta && ( 'image' === $type || ! empty( $meta['sizes'] ) ) ) {
			$sizes = array();

			/** This filter is documented in wp-admin/includes/media.php */
			$possible_sizes = apply_filters(
				'image_size_names_choose',
				array(
					'thumbnail' => __( 'Thumbnail' ),
					'medium'    => __( 'Medium' ),
					'large'     => __( 'Large' ),
					'full'      => __( 'Full Size' ),
				)
			);
			unset( $possible_sizes['full'] );

			/*
			 * Loop through all potential sizes that may be chosen. Try to do this with some efficiency.
			 * First: run the image_downsize filter. If it returns something, we can use its data.
			 * If the filter does not return something, then image_downsize() is just an expensive way
			 * to check the image metadata, which we do second.
			 */
			foreach ( $possible_sizes as $size => $label ) {

				/** This filter is documented in wp-includes/media.php */
				$downsize = apply_filters( 'image_downsize', false, $attachment->ID, $size );

				if ( $downsize ) {
					if ( empty( $downsize[3] ) ) {
						continue;
					}

					$sizes[ $size ] = array(
						'height'      => $downsize[2],
						'width'       => $downsize[1],
						'url'         => WP_Formatting_Functions::esc_url_raw( $downsize[0] ),
						'orientation' => $downsize[2] > $downsize[1] ? 'portrait' : 'landscape',
					);
				} elseif ( isset( $meta['sizes'][ $size ] ) ) {
					// Nothing from the filter, so consult image metadata if we have it.
					$size_meta = $meta['sizes'][ $size ];

					/*
					 * We have the actual image size, but might need to further constrain it if content_width is narrower.
					 * Thumbnail, medium, and full sizes are also checked against the site's height/width options.
					 */
					list( $width, $height ) = WP_Media_Functions::image_constrain_size_for_editor( $size_meta['width'], $size_meta['height'], $size, 'edit' );

					$sizes[ $size ] = array(
						'height'      => $height,
						'width'       => $width,
						'url'         => WP_Formatting_Functions::esc_url_raw( $base_url . $size_meta['file'] ),
						'orientation' => $height > $width ? 'portrait' : 'landscape',
					);
				}
			}

			if ( 'image' === $type ) {
				if ( ! empty( $meta['original_image'] ) ) {
					$original_image_url            = WP_Post_Functions::wp_get_original_image_url( $attachment->ID );
					$response['originalImageURL']  = $original_image_url ? WP_Formatting_Functions::esc_url_raw( $original_image_url ) : '';
					$response['originalImageName'] = WP_Formatting_Functions::wp_basename( WP_Post_Functions::wp_get_original_image_path( $attachment->ID ) );
				}

				$sizes['full'] = array( 'url' => WP_Formatting_Functions::esc_url_raw( $attachment_url ) );

				if ( isset( $meta['height'], $meta['width'] ) ) {
					$sizes['full']['height']      = $meta['height'];
					$sizes['full']['width']       = $meta['width'];
					$sizes['full']['orientation'] = $meta['height'] > $meta['width'] ? 'portrait' : 'landscape';
				}

				$response = array_merge( $response, $sizes['full'] );
			} elseif (
				! empty( $meta['sizes']['full']['file'] ) &&
				isset( $meta['sizes']['full']['width'], $meta['sizes']['full']['height'] )
			) {
				$sizes['full'] = array(
					'url'         => WP_Formatting_Functions::esc_url_raw( $base_url . $meta['sizes']['full']['file'] ),
					'height'      => $meta['sizes']['full']['height'],
					'width'       => $meta['sizes']['full']['width'],
					'orientation' => $meta['sizes']['full']['height'] > $meta['sizes']['full']['width'] ? 'portrait' : 'landscape',
				);
			}

			$response = array_merge( $response, array( 'sizes' => $sizes ) );
		}

		if ( $meta && 'video' === $type ) {
			if ( isset( $meta['width'] ) ) {
				$response['width'] = (int) $meta['width'];
			}
			if ( isset( $meta['height'] ) ) {
				$response['height'] = (int) $meta['height'];
			}
		}

		if ( $meta && ( 'audio' === $type || 'video' === $type ) ) {
			if ( isset( $meta['length_formatted'] ) ) {
				$response['fileLength']              = $meta['length_formatted'];
				$response['fileLengthHumanReadable'] = WP_Functions_Functions::human_readable_duration( $meta['length_formatted'] );
			}

			$response['meta'] = array();
			foreach ( WP_Media_Functions::wp_get_attachment_id3_keys( $attachment, 'js' ) as $key => $label ) {
				$response['meta'][ $key ] = false;

				if ( ! empty( $meta[ $key ] ) ) {
					$response['meta'][ $key ] = $meta[ $key ];
				}
			}

			$id = WP_Post_Thumbnail_Template_Functions::get_post_thumbnail_id( $attachment->ID );
			if ( ! empty( $id ) ) {
				$response_image_full = WP_Media_Functions::wp_get_attachment_image_src( $id, 'full' );
				if ( is_array( $response_image_full ) ) {
					$response['image'] = array(
						'src'    => WP_Formatting_Functions::esc_url_raw( $response_image_full[0] ),
						'width'  => $response_image_full[1],
						'height' => $response_image_full[2],
					);
				}

				$response_image_thumb = WP_Media_Functions::wp_get_attachment_image_src( $id, 'thumbnail' );
				if ( is_array( $response_image_thumb ) ) {
					$response['thumb'] = array(
						'src'    => WP_Formatting_Functions::esc_url_raw( $response_image_thumb[0] ),
						'width'  => $response_image_thumb[1],
						'height' => $response_image_thumb[2],
					);
				}
			} else {
				$src               = WP_Post_Functions::wp_mime_type_icon( $attachment->ID, '.svg' );
				$width             = 48;
				$height            = 64;
				$response['image'] = compact( 'src', 'width', 'height' );
				$response['thumb'] = compact( 'src', 'width', 'height' );
			}
		}

		if ( function_exists( 'get_compat_media_markup' ) ) {
			$response['compat'] = WP_Admin_Media_Functions::get_compat_media_markup( $attachment->ID, array( 'in_modal' => true ) );
		}

		if ( function_exists( 'get_media_states' ) ) {
			$media_states = WP_Admin_Template_Functions::get_media_states( $attachment );
			if ( ! empty( $media_states ) ) {
				$response['mediaStates'] = implode( ', ', $media_states );
			}
		}

		/**
		 * Filters the attachment data prepared for JavaScript.
		 *
		 * @since 3.5.0
		 *
		 * @param array       $response   Array of prepared attachment data. See {@see wp_prepare_attachment_for_js()}.
		 * @param WP_Post     $attachment Attachment object.
		 * @param array|false $meta       Array of attachment meta data, or false if there is none.
		 */
		return apply_filters( 'wp_prepare_attachment_for_js', $response, $attachment, $meta );
	}

	/** @see get_attached_media() */
	public static function get_attached_media( $type, $post = 0 ) {
		$post = WP_Post_Functions::get_post( $post );

		if ( ! $post ) {
			return array();
		}

		$args = array(
			'post_parent'    => $post->ID,
			'post_type'      => 'attachment',
			'post_mime_type' => $type,
			'posts_per_page' => -1,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		);

		/**
		 * Filters arguments used to retrieve media attached to the given post.
		 *
		 * @since 3.6.0
		 *
		 * @param array   $args Post query arguments.
		 * @param string  $type Mime type of the desired media.
		 * @param WP_Post $post Post object.
		 */
		$args = apply_filters( 'get_attached_media_args', $args, $type, $post );

		$children = WP_Post_Functions::get_children( $args );

		/**
		 * Filters the list of media attached to the given post.
		 *
		 * @since 3.6.0
		 *
		 * @param WP_Post[] $children Array of media attached to the given post.
		 * @param string    $type     Mime type of the media desired.
		 * @param WP_Post   $post     Post object.
		 */
		return (array) apply_filters( 'get_attached_media', $children, $type, $post );
	}

	/** @see get_media_embedded_in_content() */
	public static function get_media_embedded_in_content( $content, $types = null ) {
		$html = array();

		/**
		 * Filters the embedded media types that are allowed to be returned from the content blob.
		 *
		 * @since 4.2.0
		 *
		 * @param string[] $allowed_media_types An array of allowed media types. Default media types are
		 *                                      'audio', 'video', 'object', 'embed', and 'iframe'.
		 */
		$allowed_media_types = apply_filters( 'media_embedded_in_content_allowed_types', array( 'audio', 'video', 'object', 'embed', 'iframe' ) );

		if ( ! empty( $types ) ) {
			if ( ! is_array( $types ) ) {
				$types = array( $types );
			}

			$allowed_media_types = array_intersect( $allowed_media_types, $types );
		}

		$tags = implode( '|', $allowed_media_types );

		if ( preg_match_all( '#<(?P<tag>' . $tags . ')[^<]*?(?:>[\s\S]*?<\/(?P=tag)>|\s*\/>)#', $content, $matches ) ) {
			foreach ( $matches[0] as $match ) {
				$html[] = $match;
			}
		}

		return $html;
	}

	/** @see get_post_galleries() */
	public static function get_post_galleries( $post, $html = true ) {
		$post = WP_Post_Functions::get_post( $post );

		if ( ! $post ) {
			return array();
		}

		if ( ! WP_Shortcodes_Functions::has_shortcode( $post->post_content, 'gallery' ) && ! WP_Blocks_Functions::has_block( 'gallery', $post->post_content ) ) {
			return array();
		}

		$galleries = array();
		if ( preg_match_all( '/' . WP_Shortcodes_Functions::get_shortcode_regex() . '/s', $post->post_content, $matches, PREG_SET_ORDER ) ) {
			foreach ( $matches as $shortcode ) {
				if ( 'gallery' === $shortcode[2] ) {
					$srcs = array();

					$shortcode_attrs = WP_Shortcodes_Functions::shortcode_parse_atts( $shortcode[3] );

					// Specify the post ID of the gallery we're viewing if the shortcode doesn't reference another post already.
					if ( ! isset( $shortcode_attrs['id'] ) ) {
						$shortcode[3] .= ' id="' . (int) $post->ID . '"';
					}

					$gallery = WP_Shortcodes_Functions::do_shortcode_tag( $shortcode );
					if ( $html ) {
						$galleries[] = $gallery;
					} else {
						preg_match_all( '#src=([\'"])(.+?)\1#is', $gallery, $src, PREG_SET_ORDER );
						if ( ! empty( $src ) ) {
							foreach ( $src as $s ) {
								$srcs[] = $s[2];
							}
						}

						$galleries[] = array_merge(
							$shortcode_attrs,
							array(
								'src' => array_values( array_unique( $srcs ) ),
							)
						);
					}
				}
			}
		}

		if ( WP_Blocks_Functions::has_block( 'gallery', $post->post_content ) ) {
			$post_blocks = WP_Blocks_Functions::parse_blocks( $post->post_content );

			while ( $block = array_shift( $post_blocks ) ) {
				$has_inner_blocks = ! empty( $block['innerBlocks'] );

				// Skip blocks with no blockName and no innerHTML.
				if ( ! $block['blockName'] ) {
					continue;
				}

				// Skip non-Gallery blocks.
				if ( 'core/gallery' !== $block['blockName'] ) {
					// Move inner blocks into the root array before skipping.
					if ( $has_inner_blocks ) {
						array_push( $post_blocks, ...$block['innerBlocks'] );
					}
					continue;
				}

				// New Gallery block format as HTML.
				if ( $has_inner_blocks && $html ) {
					$block_html  = WP_Functions_Functions::wp_list_pluck( $block['innerBlocks'], 'innerHTML' );
					$galleries[] = '<figure>' . implode( ' ', $block_html ) . '</figure>';
					continue;
				}

				$srcs = array();

				// New Gallery block format as an array.
				if ( $has_inner_blocks ) {
					$attrs = WP_Functions_Functions::wp_list_pluck( $block['innerBlocks'], 'attrs' );
					$ids   = WP_Functions_Functions::wp_list_pluck( $attrs, 'id' );

					foreach ( $ids as $id ) {
						$url = WP_Post_Functions::wp_get_attachment_url( $id );

						if ( is_string( $url ) && ! in_array( $url, $srcs, true ) ) {
							$srcs[] = $url;
						}
					}

					$galleries[] = array(
						'ids' => implode( ',', $ids ),
						'src' => $srcs,
					);

					continue;
				}

				// Old Gallery block format as HTML.
				if ( $html ) {
					$galleries[] = $block['innerHTML'];
					continue;
				}

				// Old Gallery block format as an array.
				$ids = ! empty( $block['attrs']['ids'] ) ? $block['attrs']['ids'] : array();

				// If present, use the image IDs from the JSON blob as canonical.
				if ( ! empty( $ids ) ) {
					foreach ( $ids as $id ) {
						$url = WP_Post_Functions::wp_get_attachment_url( $id );

						if ( is_string( $url ) && ! in_array( $url, $srcs, true ) ) {
							$srcs[] = $url;
						}
					}

					$galleries[] = array(
						'ids' => implode( ',', $ids ),
						'src' => $srcs,
					);

					continue;
				}

				// Otherwise, extract srcs from the innerHTML.
				preg_match_all( '#src=([\'"])(.+?)\1#is', $block['innerHTML'], $found_srcs, PREG_SET_ORDER );

				if ( ! empty( $found_srcs[0] ) ) {
					foreach ( $found_srcs as $src ) {
						if ( isset( $src[2] ) && ! in_array( $src[2], $srcs, true ) ) {
							$srcs[] = $src[2];
						}
					}
				}

				$galleries[] = array( 'src' => $srcs );
			}
		}

		/**
		 * Filters the list of all found galleries in the given post.
		 *
		 * @since 3.6.0
		 *
		 * @param array   $galleries Associative array of all found post galleries.
		 * @param WP_Post $post      Post object.
		 */
		return apply_filters( 'get_post_galleries', $galleries, $post );
	}

	/** @see get_post_gallery() */
	public static function get_post_gallery( $post = 0, $html = true ) {
		$galleries = WP_Media_Functions::get_post_galleries( $post, $html );
		$gallery   = reset( $galleries );

		/**
		 * Filters the first-found post gallery.
		 *
		 * @since 3.6.0
		 *
		 * @param string|array<mixed>|false $gallery   The first-found post gallery, or false if the post has no gallery.
		 *                                             An HTML string when `$html` is true, otherwise an array.
		 * @param int|WP_Post               $post      Post ID or object.
		 * @param array                     $galleries Associative array of all found post galleries.
		 */
		return apply_filters( 'get_post_gallery', $gallery, $post, $galleries );
	}

	/** @see get_post_galleries_images() */
	public static function get_post_galleries_images( $post = 0 ) {
		$galleries = WP_Media_Functions::get_post_galleries( $post, false );
		return WP_Functions_Functions::wp_list_pluck( $galleries, 'src' );
	}

	/** @see get_post_gallery_images() */
	public static function get_post_gallery_images( $post = 0 ) {
		$gallery = WP_Media_Functions::get_post_gallery( $post, false );
		return empty( $gallery['src'] ) ? array() : $gallery['src'];
	}

	/** @see wp_maybe_generate_attachment_metadata() */
	public static function wp_maybe_generate_attachment_metadata( $attachment ) {
		if ( empty( $attachment ) || empty( $attachment->ID ) ) {
			return;
		}

		$attachment_id = (int) $attachment->ID;
		$file          = WP_Post_Functions::get_attached_file( $attachment_id );
		$meta          = WP_Post_Functions::wp_get_attachment_metadata( $attachment_id );

		if ( empty( $meta ) && file_exists( $file ) ) {
			$_meta = WP_Post_Functions::get_post_meta( $attachment_id );
			$_lock = 'wp_generating_att_' . $attachment_id;

			if ( ! array_key_exists( '_wp_attachment_metadata', $_meta ) && ! WP_Option_Functions::get_transient( $_lock ) ) {
				WP_Option_Functions::set_transient( $_lock, $file );
				WP_Post_Functions::wp_update_attachment_metadata( $attachment_id, WP_Admin_Image_Functions::wp_generate_attachment_metadata( $attachment_id, $file ) );
				WP_Option_Functions::delete_transient( $_lock );
			}
		}
	}

	/** @see attachment_url_to_postid() */
	public static function attachment_url_to_postid( $url ) {
		global $wpdb;

		/**
		 * Filters the attachment ID to allow short-circuit the function.
		 *
		 * Allows plugins to short-circuit attachment ID lookups. Plugins making
		 * use of this function should return:
		 *
		 * - 0 (integer) to indicate the attachment is not found,
		 * - attachment ID (integer) to indicate the attachment ID found,
		 * - null to indicate WordPress should proceed with the lookup.
		 *
		 * Warning: The post ID may be null or zero, both of which cast to a
		 * boolean false. For information about casting to booleans see the
		 * {@link https://www.php.net/manual/en/language.types.boolean.php PHP documentation}.
		 * Use the === operator for testing the post ID when developing filters using
		 * this hook.
		 *
		 * @since 6.7.0
		 *
		 * @param int|null $post_id The result of the post ID lookup. Null to indicate
		 *                          no lookup has been attempted. Default null.
		 * @param string   $url     The URL being looked up.
		 */
		$post_id = apply_filters( 'pre_attachment_url_to_postid', null, $url );
		if ( null !== $post_id ) {
			return (int) $post_id;
		}

		$dir  = WP_Functions_Functions::wp_get_upload_dir();
		$path = $url;

		$site_url   = parse_url( $dir['url'] );
		$image_path = parse_url( $path );

		// Force the protocols to match if needed.
		if ( isset( $image_path['scheme'] ) && ( $image_path['scheme'] !== $site_url['scheme'] ) ) {
			$path = str_replace( $image_path['scheme'], $site_url['scheme'], $path );
		}

		if ( str_starts_with( $path, $dir['baseurl'] . '/' ) ) {
			$path = substr( $path, strlen( $dir['baseurl'] . '/' ) );
		}

		$sql = $wpdb->prepare(
			"SELECT post_id, meta_value FROM $wpdb->postmeta WHERE meta_key = '_wp_attached_file' AND meta_value = %s",
			$path
		);

		$results = $wpdb->get_results( $sql );
		$post_id = null;

		if ( $results ) {
			// Use the first available result, but prefer a case-sensitive match, if exists.
			$post_id = reset( $results )->post_id;

			if ( count( $results ) > 1 ) {
				foreach ( $results as $result ) {
					if ( $path === $result->meta_value ) {
						$post_id = $result->post_id;
						break;
					}
				}
			}
		}

		/**
		 * Filters an attachment ID found by URL.
		 *
		 * @since 4.2.0
		 *
		 * @param int|null $post_id The post_id (if any) found by the function.
		 * @param string   $url     The URL being looked up.
		 */
		return (int) apply_filters( 'attachment_url_to_postid', $post_id, $url );
	}

	/** @see wpview_media_sandbox_styles() */
	public static function wpview_media_sandbox_styles() {
		$version        = 'ver=' . WP_General_Template_Functions::get_bloginfo( 'version' );
		$mediaelement   = WP_Link_Template_Functions::includes_url( "js/mediaelement/mediaelementplayer-legacy.min.css?$version" );
		$wpmediaelement = WP_Link_Template_Functions::includes_url( "js/mediaelement/wp-mediaelement.css?$version" );

		return array( $mediaelement, $wpmediaelement );
	}

	/** @see wp_register_media_personal_data_exporter() */
	public static function wp_register_media_personal_data_exporter( $exporters ) {
		$exporters['wordpress-media'] = array(
			'exporter_friendly_name' => __( 'WordPress Media' ),
			'callback'               => 'wp_media_personal_data_exporter',
		);

		return $exporters;
	}

	/** @see wp_media_personal_data_exporter() */
	public static function wp_media_personal_data_exporter( $email_address, $page = 1 ) {
		// Limit us to 50 attachments at a time to avoid timing out.
		$number = 50;
		$page   = (int) $page;

		$data_to_export = array();

		$user = get_user_by( 'email', $email_address );
		if ( false === $user ) {
			return array(
				'data' => $data_to_export,
				'done' => true,
			);
		}

		$post_query = new WP_Query(
			array(
				'author'         => $user->ID,
				'posts_per_page' => $number,
				'paged'          => $page,
				'post_type'      => 'attachment',
				'post_status'    => 'any',
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);

		foreach ( (array) $post_query->posts as $post ) {
			$attachment_url = WP_Post_Functions::wp_get_attachment_url( $post->ID );

			if ( $attachment_url ) {
				$post_data_to_export = array(
					array(
						'name'  => __( 'URL' ),
						'value' => $attachment_url,
					),
				);

				$data_to_export[] = array(
					'group_id'          => 'media',
					'group_label'       => __( 'Media' ),
					'group_description' => __( 'User&#8217;s media data.' ),
					'item_id'           => "post-{$post->ID}",
					'data'              => $post_data_to_export,
				);
			}
		}

		$done = $post_query->max_num_pages <= $page;

		return array(
			'data' => $data_to_export,
			'done' => $done,
		);
	}

	/** @see _wp_add_additional_image_sizes() */
	public static function _wp_add_additional_image_sizes() {
		// 2x medium_large size.
		WP_Media_Functions::add_image_size( '1536x1536', 1536, 1536 );
		// 2x large size.
		WP_Media_Functions::add_image_size( '2048x2048', 2048, 2048 );
	}

	/** @see wp_show_heic_upload_error() */
	public static function wp_show_heic_upload_error( $plupload_settings ) {
		// Check if HEIC images can be edited.
		if ( ! WP_Media_Functions::wp_image_editor_supports( array( 'mime_type' => 'image/heic' ) ) ) {
			$plupload_settings['heic_upload_error'] = true;
		}
		return $plupload_settings;
	}

	/** @see wp_get_webp_info() */
	public static function wp_get_webp_info( $filename ) {
		$width  = false;
		$height = false;
		$type   = false;

		if ( 'image/webp' !== WP_Functions_Functions::wp_get_image_mime( $filename ) ) {
			return compact( 'width', 'height', 'type' );
		}

		$magic = file_get_contents( $filename, false, null, 0, 40 );

		if ( false === $magic ) {
			return compact( 'width', 'height', 'type' );
		}

		// Make sure we got enough bytes.
		if ( strlen( $magic ) < 40 ) {
			return compact( 'width', 'height', 'type' );
		}

		/*
		 * The headers are a little different for each of the three formats.
		 * Header values based on WebP docs, see https://developers.google.com/speed/webp/docs/riff_container.
		 */
		switch ( substr( $magic, 12, 4 ) ) {
			// Lossy WebP.
			case 'VP8 ':
				$parts  = unpack( 'v2', substr( $magic, 26, 4 ) );
				$width  = (int) ( $parts[1] & 0x3FFF );
				$height = (int) ( $parts[2] & 0x3FFF );
				$type   = 'lossy';
				break;
			// Lossless WebP.
			case 'VP8L':
				$parts  = unpack( 'C4', substr( $magic, 21, 4 ) );
				$width  = (int) ( $parts[1] | ( ( $parts[2] & 0x3F ) << 8 ) ) + 1;
				$height = (int) ( ( ( $parts[2] & 0xC0 ) >> 6 ) | ( $parts[3] << 2 ) | ( ( $parts[4] & 0x03 ) << 10 ) ) + 1;
				$type   = 'lossless';
				break;
			// Animated/alpha WebP.
			case 'VP8X':
				// Pad 24-bit int.
				$width = unpack( 'V', substr( $magic, 24, 3 ) . "\x00" );
				$width = (int) ( $width[1] & 0xFFFFFF ) + 1;
				// Pad 24-bit int.
				$height = unpack( 'V', substr( $magic, 27, 3 ) . "\x00" );
				$height = (int) ( $height[1] & 0xFFFFFF ) + 1;
				$type   = 'animated-alpha';
				break;
		}

		return compact( 'width', 'height', 'type' );
	}

	/** @see wp_get_loading_optimization_attributes() */
	public static function wp_get_loading_optimization_attributes( $tag_name, $attr, $context ) {
		global $wp_query;

		/**
		 * Filters whether to short-circuit loading optimization attributes.
		 *
		 * Returning an array from the filter will effectively short-circuit the loading of optimization attributes,
		 * returning that value instead.
		 *
		 * @since 6.4.0
		 *
		 * @param array|false $loading_attrs False by default, or array of loading optimization attributes to short-circuit.
		 * @param string      $tag_name      The tag name.
		 * @param array       $attr          Array of the attributes for the tag.
		 * @param string      $context       Context for the element for which the loading optimization attribute is requested.
		 */
		$loading_attrs = apply_filters( 'pre_wp_get_loading_optimization_attributes', false, $tag_name, $attr, $context );

		if ( is_array( $loading_attrs ) ) {
			return $loading_attrs;
		}

		$loading_attrs = array();

		/*
		 * Skip lazy-loading for the overall block template, as it is handled more granularly.
		 * The skip is also applicable for `fetchpriority`.
		 */
		if ( 'template' === $context ) {
			/** This filter is documented in wp-includes/media.php */
			return apply_filters( 'wp_get_loading_optimization_attributes', $loading_attrs, $tag_name, $attr, $context );
		}

		// For now this function only supports images and iframes.
		if ( 'img' !== $tag_name && 'iframe' !== $tag_name ) {
			/** This filter is documented in wp-includes/media.php */
			return apply_filters( 'wp_get_loading_optimization_attributes', $loading_attrs, $tag_name, $attr, $context );
		}

		/*
		 * Skip programmatically created images within content blobs as they need to be handled together with the other
		 * images within the post content or widget content.
		 * Without this clause, they would already be considered within their own context which skews the image count and
		 * can result in the first post content image being lazy-loaded or an image further down the page being marked as a
		 * high priority.
		 */
		if (
			'the_content' !== $context && WP_Plugin_Functions::doing_filter( 'the_content' ) ||
			'widget_text_content' !== $context && WP_Plugin_Functions::doing_filter( 'widget_text_content' ) ||
			'widget_block_content' !== $context && WP_Plugin_Functions::doing_filter( 'widget_block_content' )
		) {
			/** This filter is documented in wp-includes/media.php */
			return apply_filters( 'wp_get_loading_optimization_attributes', $loading_attrs, $tag_name, $attr, $context );

		}

		/*
		 * Add `decoding` with a value of "async" for every image unless it has a
		 * conflicting `decoding` attribute already present.
		 */
		if ( 'img' === $tag_name ) {
			$loading_attrs['decoding'] = $attr['decoding'] ?? 'async';
		}

		// For any resources, width and height must be provided, to avoid layout shifts.
		if ( ! isset( $attr['width'], $attr['height'] ) ) {
			/** This filter is documented in wp-includes/media.php */
			return apply_filters( 'wp_get_loading_optimization_attributes', $loading_attrs, $tag_name, $attr, $context );
		}

		/*
		 * The key function logic starts here.
		 */
		$maybe_in_viewport    = null;
		$increase_count       = false;
		$maybe_increase_count = false;

		// Logic to handle a `loading` attribute that is already provided.
		if ( isset( $attr['loading'] ) ) {
			/*
			 * Interpret "lazy" as not in viewport. Any other value can be
			 * interpreted as in viewport (realistically only "eager" or `false`
			 * to force-omit the attribute are other potential values).
			 */
			if ( 'lazy' === $attr['loading'] ) {
				$maybe_in_viewport = false;
			} else {
				$maybe_in_viewport = true;
			}
		}

		// Logic to handle a `fetchpriority` attribute that is already provided.
		$existing_fetchpriority = ( $attr['fetchpriority'] ?? null );
		$is_low_fetchpriority   = ( 'low' === $existing_fetchpriority );
		if ( 'high' === $existing_fetchpriority ) {
			/*
			 * If the image was already determined to not be in the viewport (e.g.
			 * from an already provided `loading` attribute), trigger a warning.
			 * Otherwise, the value can be interpreted as in viewport, since only
			 * the most important in-viewport image should have `fetchpriority` set
			 * to "high".
			 */
			if ( false === $maybe_in_viewport ) {
				WP_Functions_Functions::_doing_it_wrong(
					'wp_get_loading_optimization_attributes',
					__( 'An image should not be lazy-loaded and marked as high priority at the same time.' ),
					'6.3.0'
				);
				/*
				 * Set `fetchpriority` here for backward-compatibility as we should
				 * not override what a developer decided, even though it seems
				 * incorrect.
				 */
				$loading_attrs['fetchpriority'] = 'high';
			} else {
				$maybe_in_viewport = true;
			}
		} elseif ( $is_low_fetchpriority ) {
			/*
			 * An IMG with fetchpriority=low is not initially displayed; it may be hidden in the Navigation Overlay,
			 * or it may be occluded in a non-initial carousel slide. Such images must not be lazy-loaded because the browser
			 * has no heuristic to know when to start loading them before the user needs to see them.
			 */
			$maybe_in_viewport = false;

			// Preserve fetchpriority=low.
			$loading_attrs['fetchpriority'] = 'low';
		} elseif ( 'auto' === $existing_fetchpriority ) {
			/*
			 * When a block's visibility support identifies that the block is conditionally displayed based on the viewport
			 * size, then it adds `fetchpriority=auto` to the block's IMG tags. These images must not be fetched with high
			 * priority because they could be erroneously loaded in viewports which do not even display them. Contrarily,
			 * they must not get `fetchpriority=low` because they may in fact be displayed in the current viewport. So as
			 * a signal to indicate that an IMG may be in the viewport, `fetchpriority=auto` is added. This has the effect
			 * here of preventing the media count from being increased, so that images hidden with block visibility do not
			 * affect whether a following IMG gets `loading=lazy`. In particular, `loading=lazy` should still be omitted
			 * on an IMG following any number of initial IMGs with `fetchpriority=auto` since those initial images may not
			 * be displayed.
			 */

			// Preserve fetchpriority=auto.
			$loading_attrs['fetchpriority'] = 'auto';
		}

		if ( null === $maybe_in_viewport ) {
			$header_enforced_contexts = array(
				'template_part_' . WP_TEMPLATE_PART_AREA_HEADER => true,
				'get_header_image_tag' => true,
			);

			/**
			 * Filters the header-specific contexts.
			 *
			 * @since 6.4.0
			 *
			 * @param array $default_header_enforced_contexts Map of contexts for which elements should be considered
			 *                                                in the header of the page, as $context => $enabled
			 *                                                pairs. The $enabled should always be true.
			 */
			$header_enforced_contexts = apply_filters( 'wp_loading_optimization_force_header_contexts', $header_enforced_contexts );

			// Consider elements with these header-specific contexts to be in viewport.
			if ( isset( $header_enforced_contexts[ $context ] ) ) {
				$maybe_in_viewport    = true;
				$maybe_increase_count = true;
			} elseif ( ! WP_Load_Functions::is_admin() && WP_Query_Functions::in_the_loop() && WP_Query_Functions::is_main_query() ) {
				/*
				 * Get the content media count, since this is a main query
				 * content element. This is accomplished by "increasing"
				 * the count by zero, as the only way to get the count is
				 * to call this function.
				 * The actual count increase happens further below, based
				 * on the `$increase_count` flag set here.
				 */
				$content_media_count = WP_Media_Functions::wp_increase_content_media_count( 0 );
				$increase_count      = true;

				// If the count so far is below the threshold, `loading` attribute is omitted.
				if ( $content_media_count < WP_Media_Functions::wp_omit_loading_attr_threshold() ) {
					$maybe_in_viewport = true;
				} else {
					$maybe_in_viewport = false;
				}
			} elseif (
				// Only apply for main query but before the loop.
				$wp_query->before_loop && $wp_query->is_main_query()
				/*
				 * Any image before the loop, but after the header has started should not be lazy-loaded,
				 * except when the footer has already started which can happen when the current template
				 * does not include any loop.
				 */
				&& WP_Plugin_Functions::did_action( 'get_header' ) && ! WP_Plugin_Functions::did_action( 'get_footer' )
			) {
				$maybe_in_viewport    = true;
				$maybe_increase_count = true;
			}
		}

		/*
		 * If the element is in the viewport (`true`), potentially add
		 * `fetchpriority` with a value of "high". Otherwise, i.e. if the element
		 * is not in the viewport (`false`) or it is unknown (`null`), add
		 * `loading` with a value of "lazy" if the element is not already being
		 * de-prioritized with `fetchpriority=low` due to occlusion in
		 * Navigation Overlay, non-initial carousel slides, or a collapsed Details block.
		 */
		if ( $maybe_in_viewport ) {
			$loading_attrs = WP_Media_Functions::wp_maybe_add_fetchpriority_high_attr( $loading_attrs, $tag_name, $attr );
		} elseif ( ! $is_low_fetchpriority ) {
			// Only add `loading="lazy"` if the feature is enabled.
			if ( WP_Media_Functions::wp_lazy_loading_enabled( $tag_name, $context ) ) {
				$loading_attrs['loading'] = 'lazy';
			}
		}

		/*
		 * If flag was set based on contextual logic above, increase the content
		 * media count, either unconditionally, or based on whether the image size
		 * is larger than the threshold. This does not apply when the IMG has
		 * fetchpriority=auto because it may be conditionally displayed by viewport
		 * size.
		 */
		if ( 'auto' !== $existing_fetchpriority ) {
			if ( $increase_count ) {
				WP_Media_Functions::wp_increase_content_media_count();
			} elseif ( $maybe_increase_count ) {
				/** This filter is documented in wp-includes/media.php */
				$wp_min_priority_img_pixels = apply_filters( 'wp_min_priority_img_pixels', 50000 );

				if ( $wp_min_priority_img_pixels <= $attr['width'] * $attr['height'] ) {
					WP_Media_Functions::wp_increase_content_media_count();
				}
			}
		}

		/**
		 * Filters the loading optimization attributes.
		 *
		 * @since 6.4.0
		 *
		 * @param array  $loading_attrs The loading optimization attributes.
		 * @param string $tag_name      The tag name.
		 * @param array  $attr          Array of the attributes for the tag.
		 * @param string $context       Context for the element for which the loading optimization attribute is requested.
		 */
		return apply_filters( 'wp_get_loading_optimization_attributes', $loading_attrs, $tag_name, $attr, $context );
	}

	/** @see wp_omit_loading_attr_threshold() */
	public static function wp_omit_loading_attr_threshold( $force = false ) {
		static $omit_threshold;

		// This function may be called multiple times. Run the filter only once per page load.
		if ( ! isset( $omit_threshold ) || $force ) {
			/**
			 * Filters the threshold for how many of the first content media elements to not lazy-load.
			 *
			 * For these first content media elements, the `loading` attribute will be omitted. By default, this is the case
			 * for only the very first content media element.
			 *
			 * @since 5.9.0
			 * @since 6.3.0 The default threshold was changed from 1 to 3.
			 *
			 * @param int $omit_threshold The number of media elements where the `loading` attribute will not be added. Default 3.
			 */
			$omit_threshold = apply_filters( 'wp_omit_loading_attr_threshold', 3 );
		}

		return $omit_threshold;
	}

	/** @see wp_increase_content_media_count() */
	public static function wp_increase_content_media_count( $amount = 1 ) {
		static $content_media_count = 0;

		$content_media_count += $amount;

		return $content_media_count;
	}

	/** @see wp_maybe_add_fetchpriority_high_attr() */
	public static function wp_maybe_add_fetchpriority_high_attr( $loading_attrs, $tag_name, $attr ) {
		// For now, adding `fetchpriority="high"` is only supported for images.
		if ( 'img' !== $tag_name ) {
			return $loading_attrs;
		}

		$existing_fetchpriority = $attr['fetchpriority'] ?? null;
		if ( null !== $existing_fetchpriority && 'auto' !== $existing_fetchpriority ) {
			/*
			 * When an IMG has been explicitly marked with `fetchpriority=high`, then honor that this is the element that
			 * should have the priority. In contrast, the Navigation block may add `fetchpriority=low` to an IMG which
			 * appears in the Navigation Overlay; such images should never be considered candidates for
			 * `fetchpriority=high`. Lastly, block visibility may add `fetchpriority=auto` to an IMG when the block is
			 * conditionally displayed based on viewport size. Such an image is considered an LCP element candidate if it
			 * exceeds the threshold for the minimum number of square pixels.
			 */
			if ( 'high' === $existing_fetchpriority ) {
				$loading_attrs['fetchpriority'] = 'high';
				WP_Media_Functions::wp_high_priority_element_flag( false );
			}

			return $loading_attrs;
		}

		// Lazy-loading and `fetchpriority="high"` are mutually exclusive.
		if ( isset( $loading_attrs['loading'] ) && 'lazy' === $loading_attrs['loading'] ) {
			return $loading_attrs;
		}

		if ( ! WP_Media_Functions::wp_high_priority_element_flag() ) {
			return $loading_attrs;
		}

		/**
		 * Filters the minimum square-pixels threshold for an image to be eligible as the high-priority image.
		 *
		 * @since 6.3.0
		 *
		 * @param int $threshold Minimum square-pixels threshold. Default 50000.
		 */
		$wp_min_priority_img_pixels = apply_filters( 'wp_min_priority_img_pixels', 50000 );

		if ( $wp_min_priority_img_pixels <= $attr['width'] * $attr['height'] ) {
			if ( 'auto' !== $existing_fetchpriority ) {
				$loading_attrs['fetchpriority'] = 'high';
			}
			WP_Media_Functions::wp_high_priority_element_flag( false );
		}

		return $loading_attrs;
	}

	/** @see wp_high_priority_element_flag() */
	public static function wp_high_priority_element_flag( $value = null ): bool {
		static $high_priority_element = true;

		if ( is_bool( $value ) ) {
			$high_priority_element = $value;
		}

		return $high_priority_element;
	}

	/** @see wp_get_image_editor_output_format() */
	public static function wp_get_image_editor_output_format( $filename, $mime_type ) {
		$output_format = array(
			'image/heic'          => 'image/jpeg',
			'image/heif'          => 'image/jpeg',
			'image/heic-sequence' => 'image/jpeg',
			'image/heif-sequence' => 'image/jpeg',
		);

		/**
		 * Filters the image editor output format mapping.
		 *
		 * Enables filtering the mime type used to save images. By default HEIC/HEIF images
		 * are converted to JPEGs.
		 *
		 * @see WP_Image_Editor::get_output_format()
		 *
		 * @since 5.8.0
		 * @since 6.7.0 The default was changed from an empty array to an array
		 *              containing the HEIC/HEIF images mime types.
		 *
		 * @param array<string, string> $output_format An array of mime type mappings. Maps a source mime type to a new
		 *                                             destination mime type. By default maps HEIC/HEIF input to JPEG output.
		 * @param string                $filename      Path to the image.
		 * @param string                $mime_type     The source image mime type.
		 */
		return apply_filters( 'image_editor_output_format', $output_format, $filename, $mime_type );
	}

	/** @see wp_is_client_side_media_processing_enabled() */
	public static function wp_is_client_side_media_processing_enabled(): bool {
		// This is due to SharedArrayBuffer requiring a secure context.
		$host    = strtolower( (string) strtok( $_SERVER['HTTP_HOST'] ?? '', ':' ) );
		$enabled = ( WP_Load_Functions::is_ssl() || 'localhost' === $host || str_ends_with( $host, '.localhost' ) );

		/**
		 * Filters whether client-side media processing is enabled.
		 *
		 * @since 7.1.0
		 *
		 * @param bool $enabled Whether client-side media processing is enabled. Default true if the page is served in a secure context.
		 */
		return (bool) apply_filters( 'wp_client_side_media_processing_enabled', $enabled );
	}

	/** @see wp_set_client_side_media_processing_flag() */
	public static function wp_set_client_side_media_processing_flag(): void {
		if ( ! WP_Media_Functions::wp_is_client_side_media_processing_enabled() ) {
			return;
		}

		WP_Functions_Wp_Scripts_Functions::wp_add_inline_script( 'wp-block-editor', 'window.__clientSideMediaProcessing = true;', 'before' );

		if ( WP_Media_Functions::wp_is_document_isolation_policy_supported() ) {
			WP_Functions_Wp_Scripts_Functions::wp_add_inline_script( 'wp-block-editor', 'window.__documentIsolationPolicy = true;', 'before' );
		}
	}

	/** @see wp_get_chromium_major_version() */
	public static function wp_get_chromium_major_version(): ?int {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return null;
		}
		if ( preg_match( '#Chrome/(\d+)#', $_SERVER['HTTP_USER_AGENT'], $matches ) ) {
			return (int) $matches[1];
		}
		return null;
	}

	/** @see wp_is_document_isolation_policy_supported() */
	public static function wp_is_document_isolation_policy_supported(): bool {
		$chromium_version = WP_Media_Functions::wp_get_chromium_major_version();

		return null !== $chromium_version && $chromium_version >= 137;
	}

	/** @see wp_set_up_cross_origin_isolation() */
	public static function wp_set_up_cross_origin_isolation(): bool {
		if ( ! WP_Media_Functions::wp_is_client_side_media_processing_enabled() ) {
			return false;
		}

		$screen = WP_Admin_Screen_Functions::get_current_screen();

		if ( ! $screen ) {
			return false;
		}

		$is_media_screen = 'media' === $screen->id || ( 'upload' === $screen->id && 'grid' === WP_Media_Functions::wp_get_media_library_mode() );

		if (
			! $is_media_screen &&
			! $screen->is_block_editor() &&
			'site-editor' !== $screen->id &&
			! ( 'widgets' === $screen->id && WP_Widgets_Functions::wp_use_widgets_block_editor() )
		) {
			return false;
		}

		/*
		 * Skip when rendering the classic-theme home route, which shows the site
		 * preview in an iframe and must reach its `contentDocument` to neutralize
		 * interactive elements. DIP would block that same-origin access.
		 *
		 * Keyed off $pagenow rather than the current screen so the guard keeps
		 * working if the header set-up is ever moved to an earlier hook (such as
		 * admin_init) where the screen is not yet available.
		 */
		global $pagenow;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'site-editor.php' === $pagenow && ! WP_Theme_Functions::wp_is_block_theme() && ( ! isset( $_GET['p'] ) || '/' === $_GET['p'] ) ) {
			return false;
		}

		/*
		 * Skip when a third-party page builder overrides the block editor.
		 * DIP isolates the document into its own agent cluster,
		 * which blocks same-origin iframe access that these editors rely on.
		 */
		if ( ! $is_media_screen && isset( $_GET['action'] ) && 'edit' !== $_GET['action'] ) {
			return false;
		}

		// Cross-origin isolation is not needed if users can't upload files anyway.
		if ( ! WP_Capabilities_Functions::current_user_can( 'upload_files' ) ) {
			return false;
		}

		return WP_Media_Functions::wp_send_document_isolation_policy_header();
	}

	/** @see wp_get_media_library_mode() */
	public static function wp_get_media_library_mode(): string {
		$valid_modes = array( 'grid', 'list' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['mode'] ) && in_array( $_GET['mode'], $valid_modes, true ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $_GET['mode'];
		}

		$mode = WP_User_Functions::get_user_option( 'media_library_mode', WP_User_Functions::get_current_user_id() );

		if ( in_array( $mode, $valid_modes, true ) ) {
			return $mode;
		}

		// As in upload.php: nothing saved renders the grid, any other value the list.
		return $mode ? 'list' : 'grid';
	}

	/** @see _wp_get_client_side_media_image_settings() */
	public static function _wp_get_client_side_media_image_settings(): array {
		/** This filter is documented in wp-admin/includes/image.php */
		$image_size_threshold = max( 0, (int) apply_filters( 'big_image_size_threshold', 2560, array( 0, 0 ), '', 0 ) );

		/** This filter is documented in wp-includes/class-wp-image-editor-imagick.php */
		$image_strip_meta = (bool) apply_filters( 'image_strip_meta', true );

		/*
		 * On the server, this filter receives the decoded image's actual bit depth.
		 * The client path never decodes the image on the server, so the filter is
		 * applied with 16 (the maximum depth the client encoder can produce) as
		 * both the value and the current depth. The client caps its output bit
		 * depth at the filtered value, so a plugin lowering it (e.g. to 8) takes
		 * effect on client-generated images too.
		 */
		/** This filter is documented in wp-includes/class-wp-image-editor-imagick.php */
		$image_max_bit_depth = max( 0, (int) apply_filters( 'image_max_bit_depth', 16, 16 ) );

		/**
		 * Filters whether client-side media processing preserves animation in image sub-sizes.
		 *
		 * By default, sub-sizes of animated GIF and WebP images retain animation,
		 * including cropped sizes. Return false to generate static sub-sizes using
		 * only the first frame, reducing processing time in the browser.
		 *
		 * This setting applies only to client-side media processing. Server-side
		 * processing continues to generate static sub-sizes.
		 *
		 * @since 7.2.0
		 *
		 * @param bool $generate_animated_image_subsizes Whether to preserve animation in image sub-sizes.
		 *                                               Default true.
		 */
		$generate_animated_image_subsizes = (bool) apply_filters( 'wp_generate_animated_image_subsizes', true );

		return array(
			'image_sizes'                      => WP_Media_Functions::wp_get_registered_image_subsizes(),
			'image_size_threshold'             => $image_size_threshold,
			'image_strip_meta'                 => $image_strip_meta,
			'image_max_bit_depth'              => $image_max_bit_depth,
			'generate_animated_image_subsizes' => $generate_animated_image_subsizes,
		);
	}

	/** @see wp_get_media_library_upload_settings() */
	public static function wp_get_media_library_upload_settings(): array {
		$image_settings = WP_Media_Functions::_wp_get_client_side_media_image_settings();

		return array(
			'maxUploadFileSize'             => max( 0, (int) WP_Media_Functions::wp_max_upload_size() ),
			'allowedMimeTypes'              => WP_Functions_Functions::get_allowed_mime_types(),
			'allImageSizes'                 => $image_settings['image_sizes'],
			'bigImageSizeThreshold'         => $image_settings['image_size_threshold'],
			'imageStripMeta'                => $image_settings['image_strip_meta'],
			'imageMaxBitDepth'              => $image_settings['image_max_bit_depth'],
			'generateAnimatedImageSubsizes' => $image_settings['generate_animated_image_subsizes'],
		);
	}

	/** @see _wp_enqueue_media_upload_pipeline_script() */
	public static function _wp_enqueue_media_upload_pipeline_script( string $handle ): void {
		if (
			! WP_Media_Functions::wp_is_client_side_media_processing_enabled() ||
			! WP_Media_Functions::wp_is_document_isolation_policy_supported() ||
			! WP_Media_Functions::wp_is_cross_origin_isolated_request()
		) {
			return;
		}

		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( $handle );

		// Both screen scripts share the pipeline script, so add its settings once.
		if ( WP_Functions_Wp_Scripts_Functions::wp_scripts()->get_data( 'media-upload-pipeline', 'settings_added' ) ) {
			return;
		}
		WP_Functions_Wp_Scripts_Functions::wp_scripts()->add_data( 'media-upload-pipeline', 'settings_added', true );

		$settings = WP_Media_Functions::wp_get_media_library_upload_settings();

		// wp_enqueue_media() can run on the front end, where there is no screen.
		$screen = function_exists( 'get_current_screen' ) ? WP_Admin_Screen_Functions::get_current_screen() : null;

		// The block editor configures the upload-media store itself; the pipeline waits for it.
		$settings['isBlockEditor'] = $screen && $screen->is_block_editor();

		$js_function = <<<'JS'
			( settings ) => {
			window._wpMediaUploadPipelineSettings = settings;
		}
		JS;

		WP_Functions_Wp_Scripts_Functions::wp_add_inline_script(
			'media-upload-pipeline',
			sprintf( '( %s )( %s );', $js_function, WP_Functions_Functions::wp_json_encode( $settings, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) ),
			'before'
		);
	}

	/** @see wp_enqueue_media_frame_upload() */
	public static function wp_enqueue_media_frame_upload(): void {
		WP_Media_Functions::_wp_enqueue_media_upload_pipeline_script( 'media-frame-upload' );
	}

	/** @see wp_enqueue_media_new_upload() */
	public static function wp_enqueue_media_new_upload(): void {
		WP_Media_Functions::_wp_enqueue_media_upload_pipeline_script( 'media-new-upload' );
	}

	/** @see wp_send_document_isolation_policy_header() */
	public static function wp_send_document_isolation_policy_header(): bool {
		global $_wp_cross_origin_isolated;

		if ( headers_sent() || ! WP_Media_Functions::wp_is_document_isolation_policy_supported() ) {
			return false;
		}

		header( 'Document-Isolation-Policy: isolate-and-credentialless' );

		$_wp_cross_origin_isolated = true;

		return true;
	}

	/** @see wp_is_cross_origin_isolated_request() */
	public static function wp_is_cross_origin_isolated_request(): bool {
		global $_wp_cross_origin_isolated;

		return true === $_wp_cross_origin_isolated;
	}

	/** @see wp_underscore_playlist_templates() */
	public static function wp_underscore_playlist_templates() {
		?>
<script type="text/html" id="tmpl-wp-playlist-current-item">
	<# if ( data.thumb && data.thumb.src ) { #>
		<img src="{{ data.thumb.src }}" alt="" />
	<# } #>
	<div class="wp-playlist-caption">
		<span class="wp-playlist-item-meta wp-playlist-item-title">
			<# if ( data.meta.album || data.meta.artist ) { #>
				<?php
					/* translators: %s: Playlist item title. */
					printf( _x( '&#8220;%s&#8221;', 'playlist item title' ), '{{ data.title }}' );
					?>
			<# } else { #>
				{{ data.title }}
			<# } #>
		</span>
		<# if ( data.meta.album ) { #><span class="wp-playlist-item-meta wp-playlist-item-album">{{ data.meta.album }}</span><# } #>
		<# if ( data.meta.artist ) { #><span class="wp-playlist-item-meta wp-playlist-item-artist">{{ data.meta.artist }}</span><# } #>
	</div>
</script>
<script type="text/html" id="tmpl-wp-playlist-item">
	<div class="wp-playlist-item">
		<a class="wp-playlist-caption" href="{{ data.src }}">
			{{ data.index ? ( data.index + '. ' ) : '' }}
			<# if ( data.caption ) { #>
				{{ data.caption }}
			<# } else { #>
				<# if ( data.artists && data.meta.artist ) { #>
					<span class="wp-playlist-item-title">
						<?php
							/* translators: %s: Playlist item title. */
							printf( _x( '&#8220;%s&#8221;', 'playlist item title' ), '{{{ data.title }}}' );
							?>
					</span>
					<span class="wp-playlist-item-artist"> &mdash; {{ data.meta.artist }}</span>
				<# } else { #>
					<span class="wp-playlist-item-title">{{{ data.title }}}</span>
				<# } #>
			<# } #>
		</a>
		<# if ( data.meta.length_formatted ) { #>
		<div class="wp-playlist-item-length">{{ data.meta.length_formatted }}</div>
		<# } #>
	</div>
</script>
	<?php
	}

	/** @see wp_playlist_shortcode() */
	public static function wp_playlist_shortcode( $attr ) {
		global $content_width;
		$post = WP_Post_Functions::get_post();

		static $instance = 0;
		++$instance;

		static $is_loaded = false;

		if ( ! empty( $attr['ids'] ) ) {
			// 'ids' is explicitly ordered, unless you specify otherwise.
			if ( empty( $attr['orderby'] ) ) {
				$attr['orderby'] = 'post__in';
			}
			$attr['include'] = $attr['ids'];
		}

		/**
		 * Filters the playlist output.
		 *
		 * Returning a non-empty value from the filter will short-circuit generation
		 * of the default playlist output, returning the passed value instead.
		 *
		 * @since 3.9.0
		 * @since 4.2.0 The `$instance` parameter was added.
		 *
		 * @param string $output   Playlist output. Default empty.
		 * @param array  $attr     An array of shortcode attributes.
		 * @param int    $instance Unique numeric ID of this playlist shortcode instance.
		 */
		$output = apply_filters( 'post_playlist', '', $attr, $instance );

		if ( ! empty( $output ) ) {
			return $output;
		}

		$atts = WP_Shortcodes_Functions::shortcode_atts(
			array(
				'type'         => 'audio',
				'order'        => 'ASC',
				'orderby'      => 'menu_order ID',
				'id'           => $post ? $post->ID : 0,
				'include'      => '',
				'exclude'      => '',
				'style'        => 'light',
				'tracklist'    => true,
				'tracknumbers' => true,
				'images'       => true,
				'artists'      => true,
			),
			$attr,
			'playlist'
		);

		$id = (int) $atts['id'];

		if ( 'audio' !== $atts['type'] ) {
			$atts['type'] = 'video';
		}

		$args = array(
			'post_status'    => 'inherit',
			'post_type'      => 'attachment',
			'post_mime_type' => $atts['type'],
			'order'          => $atts['order'],
			'orderby'        => $atts['orderby'],
		);

		if ( ! empty( $atts['include'] ) ) {
			$args['include'] = $atts['include'];
			$_attachments    = WP_Post_Functions::get_posts( $args );

			$attachments = array();
			foreach ( $_attachments as $key => $val ) {
				$attachments[ $val->ID ] = $_attachments[ $key ];
			}
		} elseif ( ! empty( $atts['exclude'] ) ) {
			$args['post_parent'] = $id;
			$args['exclude']     = $atts['exclude'];
			$attachments         = WP_Post_Functions::get_children( $args );
		} else {
			$args['post_parent'] = $id;
			$attachments         = WP_Post_Functions::get_children( $args );
		}

		if ( ! empty( $args['post_parent'] ) ) {
			$post_parent = WP_Post_Functions::get_post( $id );

			// Terminate the shortcode execution if the user cannot read the post or it is password-protected.
			if ( ! WP_Capabilities_Functions::current_user_can( 'read_post', $post_parent->ID ) || WP_Post_Template_Functions::post_password_required( $post_parent ) ) {
				return '';
			}
		}

		if ( empty( $attachments ) ) {
			return '';
		}

		if ( WP_Query_Functions::is_feed() ) {
			$output = "\n";
			foreach ( $attachments as $att_id => $attachment ) {
				$output .= WP_Post_Template_Functions::wp_get_attachment_link( $att_id ) . "\n";
			}
			return $output;
		}

		$outer = 22; // Default padding and border of wrapper.

		$default_width  = 640;
		$default_height = 360;

		$theme_width  = empty( $content_width ) ? $default_width : ( $content_width - $outer );
		$theme_height = empty( $content_width ) ? $default_height : round( ( $default_height * $theme_width ) / $default_width );

		$data = array(
			'type'         => $atts['type'],
			// Don't pass strings to JSON, will be truthy in JS.
			'tracklist'    => WP_Functions_Functions::wp_validate_boolean( $atts['tracklist'] ),
			'tracknumbers' => WP_Functions_Functions::wp_validate_boolean( $atts['tracknumbers'] ),
			'images'       => WP_Functions_Functions::wp_validate_boolean( $atts['images'] ),
			'artists'      => WP_Functions_Functions::wp_validate_boolean( $atts['artists'] ),
		);

		$tracks = array();
		foreach ( $attachments as $attachment ) {
			$url   = WP_Post_Functions::wp_get_attachment_url( $attachment->ID );
			$ftype = WP_Functions_Functions::wp_check_filetype( $url, WP_Functions_Functions::wp_get_mime_types() );
			$track = array(
				'src'         => $url,
				'type'        => $ftype['type'],
				'title'       => $attachment->post_title,
				'caption'     => $attachment->post_excerpt,
				'description' => $attachment->post_content,
			);

			$track['meta'] = array();
			$meta          = WP_Post_Functions::wp_get_attachment_metadata( $attachment->ID );
			if ( ! empty( $meta ) ) {

				foreach ( WP_Media_Functions::wp_get_attachment_id3_keys( $attachment ) as $key => $label ) {
					if ( ! empty( $meta[ $key ] ) ) {
						$track['meta'][ $key ] = $meta[ $key ];
					}
				}

				if ( 'video' === $atts['type'] ) {
					if ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
						$width        = $meta['width'];
						$height       = $meta['height'];
						$theme_height = round( ( $height * $theme_width ) / $width );
					} else {
						$width  = $default_width;
						$height = $default_height;
					}

					$track['dimensions'] = array(
						'original' => compact( 'width', 'height' ),
						'resized'  => array(
							'width'  => $theme_width,
							'height' => $theme_height,
						),
					);
				}
			}

			if ( $atts['images'] ) {
				$thumb_id = WP_Post_Thumbnail_Template_Functions::get_post_thumbnail_id( $attachment->ID );
				if ( ! empty( $thumb_id ) ) {
					$image_src_full = WP_Media_Functions::wp_get_attachment_image_src( $thumb_id, 'full' );
					if ( is_array( $image_src_full ) ) {
						$track['image'] = array(
							'src'    => $image_src_full[0],
							'width'  => $image_src_full[1],
							'height' => $image_src_full[2],
						);
					}

					$image_src_thumb = WP_Media_Functions::wp_get_attachment_image_src( $thumb_id, 'thumbnail' );
					if ( is_array( $image_src_thumb ) ) {
						$track['thumb'] = array(
							'src'    => $image_src_thumb[0],
							'width'  => $image_src_thumb[1],
							'height' => $image_src_thumb[2],
						);
					}
				} else {
					$src            = WP_Post_Functions::wp_mime_type_icon( $attachment->ID, '.svg' );
					$width          = 48;
					$height         = 64;
					$track['image'] = compact( 'src', 'width', 'height' );
					$track['thumb'] = compact( 'src', 'width', 'height' );
				}
			}

			$tracks[] = $track;
		}
		$data['tracks'] = $tracks;

		$safe_type  = WP_Formatting_Functions::esc_attr( $atts['type'] );
		$safe_style = WP_Formatting_Functions::esc_attr( $atts['style'] );

		ob_start();

		if ( ! $is_loaded ) {
			/**
			 * Prints and enqueues playlist scripts, styles, and JavaScript templates.
			 *
			 * @since 3.9.0
			 *
			 * @param string $type  Type of playlist. Possible values are 'audio' or 'video'.
			 * @param string $style The 'theme' for the playlist. Core provides 'light' and 'dark'.
			 */
			do_action( 'wp_playlist_scripts', $atts['type'], $atts['style'] );
			$is_loaded = true;
		}
		?>
<div class="wp-playlist wp-<?php echo $safe_type; ?>-playlist wp-playlist-<?php echo $safe_style; ?>">
	<?php if ( 'audio' === $atts['type'] ) : ?>
		<div class="wp-playlist-current-item"></div>
	<?php endif; ?>
	<<?php echo $safe_type; ?> controls="controls" preload="none" width="<?php echo (int) $theme_width; ?>"
		<?php
			if ( 'video' === $safe_type ) {
				echo ' height="', (int) $theme_height, '"';
			}
			?>
	></<?php echo $safe_type; ?>>
	<div class="wp-playlist-next"></div>
	<div class="wp-playlist-prev"></div>
	<noscript>
	<ol>
		<?php
			foreach ( $attachments as $att_id => $attachment ) {
				printf( '<li>%s</li>', WP_Post_Template_Functions::wp_get_attachment_link( $att_id ) );
			}
			?>
	</ol>
	</noscript>
	<script type="application/json" class="wp-playlist-script"><?php echo WP_Functions_Functions::wp_json_encode( $data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ); ?></script>
</div>
	<?php
		return ob_get_clean();
	}

	/** @see _wp_image_editor_choose() */
	public static function _wp_image_editor_choose( $args = array() ) {
		class_exists( 'WP_Image_Editor' );
		class_exists( 'WP_Image_Editor_GD' );
		class_exists( 'WP_Image_Editor_Imagick' );
		require_once ABSPATH . WPINC . '/class-avif-info.php';
		/**
		 * Filters the list of image editing library classes.
		 *
		 * @since 3.5.0
		 *
		 * @param string[] $image_editors Array of available image editor class names. Defaults are
		 *                                'WP_Image_Editor_Imagick', 'WP_Image_Editor_GD'.
		 */
		$implementations = apply_filters( 'wp_image_editors', array( 'WP_Image_Editor_Imagick', 'WP_Image_Editor_GD' ) );

		$editors = wp_cache_get( 'wp_image_editor_choose', 'image_editor' );

		if ( ! is_array( $editors ) ) {
			$editors = array();
		}

		// Cache the chosen editor implementation based on specific args and available implementations.
		$cache_key = md5( serialize( array( $args, $implementations ) ) );

		if ( isset( $editors[ $cache_key ] ) ) {
			return $editors[ $cache_key ];
		}

		// Assume no support until a capable implementation is identified.
		$editor = false;

		foreach ( $implementations as $implementation ) {
			if ( ! call_user_func( array( $implementation, 'test' ), $args ) ) {
				continue;
			}

			// Implementation should support the passed mime type.
			if ( isset( $args['mime_type'] ) &&
				! call_user_func(
					array( $implementation, 'supports_mime_type' ),
					$args['mime_type']
				) ) {
				continue;
			}

			// Implementation should support requested methods.
			if ( isset( $args['methods'] ) &&
				array_diff( $args['methods'], get_class_methods( $implementation ) ) ) {

				continue;
			}

			// Implementation should ideally support the output mime type as well if set and different than the passed type.
			if (
				isset( $args['mime_type'] ) &&
				isset( $args['output_mime_type'] ) &&
				$args['mime_type'] !== $args['output_mime_type'] &&
				! call_user_func( array( $implementation, 'supports_mime_type' ), $args['output_mime_type'] )
			) {
				/*
				 * This implementation supports the input type but not the output type.
				 * Keep looking to see if we can find an implementation that supports both.
				 */
				$editor = $implementation;
				continue;
			}

			// Favor the implementation that supports both input and output mime types.
			$editor = $implementation;
			break;
		}

		$editors[ $cache_key ] = $editor;

		wp_cache_set( 'wp_image_editor_choose', $editors, 'image_editor', DAY_IN_SECONDS );

		return $editor;
	}

	/** @see wp_enqueue_media() */
	public static function wp_enqueue_media( $args = array() ) {
		// Enqueue me just once per page, please.
		if ( WP_Plugin_Functions::did_action( 'wp_enqueue_media' ) ) {
			return;
		}

		global $content_width, $wpdb, $wp_locale;

		$defaults = array(
			'post' => null,
		);
		$args     = WP_Functions_Functions::wp_parse_args( $args, $defaults );

		/*
		 * We're going to pass the old thickbox media tabs to `media_upload_tabs`
		 * to ensure plugins will work. We will then unset those tabs.
		 */
		$tabs = array(
			// handler action suffix => tab label
			'type'     => '',
			'type_url' => '',
			'gallery'  => '',
			'library'  => '',
		);

		/** This filter is documented in wp-admin/includes/media.php */
		$tabs = apply_filters( 'media_upload_tabs', $tabs );
		unset( $tabs['type'], $tabs['type_url'], $tabs['gallery'], $tabs['library'] );

		$props = array(
			'link'  => WP_Option_Functions::get_option( 'image_default_link_type' ), // DB default is 'file'.
			'align' => WP_Option_Functions::get_option( 'image_default_align' ),     // Empty default.
			'size'  => WP_Option_Functions::get_option( 'image_default_size' ),      // Empty default.
		);

		$exts      = array_merge( WP_Media_Functions::wp_get_audio_extensions(), WP_Media_Functions::wp_get_video_extensions() );
		$mimes     = WP_Functions_Functions::get_allowed_mime_types();
		$ext_mimes = array();
		foreach ( $exts as $ext ) {
			foreach ( $mimes as $ext_preg => $mime_match ) {
				if ( preg_match( '#' . $ext . '#i', $ext_preg ) ) {
					$ext_mimes[ $ext ] = $mime_match;
					break;
				}
			}
		}

		/**
		 * Allows showing or hiding the "Create Audio Playlist" button in the media library.
		 *
		 * By default, the "Create Audio Playlist" button will always be shown in
		 * the media library.  If this filter returns `null`, a query will be run
		 * to determine whether the media library contains any audio items.  This
		 * was the default behavior prior to version 4.8.0, but this query is
		 * expensive for large media libraries.
		 *
		 * @since 4.7.4
		 * @since 4.8.0 The filter's default value is `true` rather than `null`.
		 *
		 * @link https://core.trac.wordpress.org/ticket/31071
		 *
		 * @param bool|null $show Whether to show the button, or `null` to decide based
		 *                        on whether any audio files exist in the media library.
		 */
		$show_audio_playlist = apply_filters( 'media_library_show_audio_playlist', true );
		if ( null === $show_audio_playlist ) {
			$show_audio_playlist = $wpdb->get_var(
				"SELECT ID
			FROM $wpdb->posts
			WHERE post_type = 'attachment'
			AND post_mime_type LIKE 'audio%'
			LIMIT 1"
			);
		}

		/**
		 * Allows showing or hiding the "Create Video Playlist" button in the media library.
		 *
		 * By default, the "Create Video Playlist" button will always be shown in
		 * the media library.  If this filter returns `null`, a query will be run
		 * to determine whether the media library contains any video items.  This
		 * was the default behavior prior to version 4.8.0, but this query is
		 * expensive for large media libraries.
		 *
		 * @since 4.7.4
		 * @since 4.8.0 The filter's default value is `true` rather than `null`.
		 *
		 * @link https://core.trac.wordpress.org/ticket/31071
		 *
		 * @param bool|null $show Whether to show the button, or `null` to decide based
		 *                        on whether any video files exist in the media library.
		 */
		$show_video_playlist = apply_filters( 'media_library_show_video_playlist', true );
		if ( null === $show_video_playlist ) {
			$show_video_playlist = $wpdb->get_var(
				"SELECT ID
			FROM $wpdb->posts
			WHERE post_type = 'attachment'
			AND post_mime_type LIKE 'video%'
			LIMIT 1"
			);
		}

		/**
		 * Allows overriding the list of months displayed in the media library.
		 *
		 * By default (if this filter does not return an array), a query will be
		 * run to determine the months that have media items.  This query can be
		 * expensive for large media libraries, so it may be desirable for sites to
		 * override this behavior.
		 *
		 * @since 4.7.4
		 *
		 * @link https://core.trac.wordpress.org/ticket/31071
		 *
		 * @param stdClass[]|null $months An array of objects with `month` and `year`
		 *                                properties, or `null` for default behavior.
		 */
		$months = apply_filters( 'media_library_months_with_files', null );
		if ( ! is_array( $months ) ) {
			$months = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT DISTINCT YEAR( post_date ) AS year, MONTH( post_date ) AS month
				FROM $wpdb->posts
				WHERE post_type = %s
				ORDER BY post_date DESC",
					'attachment'
				)
			);
		}
		foreach ( $months as $month_year ) {
			$month_year->text = sprintf(
				/* translators: 1: Month, 2: Year. */
				__( '%1$s %2$d' ),
				$wp_locale->get_month( $month_year->month ),
				$month_year->year
			);
		}

		$infinite_scrolling = true;

		// A user can opt out of infinite scrolling via their profile's personal options.
		if ( 'false' === WP_User_Functions::get_user_option( 'infinite_scrolling' ) ) {
			$infinite_scrolling = false;
		}

		/**
		 * Filters whether the Media Library grid has infinite scrolling. Default `true`.
		 *
		 * This setting respects the current user's "Infinite Scrolling" personal
		 * option, but a filter callback takes precedence over that preference.
		 *
		 * @since 5.8.0
		 * @since 7.1.0 Changed default to `true` and introduced per-user opt-out of infinite scrolling.
		 *
		 * @param bool $infinite_scrolling Whether the Media Library grid has infinite scrolling.
		 */
		$infinite_scrolling = apply_filters( 'media_library_infinite_scrolling', $infinite_scrolling );

		$settings = array(
			'tabs'              => $tabs,
			'tabUrl'            => WP_Functions_Functions::add_query_arg( array( 'chromeless' => true ), WP_Link_Template_Functions::admin_url( 'media-upload.php' ) ),
			'mimeTypes'         => WP_Functions_Functions::wp_list_pluck( WP_Post_Functions::get_post_mime_types(), 0 ),
			/** This filter is documented in wp-admin/includes/media.php */
			'captions'          => ! apply_filters( 'disable_captions', '' ),
			'nonce'             => array(
				'sendToEditor'           => wp_create_nonce( 'media-send-to-editor' ),
				'setAttachmentThumbnail' => wp_create_nonce( 'set-attachment-thumbnail' ),
			),
			'post'              => array(
				'id' => 0,
			),
			'defaultProps'      => $props,
			'attachmentCounts'  => array(
				'audio' => ( $show_audio_playlist ) ? 1 : 0,
				'video' => ( $show_video_playlist ) ? 1 : 0,
			),
			'oEmbedProxyUrl'    => WP_REST_Api_Functions::rest_url( 'oembed/1.0/proxy' ),
			'embedExts'         => $exts,
			'embedMimes'        => $ext_mimes,
			'contentWidth'      => $content_width,
			'months'            => $months,
			'mediaTrash'        => MEDIA_TRASH ? 1 : 0,
			'infiniteScrolling' => ( $infinite_scrolling ) ? 1 : 0,
		);

		$post = null;
		if ( isset( $args['post'] ) ) {
			$post             = WP_Post_Functions::get_post( $args['post'] );
			$settings['post'] = array(
				'id'    => $post->ID,
				'nonce' => wp_create_nonce( 'update-post_' . $post->ID ),
			);

			$thumbnail_support = WP_Theme_Functions::current_theme_supports( 'post-thumbnails', $post->post_type ) && WP_Post_Functions::post_type_supports( $post->post_type, 'thumbnail' );
			if ( ! $thumbnail_support && 'attachment' === $post->post_type && $post->post_mime_type ) {
				if ( WP_Post_Functions::wp_attachment_is( 'audio', $post ) ) {
					$thumbnail_support = WP_Post_Functions::post_type_supports( 'attachment:audio', 'thumbnail' ) || WP_Theme_Functions::current_theme_supports( 'post-thumbnails', 'attachment:audio' );
				} elseif ( WP_Post_Functions::wp_attachment_is( 'video', $post ) ) {
					$thumbnail_support = WP_Post_Functions::post_type_supports( 'attachment:video', 'thumbnail' ) || WP_Theme_Functions::current_theme_supports( 'post-thumbnails', 'attachment:video' );
				}
			}

			if ( $thumbnail_support ) {
				$featured_image_id                   = WP_Post_Functions::get_post_meta( $post->ID, '_thumbnail_id', true );
				$settings['post']['featuredImageId'] = $featured_image_id ? $featured_image_id : -1;
			}
		}

		if ( $post ) {
			$post_type_object = WP_Post_Functions::get_post_type_object( $post->post_type );
		} else {
			$post_type_object = WP_Post_Functions::get_post_type_object( 'post' );
		}

		$strings = array(
			// Generic.
			'mediaFrameDefaultTitle'      => __( 'Media' ),
			'url'                         => __( 'URL' ),
			'addMedia'                    => __( 'Add media' ),
			'search'                      => __( 'Search' ),
			'select'                      => __( 'Select' ),
			'cancel'                      => __( 'Cancel' ),
			'update'                      => __( 'Update' ),
			'replace'                     => __( 'Replace' ),
			'remove'                      => __( 'Remove' ),
			'back'                        => __( 'Back' ),
			/*
			 * translators: This is a would-be plural string used in the media manager.
			 * If there is not a word you can use in your language to avoid issues with the
			 * lack of plural support here, turn it into "selected: %d" then translate it.
			 */
			'selected'                    => __( '%d selected' ),
			'dragInfo'                    => __( 'Drag and drop to reorder media files.' ),

			// Upload.
			'uploadFilesTitle'            => __( 'Upload files' ),
			'uploadImagesTitle'           => __( 'Upload images' ),

			// Library.
			'mediaLibraryTitle'           => __( 'Media Library' ),
			'insertMediaTitle'            => __( 'Add media' ),
			'createNewGallery'            => __( 'Create a new gallery' ),
			'createNewPlaylist'           => __( 'Create a new playlist' ),
			'createNewVideoPlaylist'      => __( 'Create a new video playlist' ),
			'returnToLibrary'             => __( '&#8592; Go to library' ),
			'allMediaItems'               => __( 'All media items' ),
			'allDates'                    => __( 'All dates' ),
			'noItemsFound'                => __( 'No items found.' ),
			'insertIntoPost'              => $post_type_object->labels->insert_into_item,
			'unattached'                  => _x( 'Unattached', 'media items' ),
			'mine'                        => _x( 'Mine', 'media items' ),
			'trash'                       => _x( 'Trash', 'noun' ),
			'uploadedToThisPost'          => $post_type_object->labels->uploaded_to_this_item,
			'warnDelete'                  => __( "You are about to permanently delete this item from your site.\nThis action cannot be undone.\n 'Cancel' to stop, 'OK' to delete." ),
			'warnBulkDelete'              => __( "You are about to permanently delete these items from your site.\nThis action cannot be undone.\n 'Cancel' to stop, 'OK' to delete." ),
			'warnBulkTrash'               => __( "You are about to trash these items.\n  'Cancel' to stop, 'OK' to delete." ),
			'bulkSelect'                  => __( 'Bulk select' ),
			'trashSelected'               => __( 'Move to Trash' ),
			'restoreSelected'             => __( 'Restore from Trash' ),
			'deletePermanently'           => __( 'Delete permanently' ),
			'errorDeleting'               => __( 'Error in deleting the attachment.' ),
			'apply'                       => __( 'Apply' ),
			'filterByDate'                => __( 'Filter by date' ),
			'filterByType'                => __( 'Filter by type' ),
			'searchLabel'                 => __( 'Search media' ),
			'searchMediaLabel'            => __( 'Search media' ),          // Backward compatibility pre-5.3.
			'searchMediaPlaceholder'      => __( 'Search media items...' ), // Placeholder (no ellipsis), backward compatibility pre-5.3.
			/* translators: %d: Number of attachments found in a search. */
			'mediaFound'                  => __( 'Number of media items found: %d' ),
			'noMedia'                     => __( 'No media items found.' ),
			'noMediaTryNewSearch'         => __( 'No media items found. Try a different search.' ),
			/* translators: %s: Media item title or file name. */
			'mediaItemViewed'             => __( 'Viewing media item: %s' ),

			// Library Details.
			'attachmentDetails'           => __( 'Attachment details' ),

			// From URL.
			'insertFromUrlTitle'          => __( 'Insert from URL' ),

			// Featured Images.
			'setFeaturedImageTitle'       => $post_type_object->labels->featured_image,
			'setFeaturedImage'            => $post_type_object->labels->set_featured_image,

			// Gallery.
			'createGalleryTitle'          => __( 'Create gallery' ),
			'editGalleryTitle'            => __( 'Edit gallery' ),
			'cancelGalleryTitle'          => __( '&#8592; Cancel gallery' ),
			'insertGallery'               => __( 'Insert gallery' ),
			'updateGallery'               => __( 'Update gallery' ),
			'addToGallery'                => __( 'Add to gallery' ),
			'addToGalleryTitle'           => __( 'Add to gallery' ),
			'reverseOrder'                => __( 'Reverse order' ),

			// Edit Image.
			'imageDetailsTitle'           => __( 'Image details' ),
			'imageReplaceTitle'           => __( 'Replace image' ),
			'imageDetailsCancel'          => __( 'Cancel edit' ),
			'editImage'                   => __( 'Edit image' ),

			// Crop Image.
			'chooseImage'                 => __( 'Choose image' ),
			'selectAndCrop'               => __( 'Select and crop' ),
			'skipCropping'                => __( 'Skip cropping' ),
			'cropImage'                   => __( 'Crop image' ),
			'cropYourImage'               => __( 'Crop your image' ),
			'cropping'                    => __( 'Cropping&hellip;' ),
			/* translators: 1: Suggested width number, 2: Suggested height number. */
			'suggestedDimensions'         => __( 'Suggested image dimensions: %1$s by %2$s pixels.' ),
			'cropError'                   => __( 'There has been an error cropping your image.' ),

			// Edit Audio.
			'audioDetailsTitle'           => __( 'Audio details' ),
			'audioReplaceTitle'           => __( 'Replace audio' ),
			'audioAddSourceTitle'         => __( 'Add audio source' ),
			'audioDetailsCancel'          => __( 'Cancel edit' ),

			// Edit Video.
			'videoDetailsTitle'           => __( 'Video details' ),
			'videoReplaceTitle'           => __( 'Replace video' ),
			'videoAddSourceTitle'         => __( 'Add video source' ),
			'videoDetailsCancel'          => __( 'Cancel edit' ),
			'videoSelectPosterImageTitle' => __( 'Select poster image' ),
			'videoAddTrackTitle'          => __( 'Add subtitles' ),

			// Playlist.
			'playlistDragInfo'            => __( 'Drag and drop to reorder tracks.' ),
			'createPlaylistTitle'         => __( 'Create audio playlist' ),
			'editPlaylistTitle'           => __( 'Edit audio playlist' ),
			'cancelPlaylistTitle'         => __( '&#8592; Cancel audio playlist' ),
			'insertPlaylist'              => __( 'Insert audio playlist' ),
			'updatePlaylist'              => __( 'Update audio playlist' ),
			'addToPlaylist'               => __( 'Add to audio playlist' ),
			'addToPlaylistTitle'          => __( 'Add to Audio Playlist' ),

			// Video Playlist.
			'videoPlaylistDragInfo'       => __( 'Drag and drop to reorder videos.' ),
			'createVideoPlaylistTitle'    => __( 'Create video playlist' ),
			'editVideoPlaylistTitle'      => __( 'Edit video playlist' ),
			'cancelVideoPlaylistTitle'    => __( '&#8592; Cancel video playlist' ),
			'insertVideoPlaylist'         => __( 'Insert video playlist' ),
			'updateVideoPlaylist'         => __( 'Update video playlist' ),
			'addToVideoPlaylist'          => __( 'Add to video playlist' ),
			'addToVideoPlaylistTitle'     => __( 'Add to video Playlist' ),

			// Headings.
			'filterAttachments'           => __( 'Filter media' ),
			'attachmentsList'             => __( 'Media list' ),
		);

		/**
		 * Filters the media view settings.
		 *
		 * @since 3.5.0
		 *
		 * @param array        $settings List of media view settings.
		 * @param WP_Post|null $post     Post object, or null if the media modal is not for a specific post.
		 */
		$settings = apply_filters( 'media_view_settings', $settings, $post );

		/**
		 * Filters the media view strings.
		 *
		 * @since 3.5.0
		 *
		 * @param string[]     $strings Array of media view strings keyed by the name they'll be referenced by in JavaScript.
		 * @param WP_Post|null $post    Post object, or null if the media modal is not for a specific post.
		 */
		$strings = apply_filters( 'media_view_strings', $strings, $post );

		$strings['settings'] = $settings;

		/*
		 * Ensure we enqueue media-editor first, that way media-views
		 * is registered internally before we try to localize it. See #24724.
		 */
		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'media-editor' );
		WP_Media_Functions::wp_enqueue_media_frame_upload();
		WP_Functions_Wp_Scripts_Functions::wp_localize_script( 'media-views', '_wpMediaViewsL10n', $strings );

		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'media-audiovideo' );
		// Prefetched for the block editor by wp_prefetch_admin_assets(), which needs updating if this changes.
		WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'media-views' );
		if ( WP_Load_Functions::is_admin() ) {
			WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'mce-view' );
			WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'image-edit' );
		}
		// Prefetched for the block editor by wp_prefetch_admin_assets(), which needs updating if this changes.
		WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'imgareaselect' );
		WP_Media_Functions::wp_plupload_default_settings();

		WP_Media_Template_Functions::register_legacy_functions();
		WP_Plugin_Functions::add_action( 'admin_footer', 'wp_print_media_templates' );
		WP_Plugin_Functions::add_action( 'wp_footer', 'wp_print_media_templates' );
		WP_Plugin_Functions::add_action( 'customize_controls_print_footer_scripts', 'wp_print_media_templates' );

		/**
		 * Fires at the conclusion of wp_enqueue_media().
		 *
		 * @since 3.5.0
		 */
		do_action( 'wp_enqueue_media' );
	}

	/** @see wp_get_avif_info() */
	public static function wp_get_avif_info( $filename ) {
		$results = array(
			'width'        => false,
			'height'       => false,
			'bit_depth'    => false,
			'num_channels' => false,
		);

		if ( 'image/avif' !== WP_Functions_Functions::wp_get_image_mime( $filename ) ) {
			return $results;
		}

		// Parse the file using libavifinfo's PHP implementation.
		require_once ABSPATH . WPINC . '/class-avif-info.php';

		$handle = fopen( $filename, 'rb' );
		if ( $handle ) {
			$parser  = new Avifinfo\Parser( $handle );
			$success = $parser->parse_ftyp() && $parser->parse_file();
			fclose( $handle );
			if ( $success ) {
				$results = $parser->features->primary_item_features;
			}
		}
		return $results;
	}

	/** @see wp_getimagesize() */
	public static function wp_getimagesize( $filename, ?array &$image_info = null ) {
		// Don't silence errors when in debug mode, unless running unit tests.
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! defined( 'WP_RUN_CORE_TESTS' ) ) {
			if ( 2 === func_num_args() ) {
				$info = getimagesize( $filename, $image_info );
			} else {
				$info = getimagesize( $filename );
			}
		} else {
			/*
			 * Silencing notice and warning is intentional.
			 *
			 * getimagesize() has a tendency to generate errors, such as
			 * "corrupt JPEG data: 7191 extraneous bytes before marker",
			 * even when it's able to provide image size information.
			 *
			 * See https://core.trac.wordpress.org/ticket/42480
			 */
			if ( 2 === func_num_args() ) {
				$info = @getimagesize( $filename, $image_info );
			} else {
				$info = @getimagesize( $filename );
			}
		}

		if (
			! empty( $info ) &&
			// Some PHP versions return 0x0 sizes from `getimagesize` for unrecognized image formats, including AVIFs.
			! ( empty( $info[0] ) && empty( $info[1] ) )
		) {
			return $info;
		}

		$image_mime_type = WP_Functions_Functions::wp_get_image_mime( $filename );

		// Not an image?
		if ( false === $image_mime_type ) {
			return false;
		}

		/*
		 * For PHP versions that don't support WebP images,
		 * extract the image size info from the file headers.
		 */
		if ( 'image/webp' === $image_mime_type ) {
			$webp_info = WP_Media_Functions::wp_get_webp_info( $filename );
			$width     = $webp_info['width'];
			$height    = $webp_info['height'];

			// Mimic the native return format.
			if ( $width && $height ) {
				return array(
					$width,
					$height,
					IMAGETYPE_WEBP,
					sprintf(
						'width="%d" height="%d"',
						$width,
						$height
					),
					'mime' => 'image/webp',
				);
			}
		}

		// For PHP versions that don't support AVIF images, extract the image size info from the file headers.
		if ( 'image/avif' === $image_mime_type ) {
			$avif_info = WP_Media_Functions::wp_get_avif_info( $filename );

			$width  = $avif_info['width'];
			$height = $avif_info['height'];

			// Mimic the native return format.
			if ( $width && $height ) {
				return array(
					$width,
					$height,
					IMAGETYPE_AVIF,
					sprintf(
						'width="%d" height="%d"',
						$width,
						$height
					),
					'mime' => 'image/avif',
				);
			}
		}

		// For PHP versions that don't support HEIC images, extract the size info using Imagick when available.
		if ( WP_Functions_Functions::wp_is_heic_image_mime_type( $image_mime_type ) ) {
			$editor = WP_Media_Functions::wp_get_image_editor( $filename );

			if ( WP_Load_Functions::is_wp_error( $editor ) ) {
				return false;
			}

			// If the editor for HEICs is Imagick, use it to get the image size.
			if ( $editor instanceof WP_Image_Editor_Imagick ) {
				$size = $editor->get_size();
				return array(
					$size['width'],
					$size['height'],
					IMAGETYPE_HEIF,
					sprintf(
						'width="%d" height="%d"',
						$size['width'],
						$size['height']
					),
					'mime' => 'image/heic',
				);
			}
		}

		// The image could not be parsed.
		return false;
	}
}
