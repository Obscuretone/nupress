<?php
/**
 * Constructs objects for the standalone POMO translation library.
 *
 * @package pomo
 */

/** @internal */
final class WP_POMO_Factory {
	public static function create_entry( $args = array() ): Translation_Entry {
		return new Translation_Entry( $args );
	}

	public static function create_plural_forms( $expression ): Plural_Forms {
		return new Plural_Forms( $expression );
	}

	public static function create_file_reader( $filename ): POMO_FileReader {
		return new POMO_FileReader( $filename );
	}

	public static function create_reader(): POMO_Reader {
		return new POMO_Reader();
	}

	public static function create_exception( string $message ): Exception {
		return new Exception( $message );
	}
}
