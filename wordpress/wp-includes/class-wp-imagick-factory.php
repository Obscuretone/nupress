<?php
/**
 * Constructs ImageMagick extension objects.
 *
 * @package WordPress
 */

/** @internal */
final class WP_Imagick_Factory {
	public static function create_image(): Imagick {
		return new Imagick();
	}

	public static function create_pixel( $color ): ImagickPixel {
		return new ImagickPixel( $color );
	}
}
