<?php
/**
 * Implements functions declared in functions.php.
 *
 * @package WordPress
 */

class WP_Functions_Functions {
	/** @see mysql2date() */
	public static function mysql2date( $format, $date, $translate = true ) {
		if ( empty( $date ) ) {
			return false;
		}

		$timezone = WP_Functions_Functions::wp_timezone();
		$datetime = date_create( $date, $timezone );

		if ( false === $datetime ) {
			return false;
		}

		// Returns a sum of timestamp with timezone offset. Ideally should never be used.
		if ( 'G' === $format || 'U' === $format ) {
			return $datetime->getTimestamp() + $datetime->getOffset();
		}

		if ( $translate ) {
			return \wp_date( $format, $datetime->getTimestamp(), $timezone );
		}

		return $datetime->format( $format );
	}

	/** @see current_time() */
	public static function current_time( $type, $gmt = false, ?callable $create_timezone = null, ?callable $create_datetime = null ) {
		// Don't use non-GMT timestamp, unless you know the difference and really need to.
		if ( 'timestamp' === $type || 'U' === $type ) {
			return $gmt ? time() : time() + (int) ( (float) \get_option( 'gmt_offset' ) * HOUR_IN_SECONDS );
		}

		if ( 'mysql' === $type ) {
			$type = 'Y-m-d H:i:s';
		}

		$create_timezone ??= array( WP_Date_Factory::class, 'create_timezone' );
		$create_datetime ??= array( WP_Date_Factory::class, 'create_datetime' );
		$timezone = $gmt ? $create_timezone( 'UTC' ) : WP_Functions_Functions::wp_timezone( $create_timezone );
		$datetime = $create_datetime( 'now', $timezone );

		return $datetime->format( $type );
	}

	/** @see current_datetime() */
	public static function current_datetime( ?callable $create_datetime = null ) {
		$create_datetime ??= array( WP_Date_Factory::class, 'create_immutable_datetime' );
		return $create_datetime( 'now', WP_Functions_Functions::wp_timezone() );
	}

	/** @see wp_timezone_string() */
	public static function wp_timezone_string() {
		$timezone_string = \get_option( 'timezone_string' );

		if ( $timezone_string ) {
			return $timezone_string;
		}

		$offset  = (float) \get_option( 'gmt_offset' );
		$hours   = (int) $offset;
		$minutes = ( $offset - $hours );

		$sign      = ( $offset < 0 ) ? '-' : '+';
		$abs_hour  = abs( $hours );
		$abs_mins  = abs( $minutes * 60 );
		$tz_offset = sprintf( '%s%02d:%02d', $sign, $abs_hour, $abs_mins );

		return $tz_offset;
	}

	/** @see wp_timezone() */
	public static function wp_timezone( ?callable $create_timezone = null ) {
		$create_timezone ??= array( WP_Date_Factory::class, 'create_timezone' );
		return $create_timezone( WP_Functions_Functions::wp_timezone_string() );
	}

	/** @see date_i18n() */
	public static function date_i18n( $format, $timestamp_with_offset = false, $gmt = false, ?callable $create_timezone = null ) {
		$create_timezone ??= array( WP_Date_Factory::class, 'create_timezone' );

		$timestamp = $timestamp_with_offset;

		// If timestamp is omitted it should be current time (summed with offset, unless `$gmt` is true).
		if ( ! is_numeric( $timestamp ) ) {
			// phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
			$timestamp = WP_Functions_Functions::current_time( 'timestamp', $gmt );
		}

		/*
		 * This is a legacy implementation quirk that the returned timestamp is also with offset.
		 * Ideally this function should never be used to produce a timestamp.
		 */
		if ( 'U' === $format ) {
			$date = $timestamp;
		} elseif ( $gmt && false === $timestamp_with_offset ) { // Current time in UTC.
			$date = \wp_date( $format, null, $create_timezone( 'UTC' ) );
		} elseif ( false === $timestamp_with_offset ) { // Current time in site's timezone.
			$date = \wp_date( $format );
		} else {
			/*
			 * Timestamp with offset is typically produced by a UTC `strtotime()` call on an input without timezone.
			 * This is the best attempt to reverse that operation into a local time to use.
			 */
			$local_time = gmdate( 'Y-m-d H:i:s', $timestamp );
			$timezone   = WP_Functions_Functions::wp_timezone( $create_timezone );
			$datetime   = date_create( $local_time, $timezone );
			$date       = \wp_date( $format, $datetime->getTimestamp(), $timezone );
		}

		/**
		 * Filters the date formatted based on the locale.
		 *
		 * @since 2.8.0
		 *
		 * @param string $date      Formatted date string.
		 * @param string $format    Format to display the date.
		 * @param int    $timestamp A sum of Unix timestamp and timezone offset in seconds.
		 *                          Might be without offset if input omitted timestamp but requested GMT.
		 * @param bool   $gmt       Whether to use GMT timezone. Only applies if timestamp was not provided.
		 */
		$date = apply_filters( 'date_i18n', $date, $format, $timestamp, $gmt );

		return $date;
	}

	/** @see wp_date() */
	public static function wp_date( &$wp_locale, $format, $timestamp = null, $timezone = null ) {
		if ( null === $timestamp ) {
			$timestamp = time();
		} elseif ( ! is_numeric( $timestamp ) ) {
			return false;
		}

		if ( ! $timezone ) {
			$timezone = WP_Functions_Functions::wp_timezone();
		}

		$datetime = date_create( '@' . $timestamp );

		if ( false === $datetime ) {
			return false;
		}

		$datetime->setTimezone( $timezone );

		if ( empty( $wp_locale->month ) || empty( $wp_locale->weekday ) ) {
			$date = $datetime->format( $format );
		} else {
			// We need to unpack shorthand `r` format because it has parts that might be localized.
			$format = preg_replace( '/(?<!\\\\)r/', DATE_RFC2822, $format );

			$new_format    = '';
			$format_length = strlen( $format );
			$month         = $wp_locale->get_month( $datetime->format( 'm' ) );
			$weekday       = $wp_locale->get_weekday( (int) $datetime->format( 'w' ) );

			for ( $i = 0; $i < $format_length; $i++ ) {
				switch ( $format[ $i ] ) {
					case 'D':
						$new_format .= addcslashes( $wp_locale->get_weekday_abbrev( $weekday ), '\\A..Za..z' );
						break;
					case 'F':
						$new_format .= addcslashes( $month, '\\A..Za..z' );
						break;
					case 'l':
						$new_format .= addcslashes( $weekday, '\\A..Za..z' );
						break;
					case 'M':
						$new_format .= addcslashes( $wp_locale->get_month_abbrev( $month ), '\\A..Za..z' );
						break;
					case 'a':
						$new_format .= addcslashes( $wp_locale->get_meridiem( $datetime->format( 'a' ) ), '\\A..Za..z' );
						break;
					case 'A':
						$new_format .= addcslashes( $wp_locale->get_meridiem( $datetime->format( 'A' ) ), '\\A..Za..z' );
						break;
					case '\\':
						$new_format .= $format[ $i ];

						// If character follows a slash, we add it without translating.
						if ( $i < $format_length ) {
							$new_format .= $format[ ++$i ];
						}
						break;
					default:
						$new_format .= $format[ $i ];
						break;
				}
			}

			$date = $datetime->format( $new_format );
			$date = WP_Functions_Functions::wp_maybe_decline_date( $wp_locale, $date, $format );
		}

		/**
		 * Filters the date formatted based on the locale.
		 *
		 * @since 5.3.0
		 *
		 * @param string       $date      Formatted date string.
		 * @param string       $format    Format to display the date.
		 * @param int          $timestamp Unix timestamp.
		 * @param DateTimeZone $timezone  Timezone.
		 */
		$date = apply_filters( 'wp_date', $date, $format, $timestamp, $timezone );

		return $date;
	}

	/** @see wp_maybe_decline_date() */
	public static function wp_maybe_decline_date( &$wp_locale, $date, $format = '' ) {
		// i18n functions are not available in SHORTINIT mode.
		if ( ! function_exists( '_x' ) ) {
			return $date;
		}

		/*
		 * translators: If months in your language require a genitive case,
		 * translate this to 'on'. Do not translate into your own language.
		 */
		if ( 'on' === _x( 'off', 'decline months names: on or off' ) ) {

			$months          = $wp_locale->month;
			$months_genitive = $wp_locale->month_genitive;

			/*
			 * Match a format like 'j F Y' or 'j. F' (day of the month, followed by month name)
			 * and decline the month.
			 */
			if ( $format ) {
				$decline = preg_match( '#[dj]\.? F#', $format );
			} else {
				// If the format is not passed, try to guess it from the date string.
				$decline = preg_match( '#\b\d{1,2}\.? [^\d ]+\b#u', $date );
			}

			if ( $decline ) {
				foreach ( $months as $key => $month ) {
					$months[ $key ] = '# ' . preg_quote( $month, '#' ) . '\b#u';
				}

				foreach ( $months_genitive as $key => $month ) {
					$months_genitive[ $key ] = ' ' . $month;
				}

				$date = preg_replace( $months, $months_genitive, $date );
			}

			/*
			 * Match a format like 'F jS' or 'F j' (month name, followed by day with an optional ordinal suffix)
			 * and change it to declined 'j F'.
			 */
			if ( $format ) {
				$decline = preg_match( '#F [dj]#', $format );
			} else {
				// If the format is not passed, try to guess it from the date string.
				$decline = preg_match( '#\b[^\d ]+ \d{1,2}(st|nd|rd|th)?\b#u', trim( $date ) );
			}

			if ( $decline ) {
				foreach ( $months as $key => $month ) {
					$months[ $key ] = '#\b' . preg_quote( $month, '#' ) . ' (\d{1,2})(st|nd|rd|th)?([-–]\d{1,2})?(st|nd|rd|th)?\b#u';
				}

				foreach ( $months_genitive as $key => $month ) {
					$months_genitive[ $key ] = '$1$3 ' . $month;
				}

				$date = preg_replace( $months, $months_genitive, $date );
			}
		}

		// Used for locale-specific rules.
		$locale = \get_locale();

		if ( 'ca' === $locale ) {
			// " de abril| de agost| de octubre..." -> " d'abril| d'agost| d'octubre..."
			$date = preg_replace( '# de ([ao])#i', " d'\\1", $date );
		}

		return $date;
	}

	/** @see number_format_i18n() */
	public static function number_format_i18n( &$wp_locale, $number, $decimals = 0 ) {
		if ( isset( $wp_locale ) ) {
			$formatted = number_format( $number, WP_Load_Functions::absint( $decimals ), $wp_locale->number_format['decimal_point'], $wp_locale->number_format['thousands_sep'] );
		} else {
			$formatted = number_format( $number, WP_Load_Functions::absint( $decimals ) );
		}

		/**
		 * Filters the number formatted based on the locale.
		 *
		 * @since 2.8.0
		 * @since 4.9.0 The `$number` and `$decimals` parameters were added.
		 *
		 * @param string $formatted Converted number in string format.
		 * @param float  $number    The number to convert based on locale.
		 * @param int    $decimals  Precision of the number of decimal places.
		 */
		return apply_filters( 'number_format_i18n', $formatted, $number, $decimals );
	}

	/** @see size_format() */
	public static function size_format( $bytes, $decimals = 0 ) {
		if ( ! is_numeric( $bytes ) ) {
			return false;
		}

		$bytes = (float) $bytes;

		$quant = array(
			/* translators: Unit symbol for yottabyte. */
			_x( 'YB', 'unit symbol' ) => YB_IN_BYTES,
			/* translators: Unit symbol for zettabyte. */
			_x( 'ZB', 'unit symbol' ) => ZB_IN_BYTES,
			/* translators: Unit symbol for exabyte. */
			_x( 'EB', 'unit symbol' ) => EB_IN_BYTES,
			/* translators: Unit symbol for petabyte. */
			_x( 'PB', 'unit symbol' ) => PB_IN_BYTES,
			/* translators: Unit symbol for terabyte. */
			_x( 'TB', 'unit symbol' ) => TB_IN_BYTES,
			/* translators: Unit symbol for gigabyte. */
			_x( 'GB', 'unit symbol' ) => GB_IN_BYTES,
			/* translators: Unit symbol for megabyte. */
			_x( 'MB', 'unit symbol' ) => MB_IN_BYTES,
			/* translators: Unit symbol for kilobyte. */
			_x( 'KB', 'unit symbol' ) => KB_IN_BYTES,
			/* translators: Unit symbol for byte. */
			_x( 'B', 'unit symbol' )  => 1,
		);

		if ( 0.0 === $bytes ) {
			/* translators: Unit symbol for byte. */
			return \number_format_i18n( 0, $decimals ) . ' ' . _x( 'B', 'unit symbol' );
		}

		foreach ( $quant as $unit => $mag ) {
			if ( $bytes >= $mag ) {
				return \number_format_i18n( $bytes / $mag, $decimals ) . ' ' . $unit;
			}
		}

		return false;
	}

	/** @see human_readable_duration() */
	public static function human_readable_duration( $duration = '' ) {
		if ( ( empty( $duration ) || ! is_string( $duration ) ) ) {
			return false;
		}

		$duration = trim( $duration );

		// Remove prepended negative sign.
		if ( str_starts_with( $duration, '-' ) ) {
			$duration = substr( $duration, 1 );
		}

		// Extract duration parts.
		$duration_parts = array_reverse( explode( ':', $duration ) );
		$duration_count = count( $duration_parts );

		$hour   = null;
		$minute = null;
		$second = null;

		if ( 3 === $duration_count ) {
			// Validate HH:ii:ss duration format.
			if ( ! ( (bool) preg_match( '/^([0-9]+):([0-5]?[0-9]):([0-5]?[0-9])$/', $duration ) ) ) {
				return false;
			}
			// Three parts: hours, minutes & seconds.
			list( $second, $minute, $hour ) = $duration_parts;
		} elseif ( 2 === $duration_count ) {
			// Validate ii:ss duration format.
			if ( ! ( (bool) preg_match( '/^([0-5]?[0-9]):([0-5]?[0-9])$/', $duration ) ) ) {
				return false;
			}
			// Two parts: minutes & seconds.
			list( $second, $minute ) = $duration_parts;
		} else {
			return false;
		}

		$human_readable_duration = array();

		// Add the hour part to the string.
		if ( is_numeric( $hour ) ) {
			/* translators: %s: Time duration in hour or hours. */
			$human_readable_duration[] = sprintf( _n( '%s hour', '%s hours', $hour ), (int) $hour );
		}

		// Add the minute part to the string.
		if ( is_numeric( $minute ) ) {
			/* translators: %s: Time duration in minute or minutes. */
			$human_readable_duration[] = sprintf( _n( '%s minute', '%s minutes', $minute ), (int) $minute );
		}

		// Add the second part to the string.
		if ( is_numeric( $second ) ) {
			/* translators: %s: Time duration in second or seconds. */
			$human_readable_duration[] = sprintf( _n( '%s second', '%s seconds', $second ), (int) $second );
		}

		return implode( ', ', $human_readable_duration );
	}

	/** @see get_weekstartend() */
	public static function get_weekstartend( $mysqlstring, $start_of_week = '' ) {
		// MySQL string year.
		$mysql_year = substr( $mysqlstring, 0, 4 );

		// MySQL string month.
		$mysql_month = substr( $mysqlstring, 5, 2 );

		// MySQL string day.
		$mysql_day = substr( $mysqlstring, 8, 2 );

		// The timestamp for MySQL string day.
		$day = mktime( 0, 0, 0, $mysql_month, $mysql_day, $mysql_year );

		// The day of the week from the timestamp.
		$weekday = (int) gmdate( 'w', $day );

		if ( ! is_numeric( $start_of_week ) ) {
			$start_of_week = (int) \get_option( 'start_of_week' );
		}

		if ( $weekday < $start_of_week ) {
			$weekday += 7;
		}

		// The most recent week start day on or before $day.
		$start = $day - DAY_IN_SECONDS * ( $weekday - $start_of_week );

		// $start + 1 week - 1 second.
		$end = $start + WEEK_IN_SECONDS - 1;

		return compact( 'start', 'end' );
	}

	/** @see maybe_serialize() */
	public static function maybe_serialize( $data ) {
		if ( is_array( $data ) || is_object( $data ) ) {
			return serialize( $data );
		}

		/*
		 * Double serialization is required for backward compatibility.
		 * See https://core.trac.wordpress.org/ticket/12930
		 * Also the world will end. See WP 3.6.1.
		 */
		if ( WP_Functions_Functions::is_serialized( $data, false ) ) {
			return serialize( $data );
		}

		return $data;
	}

	/** @see maybe_unserialize() */
	public static function maybe_unserialize( $data ) {
		if ( WP_Functions_Functions::is_serialized( $data ) ) { // Don't attempt to unserialize data that wasn't serialized going in.
			return @unserialize( trim( $data ) );
		}

		return $data;
	}

	/** @see is_serialized() */
	public static function is_serialized( $data, $strict = true ) {
		// If it isn't a string, it isn't serialized.
		if ( ! is_string( $data ) ) {
			return false;
		}
		$data = trim( $data );
		if ( 'N;' === $data ) {
			return true;
		}
		if ( strlen( $data ) < 4 ) {
			return false;
		}
		if ( ':' !== $data[1] ) {
			return false;
		}
		if ( $strict ) {
			$lastc = substr( $data, -1 );
			if ( ';' !== $lastc && '}' !== $lastc ) {
				return false;
			}
		} else {
			$semicolon = strpos( $data, ';' );
			$brace     = strpos( $data, '}' );
			// Either ; or } must exist.
			if ( false === $semicolon && false === $brace ) {
				return false;
			}
			// But neither must be in the first X characters.
			if ( false !== $semicolon && $semicolon < 3 ) {
				return false;
			}
			if ( false !== $brace && $brace < 4 ) {
				return false;
			}
		}
		$token = $data[0];
		switch ( $token ) {
			case 's':
				if ( $strict ) {
					if ( '"' !== substr( $data, -2, 1 ) ) {
						return false;
					}
				} elseif ( ! str_contains( $data, '"' ) ) {
					return false;
				}
				// Or else fall through.
			case 'a':
			case 'O':
			case 'E':
				return (bool) preg_match( "/^{$token}:[0-9]+:/s", $data );
			case 'b':
			case 'i':
			case 'd':
				$end = $strict ? '$' : '';
				return (bool) preg_match( "/^{$token}:[0-9.E+-]+;$end/", $data );
		}
		return false;
	}

	/** @see is_serialized_string() */
	public static function is_serialized_string( $data ) {
		// if it isn't a string, it isn't a serialized string.
		if ( ! is_string( $data ) ) {
			return false;
		}
		$data = trim( $data );
		if ( strlen( $data ) < 4 ) {
			return false;
		} elseif ( ':' !== $data[1] ) {
			return false;
		} elseif ( ! str_ends_with( $data, ';' ) ) {
			return false;
		} elseif ( 's' !== $data[0] ) {
			return false;
		} elseif ( '"' !== substr( $data, -2, 1 ) ) {
			return false;
		} else {
			return true;
		}
	}

	/** @see xmlrpc_getposttitle() */
	public static function xmlrpc_getposttitle( &$post_default_title, $content ) {
		if ( preg_match( '/<title>(.+?)<\/title>/is', $content, $matchtitle ) ) {
			$post_title = $matchtitle[1];
		} else {
			$post_title = $post_default_title;
		}
		return $post_title;
	}

	/** @see xmlrpc_getpostcategory() */
	public static function xmlrpc_getpostcategory( &$post_default_category, $content ) {
		if ( preg_match( '/<category>(.+?)<\/category>/is', $content, $matchcat ) ) {
			$post_category = trim( $matchcat[1], ',' );
			$post_category = explode( ',', $post_category );
		} else {
			$post_category = $post_default_category;
		}
		return $post_category;
	}

	/** @see xmlrpc_removepostdata() */
	public static function xmlrpc_removepostdata( $content ) {
		$content = preg_replace( '/<title>(.+?)<\/title>/si', '', $content );
		$content = preg_replace( '/<category>(.+?)<\/category>/si', '', $content );
		$content = trim( $content );
		return $content;
	}

	/** @see wp_extract_urls() */
	public static function wp_extract_urls( $content ) {
		preg_match_all(
			"#([\"']?)("
				. '(?:([\w-]+:)?//?)'
				. '[^\s()<>]+'
				. '[.]'
				. '(?:'
					. '\([\w\d]+\)|'
					. '(?:'
						. "[^`!()\[\]{}:'\".,<>«»“”‘’\s]|"
						. '(?:[:]\d+)?/?'
					. ')+'
				. ')'
			. ")\\1#",
			$content,
			$post_links
		);

		$post_links = array_unique(
			array_map(
				static function ( $link ) {
					// Decode to replace valid entities, like &amp;.
					$link = html_entity_decode( $link );
					// Maintain backward compatibility by removing extraneous semi-colons (`;`).
					return str_replace( ';', '', $link );
				},
				$post_links[2]
			)
		);

		return array_values( $post_links );
	}

	/** @see wp_get_http_headers() */
	public static function wp_get_http_headers( $url, $deprecated = false ) {
		if ( ! empty( $deprecated ) ) {
			WP_Functions_Functions::_deprecated_argument( 'wp_get_http_headers', '2.7.0' );
		}

		$response = WP_HTTP_Functions::wp_safe_remote_head( $url );

		if ( WP_Load_Functions::is_wp_error( $response ) ) {
			return false;
		}

		return WP_HTTP_Functions::wp_remote_retrieve_headers( $response );
	}

	/** @see is_new_day() */
	public static function is_new_day( &$currentday, &$previousday ) {
		if ( $currentday !== $previousday ) {
			return 1;
		} else {
			return 0;
		}
	}

	/** @see build_query() */
	public static function build_query( $data ) {
		return WP_Functions_Functions::_http_build_query( $data, null, '&', '', false );
	}

	/** @see _http_build_query() */
	public static function _http_build_query( $data, $prefix = null, $sep = null, $key = '', $urlencode = true ) {
		$ret = array();

		foreach ( (array) $data as $k => $v ) {
			if ( $urlencode ) {
				$k = urlencode( $k );
			}

			if ( is_int( $k ) && null !== $prefix ) {
				$k = $prefix . $k;
			}

			if ( ! empty( $key ) ) {
				$k = $key . '%5B' . $k . '%5D';
			}

			if ( null === $v ) {
				continue;
			} elseif ( false === $v ) {
				$v = '0';
			}

			if ( is_array( $v ) || is_object( $v ) ) {
				array_push( $ret, WP_Functions_Functions::_http_build_query( $v, '', $sep, $k, $urlencode ) );
			} elseif ( $urlencode ) {
				array_push( $ret, $k . '=' . urlencode( $v ) );
			} else {
				array_push( $ret, $k . '=' . $v );
			}
		}

		if ( null === $sep ) {
			$sep = ini_get( 'arg_separator.output' );
		}

		return implode( $sep, $ret );
	}

	/** @see add_query_arg() */
	public static function add_query_arg( &$request_server, ...$args ) {
		if ( is_array( $args[0] ) ) {
			if ( count( $args ) < 2 || false === $args[1] ) {
				$uri = $request_server['REQUEST_URI'];
			} else {
				$uri = $args[1];
			}
		} else {
			if ( count( $args ) < 3 || false === $args[2] ) {
				$uri = $request_server['REQUEST_URI'];
			} else {
				$uri = $args[2];
			}
		}

		$frag = strstr( $uri, '#' );
		if ( $frag ) {
			$uri = substr( $uri, 0, -strlen( $frag ) );
		} else {
			$frag = '';
		}

		if ( 0 === stripos( $uri, 'http://' ) ) {
			$protocol = 'http://';
			$uri      = substr( $uri, 7 );
		} elseif ( 0 === stripos( $uri, 'https://' ) ) {
			$protocol = 'https://';
			$uri      = substr( $uri, 8 );
		} else {
			$protocol = '';
		}

		if ( str_contains( $uri, '?' ) ) {
			list( $base, $query ) = explode( '?', $uri, 2 );
			$base                .= '?';
		} elseif ( $protocol || ! str_contains( $uri, '=' ) ) {
			$base  = $uri . '?';
			$query = '';
		} else {
			$base  = '';
			$query = $uri;
		}

		WP_Formatting_Functions::wp_parse_str( $query, $qs );
		$qs = WP_Formatting_Functions::urlencode_deep( $qs ); // This re-URL-encodes things that were already in the query string.
		if ( is_array( $args[0] ) ) {
			foreach ( $args[0] as $k => $v ) {
				$qs[ $k ] = $v;
			}
		} else {
			$qs[ $args[0] ] = $args[1];
		}

		foreach ( $qs as $k => $v ) {
			if ( false === $v ) {
				unset( $qs[ $k ] );
			}
		}

		$ret = WP_Functions_Functions::build_query( $qs );
		$ret = trim( $ret, '?' );
		$ret = preg_replace( '#=(&|$)#', '$1', $ret );
		$ret = $protocol . $base . $ret . $frag;
		$ret = rtrim( $ret, '?' );
		$ret = str_replace( '?#', '#', $ret );
		return $ret;
	}

	/** @see remove_query_arg() */
	public static function remove_query_arg( $key, $query = false ) {
		if ( is_array( $key ) ) { // Removing multiple keys.
			foreach ( $key as $k ) {
				$query = \add_query_arg( $k, false, $query );
			}
			return $query;
		}
		return \add_query_arg( $key, false, $query );
	}

	/** @see wp_removable_query_args() */
	public static function wp_removable_query_args() {
		$removable_query_args = array(
			'activate',
			'activated',
			'admin_email_remind_later',
			'admin_email_updated',
			'approved',
			'core-major-auto-updates-saved',
			'deactivate',
			'delete_count',
			'deleted',
			'disabled',
			'doing_wp_cron',
			'enabled',
			'error',
			'hotkeys_highlight_first',
			'hotkeys_highlight_last',
			'ids',
			'locked',
			'message',
			'network_admin_email_updated',
			'same',
			'saved',
			'settings-updated',
			'skipped',
			'spammed',
			'trashed',
			'translation_updates',
			'unspammed',
			'untrashed',
			'update',
			'updated',
			'wp-post-new-reload',
		);

		/**
		 * Filters the list of query variable names to remove.
		 *
		 * @since 4.2.0
		 *
		 * @param string[] $removable_query_args An array of query variable names to remove from a URL.
		 */
		return apply_filters( 'removable_query_args', $removable_query_args );
	}

	/** @see add_magic_quotes() */
	public static function add_magic_quotes( $input_array ) {
		foreach ( (array) $input_array as $k => $v ) {
			if ( is_array( $v ) ) {
				$input_array[ $k ] = WP_Functions_Functions::add_magic_quotes( $v );
			} elseif ( is_string( $v ) ) {
				$input_array[ $k ] = addslashes( $v );
			}
		}

		return $input_array;
	}

	/** @see wp_remote_fopen() */
	public static function wp_remote_fopen( $uri ) {
		$parsed_url = parse_url( $uri );

		if ( ! $parsed_url || ! is_array( $parsed_url ) ) {
			return false;
		}

		$options            = array();
		$options['timeout'] = 10;

		$response = WP_HTTP_Functions::wp_safe_remote_get( $uri, $options );

		if ( WP_Load_Functions::is_wp_error( $response ) ) {
			return false;
		}

		return WP_HTTP_Functions::wp_remote_retrieve_body( $response );
	}

	/** @see wp() */
	public static function wp( &$wp, &$wp_query, &$wp_the_query, $query_vars = '' ) {
		$wp->main( $query_vars );

		if ( ! isset( $wp_the_query ) ) {
			$wp_the_query = $wp_query;
		}
	}

	/** @see get_status_header_desc() */
	public static function get_status_header_desc( &$wp_header_to_desc, $code ) {
		$code = WP_Load_Functions::absint( $code );

		if ( ! isset( $wp_header_to_desc ) ) {
			$wp_header_to_desc = array(
				100 => 'Continue',
				101 => 'Switching Protocols',
				102 => 'Processing',
				103 => 'Early Hints',

				200 => 'OK',
				201 => 'Created',
				202 => 'Accepted',
				203 => 'Non-Authoritative Information',
				204 => 'No Content',
				205 => 'Reset Content',
				206 => 'Partial Content',
				207 => 'Multi-Status',
				226 => 'IM Used',

				300 => 'Multiple Choices',
				301 => 'Moved Permanently',
				302 => 'Found',
				303 => 'See Other',
				304 => 'Not Modified',
				305 => 'Use Proxy',
				306 => 'Reserved',
				307 => 'Temporary Redirect',
				308 => 'Permanent Redirect',

				400 => 'Bad Request',
				401 => 'Unauthorized',
				402 => 'Payment Required',
				403 => 'Forbidden',
				404 => 'Not Found',
				405 => 'Method Not Allowed',
				406 => 'Not Acceptable',
				407 => 'Proxy Authentication Required',
				408 => 'Request Timeout',
				409 => 'Conflict',
				410 => 'Gone',
				411 => 'Length Required',
				412 => 'Precondition Failed',
				413 => 'Request Entity Too Large',
				414 => 'Request-URI Too Long',
				415 => 'Unsupported Media Type',
				416 => 'Requested Range Not Satisfiable',
				417 => 'Expectation Failed',
				418 => 'I\'m a teapot',
				421 => 'Misdirected Request',
				422 => 'Unprocessable Entity',
				423 => 'Locked',
				424 => 'Failed Dependency',
				425 => 'Too Early',
				426 => 'Upgrade Required',
				428 => 'Precondition Required',
				429 => 'Too Many Requests',
				431 => 'Request Header Fields Too Large',
				451 => 'Unavailable For Legal Reasons',

				500 => 'Internal Server Error',
				501 => 'Not Implemented',
				502 => 'Bad Gateway',
				503 => 'Service Unavailable',
				504 => 'Gateway Timeout',
				505 => 'HTTP Version Not Supported',
				506 => 'Variant Also Negotiates',
				507 => 'Insufficient Storage',
				510 => 'Not Extended',
				511 => 'Network Authentication Required',
			);
		}

		return $wp_header_to_desc[ $code ] ?? '';
	}

	/** @see status_header() */
	public static function status_header( $code, $description = '' ) {
		if ( ! $description ) {
			$description = \get_status_header_desc( $code );
		}

		if ( empty( $description ) ) {
			return;
		}

		$protocol      = \wp_get_server_protocol();
		$status_header = "$protocol $code $description";
		if ( function_exists( 'apply_filters' ) ) {

			/**
			 * Filters an HTTP status header.
			 *
			 * @since 2.2.0
			 *
			 * @param string $status_header HTTP status header.
			 * @param int    $code          HTTP status code.
			 * @param string $description   Description for the status code.
			 * @param string $protocol      Server protocol.
			 */
			$status_header = apply_filters( 'status_header', $status_header, $code, $description, $protocol );
		}

		if ( ! headers_sent() ) {
			header( $status_header, true, $code );
		}
	}

	/** @see wp_get_nocache_headers() */
	public static function wp_get_nocache_headers() {
		$cache_control = 'no-cache, must-revalidate, max-age=0, no-store, private';

		$headers = array(
			'Expires'       => 'Wed, 11 Jan 1984 05:00:00 GMT',
			'Cache-Control' => $cache_control,
		);

		if ( function_exists( 'apply_filters' ) ) {
			/**
			 * Filters the cache-controlling HTTP headers that are used to prevent caching.
			 *
			 * @since 2.8.0
			 *
			 * @see wp_get_nocache_headers()
			 *
			 * @param array $headers Header names and field values.
			 */
			$headers = (array) apply_filters( 'nocache_headers', $headers );
		}
		$headers['Last-Modified'] = false;
		return $headers;
	}

	/** @see nocache_headers() */
	public static function nocache_headers() {
		if ( headers_sent() ) {
			return;
		}

		$headers = WP_Functions_Functions::wp_get_nocache_headers();

		unset( $headers['Last-Modified'] );

		header_remove( 'Last-Modified' );

		foreach ( $headers as $name => $field_value ) {
			header( "{$name}: {$field_value}" );
		}
	}

	/** @see cache_javascript_headers() */
	public static function cache_javascript_headers() {
		$expires_offset = 10 * DAY_IN_SECONDS;

		header( 'Content-Type: text/javascript; charset=' . \get_bloginfo( 'charset' ) );
		header( 'Vary: Accept-Encoding' ); // Handle proxies.
		header( 'Expires: ' . gmdate( 'D, d M Y H:i:s', time() + $expires_offset ) . ' GMT' );
	}

	/** @see get_num_queries() */
	public static function get_num_queries( &$wpdb ) {
		return $wpdb->num_queries;
	}

	/** @see bool_from_yn() */
	public static function bool_from_yn( $yn ) {
		return ( 'y' === strtolower( $yn ) );
	}

	/** @see do_feed() */
	public static function do_feed( &$wp_query ) {
		$feed = \get_query_var( 'feed' );

		// Remove the pad, if present.
		$feed = preg_replace( '/^_+/', '', $feed );

		if ( '' === $feed || 'feed' === $feed ) {
			$feed = WP_Feed_Functions::get_default_feed();
		}

		if ( ! WP_Plugin_Functions::has_action( "do_feed_{$feed}" ) ) {
			WP_Functions_Functions::wp_die( $wp_query, __( '<strong>Error:</strong> This is not a valid feed template.' ), '', array( 'response' => 404 ) );
		}

		/**
		 * Fires once the given feed is loaded.
		 *
		 * The dynamic portion of the hook name, `$feed`, refers to the feed template name.
		 *
		 * Possible hook names include:
		 *
		 *  - `do_feed_atom`
		 *  - `do_feed_rdf`
		 *  - `do_feed_rss`
		 *  - `do_feed_rss2`
		 *
		 * @since 2.1.0
		 * @since 4.4.0 The `$feed` parameter was added.
		 *
		 * @param bool   $is_comment_feed Whether the feed is a comment feed.
		 * @param string $feed            The feed name.
		 */
		do_action( "do_feed_{$feed}", $wp_query->is_comment_feed, $feed );
	}

	/** @see do_feed_rdf() */
	public static function do_feed_rdf() {
		\load_template( ABSPATH . WPINC . '/feed-rdf.php' );
	}

	/** @see do_feed_rss() */
	public static function do_feed_rss() {
		\load_template( ABSPATH . WPINC . '/feed-rss.php' );
	}

	/** @see do_feed_rss2() */
	public static function do_feed_rss2( $for_comments ) {
		if ( $for_comments ) {
			\load_template( ABSPATH . WPINC . '/feed-rss2-comments.php' );
		} else {
			\load_template( ABSPATH . WPINC . '/feed-rss2.php' );
		}
	}

	/** @see do_feed_atom() */
	public static function do_feed_atom( $for_comments ) {
		if ( $for_comments ) {
			\load_template( ABSPATH . WPINC . '/feed-atom-comments.php' );
		} else {
			\load_template( ABSPATH . WPINC . '/feed-atom.php' );
		}
	}

	/** @see do_robots() */
	public static function do_robots() {
		if ( ! headers_sent() ) {
			header( 'Content-Type: text/plain; charset=utf-8' );
		}

		/**
		 * Fires when displaying the robots.txt file.
		 *
		 * @since 2.1.0
		 */
		do_action( 'do_robotstxt' );

		$output = "User-agent: *\n";
		$public = (bool) \get_option( 'blog_public' );

		$output .= 'Disallow: ' . WP_HTTP_Functions::wp_parse_url( WP_Link_Template_Functions::admin_url(), PHP_URL_PATH ) . "\n";
		$output .= 'Allow: ' . WP_HTTP_Functions::wp_parse_url( WP_Link_Template_Functions::admin_url( 'admin-ajax.php' ), PHP_URL_PATH ) . "\n";

		/**
		 * Filters the robots.txt output.
		 *
		 * @since 3.0.0
		 *
		 * @param string $output The robots.txt output.
		 * @param bool   $public Whether the site is considered "public".
		 */
		echo apply_filters( 'robots_txt', $output, $public );
	}

	/** @see do_favicon() */
	public static function do_favicon() {
		/**
		 * Fires when serving the favicon.ico file.
		 *
		 * @since 5.4.0
		 */
		do_action( 'do_faviconico' );

		wp_redirect( WP_General_Template_Functions::get_site_icon_url( 32, WP_Link_Template_Functions::includes_url( 'images/w-logo-gray-white-bg.png' ) ) );
		exit;
	}

	/** @see is_blog_installed() */
	public static function is_blog_installed( &$wpdb, &$wp_query ) {
		/*
		 * Check cache first. If options table goes away and we have true
		 * cached, oh well.
		 */
		if ( wp_cache_get( 'is_blog_installed' ) ) {
			return true;
		}

		$suppress = $wpdb->suppress_errors();

		if ( ! WP_Load_Functions::wp_installing() ) {
			$alloptions = \wp_load_alloptions();
		}

		// If siteurl is not set to autoload, check it specifically.
		if ( ! isset( $alloptions['siteurl'] ) ) {
			$installed = $wpdb->get_var( "SELECT option_value FROM $wpdb->options WHERE option_name = 'siteurl'" );
		} else {
			$installed = $alloptions['siteurl'];
		}

		$wpdb->suppress_errors( $suppress );

		$installed = ! empty( $installed );
		wp_cache_set( 'is_blog_installed', $installed );

		if ( $installed ) {
			return true;
		}

		// If visiting repair.php, return true and let it take over.
		if ( defined( 'WP_REPAIRING' ) ) {
			return true;
		}

		$suppress = $wpdb->suppress_errors();

		/*
		 * Loop over the WP tables. If none exist, then scratch installation is allowed.
		 * If one or more exist, suggest table repair since we got here because the
		 * options table could not be accessed.
		 */
		$wp_tables = $wpdb->tables();
		foreach ( $wp_tables as $table ) {
			// The existence of custom user tables shouldn't suggest an unwise state or prevent a clean installation.
			if ( defined( 'CUSTOM_USER_TABLE' ) && CUSTOM_USER_TABLE === $table ) {
				continue;
			}

			if ( defined( 'CUSTOM_USER_META_TABLE' ) && CUSTOM_USER_META_TABLE === $table ) {
				continue;
			}

			$described_table = $wpdb->get_results( "DESCRIBE $table;" );
			if (
				( ! $described_table && empty( $wpdb->last_error ) ) ||
				( is_array( $described_table ) && 0 === count( $described_table ) )
			) {
				continue;
			}

			// One or more tables exist. This is not good.

			\wp_load_translations_early();

			// Die with a DB error.
			$wpdb->error = sprintf(
				/* translators: %s: Database repair URL. */
				__( 'One or more database tables are unavailable. The database may need to be <a href="%s">repaired</a>.' ),
				'maint/repair.php?referrer=is_blog_installed'
			);

			WP_Functions_Functions::dead_db( $wpdb, $wp_query );
		}

		$wpdb->suppress_errors( $suppress );

		wp_cache_set( 'is_blog_installed', false );

		return false;
	}

	/** @see wp_nonce_url() */
	public static function wp_nonce_url( $actionurl, $action = -1, $name = '_wpnonce' ) {
		$actionurl = str_replace( '&amp;', '&', $actionurl );
		return WP_Formatting_Functions::esc_html( \add_query_arg( $name, wp_create_nonce( $action ), $actionurl ) );
	}

	/** @see wp_nonce_field() */
	public static function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $display = true ) {
		$name        = WP_Formatting_Functions::esc_attr( $name );
		$nonce_field = '<input type="hidden" id="' . $name . '" name="' . $name . '" value="' . wp_create_nonce( $action ) . '" />';

		if ( $referer ) {
			$nonce_field .= WP_Functions_Functions::wp_referer_field( false );
		}

		if ( $display ) {
			echo $nonce_field;
		}

		return $nonce_field;
	}

	/** @see wp_referer_field() */
	public static function wp_referer_field( $display = true ) {
		$request_url   = WP_Functions_Functions::remove_query_arg( '_wp_http_referer' );
		$referer_field = '<input type="hidden" name="_wp_http_referer" value="' . WP_Formatting_Functions::esc_url( $request_url ) . '" />';

		if ( $display ) {
			echo $referer_field;
		}

		return $referer_field;
	}

	/** @see wp_original_referer_field() */
	public static function wp_original_referer_field( &$request_server, &$request_parameters, $display = true, $jump_back_to = 'current' ) {
		$ref = WP_Functions_Functions::wp_get_original_referer( $request_parameters );

		if ( ! $ref ) {
			$ref = ( 'previous' === $jump_back_to ) ? WP_Functions_Functions::wp_get_referer( $request_server, $request_parameters ) : WP_Formatting_Functions::wp_unslash( $request_server['REQUEST_URI'] );
		}

		$orig_referer_field = '<input type="hidden" name="_wp_original_http_referer" value="' . WP_Formatting_Functions::esc_attr( $ref ) . '" />';

		if ( $display ) {
			echo $orig_referer_field;
		}

		return $orig_referer_field;
	}

	/** @see wp_get_referer() */
	public static function wp_get_referer( &$request_server, &$request_parameters ) {
		// Return early if called before wp_validate_redirect() is defined.
		if ( ! function_exists( 'wp_validate_redirect' ) ) {
			return false;
		}

		$ref = WP_Functions_Functions::wp_get_raw_referer( $request_parameters, $request_server );

		if ( $ref && WP_Formatting_Functions::wp_unslash( $request_server['REQUEST_URI'] ) !== $ref
			&& WP_Link_Template_Functions::home_url() . WP_Formatting_Functions::wp_unslash( $request_server['REQUEST_URI'] ) !== $ref
		) {
			return wp_validate_redirect( $ref, false );
		}

		return false;
	}

	/** @see wp_get_raw_referer() */
	public static function wp_get_raw_referer( &$request_parameters, &$request_server ) {
		if ( ! empty( $request_parameters['_wp_http_referer'] ) && is_string( $request_parameters['_wp_http_referer'] ) ) {
			return WP_Formatting_Functions::wp_unslash( $request_parameters['_wp_http_referer'] );
		} elseif ( ! empty( $request_server['HTTP_REFERER'] ) ) {
			return WP_Formatting_Functions::wp_unslash( $request_server['HTTP_REFERER'] );
		}

		return false;
	}

	/** @see wp_get_original_referer() */
	public static function wp_get_original_referer( &$request_parameters ) {
		// Return early if called before wp_validate_redirect() is defined.
		if ( ! function_exists( 'wp_validate_redirect' ) ) {
			return false;
		}

		if ( ! empty( $request_parameters['_wp_original_http_referer'] ) ) {
			return wp_validate_redirect( WP_Formatting_Functions::wp_unslash( $request_parameters['_wp_original_http_referer'] ), false );
		}

		return false;
	}

	/** @see wp_mkdir_p() */
	public static function wp_mkdir_p( $target ) {
		$wrapper = null;

		// Strip the protocol.
		if ( WP_Functions_Functions::wp_is_stream( $target ) ) {
			list( $wrapper, $target ) = explode( '://', $target, 2 );
		}

		// From php.net/mkdir user contributed notes.
		$target = str_replace( '//', '/', $target );

		// Put the wrapper back on the target.
		if ( null !== $wrapper ) {
			$target = $wrapper . '://' . $target;
		}

		/*
		 * Safe mode fails with a trailing slash under certain PHP versions.
		 * Use rtrim() instead of untrailingslashit to avoid formatting.php dependency.
		 */
		$target = rtrim( $target, '/' );
		if ( empty( $target ) ) {
			$target = '/';
		}

		if ( file_exists( $target ) ) {
			return @is_dir( $target );
		}

		// Do not allow path traversals.
		if ( str_contains( $target, '../' ) || str_contains( $target, '..' . DIRECTORY_SEPARATOR ) ) {
			return false;
		}

		// We need to find the permissions of the parent folder that exists and inherit that.
		$target_parent = dirname( $target );
		while ( '.' !== $target_parent && ! is_dir( $target_parent ) && dirname( $target_parent ) !== $target_parent ) {
			$target_parent = dirname( $target_parent );
		}

		// Get the permission bits.
		$stat = @stat( $target_parent );
		if ( $stat ) {
			$dir_perms = $stat['mode'] & 0007777;
		} else {
			$dir_perms = 0777;
		}

		if ( @mkdir( $target, $dir_perms, true ) ) {

			/*
			 * If a umask is set that modifies $dir_perms, we'll have to re-set
			 * the $dir_perms correctly with chmod()
			 */
			if ( ( $dir_perms & ~umask() ) !== $dir_perms ) {
				$folder_parts = explode( '/', substr( $target, strlen( $target_parent ) + 1 ) );
				for ( $i = 1, $c = count( $folder_parts ); $i <= $c; $i++ ) {
					chmod( $target_parent . '/' . implode( '/', array_slice( $folder_parts, 0, $i ) ), $dir_perms );
				}
			}

			return true;
		}

		/*
		 * Another process may have created the directory since the check above. Accept
		 * it, with the permissions that process set: this call did not create it.
		 */
		return is_dir( $target );
	}

	/** @see path_is_absolute() */
	public static function path_is_absolute( $path ) {
		/*
		 * Check to see if the path is a stream and check to see if its an actual
		 * path or file as realpath() does not support stream wrappers.
		 */
		if ( WP_Functions_Functions::wp_is_stream( $path ) && ( is_dir( $path ) || is_file( $path ) ) ) {
			return true;
		}

		/*
		 * This is definitive if true but fails if $path does not exist or contains
		 * a symbolic link.
		 */
		if ( realpath( $path ) === $path ) {
			return true;
		}

		if ( strlen( $path ) === 0 || '.' === $path[0] ) {
			return false;
		}

		// Windows allows absolute paths like this.
		if ( preg_match( '#^[a-zA-Z]:\\\\#', $path ) ) {
			return true;
		}

		// A path starting with / or \ is absolute; anything else is relative.
		return ( '/' === $path[0] || '\\' === $path[0] );
	}

	/** @see path_join() */
	public static function path_join( $base, $path ) {
		if ( WP_Functions_Functions::path_is_absolute( $path ) ) {
			return $path;
		}

		return rtrim( $base, '/' ) . '/' . $path;
	}

	/** @see wp_normalize_path() */
	public static function normalize_path_uncached( string $path ): string {
		$wrapper = '';

		if ( WP_Functions_Functions::wp_is_stream( $path ) ) {
			list( $wrapper, $path ) = explode( '://', $path, 2 );

			$wrapper .= '://';
		}

		// Standardize all paths to use '/'.
		$path = str_replace( '\\', '/', $path );

		// Replace multiple slashes down to a singular, allowing for network shares having two slashes.
		$path = (string) preg_replace( '|(?<=.)/+|', '/', $path );

		// Windows paths should uppercase the drive letter.
		if ( ':' === substr( $path, 1, 1 ) ) {
			$path = ucfirst( $path );
		}

		return $wrapper . $path;
	}

	/** @see get_temp_dir() */
	public static function get_temp_dir() {
		static $temp = '';
		if ( defined( 'WP_TEMP_DIR' ) ) {
			return WP_Formatting_Functions::trailingslashit( WP_TEMP_DIR );
		}

		if ( $temp ) {
			return WP_Formatting_Functions::trailingslashit( $temp );
		}

		if ( function_exists( 'sys_get_temp_dir' ) ) {
			$temp = sys_get_temp_dir();
			if ( @is_dir( $temp ) && WP_Functions_Functions::wp_is_writable( $temp ) ) {
				return WP_Formatting_Functions::trailingslashit( $temp );
			}
		}

		$temp = ini_get( 'upload_tmp_dir' );
		if ( @is_dir( $temp ) && WP_Functions_Functions::wp_is_writable( $temp ) ) {
			return WP_Formatting_Functions::trailingslashit( $temp );
		}

		$temp = WP_CONTENT_DIR . '/';
		if ( is_dir( $temp ) && WP_Functions_Functions::wp_is_writable( $temp ) ) {
			return $temp;
		}

		return '/tmp/';
	}

	/** @see wp_is_writable() */
	public static function wp_is_writable( $path ) {
		if ( 'Windows' === PHP_OS_FAMILY ) {
			return WP_Functions_Functions::win_is_writable( $path );
		}

		return @is_writable( $path );
	}

	/** @see win_is_writable() */
	public static function win_is_writable( $path ) {
		if ( '/' === $path[ strlen( $path ) - 1 ] ) {
			// If it looks like a directory, check a random file within the directory.
			return WP_Functions_Functions::win_is_writable( $path . uniqid( mt_rand() ) . '.tmp' );
		} elseif ( is_dir( $path ) ) {
			// If it's a directory (and not a file), check a random file within the directory.
			return WP_Functions_Functions::win_is_writable( $path . '/' . uniqid( mt_rand() ) . '.tmp' );
		}

		// Check tmp file for read/write capabilities.
		$should_delete_tmp_file = ! file_exists( $path );

		$f = @fopen( $path, 'a' );
		if ( false === $f ) {
			return false;
		}
		fclose( $f );

		if ( $should_delete_tmp_file ) {
			unlink( $path );
		}

		return true;
	}

	/** @see wp_get_upload_dir() */
	public static function wp_get_upload_dir() {
		return WP_Functions_Functions::wp_upload_dir( null, false );
	}

	/** @see wp_upload_dir() */
	public static function wp_upload_dir( $time = null, $create_dir = true, $refresh_cache = false ) {
		static $cache = array(), $tested_paths = array();

		$key = sprintf( '%d-%s', \get_current_blog_id(), (string) $time );

		if ( $refresh_cache || empty( $cache[ $key ] ) ) {
			$cache[ $key ] = WP_Functions_Functions::_wp_upload_dir( $time );
		}

		/**
		 * Filters the uploads directory data.
		 *
		 * @since 2.0.0
		 *
		 * @param array $uploads {
		 *     Array of information about the upload directory.
		 *
		 *     @type string       $path    Base directory and subdirectory or full path to upload directory.
		 *     @type string       $url     Base URL and subdirectory or absolute URL to upload directory.
		 *     @type string       $subdir  Subdirectory if uploads use year/month folders option is on.
		 *     @type string       $basedir Path without subdir.
		 *     @type string       $baseurl URL path without subdir.
		 *     @type string|false $error   False or error message.
		 * }
		 */
		$uploads = apply_filters( 'upload_dir', $cache[ $key ] );

		if ( $create_dir ) {
			$path = $uploads['path'];

			if ( array_key_exists( $path, $tested_paths ) ) {
				$uploads['error'] = $tested_paths[ $path ];
			} else {
				if ( ! WP_Functions_Functions::wp_mkdir_p( $path ) ) {
					if ( str_starts_with( $uploads['basedir'], ABSPATH ) ) {
						$error_path = str_replace( ABSPATH, '', $uploads['basedir'] ) . $uploads['subdir'];
					} else {
						$error_path = WP_Formatting_Functions::wp_basename( $uploads['basedir'] ) . $uploads['subdir'];
					}

					$uploads['error'] = sprintf(
						/* translators: %s: Directory path. */
						__( 'Unable to create directory %s. Is its parent directory writable by the server?' ),
						WP_Formatting_Functions::esc_html( $error_path )
					);
				}

				$tested_paths[ $path ] = $uploads['error'];
			}
		}

		return $uploads;
	}

	/** @see _wp_upload_dir() */
	public static function _wp_upload_dir( $time = null ) {
		$siteurl     = \get_option( 'siteurl' );
		$upload_path = trim( \get_option( 'upload_path' ) );

		if ( empty( $upload_path ) || 'wp-content/uploads' === $upload_path ) {
			$dir = WP_CONTENT_DIR . '/uploads';
		} elseif ( ! str_starts_with( $upload_path, ABSPATH ) ) {
			// $dir is absolute, $upload_path is (maybe) relative to ABSPATH.
			$dir = WP_Functions_Functions::path_join( ABSPATH, $upload_path );
		} else {
			$dir = $upload_path;
		}

		$url = \get_option( 'upload_url_path' );
		if ( ! $url ) {
			if ( empty( $upload_path ) || ( 'wp-content/uploads' === $upload_path ) || ( $upload_path === $dir ) ) {
				$url = WP_CONTENT_URL . '/uploads';
			} else {
				$url = WP_Formatting_Functions::trailingslashit( $siteurl ) . $upload_path;
			}
		}

		/*
		 * Honor the value of UPLOADS. This happens as long as ms-files rewriting is disabled.
		 * We also sometimes obey UPLOADS when rewriting is enabled -- see the next block.
		 */
		if ( defined( 'UPLOADS' ) && ! ( WP_Load_Functions::is_multisite() && WP_Option_Functions::get_site_option( 'ms_files_rewriting' ) ) ) {
			$dir = ABSPATH . UPLOADS;
			$url = WP_Formatting_Functions::trailingslashit( $siteurl ) . UPLOADS;
		}

		// If multisite (and if not the main site in a post-MU network).
		if ( WP_Load_Functions::is_multisite() && ! ( WP_Functions_Functions::is_main_network() && WP_Functions_Functions::is_main_site() && defined( 'MULTISITE' ) ) ) {

			if ( ! WP_Option_Functions::get_site_option( 'ms_files_rewriting' ) ) {
				/*
				 * If ms-files rewriting is disabled (networks created post-3.5), it is fairly
				 * straightforward: Append sites/%d if we're not on the main site (for post-MU
				 * networks). (The extra directory prevents a four-digit ID from conflicting with
				 * a year-based directory for the main site. But if a MU-era network has disabled
				 * ms-files rewriting manually, they don't need the extra directory, as they never
				 * had wp-content/uploads for the main site.)
				 */

				if ( defined( 'MULTISITE' ) ) {
					$ms_dir = '/sites/' . \get_current_blog_id();
				} else {
					$ms_dir = '/' . \get_current_blog_id();
				}

				$dir .= $ms_dir;
				$url .= $ms_dir;

			} elseif ( defined( 'UPLOADS' ) && ! \ms_is_switched() ) {
				/*
				 * Handle the old-form ms-files.php rewriting if the network still has that enabled.
				 * When ms-files rewriting is enabled, then we only listen to UPLOADS when:
				 * 1) We are not on the main site in a post-MU network, as wp-content/uploads is used
				 *    there, and
				 * 2) We are not switched, as ms_upload_constants() hardcodes these constants to reflect
				 *    the original blog ID.
				 *
				 * Rather than UPLOADS, we actually use BLOGUPLOADDIR if it is set, as it is absolute.
				 * (And it will be set, see ms_upload_constants().) Otherwise, UPLOADS can be used, as
				 * it is relative to ABSPATH. For the final piece: when UPLOADS is used with ms-files
				 * rewriting in multisite, the resulting URL is /files. (#WP22702 for background.)
				 */

				if ( defined( 'BLOGUPLOADDIR' ) ) {
					$dir = WP_Formatting_Functions::untrailingslashit( BLOGUPLOADDIR );
				} else {
					$dir = ABSPATH . UPLOADS;
				}
				$url = WP_Formatting_Functions::trailingslashit( $siteurl ) . 'files';
			}
		}

		$basedir = $dir;
		$baseurl = $url;

		$subdir = '';
		if ( \get_option( 'uploads_use_yearmonth_folders' ) ) {
			// Generate the yearly and monthly directories.
			if ( ! $time ) {
				$time = WP_Functions_Functions::current_time( 'mysql' );
			}
			$y      = substr( $time, 0, 4 );
			$m      = substr( $time, 5, 2 );
			$subdir = "/$y/$m";
		}

		$dir .= $subdir;
		$url .= $subdir;

		return array(
			'path'    => $dir,
			'url'     => $url,
			'subdir'  => $subdir,
			'basedir' => $basedir,
			'baseurl' => $baseurl,
			'error'   => false,
		);
	}

	/** @see wp_unique_filename() */
	public static function wp_unique_filename( $dir, $filename, $unique_filename_callback = null ) {
		// Sanitize the file name before we begin processing.
		$filename = WP_Formatting_Functions::sanitize_file_name( $filename );

		// Initialize vars used in the wp_unique_filename filter.
		$number        = '';
		$alt_filenames = array();

		// Separate the filename into a name and extension.
		$ext  = pathinfo( $filename, PATHINFO_EXTENSION );
		$name = pathinfo( $filename, PATHINFO_BASENAME );

		if ( $ext ) {
			$ext = '.' . $ext;
		}

		// Edge case: if file is named '.ext', treat as an empty name.
		if ( $name === $ext ) {
			$name = '';
		}

		/*
		 * Increment the file number until we have a unique file to save in $dir.
		 * Use callback if supplied.
		 */
		if ( $unique_filename_callback && is_callable( $unique_filename_callback ) ) {
			$filename = call_user_func( $unique_filename_callback, $dir, $name, $ext );
		} else {
			$fname = pathinfo( $filename, PATHINFO_FILENAME );

			// Always append a number to file names that can potentially match image sub-size file names.
			if ( $fname && preg_match( '/-(?:\d+x\d+|scaled|rotated)$/', $fname ) ) {
				$number = 1;

				// At this point the file name may not be unique. This is tested below and the $number is incremented.
				$filename = str_replace( "{$fname}{$ext}", "{$fname}-{$number}{$ext}", $filename );
			}

			/*
			 * Get the mime type. Uploaded files were already checked with wp_check_filetype_and_ext()
			 * in _wp_handle_upload(). Using wp_check_filetype() would be sufficient here.
			 */
			$file_type = WP_Functions_Functions::wp_check_filetype( $filename );
			$mime_type = $file_type['type'];

			$is_image    = ( ! empty( $mime_type ) && str_starts_with( $mime_type, 'image/' ) );
			$upload_dir  = WP_Functions_Functions::wp_get_upload_dir();
			$lc_filename = null;

			$lc_ext = strtolower( $ext );
			$_dir   = WP_Formatting_Functions::trailingslashit( $dir );

			/*
			 * If the extension is uppercase add an alternate file name with lowercase extension.
			 * Both need to be tested for uniqueness as the extension will be changed to lowercase
			 * for better compatibility with different filesystems. Fixes an inconsistency in WP < 2.9
			 * where uppercase extensions were allowed but image sub-sizes were created with
			 * lowercase extensions.
			 */
			if ( $ext && $lc_ext !== $ext ) {
				$lc_filename = preg_replace( '|' . preg_quote( $ext ) . '$|', $lc_ext, $filename );
			}

			/*
			 * Increment the number added to the file name if there are any files in $dir
			 * whose names match one of the possible name variations.
			 */
			while ( file_exists( $_dir . $filename ) || ( $lc_filename && file_exists( $_dir . $lc_filename ) ) ) {
				$new_number = (int) $number + 1;

				if ( $lc_filename ) {
					$lc_filename = str_replace(
						array( "-{$number}{$lc_ext}", "{$number}{$lc_ext}" ),
						"-{$new_number}{$lc_ext}",
						$lc_filename
					);
				}

				if ( '' === "{$number}{$ext}" ) {
					$filename = "{$filename}-{$new_number}";
				} else {
					$filename = str_replace(
						array( "-{$number}{$ext}", "{$number}{$ext}" ),
						"-{$new_number}{$ext}",
						$filename
					);
				}

				$number = $new_number;
			}

			// Change the extension to lowercase if needed.
			if ( $lc_filename ) {
				$filename = $lc_filename;
			}

			/*
			 * Prevent collisions with existing file names that contain dimension-like strings
			 * (whether they are subsizes or originals uploaded prior to #42437).
			 */

			$files = array();
			$count = 10000;

			// The (resized) image files would have name and extension, and will be in the uploads dir.
			if ( $name && $ext && @is_dir( $dir ) && str_contains( $dir, $upload_dir['basedir'] ) ) {
				/**
				 * Filters the file list used for calculating a unique filename for a newly added file.
				 *
				 * Returning an array from the filter will effectively short-circuit retrieval
				 * from the filesystem and return the passed value instead.
				 *
				 * @since 5.5.0
				 *
				 * @param array|null $files    The list of files to use for filename comparisons.
				 *                             Default null (to retrieve the list from the filesystem).
				 * @param string     $dir      The directory for the new file.
				 * @param string     $filename The proposed filename for the new file.
				 */
				$files = apply_filters( 'pre_wp_unique_filename_file_list', null, $dir, $filename );

				if ( null === $files ) {
					// List of all files and directories contained in $dir.
					$files = @scandir( $dir );
				}

				if ( ! empty( $files ) ) {
					// Remove "dot" dirs.
					$files = array_diff( $files, array( '.', '..' ) );
				}

				if ( ! empty( $files ) ) {
					$count = count( $files );

					/*
					 * Ensure this never goes into infinite loop as it uses pathinfo() and regex in the check,
					 * but string replacement for the changes.
					 */
					$i = 0;

					while ( $i <= $count && WP_Functions_Functions::_wp_check_existing_file_names( $filename, $files ) ) {
						$new_number = (int) $number + 1;

						// If $ext is uppercase it was replaced with the lowercase version after the previous loop.
						$filename = str_replace(
							array( "-{$number}{$lc_ext}", "{$number}{$lc_ext}" ),
							"-{$new_number}{$lc_ext}",
							$filename
						);

						$number = $new_number;
						++$i;
					}
				}
			}

			/*
			 * Check if an image will be converted after uploading or some existing image sub-size file names may conflict
			 * when regenerated. If yes, ensure the new file name will be unique and will produce unique sub-sizes.
			 */
			if ( $is_image ) {
				$output_formats = WP_Media_Functions::wp_get_image_editor_output_format( $_dir . $filename, $mime_type );
				$alt_types      = array();

				if ( ! empty( $output_formats[ $mime_type ] ) ) {
					// The image will be converted to this format/mime type.
					$alt_mime_type = $output_formats[ $mime_type ];

					// Other types of images whose names may conflict if their sub-sizes are regenerated.
					$alt_types   = array_keys( array_intersect( $output_formats, array( $mime_type, $alt_mime_type ) ) );
					$alt_types[] = $alt_mime_type;
				} elseif ( ! empty( $output_formats ) ) {
					$alt_types = array_keys( array_intersect( $output_formats, array( $mime_type ) ) );
				}

				// Remove duplicates and the original mime type. It will be added later if needed.
				$alt_types = array_unique( array_diff( $alt_types, array( $mime_type ) ) );

				foreach ( $alt_types as $alt_type ) {
					$alt_ext = WP_Functions_Functions::wp_get_default_extension_for_mime_type( $alt_type );

					if ( ! $alt_ext ) {
						continue;
					}

					$alt_ext      = ".{$alt_ext}";
					$alt_filename = preg_replace( '|' . preg_quote( $lc_ext ) . '$|', $alt_ext, $filename );

					$alt_filenames[ $alt_ext ] = $alt_filename;
				}

				if ( ! empty( $alt_filenames ) ) {
					/*
					 * Add the original filename. It needs to be checked again
					 * together with the alternate filenames when $number is incremented.
					 */
					$alt_filenames[ $lc_ext ] = $filename;

					// Ensure no infinite loop.
					$i = 0;

					while ( $i <= $count && WP_Functions_Functions::_wp_check_alternate_file_names( $alt_filenames, $_dir, $files ) ) {
						$new_number = (int) $number + 1;

						foreach ( $alt_filenames as $alt_ext => $alt_filename ) {
							$alt_filenames[ $alt_ext ] = str_replace(
								array( "-{$number}{$alt_ext}", "{$number}{$alt_ext}" ),
								"-{$new_number}{$alt_ext}",
								$alt_filename
							);
						}

						/*
						 * Also update the $number in (the output) $filename.
						 * If the extension was uppercase it was already replaced with the lowercase version.
						 */
						$filename = str_replace(
							array( "-{$number}{$lc_ext}", "{$number}{$lc_ext}" ),
							"-{$new_number}{$lc_ext}",
							$filename
						);

						$number = $new_number;
						++$i;
					}
				}
			}
		}

		/**
		 * Filters the result when generating a unique file name.
		 *
		 * @since 4.5.0
		 * @since 5.8.1 The `$alt_filenames` and `$number` parameters were added.
		 *
		 * @param string        $filename                 Unique file name.
		 * @param string        $ext                      File extension. Example: ".png".
		 * @param string        $dir                      Directory path.
		 * @param callable|null $unique_filename_callback Callback function that generates the unique file name.
		 * @param string[]      $alt_filenames            Array of alternate file names that were checked for collisions.
		 * @param int|string    $number                   The highest number that was used to make the file name unique
		 *                                                or an empty string if unused.
		 */
		return apply_filters( 'wp_unique_filename', $filename, $ext, $dir, $unique_filename_callback, $alt_filenames, $number );
	}

	/** @see _wp_check_alternate_file_names() */
	public static function _wp_check_alternate_file_names( $filenames, $dir, $files ) {
		foreach ( $filenames as $filename ) {
			if ( file_exists( $dir . $filename ) ) {
				return true;
			}

			if ( ! empty( $files ) && WP_Functions_Functions::_wp_check_existing_file_names( $filename, $files ) ) {
				return true;
			}
		}

		return false;
	}

	/** @see _wp_check_existing_file_names() */
	public static function _wp_check_existing_file_names( $filename, $files ) {
		$fname = pathinfo( $filename, PATHINFO_FILENAME );
		$ext   = pathinfo( $filename, PATHINFO_EXTENSION );

		// Edge case, file names like `.ext`.
		if ( empty( $fname ) ) {

			return false;
		}

		if ( $ext ) {
			$ext = ".$ext";
		}

		$regex = '/^' . preg_quote( $fname ) . '-(?:\d+x\d+|scaled|rotated)' . preg_quote( $ext ) . '$/i';

		foreach ( $files as $file ) {
			if ( preg_match( $regex, $file ) ) {
				return true;
			}
		}

		return false;
	}

	/** @see wp_upload_bits() */
	public static function wp_upload_bits( $name, $deprecated, $bits, $time = null ) {
		if ( ! empty( $deprecated ) ) {
			WP_Functions_Functions::_deprecated_argument( 'wp_upload_bits', '2.0.0' );
		}

		if ( empty( $name ) ) {
			return array( 'error' => __( 'Empty filename' ) );
		}

		$wp_filetype = WP_Functions_Functions::wp_check_filetype( $name );
		if ( ! $wp_filetype['ext'] && ! WP_Capabilities_Functions::current_user_can( 'unfiltered_upload' ) ) {
			return array( 'error' => __( 'Sorry, you are not allowed to upload this file type.' ) );
		}

		$upload = WP_Functions_Functions::wp_upload_dir( $time );

		if ( false !== $upload['error'] ) {
			return $upload;
		}

		/**
		 * Filters whether to treat the upload bits as an error.
		 *
		 * Returning a non-array from the filter will effectively short-circuit preparing the upload bits
		 * and return that value instead. An error message should be returned as a string.
		 *
		 * @since 3.0.0
		 *
		 * @param array|string $upload_bits_error An array of upload bits data, or error message to return.
		 */
		$upload_bits_error = apply_filters(
			'wp_upload_bits',
			array(
				'name' => $name,
				'bits' => $bits,
				'time' => $time,
			)
		);
		if ( ! is_array( $upload_bits_error ) ) {
			$upload['error'] = $upload_bits_error;
			return $upload;
		}

		$filename = WP_Functions_Functions::wp_unique_filename( $upload['path'], $name );

		$new_file = $upload['path'] . "/$filename";
		if ( ! WP_Functions_Functions::wp_mkdir_p( dirname( $new_file ) ) ) {
			if ( str_starts_with( $upload['basedir'], ABSPATH ) ) {
				$error_path = str_replace( ABSPATH, '', $upload['basedir'] ) . $upload['subdir'];
			} else {
				$error_path = WP_Formatting_Functions::wp_basename( $upload['basedir'] ) . $upload['subdir'];
			}

			$message = sprintf(
				/* translators: %s: Directory path. */
				__( 'Unable to create directory %s. Is its parent directory writable by the server?' ),
				$error_path
			);
			return array( 'error' => $message );
		}

		$ifp = @fopen( $new_file, 'wb' );
		if ( ! $ifp ) {
			return array(
				/* translators: %s: File name. */
				'error' => sprintf( __( 'Could not write file %s' ), $new_file ),
			);
		}

		fwrite( $ifp, $bits );
		fclose( $ifp );
		clearstatcache();

		// Set correct file permissions.
		$stat  = @ stat( dirname( $new_file ) );
		$perms = $stat['mode'] & 0007777;
		$perms = $perms & 0000666;
		chmod( $new_file, $perms );
		clearstatcache();

		// Compute the URL.
		$url = $upload['url'] . "/$filename";

		if ( WP_Load_Functions::is_multisite() ) {
			WP_Functions_Functions::clean_dirsize_cache( $new_file );
		}

		/** This filter is documented in wp-admin/includes/file.php */
		return apply_filters(
			'wp_handle_upload',
			array(
				'file'  => $new_file,
				'url'   => $url,
				'type'  => $wp_filetype['type'],
				'error' => false,
			),
			'sideload'
		);
	}

	/** @see wp_ext2type() */
	public static function wp_ext2type( $ext ) {
		$ext = strtolower( $ext );

		$ext2type = WP_Functions_Functions::wp_get_ext_types();

		return array_find_key(
			$ext2type,
			fn( $exts ) => in_array( $ext, $exts, true )
		);
	}

	/** @see wp_get_default_extension_for_mime_type() */
	public static function wp_get_default_extension_for_mime_type( $mime_type ) {
		$extensions = explode( '|', array_search( $mime_type, WP_Functions_Functions::wp_get_mime_types(), true ) );

		if ( empty( $extensions[0] ) ) {
			return false;
		}

		return $extensions[0];
	}

	/** @see wp_check_filetype() */
	public static function wp_check_filetype( $filename, $mimes = null ) {
		if ( empty( $mimes ) ) {
			$mimes = WP_Functions_Functions::get_allowed_mime_types();
		}
		$type = false;
		$ext  = false;

		foreach ( $mimes as $ext_preg => $mime_match ) {
			$ext_preg = '!\.(' . $ext_preg . ')$!i';
			if ( preg_match( $ext_preg, $filename, $ext_matches ) ) {
				$type = $mime_match;
				$ext  = $ext_matches[1];
				break;
			}
		}

		return compact( 'ext', 'type' );
	}

	/** @see wp_check_filetype_and_ext() */
	public static function wp_check_filetype_and_ext( $file, $filename, $mimes = null ) {
		$proper_filename = false;

		// Do basic extension validation and MIME mapping.
		$wp_filetype = WP_Functions_Functions::wp_check_filetype( $filename, $mimes );
		$ext         = $wp_filetype['ext'];
		$type        = $wp_filetype['type'];

		// We can't do any further validation without a file to work with.
		if ( ! file_exists( $file ) ) {
			return compact( 'ext', 'type', 'proper_filename' );
		}

		$real_mime = false;

		// Validate image types.
		if ( $type && str_starts_with( $type, 'image/' ) ) {

			// Attempt to figure out what type of image it actually is.
			$real_mime = WP_Functions_Functions::wp_get_image_mime( $file );

			$heic_images_extensions = array(
				'heif',
				'heics',
				'heifs',
			);

			if ( $real_mime && ( $real_mime !== $type || in_array( $ext, $heic_images_extensions, true ) ) ) {
				/**
				 * Filters the list mapping image mime types to their respective extensions.
				 *
				 * @since 3.0.0
				 *
				 * @param array $mime_to_ext Array of image mime types and their matching extensions.
				 */
				$mime_to_ext = apply_filters(
					'getimagesize_mimes_to_exts',
					array(
						'image/jpeg'          => 'jpg',
						'image/png'           => 'png',
						'image/gif'           => 'gif',
						'image/bmp'           => 'bmp',
						'image/tiff'          => 'tif',
						'image/webp'          => 'webp',
						'image/avif'          => 'avif',

						/*
						 * In theory there are/should be file extensions that correspond to the
						 * mime types: .heif, .heics and .heifs. However it seems that HEIC images
						 * with any of the mime types commonly have a .heic file extension.
						 * Seems keeping the status quo here is best for compatibility.
						 */
						'image/heic'          => 'heic',
						'image/heif'          => 'heic',
						'image/heic-sequence' => 'heic',
						'image/heif-sequence' => 'heic',
					)
				);

				// Replace whatever is after the last period in the filename with the correct extension.
				if ( ! empty( $mime_to_ext[ $real_mime ] ) ) {
					$filename_parts = explode( '.', $filename );

					array_pop( $filename_parts );
					$filename_parts[] = $mime_to_ext[ $real_mime ];
					$new_filename     = implode( '.', $filename_parts );

					if ( $new_filename !== $filename ) {
						$proper_filename = $new_filename; // Mark that it changed.
					}

					// Redefine the extension / MIME.
					$wp_filetype = WP_Functions_Functions::wp_check_filetype( $new_filename, $mimes );
					$ext         = $wp_filetype['ext'];
					$type        = $wp_filetype['type'];
				} else {
					// Reset $real_mime and try validating again.
					$real_mime = false;
				}
			}
		}

		// Validate files that didn't get validated during previous checks.
		if ( $type && ! $real_mime && extension_loaded( 'fileinfo' ) ) {
			$finfo     = finfo_open( FILEINFO_MIME_TYPE );
			$real_mime = finfo_file( $finfo, $file );

			if ( PHP_VERSION_ID < 80100 ) { // finfo_close() has no effect as of PHP 8.1.
				finfo_close( $finfo );
			}

			$google_docs_types = array(
				'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
				'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			);

			foreach ( $google_docs_types as $google_docs_type ) {
				/*
				 * finfo_file() can return duplicate mime type for Google docs,
				 * this conditional reduces it to a single instance.
				 *
				 * @link https://bugs.php.net/bug.php?id=77784
				 * @link https://core.trac.wordpress.org/ticket/57898
				 */
				if ( 2 === substr_count( $real_mime, $google_docs_type ) ) {
					$real_mime = $google_docs_type;
				}
			}

			// fileinfo often misidentifies obscure files as one of these types.
			$nonspecific_types = array(
				'application/octet-stream',
				'application/encrypted',
				'application/CDFV2-encrypted',
				'application/zip',
			);

			/*
			 * If $real_mime doesn't match the content type we're expecting from the file's extension,
			 * we need to do some additional vetting. Media types and those listed in $nonspecific_types are
			 * allowed some leeway, but anything else must exactly match the real content type.
			 */
			if ( in_array( $real_mime, $nonspecific_types, true ) ) {
				// File is a non-specific binary type. That's ok if it's a type that generally tends to be binary.
				if ( ! in_array( substr( $type, 0, strcspn( $type, '/' ) ), array( 'application', 'video', 'audio' ), true ) ) {
					$type = false;
					$ext  = false;
				}
			} elseif ( str_starts_with( $real_mime, 'video/' ) || str_starts_with( $real_mime, 'audio/' ) ) {
				/*
				 * For these types, only the major type must match the real value.
				 * This means that common mismatches are forgiven: application/vnd.apple.numbers is often misidentified as application/zip,
				 * and some media files are commonly named with the wrong extension (.mov instead of .mp4)
				 */
				if ( substr( $real_mime, 0, strcspn( $real_mime, '/' ) ) !== substr( $type, 0, strcspn( $type, '/' ) ) ) {
					/*
					 * Audio stored in an MP4/ISO-BMFF container (such as .m4a and .m4b, and
					 * some .mp3 files produced by mobile recorders) is frequently detected as
					 * video/mp4. Allow these known audio-in-video-container confusions rather
					 * than rejecting a legitimate audio file whose major types don't match.
					 * Also allow `video/3gpp`, as a RFC 3839 specification-compliant container
					 * for audio-only content.
					 */
					$cross_container_types = array(
						'audio/mpeg' => array( 'video/mp4', 'video/3gpp' ),
					);

					if ( empty( $cross_container_types[ $type ] )
						|| ! in_array( $real_mime, $cross_container_types[ $type ], true )
					) {
						$type = false;
						$ext  = false;
					}
				}
			} elseif ( 'text/plain' === $real_mime ) {
				// A few common file types are occasionally detected as text/plain; allow those.
				if ( ! in_array(
					$type,
					array(
						'text/plain',
						'text/csv',
						'application/csv',
						'text/richtext',
						'text/tsv',
						'text/vtt',
					),
					true
				)
				) {
					$type = false;
					$ext  = false;
				}
			} elseif ( 'application/csv' === $real_mime ) {
				// Special casing for CSV files.
				if ( ! in_array(
					$type,
					array(
						'text/csv',
						'text/plain',
						'application/csv',
					),
					true
				)
				) {
					$type = false;
					$ext  = false;
				}
			} elseif ( 'text/rtf' === $real_mime ) {
				// Special casing for RTF files.
				if ( ! in_array(
					$type,
					array(
						'text/rtf',
						'text/plain',
						'application/rtf',
					),
					true
				)
				) {
					$type = false;
					$ext  = false;
				}
			} elseif ( in_array( $real_mime, array( 'font/ttf', 'font/sfnt' ), true ) ) {
				/*
				 * libmagic 5.47 changed the type reported for TrueType fonts from font/sfnt to the
				 * canonical font/ttf. PHP 8.6 bundles a libmagic version with this change, but PHP
				 * builds that use the system libmagic can report either type, so both are accepted
				 * for TrueType fonts.
				 *
				 * @link https://github.com/file/file/commit/6481672a8eb64c2758bf6429d9a76ee5a22174e9
				 */
				if ( ! in_array( $type, array( 'font/ttf', 'font/sfnt' ), true ) ) {
					$type = false;
					$ext  = false;
				}
			} else {
				if ( $type !== $real_mime ) {
					/*
					 * Everything else including image/* and application/*:
					 * If the real content type doesn't match the file extension, assume it's dangerous.
					 */
					$type = false;
					$ext  = false;
				}
			}
		}

		// The mime type must be allowed.
		if ( $type ) {
			$allowed = WP_Functions_Functions::get_allowed_mime_types();

			if ( ! in_array( $type, $allowed, true ) ) {
				$type = false;
				$ext  = false;
			}
		}

		/**
		 * Filters the "real" file type of the given file.
		 *
		 * @since 3.0.0
		 * @since 5.1.0 The `$real_mime` parameter was added.
		 *
		 * @param array         $wp_check_filetype_and_ext {
		 *     Values for the extension, mime type, and corrected filename.
		 *
		 *     @type string|false $ext             File extension, or false if the file doesn't match a mime type.
		 *     @type string|false $type            File mime type, or false if the file doesn't match a mime type.
		 *     @type string|false $proper_filename File name with its correct extension, or false if it cannot be determined.
		 * }
		 * @param string        $file                      Full path to the file.
		 * @param string        $filename                  The name of the file (may differ from $file due to
		 *                                                 $file being in a tmp directory).
		 * @param string[]|null $mimes                     Array of mime types keyed by their file extension regex, or null if
		 *                                                 none were provided.
		 * @param string|false  $real_mime                 The actual mime type or false if the type cannot be determined.
		 */
		return apply_filters( 'wp_check_filetype_and_ext', compact( 'ext', 'type', 'proper_filename' ), $file, $filename, $mimes, $real_mime );
	}

	/** @see wp_get_image_mime() */
	public static function wp_get_image_mime( $file ) {
		/*
		 * Use exif_imagetype() to check the mimetype if available or fall back to
		 * getimagesize() if exif isn't available. If either function throws an Exception
		 * we assume the file could not be validated.
		 */
		try {
			if ( is_callable( 'exif_imagetype' ) ) {
				$imagetype = exif_imagetype( $file );
				$mime      = ( $imagetype ) ? image_type_to_mime_type( $imagetype ) : false;
			} elseif ( function_exists( 'getimagesize' ) ) {
				// Don't silence errors when in debug mode, unless running unit tests.
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! defined( 'WP_RUN_CORE_TESTS' ) ) {
					// Not using wp_getimagesize() here to avoid an infinite loop.
					$imagesize = getimagesize( $file );
				} else {
					$imagesize = @getimagesize( $file );
				}

				$mime = $imagesize['mime'] ?? false;
			} else {
				$mime = false;
			}

			if ( false !== $mime ) {
				return $mime;
			}

			$magic = file_get_contents( $file, false, null, 0, 12 );

			if ( false === $magic ) {
				return false;
			}

			/*
			 * Add WebP fallback detection when image library doesn't support WebP.
			 * Note: detection values come from LibWebP, see
			 * https://github.com/webmproject/libwebp/blob/master/imageio/image_dec.c#L30
			 */
			$magic = bin2hex( $magic );
			if (
				// RIFF.
				( str_starts_with( $magic, '52494646' ) ) &&
				// WEBP.
				( 16 === strpos( $magic, '57454250' ) )
			) {
				$mime = 'image/webp';
			}

			/**
			 * Add AVIF fallback detection when image library doesn't support AVIF.
			 *
			 * Detection based on section 4.3.1 File-type box definition of the ISO/IEC 14496-12
			 * specification and the AV1-AVIF spec, see https://aomediacodec.github.io/av1-avif/v1.1.0.html#brands.
			 */

			// Divide the header string into 4 byte groups.
			$magic = str_split( $magic, 8 );

			if ( isset( $magic[1] ) && isset( $magic[2] ) && 'ftyp' === hex2bin( $magic[1] ) ) {
				if ( 'avif' === hex2bin( $magic[2] ) || 'avis' === hex2bin( $magic[2] ) ) {
					$mime = 'image/avif';
				} elseif ( 'heic' === hex2bin( $magic[2] ) ) {
					$mime = 'image/heic';
				} elseif ( 'heif' === hex2bin( $magic[2] ) ) {
					$mime = 'image/heif';
				} else {
					/*
					 * HEIC/HEIF images and image sequences/animations may have other strings here
					 * like mif1, msf1, etc. For now fall back to using finfo_file() to detect these.
					 */
					if ( extension_loaded( 'fileinfo' ) ) {
						$fileinfo  = finfo_open( FILEINFO_MIME_TYPE );
						$mime_type = finfo_file( $fileinfo, $file );

						if ( PHP_VERSION_ID < 80100 ) { // finfo_close() has no effect as of PHP 8.1.
							finfo_close( $fileinfo );
						}

						if ( WP_Functions_Functions::wp_is_heic_image_mime_type( $mime_type ) ) {
							$mime = $mime_type;
						}
					}
				}
			}
		} catch ( Exception $e ) {
			$mime = false;
		}

		return $mime;
	}

	/** @see wp_get_mime_types() */
	public static function wp_get_mime_types() {
		/**
		 * Filters the list of mime types and file extensions.
		 *
		 * This filter should be used to add, not remove, mime types. To remove
		 * mime types, use the {@see 'upload_mimes'} filter.
		 *
		 * @since 3.5.0
		 *
		 * @param array<string, string> $wp_get_mime_types Mime types keyed by the file extension regex
		 *                                                 corresponding to those types.
		 */
		return apply_filters(
			'mime_types',
			array(
				// Image formats.
				'jpg|jpeg|jpe'                 => 'image/jpeg',
				'gif'                          => 'image/gif',
				'png'                          => 'image/png',
				'bmp'                          => 'image/bmp',
				'tiff|tif'                     => 'image/tiff',
				'webp'                         => 'image/webp',
				'avif'                         => 'image/avif',
				'ico'                          => 'image/x-icon',

				// TODO: Needs improvement. All images with the following mime types seem to have .heic file extension.
				'heic'                         => 'image/heic',
				'heif'                         => 'image/heif',
				'heics'                        => 'image/heic-sequence',
				'heifs'                        => 'image/heif-sequence',

				// Video formats.
				'asf|asx'                      => 'video/x-ms-asf',
				'wmv'                          => 'video/x-ms-wmv',
				'wmx'                          => 'video/x-ms-wmx',
				'wm'                           => 'video/x-ms-wm',
				'avi'                          => 'video/avi',
				'divx'                         => 'video/divx',
				'flv'                          => 'video/x-flv',
				'mov|qt'                       => 'video/quicktime',
				'mpeg|mpg|mpe'                 => 'video/mpeg',
				'mp4|m4v'                      => 'video/mp4',
				'ogv'                          => 'video/ogg',
				'webm'                         => 'video/webm',
				'mkv'                          => 'video/x-matroska',
				'3gp|3gpp'                     => 'video/3gpp',  // Can also be audio.
				'3g2|3gp2'                     => 'video/3gpp2', // Can also be audio.
				// Text formats.
				'txt|asc|c|cc|h|srt'           => 'text/plain',
				'csv'                          => 'text/csv',
				'tsv'                          => 'text/tab-separated-values',
				'ics'                          => 'text/calendar',
				'rtx'                          => 'text/richtext',
				'css'                          => 'text/css',
				'htm|html'                     => 'text/html',
				'vtt'                          => 'text/vtt',
				'dfxp'                         => 'application/ttaf+xml',
				// Audio formats.
				'mp3|m4a|m4b'                  => 'audio/mpeg',
				'aac'                          => 'audio/aac',
				'ra|ram'                       => 'audio/x-realaudio',
				'wav|x-wav'                    => 'audio/wav',
				'ogg|oga'                      => 'audio/ogg',
				'flac'                         => 'audio/flac',
				'mid|midi'                     => 'audio/midi',
				'wma'                          => 'audio/x-ms-wma',
				'wax'                          => 'audio/x-ms-wax',
				'mka'                          => 'audio/x-matroska',
				// Misc application formats.
				'rtf'                          => 'application/rtf',
				'js'                           => 'application/javascript',
				'pdf'                          => 'application/pdf',
				'swf'                          => 'application/x-shockwave-flash',
				'class'                        => 'application/java',
				'tar'                          => 'application/x-tar',
				'zip'                          => 'application/zip',
				'gz|gzip'                      => 'application/x-gzip',
				'rar'                          => 'application/rar',
				'7z'                           => 'application/x-7z-compressed',
				'exe'                          => 'application/x-msdownload',
				'psd'                          => 'application/octet-stream',
				'xcf'                          => 'application/octet-stream',
				// MS Office formats.
				'doc'                          => 'application/msword',
				'pot|pps|ppt'                  => 'application/vnd.ms-powerpoint',
				'wri'                          => 'application/vnd.ms-write',
				'xla|xls|xlt|xlw'              => 'application/vnd.ms-excel',
				'mdb'                          => 'application/vnd.ms-access',
				'mpp'                          => 'application/vnd.ms-project',
				'docx'                         => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
				'docm'                         => 'application/vnd.ms-word.document.macroEnabled.12',
				'dotx'                         => 'application/vnd.openxmlformats-officedocument.wordprocessingml.template',
				'dotm'                         => 'application/vnd.ms-word.template.macroEnabled.12',
				'xlsx'                         => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
				'xlsm'                         => 'application/vnd.ms-excel.sheet.macroEnabled.12',
				'xlsb'                         => 'application/vnd.ms-excel.sheet.binary.macroEnabled.12',
				'xltx'                         => 'application/vnd.openxmlformats-officedocument.spreadsheetml.template',
				'xltm'                         => 'application/vnd.ms-excel.template.macroEnabled.12',
				'xlam'                         => 'application/vnd.ms-excel.addin.macroEnabled.12',
				'pptx'                         => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
				'pptm'                         => 'application/vnd.ms-powerpoint.presentation.macroEnabled.12',
				'ppsx'                         => 'application/vnd.openxmlformats-officedocument.presentationml.slideshow',
				'ppsm'                         => 'application/vnd.ms-powerpoint.slideshow.macroEnabled.12',
				'potx'                         => 'application/vnd.openxmlformats-officedocument.presentationml.template',
				'potm'                         => 'application/vnd.ms-powerpoint.template.macroEnabled.12',
				'ppam'                         => 'application/vnd.ms-powerpoint.addin.macroEnabled.12',
				'sldx'                         => 'application/vnd.openxmlformats-officedocument.presentationml.slide',
				'sldm'                         => 'application/vnd.ms-powerpoint.slide.macroEnabled.12',
				'onetoc|onetoc2|onetmp|onepkg' => 'application/onenote',
				'oxps'                         => 'application/oxps',
				'xps'                          => 'application/vnd.ms-xpsdocument',
				// OpenOffice formats.
				'odt'                          => 'application/vnd.oasis.opendocument.text',
				'odp'                          => 'application/vnd.oasis.opendocument.presentation',
				'ods'                          => 'application/vnd.oasis.opendocument.spreadsheet',
				'odg'                          => 'application/vnd.oasis.opendocument.graphics',
				'odc'                          => 'application/vnd.oasis.opendocument.chart',
				'odb'                          => 'application/vnd.oasis.opendocument.database',
				'odf'                          => 'application/vnd.oasis.opendocument.formula',
				// WordPerfect formats.
				'wp|wpd'                       => 'application/wordperfect',
				// iWork formats.
				'key'                          => 'application/vnd.apple.keynote',
				'numbers'                      => 'application/vnd.apple.numbers',
				'pages'                        => 'application/vnd.apple.pages',
			)
		);
	}

	/** @see wp_get_ext_types() */
	public static function wp_get_ext_types() {

		/**
		 * Filters file type based on the extension name.
		 *
		 * @since 2.5.0
		 *
		 * @see wp_ext2type()
		 *
		 * @param array<string, string[]> $ext2type Multi-dimensional array of file extensions types keyed by the type of file.
		 */
		return apply_filters(
			'ext2type',
			array(
				'image'       => array( 'jpg', 'jpeg', 'jpe', 'gif', 'png', 'bmp', 'tif', 'tiff', 'ico', 'heic', 'heif', 'webp', 'avif' ),
				'audio'       => array( 'aac', 'ac3', 'aif', 'aiff', 'flac', 'm3a', 'm4a', 'm4b', 'mka', 'mp1', 'mp2', 'mp3', 'ogg', 'oga', 'ram', 'wav', 'wma' ),
				'video'       => array( '3g2', '3gp', '3gpp', 'asf', 'avi', 'divx', 'dv', 'flv', 'm4v', 'mkv', 'mov', 'mp4', 'mpeg', 'mpg', 'mpv', 'ogm', 'ogv', 'qt', 'rm', 'vob', 'wmv' ),
				'document'    => array( 'doc', 'docx', 'docm', 'dotm', 'odt', 'pages', 'pdf', 'xps', 'oxps', 'rtf', 'wp', 'wpd', 'psd', 'xcf' ),
				'spreadsheet' => array( 'numbers', 'ods', 'xls', 'xlsx', 'xlsm', 'xlsb' ),
				'interactive' => array( 'swf', 'key', 'ppt', 'pptx', 'pptm', 'pps', 'ppsx', 'ppsm', 'sldx', 'sldm', 'odp' ),
				'text'        => array( 'asc', 'csv', 'tsv', 'txt' ),
				'archive'     => array( 'bz2', 'cab', 'dmg', 'gz', 'rar', 'sea', 'sit', 'sqx', 'tar', 'tgz', 'zip', '7z' ),
				'code'        => array( 'css', 'htm', 'html', 'php', 'js' ),
			)
		);
	}

	/** @see wp_filesize() */
	public static function wp_filesize( $path ): int {
		/**
		 * Filters the result of wp_filesize() before the file_exists() PHP function is run.
		 *
		 * @since 6.0.0
		 * @since 7.1.0 Negative values are now ignored, being treated the same as null. Numeric values are cast to integers.
		 *
		 * @param null|int $size The unfiltered value. Returning a non-negative number from the callback bypasses the filesize call.
		 * @param string   $path Path to the file.
		 */
		$size = apply_filters( 'pre_wp_filesize', null, $path );
		if ( is_numeric( $size ) ) {
			$size = (int) $size;
		}
		if ( is_int( $size ) && $size >= 0 ) {
			return $size;
		}

		$size = file_exists( $path ) ? (int) filesize( $path ) : 0;

		/**
		 * Filters the size of the file.
		 *
		 * @since 6.0.0
		 * @since 7.1.0 The return value is now always zero or greater. Numeric values are cast to integers.
		 *
		 * @param int    $size The result of PHP filesize on the file.
		 * @param string $path Path to the file.
		 */
		$size = apply_filters( 'wp_filesize', $size, $path );
		if ( is_numeric( $size ) ) {
			$size = (int) $size;
		} else {
			$size = 0;
		}
		return max( 0, $size );
	}

	/** @see get_allowed_mime_types() */
	public static function get_allowed_mime_types( $user = null ) {
		$t = WP_Functions_Functions::wp_get_mime_types();

		unset( $t['swf'], $t['exe'] );
		if ( function_exists( 'current_user_can' ) ) {
			$unfiltered = $user ? WP_Capabilities_Functions::user_can( $user, 'unfiltered_html' ) : WP_Capabilities_Functions::current_user_can( 'unfiltered_html' );
		}

		if ( empty( $unfiltered ) ) {
			unset( $t['htm|html'], $t['js'] );
		}

		/**
		 * Filters the list of allowed mime types and file extensions.
		 *
		 * @since 2.0.0
		 *
		 * @param array<string, string> $t    Mime types keyed by the file extension regex corresponding to those types.
		 * @param int|WP_User|null      $user User ID, User object or null if not provided (indicates current user).
		 */
		return apply_filters( 'upload_mimes', $t, $user );
	}

	/** @see wp_nonce_ays() */
	public static function wp_nonce_ays( &$request_parameters, &$request_server, &$wp_query, $action ) {
		// Default title and response code.
		$title         = __( 'An error occurred.' );
		$response_code = 403;

		if ( 'log-out' === $action ) {
			$title = sprintf(
				/* translators: %s: Site title. */
				__( 'You are attempting to log out of %s' ),
				\get_bloginfo( 'name' )
			);

			$redirect_to = $request_parameters['redirect_to'] ?? '';

			$html  = $title;
			$html .= '</p><p>';
			$html .= sprintf(
				/* translators: %s: Logout URL. */
				__( 'Do you really want to <a href="%s">log out</a>?' ),
				WP_General_Template_Functions::wp_logout_url( $redirect_to )
			);
		} else {
			$html = __( 'The link you followed has expired.' );

			if ( WP_Functions_Functions::wp_get_referer( $request_server, $request_parameters ) ) {
				$wp_http_referer = WP_Functions_Functions::remove_query_arg( 'updated', WP_Functions_Functions::wp_get_referer( $request_server, $request_parameters ) );
				$wp_http_referer = wp_validate_redirect( WP_Formatting_Functions::sanitize_url( $wp_http_referer ) );

				$html .= '</p><p>';
				$html .= sprintf(
					'<a href="%s">%s</a>',
					WP_Formatting_Functions::esc_url( $wp_http_referer ),
					__( 'Please try again.' )
				);
			}
		}

		WP_Functions_Functions::wp_die( $wp_query, $html, $title, $response_code );
	}

	/** @see wp_die() */
	public static function wp_die( &$wp_query, $message = '', $title = '', $args = array() ) {
		if ( is_int( $args ) ) {
			$args = array( 'response' => $args );
		} elseif ( is_int( $title ) ) {
			$args  = array( 'response' => $title );
			$title = '';
		}

		if ( WP_Load_Functions::wp_doing_ajax() ) {
			/**
			 * Filters the callback for killing WordPress execution for Ajax requests.
			 *
			 * @since 3.4.0
			 *
			 * @param callable $callback Callback function name.
			 */
			$callback = apply_filters( 'wp_die_ajax_handler', '_ajax_wp_die_handler' );
		} elseif ( \wp_is_json_request() ) {
			/**
			 * Filters the callback for killing WordPress execution for JSON requests.
			 *
			 * @since 5.1.0
			 *
			 * @param callable $callback Callback function name.
			 */
			$callback = apply_filters( 'wp_die_json_handler', '_json_wp_die_handler' );
		} elseif ( WP_Functions_Functions::wp_is_serving_rest_request() && \wp_is_jsonp_request() ) {
			/**
			 * Filters the callback for killing WordPress execution for JSONP REST requests.
			 *
			 * @since 5.2.0
			 *
			 * @param callable $callback Callback function name.
			 */
			$callback = apply_filters( 'wp_die_jsonp_handler', '_jsonp_wp_die_handler' );
		} elseif ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			/**
			 * Filters the callback for killing WordPress execution for XML-RPC requests.
			 *
			 * @since 3.4.0
			 *
			 * @param callable $callback Callback function name.
			 */
			$callback = apply_filters( 'wp_die_xmlrpc_handler', '_xmlrpc_wp_die_handler' );
		} elseif ( \wp_is_xml_request()
			|| isset( $wp_query ) &&
				( function_exists( 'is_feed' ) && \is_feed()
				|| function_exists( 'is_comment_feed' ) && \is_comment_feed()
				|| function_exists( 'is_trackback' ) && \is_trackback() ) ) {
			/**
			 * Filters the callback for killing WordPress execution for XML requests.
			 *
			 * @since 5.2.0
			 *
			 * @param callable $callback Callback function name.
			 */
			$callback = apply_filters( 'wp_die_xml_handler', '_xml_wp_die_handler' );
		} else {
			/**
			 * Filters the callback for killing WordPress execution for all non-Ajax, non-JSON, non-XML requests.
			 *
			 * @since 3.0.0
			 *
			 * @param callable $callback Callback function name.
			 */
			$callback = apply_filters( 'wp_die_handler', '_default_wp_die_handler' );
		}

		call_user_func( $callback, $message, $title, $args );
	}

	/** @see _ajax_wp_die_handler() */
	public static function _ajax_wp_die_handler( $message, $title = '', $args = array() ) {
		// Set default 'response' to 200 for Ajax requests.
		$args = WP_Functions_Functions::wp_parse_args(
			$args,
			array( 'response' => 200 )
		);

		list( $message, $title, $parsed_args ) = WP_Functions_Functions::_wp_die_process_input( $message, $title, $args );

		if ( ! headers_sent() ) {
			// This is intentional. For backward-compatibility, support passing null here.
			if ( null !== $args['response'] ) {
				WP_Functions_Functions::status_header( $parsed_args['response'] );
			}
			WP_Functions_Functions::nocache_headers();
		}

		if ( is_scalar( $message ) ) {
			$message = (string) $message;
		} else {
			$message = '0';
		}

		if ( $parsed_args['exit'] ) {
			die( $message );
		}

		echo $message;
	}

	/** @see _json_wp_die_handler() */
	public static function _json_wp_die_handler( $message, $title = '', $args = array() ) {
		list( $message, $title, $parsed_args ) = WP_Functions_Functions::_wp_die_process_input( $message, $title, $args );

		$data = array(
			'code'              => $parsed_args['code'],
			'message'           => $message,
			'data'              => array(
				'status' => $parsed_args['response'],
			),
			'additional_errors' => $parsed_args['additional_errors'],
		);

		if ( isset( $parsed_args['error_data'] ) ) {
			$data['data']['error'] = $parsed_args['error_data'];
		}

		if ( ! headers_sent() ) {
			header( "Content-Type: application/json; charset={$parsed_args['charset']}" );
			if ( null !== $parsed_args['response'] ) {
				WP_Functions_Functions::status_header( $parsed_args['response'] );
			}
			WP_Functions_Functions::nocache_headers();
		}

		echo WP_Functions_Functions::wp_json_encode( $data );
		if ( $parsed_args['exit'] ) {
			die();
		}
	}

	/** @see _jsonp_wp_die_handler() */
	public static function _jsonp_wp_die_handler( &$request_get, $message, $title = '', $args = array() ) {
		list( $message, $title, $parsed_args ) = WP_Functions_Functions::_wp_die_process_input( $message, $title, $args );

		$data = array(
			'code'              => $parsed_args['code'],
			'message'           => $message,
			'data'              => array(
				'status' => $parsed_args['response'],
			),
			'additional_errors' => $parsed_args['additional_errors'],
		);

		if ( isset( $parsed_args['error_data'] ) ) {
			$data['data']['error'] = $parsed_args['error_data'];
		}

		if ( ! headers_sent() ) {
			header( "Content-Type: application/javascript; charset={$parsed_args['charset']}" );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'X-Robots-Tag: noindex' );
			if ( null !== $parsed_args['response'] ) {
				WP_Functions_Functions::status_header( $parsed_args['response'] );
			}
			WP_Functions_Functions::nocache_headers();
		}

		$result         = WP_Functions_Functions::wp_json_encode( $data );
		$jsonp_callback = $request_get['_jsonp'];
		echo '/**/' . $jsonp_callback . '(' . $result . ')';
		if ( $parsed_args['exit'] ) {
			die();
		}
	}

	/** @see _xmlrpc_wp_die_handler() */
	public static function _xmlrpc_wp_die_handler( &$wp_xmlrpc_server, $message, $title = '', $args = array(), ?callable $create_error = null ) {
		$create_error ??= array( WP_XMLRPC_Factory::class, 'create_error' );

		list( $message, $title, $parsed_args ) = WP_Functions_Functions::_wp_die_process_input( $message, $title, $args );

		if ( ! headers_sent() ) {
			WP_Functions_Functions::nocache_headers();
		}

		if ( $wp_xmlrpc_server ) {
			$error = $create_error( $parsed_args['response'], $message );
			$wp_xmlrpc_server->output( $error->getXml() );
		}
		if ( $parsed_args['exit'] ) {
			die();
		}
	}

	/** @see _xml_wp_die_handler() */
	public static function _xml_wp_die_handler( $message, $title = '', $args = array() ) {
		list( $message, $title, $parsed_args ) = WP_Functions_Functions::_wp_die_process_input( $message, $title, $args );

		$message = htmlspecialchars( $message );
		$title   = htmlspecialchars( $title );

		$xml = <<<EOD
	<error>
    <code>{$parsed_args['code']}</code>
    <title><![CDATA[{$title}]]></title>
    <message><![CDATA[{$message}]]></message>
    <data>
        <status>{$parsed_args['response']}</status>
    </data>
</error>

EOD;

		if ( ! headers_sent() ) {
			header( "Content-Type: text/xml; charset={$parsed_args['charset']}" );
			if ( null !== $parsed_args['response'] ) {
				WP_Functions_Functions::status_header( $parsed_args['response'] );
			}
			WP_Functions_Functions::nocache_headers();
		}

		echo $xml;
		if ( $parsed_args['exit'] ) {
			die();
		}
	}

	/** @see _scalar_wp_die_handler() */
	public static function _scalar_wp_die_handler( $message = '', $title = '', $args = array() ) {
		list( $message, $title, $parsed_args ) = WP_Functions_Functions::_wp_die_process_input( $message, $title, $args );

		if ( $parsed_args['exit'] ) {
			if ( is_scalar( $message ) ) {
				die( (string) $message );
			}
			die();
		}

		if ( is_scalar( $message ) ) {
			echo (string) $message;
		}
	}

	/** @see _wp_die_process_input() */
	public static function _wp_die_process_input( $message, $title = '', $args = array() ) {
		$defaults = array(
			'response'          => 0,
			'code'              => '',
			'exit'              => true,
			'back_link'         => false,
			'link_url'          => '',
			'link_text'         => '',
			'text_direction'    => '',
			'charset'           => 'utf-8',
			'additional_errors' => array(),
		);

		$args = WP_Functions_Functions::wp_parse_args( $args, $defaults );

		if ( function_exists( 'is_wp_error' ) && WP_Load_Functions::is_wp_error( $message ) ) {
			if ( ! empty( $message->errors ) ) {
				$errors = array();
				foreach ( (array) $message->errors as $error_code => $error_messages ) {
					foreach ( (array) $error_messages as $error_message ) {
						$errors[] = array(
							'code'    => $error_code,
							'message' => $error_message,
							'data'    => $message->get_error_data( $error_code ),
						);
					}
				}

				$message = $errors[0]['message'];
				if ( empty( $args['code'] ) ) {
					$args['code'] = $errors[0]['code'];
				}
				if ( empty( $args['response'] ) && is_array( $errors[0]['data'] ) && ! empty( $errors[0]['data']['status'] ) ) {
					$args['response'] = $errors[0]['data']['status'];
				}
				if ( empty( $title ) && is_array( $errors[0]['data'] ) && ! empty( $errors[0]['data']['title'] ) ) {
					$title = $errors[0]['data']['title'];
				}
				if ( WP_DEBUG_DISPLAY && is_array( $errors[0]['data'] ) && ! empty( $errors[0]['data']['error'] ) ) {
					$args['error_data'] = $errors[0]['data']['error'];
				}

				unset( $errors[0] );
				$args['additional_errors'] = array_values( $errors );
			} else {
				$message = '';
			}
		}

		$have_gettext = function_exists( '__' );

		// The $title and these specific $args must always have a non-empty value.
		if ( empty( $args['code'] ) ) {
			$args['code'] = 'wp_die';
		}
		if ( empty( $args['response'] ) ) {
			$args['response'] = 500;
		}
		if ( empty( $title ) ) {
			$title = $have_gettext ? __( 'WordPress &rsaquo; Error' ) : 'WordPress &rsaquo; Error';
		}
		if ( empty( $args['text_direction'] ) || ! in_array( $args['text_direction'], array( 'ltr', 'rtl' ), true ) ) {
			$args['text_direction'] = 'ltr';
			if ( function_exists( 'is_rtl' ) && \is_rtl() ) {
				$args['text_direction'] = 'rtl';
			}
		}

		if ( ! empty( $args['charset'] ) ) {
			$args['charset'] = WP_Functions_Functions::_canonical_charset( $args['charset'] );
		}

		return array( $message, $title, $args );
	}

	/** @see wp_json_encode() */
	public static function wp_json_encode( $value, $flags = 0, $depth = 512 ) {
		$json = json_encode( $value, $flags, $depth );

		// If json_encode() was successful, no need to do more confidence checking.
		if ( false !== $json ) {
			return $json;
		}

		try {
			$value = WP_Functions_Functions::_wp_json_sanity_check( $value, $depth );
		} catch ( Exception $e ) {
			return false;
		}

		return json_encode( $value, $flags, $depth );
	}

	/** @see _wp_json_sanity_check() */
	public static function _wp_json_sanity_check( $value, $depth, ?callable $create_object = null, ?callable $create_exception = null ) {
		$create_object    ??= array( WP_Object_Factory::class, 'create_std_class' );
		$create_exception ??= array( WP_Exception_Factory::class, 'create_exception' );

		if ( $depth < 0 ) {
			throw $create_exception( 'Reached depth limit' );
		}

		if ( is_array( $value ) ) {
			$output = array();
			foreach ( $value as $id => $el ) {
				// Don't forget to sanitize the ID!
				if ( is_string( $id ) ) {
					$clean_id = WP_Functions_Functions::_wp_json_convert_string( $id );
				} else {
					$clean_id = $id;
				}

				// Check the element type, so that we're only recursing if we really have to.
				if ( is_array( $el ) || is_object( $el ) ) {
					$output[ $clean_id ] = WP_Functions_Functions::_wp_json_sanity_check( $el, $depth - 1, $create_object, $create_exception );
				} elseif ( is_string( $el ) ) {
					$output[ $clean_id ] = WP_Functions_Functions::_wp_json_convert_string( $el );
				} else {
					$output[ $clean_id ] = $el;
				}
			}
		} elseif ( is_object( $value ) ) {
			$output = $create_object();
			foreach ( $value as $id => $el ) {
				if ( is_string( $id ) ) {
					$clean_id = WP_Functions_Functions::_wp_json_convert_string( $id );
				} else {
					$clean_id = $id;
				}

				if ( is_array( $el ) || is_object( $el ) ) {
					$output->$clean_id = WP_Functions_Functions::_wp_json_sanity_check( $el, $depth - 1, $create_object, $create_exception );
				} elseif ( is_string( $el ) ) {
					$output->$clean_id = WP_Functions_Functions::_wp_json_convert_string( $el );
				} else {
					$output->$clean_id = $el;
				}
			}
		} elseif ( is_string( $value ) ) {
			return WP_Functions_Functions::_wp_json_convert_string( $value );
		} else {
			return $value;
		}

		return $output;
	}

	/** @see _wp_json_convert_string() */
	public static function _wp_json_convert_string( $input_string ) {
		static $use_mb = null;
		if ( is_null( $use_mb ) ) {
			$use_mb = function_exists( 'mb_convert_encoding' );
		}

		if ( $use_mb ) {
			$encoding = mb_detect_encoding( $input_string, mb_detect_order(), true );
			if ( $encoding ) {
				return mb_convert_encoding( $input_string, 'UTF-8', $encoding );
			} else {
				return mb_convert_encoding( $input_string, 'UTF-8', 'UTF-8' );
			}
		} else {
			return WP_Formatting_Functions::wp_check_invalid_utf8( $input_string, true );
		}
	}

	/** @see _wp_json_prepare_data() */
	public static function _wp_json_prepare_data( $value ) {
		WP_Functions_Functions::_deprecated_function( '_wp_json_prepare_data', '5.3.0' );
		return $value;
	}

	/** @see wp_send_json() */
	public static function wp_send_json( $response, $status_code = null, $flags = 0 ) {
		if ( WP_Functions_Functions::wp_is_serving_rest_request() ) {
			WP_Functions_Functions::_doing_it_wrong(
				'wp_send_json',
				sprintf(
					/* translators: 1: WP_REST_Response, 2: WP_Error */
					__( 'Return a %1$s or %2$s object from your callback when using the REST API.' ),
					'WP_REST_Response',
					'WP_Error'
				),
				'5.5.0'
			);
		}

		if ( ! headers_sent() ) {
			header( 'Content-Type: application/json; charset=' . \get_option( 'blog_charset' ) );
			if ( null !== $status_code ) {
				WP_Functions_Functions::status_header( $status_code );
			}
		}

		echo WP_Functions_Functions::wp_json_encode( $response, $flags );

		if ( WP_Load_Functions::wp_doing_ajax() ) {
			\wp_die(
				'',
				'',
				array(
					'response' => null,
				)
			);
		} else {
			die;
		}
	}

	/** @see wp_send_json_success() */
	public static function wp_send_json_success( $value = null, $status_code = null, $flags = 0 ) {
		$response = array( 'success' => true );

		if ( isset( $value ) ) {
			$response['data'] = $value;
		}

		WP_Functions_Functions::wp_send_json( $response, $status_code, $flags );
	}

	/** @see wp_send_json_error() */
	public static function wp_send_json_error( $value = null, $status_code = null, $flags = 0 ) {
		$response = array( 'success' => false );

		if ( isset( $value ) ) {
			if ( WP_Load_Functions::is_wp_error( $value ) ) {
				$result = array();
				foreach ( $value->errors as $code => $messages ) {
					foreach ( $messages as $message ) {
						$result[] = array(
							'code'    => $code,
							'message' => $message,
						);
					}
				}

				$response['data'] = $result;
			} else {
				$response['data'] = $value;
			}
		}

		WP_Functions_Functions::wp_send_json( $response, $status_code, $flags );
	}

	/** @see wp_check_jsonp_callback() */
	public static function wp_check_jsonp_callback( $callback ) {
		if ( ! is_string( $callback ) ) {
			return false;
		}

		preg_replace( '/[^\w\.]/', '', $callback, -1, $illegal_char_count );

		return 0 === $illegal_char_count;
	}

	/** @see wp_json_file_decode() */
	public static function wp_json_file_decode( $filename, $options = array() ) {
		$result   = null;
		$filename = wp_normalize_path( realpath( $filename ) );

		if ( ! $filename ) {
			WP_Functions_Functions::wp_trigger_error(
				'wp_json_file_decode',
				sprintf(
					/* translators: %s: Path to the JSON file. */
					__( "File %s doesn't exist!" ),
					$filename
				)
			);
			return $result;
		}

		$options      = WP_Functions_Functions::wp_parse_args( $options, array( 'associative' => false ) );
		$decoded_file = json_decode( file_get_contents( $filename ), $options['associative'] );

		if ( JSON_ERROR_NONE !== json_last_error() ) {
			WP_Functions_Functions::wp_trigger_error(
				'wp_json_file_decode',
				sprintf(
					/* translators: 1: Path to the JSON file, 2: Error message. */
					__( 'Error when decoding a JSON file at path %1$s: %2$s' ),
					$filename,
					json_last_error_msg()
				)
			);
			return $result;
		}

		return $decoded_file;
	}

	/** @see _config_wp_home() */
	public static function _config_wp_home( $url = '' ) {
		if ( defined( 'WP_HOME' ) ) {
			return WP_Formatting_Functions::untrailingslashit( WP_HOME );
		}
		return $url;
	}

	/** @see _config_wp_siteurl() */
	public static function _config_wp_siteurl( $url = '' ) {
		if ( defined( 'WP_SITEURL' ) ) {
			return WP_Formatting_Functions::untrailingslashit( WP_SITEURL );
		}
		return $url;
	}

	/** @see _delete_option_fresh_site() */
	public static function _delete_option_fresh_site() {
		\update_option( 'fresh_site', '0', false );
	}

	/** @see _mce_set_direction() */
	public static function _mce_set_direction( $mce_init ) {
		if ( \is_rtl() ) {
			$mce_init['directionality'] = 'rtl';
			$mce_init['rtl_ui']         = true;

			if ( ! empty( $mce_init['plugins'] ) && ! str_contains( $mce_init['plugins'], 'directionality' ) ) {
				$mce_init['plugins'] .= ',directionality';
			}

			if ( ! empty( $mce_init['toolbar1'] ) && ! preg_match( '/\bltr\b/', $mce_init['toolbar1'] ) ) {
				$mce_init['toolbar1'] .= ',ltr';
			}
		}

		return $mce_init;
	}

	/** @see wp_is_serving_rest_request() */
	public static function wp_is_serving_rest_request() {
		return defined( 'REST_REQUEST' ) && REST_REQUEST;
	}

	/** @see smilies_init() */
	public static function smilies_init( &$wpsmiliestrans, &$wp_smiliessearch ) {
		// Don't bother setting up smilies if they are disabled.
		if ( ! \get_option( 'use_smilies' ) ) {
			return;
		}

		if ( ! isset( $wpsmiliestrans ) ) {
			$wpsmiliestrans = array(
				':mrgreen:' => 'mrgreen.png',
				':neutral:' => "\xf0\x9f\x98\x90",
				':twisted:' => "\xf0\x9f\x98\x88",
				':arrow:'   => "\xe2\x9e\xa1",
				':shock:'   => "\xf0\x9f\x98\xaf",
				':smile:'   => "\xf0\x9f\x99\x82",
				':???:'     => "\xf0\x9f\x98\x95",
				':cool:'    => "\xf0\x9f\x98\x8e",
				':evil:'    => "\xf0\x9f\x91\xbf",
				':grin:'    => "\xf0\x9f\x98\x80",
				':idea:'    => "\xf0\x9f\x92\xa1",
				':oops:'    => "\xf0\x9f\x98\xb3",
				':razz:'    => "\xf0\x9f\x98\x9b",
				':roll:'    => "\xf0\x9f\x99\x84",
				':wink:'    => "\xf0\x9f\x98\x89",
				':cry:'     => "\xf0\x9f\x98\xa5",
				':eek:'     => "\xf0\x9f\x98\xae",
				':lol:'     => "\xf0\x9f\x98\x86",
				':mad:'     => "\xf0\x9f\x98\xa1",
				':sad:'     => "\xf0\x9f\x99\x81",
				'8-)'       => "\xf0\x9f\x98\x8e",
				'8-O'       => "\xf0\x9f\x98\xaf",
				':-('       => "\xf0\x9f\x99\x81",
				':-)'       => "\xf0\x9f\x99\x82",
				':-?'       => "\xf0\x9f\x98\x95",
				':-D'       => "\xf0\x9f\x98\x80",
				':-P'       => "\xf0\x9f\x98\x9b",
				':-o'       => "\xf0\x9f\x98\xae",
				':-x'       => "\xf0\x9f\x98\xa1",
				':-|'       => "\xf0\x9f\x98\x90",
				';-)'       => "\xf0\x9f\x98\x89",
				// This one transformation breaks regular text with frequency.
				//     '8)' => "\xf0\x9f\x98\x8e",
				'8O'        => "\xf0\x9f\x98\xaf",
				':('        => "\xf0\x9f\x99\x81",
				':)'        => "\xf0\x9f\x99\x82",
				':?'        => "\xf0\x9f\x98\x95",
				':D'        => "\xf0\x9f\x98\x80",
				':P'        => "\xf0\x9f\x98\x9b",
				':o'        => "\xf0\x9f\x98\xae",
				':x'        => "\xf0\x9f\x98\xa1",
				':|'        => "\xf0\x9f\x98\x90",
				';)'        => "\xf0\x9f\x98\x89",
				':!:'       => "\xe2\x9d\x97",
				':?:'       => "\xe2\x9d\x93",
			);
		}

		/**
		 * Filters all the smilies.
		 *
		 * This filter must be added before `smilies_init` is run, as
		 * it is normally only run once to setup the smilies regex.
		 *
		 * @since 4.7.0
		 *
		 * @param string[] $wpsmiliestrans List of the smilies' hexadecimal representations, keyed by their smily code.
		 */
		$wpsmiliestrans = apply_filters( 'smilies', $wpsmiliestrans );

		if ( count( $wpsmiliestrans ) === 0 ) {
			return;
		}

		/*
		 * NOTE: we sort the smilies in reverse key order. This is to make sure
		 * we match the longest possible smilie (:???: vs :?) as the regular
		 * expression used below is first-match
		 */
		krsort( $wpsmiliestrans );

		$spaces = WP_Formatting_Functions::wp_spaces_regexp();

		// Begin first "subpattern".
		$wp_smiliessearch = '/(?<=' . $spaces . '|^)';

		$subchar = '';
		foreach ( (array) $wpsmiliestrans as $smiley => $img ) {
			$firstchar = substr( $smiley, 0, 1 );
			$rest      = substr( $smiley, 1 );

			// New subpattern?
			if ( $firstchar !== $subchar ) {
				if ( '' !== $subchar ) {
					$wp_smiliessearch .= ')(?=' . $spaces . '|$)';  // End previous "subpattern".
					$wp_smiliessearch .= '|(?<=' . $spaces . '|^)'; // Begin another "subpattern".
				}

				$subchar           = $firstchar;
				$wp_smiliessearch .= preg_quote( $firstchar, '/' ) . '(?:';
			} else {
				$wp_smiliessearch .= '|';
			}

			$wp_smiliessearch .= preg_quote( $rest, '/' );
		}

		$wp_smiliessearch .= ')(?=' . $spaces . '|$)/m';
	}

	/** @see wp_parse_args() */
	public static function wp_parse_args( $args, $defaults = array() ): array {
		if ( is_object( $args ) ) {
			$parsed_args = get_object_vars( $args );
		} elseif ( is_array( $args ) ) {
			$parsed_args =& $args;
		} else {
			WP_Formatting_Functions::wp_parse_str( $args, $parsed_args );
		}

		if ( is_array( $defaults ) && $defaults ) {
			return array_merge( $defaults, $parsed_args );
		}
		return $parsed_args;
	}

	/** @see wp_parse_list() */
	public static function wp_parse_list( $input_list ): array {
		if ( is_int( $input_list ) ) {
			$input_list = array( (string) $input_list );
		} elseif ( ! is_array( $input_list ) ) {
			$parsed_list = preg_split( '/[\s,]+/', $input_list, -1, PREG_SPLIT_NO_EMPTY );
			return is_array( $parsed_list ) ? $parsed_list : array();
		}

		// Validate all entries of the list are scalar.
		$input_list = array_filter( $input_list, 'is_scalar' );

		return $input_list;
	}

	/** @see wp_parse_id_list() */
	public static function wp_parse_id_list( $input_list ): array {
		$input_list = WP_Functions_Functions::wp_parse_list( $input_list );

		return array_unique( array_map( 'absint', $input_list ) );
	}

	/** @see wp_parse_slug_list() */
	public static function wp_parse_slug_list( $input_list ): array {
		$input_list = WP_Functions_Functions::wp_parse_list( $input_list );

		return array_unique(
			array_map(
				'sanitize_title',
				array_map(
					/*
					 * Cast booleans, integers, and floats to strings. Non-scalar types
					 * (including null) have already been filtered out by wp_parse_list().
					 */
					'strval',
					$input_list
				)
			)
		);
	}

	/** @see wp_array_slice_assoc() */
	public static function wp_array_slice_assoc( $input_array, $keys ): array {
		$slice = array();

		foreach ( $keys as $key ) {
			if ( isset( $input_array[ $key ] ) ) {
				$slice[ $key ] = $input_array[ $key ];
			}
		}

		return $slice;
	}

	/** @see wp_recursive_ksort() */
	public static function wp_recursive_ksort( &$input_array ) {
		foreach ( $input_array as &$value ) {
			if ( is_array( $value ) ) {
				WP_Functions_Functions::wp_recursive_ksort( $value );
			}
		}

		ksort( $input_array );
	}

	/** @see _wp_array_get() */
	public static function _wp_array_get( $input_array, $path, $default_value = null ) {
		// Confirm $path is valid.
		if ( ! is_array( $path ) || 0 === count( $path ) ) {
			return $default_value;
		}

		foreach ( $path as $path_element ) {
			if ( ! is_array( $input_array ) ) {
				return $default_value;
			}

			if ( is_string( $path_element )
				|| is_int( $path_element )
				|| null === $path_element
			) {
				/*
				 * Check if the path element exists in the input array.
				 * We check with `isset()` first, as it is a lot faster
				 * than `array_key_exists()`.
				 */
				if ( isset( $path_element, $input_array[ $path_element ] ) ) {
					$input_array = $input_array[ $path_element ];
					continue;
				}

				/*
				 * If `isset()` returns false, we check with `array_key_exists()`,
				 * which also checks for `null` values.
				 */
				if ( isset( $path_element ) && array_key_exists( $path_element, $input_array ) ) {
					$input_array = $input_array[ $path_element ];
					continue;
				}
			}

			return $default_value;
		}

		return $input_array;
	}

	/** @see _wp_array_set() */
	public static function _wp_array_set( &$input_array, $path, $value = null ) {
		// Confirm $input_array is valid.
		if ( ! is_array( $input_array ) ) {
			return;
		}

		// Confirm $path is valid.
		if ( ! is_array( $path ) ) {
			return;
		}

		$path_length = count( $path );

		if ( 0 === $path_length ) {
			return;
		}

		foreach ( $path as $path_element ) {
			if (
				! is_string( $path_element ) && ! is_int( $path_element ) &&
				! is_null( $path_element )
			) {
				return;
			}
		}

		for ( $i = 0; $i < $path_length - 1; ++$i ) {
			$path_element = $path[ $i ];
			if (
				! array_key_exists( $path_element, $input_array ) ||
				! is_array( $input_array[ $path_element ] )
			) {
				$input_array[ $path_element ] = array();
			}
			$input_array = &$input_array[ $path_element ];
		}

		$input_array[ $path[ $i ] ] = $value;
	}

	/** @see _wp_to_kebab_case() */
	public static function _wp_to_kebab_case( $input_string ) {
		// Ignore the camelCase names for variables so the names are the same as lodash so comparing and porting new changes is easier.
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase

		/*
		 * Some notable things we've removed compared to the lodash version are:
		 *
		 * - non-alphanumeric characters: rsAstralRange, rsEmoji, etc
		 * - the groups that processed the apostrophe, as it's removed before passing the string to preg_match: rsApos, rsOptContrLower, and rsOptContrUpper
		 *
		 */

		/** Used to compose unicode character classes. */
		$rsLowerRange       = 'a-z\\xdf-\\xf6\\xf8-\\xff';
		$rsNonCharRange     = '\\x00-\\x2f\\x3a-\\x40\\x5b-\\x60\\x7b-\\xbf';
		$rsPunctuationRange = '\\x{2000}-\\x{206f}';
		$rsSpaceRange       = ' \\t\\x0b\\f\\xa0\\x{feff}\\n\\r\\x{2028}\\x{2029}\\x{1680}\\x{180e}\\x{2000}\\x{2001}\\x{2002}\\x{2003}\\x{2004}\\x{2005}\\x{2006}\\x{2007}\\x{2008}\\x{2009}\\x{200a}\\x{202f}\\x{205f}\\x{3000}';
		$rsUpperRange       = 'A-Z\\xc0-\\xd6\\xd8-\\xde';
		$rsBreakRange       = $rsNonCharRange . $rsPunctuationRange . $rsSpaceRange;

		/** Used to compose unicode capture groups. */
		$rsBreak  = '[' . $rsBreakRange . ']';
		$rsDigits = '\\d+'; // The last lodash version in GitHub uses a single digit here and expands it when in use.
		$rsLower  = '[' . $rsLowerRange . ']';
		$rsMisc   = '[^' . $rsBreakRange . $rsDigits . $rsLowerRange . $rsUpperRange . ']';
		$rsUpper  = '[' . $rsUpperRange . ']';

		/** Used to compose unicode regexes. */
		$rsMiscLower = '(?:' . $rsLower . '|' . $rsMisc . ')';
		$rsMiscUpper = '(?:' . $rsUpper . '|' . $rsMisc . ')';
		$rsOrdLower  = '\\d*(?:1st|2nd|3rd|(?![123])\\dth)(?=\\b|[A-Z_])';
		$rsOrdUpper  = '\\d*(?:1ST|2ND|3RD|(?![123])\\dTH)(?=\\b|[a-z_])';

		$regexp = '/' . implode(
			'|',
			array(
				$rsUpper . '?' . $rsLower . '+' . '(?=' . implode( '|', array( $rsBreak, $rsUpper, '$' ) ) . ')',
				$rsMiscUpper . '+' . '(?=' . implode( '|', array( $rsBreak, $rsUpper . $rsMiscLower, '$' ) ) . ')',
				$rsUpper . '?' . $rsMiscLower . '+',
				$rsUpper . '+',
				$rsOrdUpper,
				$rsOrdLower,
				$rsDigits,
			)
		) . '/u';

		preg_match_all( $regexp, str_replace( "'", '', $input_string ), $matches );
		return strtolower( implode( '-', $matches[0] ) );
		// phpcs:enable WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase
	}

	/** @see wp_is_numeric_array() */
	public static function wp_is_numeric_array( $data ): bool {
		if ( ! is_array( $data ) ) {
			return false;
		}

		return array_all( $data, fn( $value, $key ) => ! is_string( $key ) );
	}

	/** @see wp_filter_object_list() */
	public static function wp_filter_object_list( $input_list, $args = array(), $operator = 'and', $field = false, ?callable $create_list = null ) {
		if ( ! is_array( $input_list ) ) {
			return array();
		}

		$create_list ??= array( WP_Object_Factory::class, 'create_list_util' );
		$util = $create_list( $input_list );

		$util->filter( $args, $operator );

		if ( $field ) {
			$util->pluck( $field );
		}

		return $util->get_output();
	}

	/** @see wp_list_filter() */
	public static function wp_list_filter( $input_list, $args = array(), $operator = 'and' ) {
		return WP_Functions_Functions::wp_filter_object_list( $input_list, $args, $operator );
	}

	/** @see wp_list_pluck() */
	public static function wp_list_pluck( $input_list, $field, $index_key = null, ?callable $create_list = null ) {
		if ( ! is_array( $input_list ) ) {
			return array();
		}

		$create_list ??= array( WP_Object_Factory::class, 'create_list_util' );
		$util = $create_list( $input_list );

		return $util->pluck( $field, $index_key );
	}

	/** @see wp_list_sort() */
	public static function wp_list_sort( $input_list, $orderby = array(), $order = 'ASC', $preserve_keys = false, ?callable $create_list = null ) {
		if ( ! is_array( $input_list ) ) {
			return array();
		}

		$create_list ??= array( WP_Object_Factory::class, 'create_list_util' );
		$util = $create_list( $input_list );

		return $util->sort( $orderby, $order, $preserve_keys );
	}

	/** @see wp_widgets_add_menu() */
	public static function wp_widgets_add_menu( &$submenu ) {
		if ( ! \current_theme_supports( 'widgets' ) ) {
			return;
		}

		$menu_name = __( 'Widgets' );
		if ( \wp_is_block_theme() ) {
			$submenu['themes.php'][] = array( $menu_name, 'edit_theme_options', 'widgets.php' );
		} else {
			$submenu['themes.php'][9] = array( $menu_name, 'edit_theme_options', 'widgets.php' );
		}

		ksort( $submenu['themes.php'], SORT_NUMERIC );
	}

	/** @see wp_ob_end_flush_all() */
	public static function wp_ob_end_flush_all() {
		$levels = ob_get_level();
		for ( $i = 0; $i < $levels; $i++ ) {
			ob_end_flush();
		}
	}

	/** @see _deprecated_function() */
	public static function _deprecated_function( $function_name, $version, $replacement = '' ) {

		/**
		 * Fires when a deprecated function is called.
		 *
		 * @since 2.5.0
		 *
		 * @param string $function_name The function that was called.
		 * @param string $replacement   The function that should have been called.
		 * @param string $version       The version of WordPress that deprecated the function.
		 */
		do_action( 'deprecated_function_run', $function_name, $replacement, $version );

		/**
		 * Filters whether to trigger an error for deprecated functions.
		 *
		 * @since 2.5.0
		 *
		 * @param bool $trigger Whether to trigger the error for deprecated functions. Default true.
		 */
		if ( WP_DEBUG && apply_filters( 'deprecated_function_trigger_error', true ) ) {
			if ( function_exists( '__' ) ) {
				if ( $replacement ) {
					$message = sprintf(
						/* translators: 1: PHP function name, 2: Version number, 3: Alternative function name. */
						__( 'Function %1$s is <strong>deprecated</strong> since version %2$s! Use %3$s instead.' ),
						$function_name,
						$version,
						$replacement
					);
				} else {
					$message = sprintf(
						/* translators: 1: PHP function name, 2: Version number. */
						__( 'Function %1$s is <strong>deprecated</strong> since version %2$s with no alternative available.' ),
						$function_name,
						$version
					);
				}
			} else {
				if ( $replacement ) {
					$message = sprintf(
						'Function %1$s is <strong>deprecated</strong> since version %2$s! Use %3$s instead.',
						$function_name,
						$version,
						$replacement
					);
				} else {
					$message = sprintf(
						'Function %1$s is <strong>deprecated</strong> since version %2$s with no alternative available.',
						$function_name,
						$version
					);
				}
			}

			WP_Functions_Functions::wp_trigger_error( '', $message, E_USER_DEPRECATED );
		}
	}

	/** @see _deprecated_constructor() */
	public static function _deprecated_constructor( $class_name, $version, $parent_class = '' ) {

		/**
		 * Fires when a deprecated constructor is called.
		 *
		 * @since 4.3.0
		 * @since 4.5.0 Added the `$parent_class` parameter.
		 *
		 * @param string $class_name   The class containing the deprecated constructor.
		 * @param string $version      The version of WordPress that deprecated the function.
		 * @param string $parent_class The parent class calling the deprecated constructor.
		 */
		do_action( 'deprecated_constructor_run', $class_name, $version, $parent_class );

		/**
		 * Filters whether to trigger an error for deprecated functions.
		 *
		 * `WP_DEBUG` must be true in addition to the filter evaluating to true.
		 *
		 * @since 4.3.0
		 *
		 * @param bool $trigger Whether to trigger the error for deprecated functions. Default true.
		 */
		if ( WP_DEBUG && apply_filters( 'deprecated_constructor_trigger_error', true ) ) {
			if ( function_exists( '__' ) ) {
				if ( $parent_class ) {
					$message = sprintf(
						/* translators: 1: PHP class name, 2: PHP parent class name, 3: Version number, 4: __construct() method. */
						__( 'The called constructor method for %1$s class in %2$s is <strong>deprecated</strong> since version %3$s! Use %4$s instead.' ),
						$class_name,
						$parent_class,
						$version,
						'<code>__construct()</code>'
					);
				} else {
					$message = sprintf(
						/* translators: 1: PHP class name, 2: Version number, 3: __construct() method. */
						__( 'The called constructor method for %1$s class is <strong>deprecated</strong> since version %2$s! Use %3$s instead.' ),
						$class_name,
						$version,
						'<code>__construct()</code>'
					);
				}
			} else {
				if ( $parent_class ) {
					$message = sprintf(
						'The called constructor method for %1$s class in %2$s is <strong>deprecated</strong> since version %3$s! Use %4$s instead.',
						$class_name,
						$parent_class,
						$version,
						'<code>__construct()</code>'
					);
				} else {
					$message = sprintf(
						'The called constructor method for %1$s class is <strong>deprecated</strong> since version %2$s! Use %3$s instead.',
						$class_name,
						$version,
						'<code>__construct()</code>'
					);
				}
			}

			WP_Functions_Functions::wp_trigger_error( '', $message, E_USER_DEPRECATED );
		}
	}

	/** @see _deprecated_class() */
	public static function _deprecated_class( $class_name, $version, $replacement = '' ) {

		/**
		 * Fires when a deprecated class is called.
		 *
		 * @since 6.4.0
		 *
		 * @param string $class_name  The name of the class being instantiated.
		 * @param string $replacement The class or function that should have been called.
		 * @param string $version     The version of WordPress that deprecated the class.
		 */
		do_action( 'deprecated_class_run', $class_name, $replacement, $version );

		/**
		 * Filters whether to trigger an error for a deprecated class.
		 *
		 * @since 6.4.0
		 *
		 * @param bool $trigger Whether to trigger an error for a deprecated class. Default true.
		 */
		if ( WP_DEBUG && apply_filters( 'deprecated_class_trigger_error', true ) ) {
			if ( function_exists( '__' ) ) {
				if ( $replacement ) {
					$message = sprintf(
						/* translators: 1: PHP class name, 2: Version number, 3: Alternative class or function name. */
						__( 'Class %1$s is <strong>deprecated</strong> since version %2$s! Use %3$s instead.' ),
						$class_name,
						$version,
						$replacement
					);
				} else {
					$message = sprintf(
						/* translators: 1: PHP class name, 2: Version number. */
						__( 'Class %1$s is <strong>deprecated</strong> since version %2$s with no alternative available.' ),
						$class_name,
						$version
					);
				}
			} else {
				if ( $replacement ) {
					$message = sprintf(
						'Class %1$s is <strong>deprecated</strong> since version %2$s! Use %3$s instead.',
						$class_name,
						$version,
						$replacement
					);
				} else {
					$message = sprintf(
						'Class %1$s is <strong>deprecated</strong> since version %2$s with no alternative available.',
						$class_name,
						$version
					);
				}
			}

			WP_Functions_Functions::wp_trigger_error( '', $message, E_USER_DEPRECATED );
		}
	}

	/** @see _deprecated_file() */
	public static function _deprecated_file( $file, $version, $replacement = '', $message = '' ) {

		/**
		 * Fires when a deprecated file is called.
		 *
		 * @since 2.5.0
		 *
		 * @param string $file        The file that was called.
		 * @param string $replacement The file that should have been included based on ABSPATH.
		 * @param string $version     The version of WordPress that deprecated the file.
		 * @param string $message     A message regarding the change.
		 */
		do_action( 'deprecated_file_included', $file, $replacement, $version, $message );

		/**
		 * Filters whether to trigger an error for deprecated files.
		 *
		 * @since 2.5.0
		 *
		 * @param bool $trigger Whether to trigger the error for deprecated files. Default true.
		 */
		if ( WP_DEBUG && apply_filters( 'deprecated_file_trigger_error', true ) ) {
			$message = empty( $message ) ? '' : ' ' . $message;

			if ( function_exists( '__' ) ) {
				if ( $replacement ) {
					$message = sprintf(
						/* translators: 1: PHP file name, 2: Version number, 3: Alternative file name. */
						__( 'File %1$s is <strong>deprecated</strong> since version %2$s! Use %3$s instead.' ),
						$file,
						$version,
						$replacement
					) . $message;
				} else {
					$message = sprintf(
						/* translators: 1: PHP file name, 2: Version number. */
						__( 'File %1$s is <strong>deprecated</strong> since version %2$s with no alternative available.' ),
						$file,
						$version
					) . $message;
				}
			} else {
				if ( $replacement ) {
					$message = sprintf(
						'File %1$s is <strong>deprecated</strong> since version %2$s! Use %3$s instead.',
						$file,
						$version,
						$replacement
					);
				} else {
					$message = sprintf(
						'File %1$s is <strong>deprecated</strong> since version %2$s with no alternative available.',
						$file,
						$version
					) . $message;
				}
			}

			WP_Functions_Functions::wp_trigger_error( '', $message, E_USER_DEPRECATED );
		}
	}

	/** @see _deprecated_argument() */
	public static function _deprecated_argument( $function_name, $version, $message = '' ) {

		/**
		 * Fires when a deprecated argument is called.
		 *
		 * @since 3.0.0
		 *
		 * @param string $function_name The function that was called.
		 * @param string $message       A message regarding the change.
		 * @param string $version       The version of WordPress that deprecated the argument used.
		 */
		do_action( 'deprecated_argument_run', $function_name, $message, $version );

		/**
		 * Filters whether to trigger an error for deprecated arguments.
		 *
		 * @since 3.0.0
		 *
		 * @param bool $trigger Whether to trigger the error for deprecated arguments. Default true.
		 */
		if ( WP_DEBUG && apply_filters( 'deprecated_argument_trigger_error', true ) ) {
			if ( function_exists( '__' ) ) {
				if ( $message ) {
					$message = sprintf(
						/* translators: 1: PHP function name, 2: Version number, 3: Optional message regarding the change. */
						__( 'Function %1$s was called with an argument that is <strong>deprecated</strong> since version %2$s! %3$s' ),
						$function_name,
						$version,
						$message
					);
				} else {
					$message = sprintf(
						/* translators: 1: PHP function name, 2: Version number. */
						__( 'Function %1$s was called with an argument that is <strong>deprecated</strong> since version %2$s with no alternative available.' ),
						$function_name,
						$version
					);
				}
			} else {
				if ( $message ) {
					$message = sprintf(
						'Function %1$s was called with an argument that is <strong>deprecated</strong> since version %2$s! %3$s',
						$function_name,
						$version,
						$message
					);
				} else {
					$message = sprintf(
						'Function %1$s was called with an argument that is <strong>deprecated</strong> since version %2$s with no alternative available.',
						$function_name,
						$version
					);
				}
			}

			WP_Functions_Functions::wp_trigger_error( '', $message, E_USER_DEPRECATED );
		}
	}

	/** @see _deprecated_hook() */
	public static function _deprecated_hook( $hook, $version, $replacement = '', $message = '' ) {
		/**
		 * Fires when a deprecated hook is called.
		 *
		 * @since 4.6.0
		 *
		 * @param string $hook        The hook that was called.
		 * @param string $replacement The hook that should be used as a replacement.
		 * @param string $version     The version of WordPress that deprecated the argument used.
		 * @param string $message     A message regarding the change.
		 */
		do_action( 'deprecated_hook_run', $hook, $replacement, $version, $message );

		/**
		 * Filters whether to trigger deprecated hook errors.
		 *
		 * @since 4.6.0
		 *
		 * @param bool $trigger Whether to trigger deprecated hook errors. Requires
		 *                      `WP_DEBUG` to be defined true.
		 */
		if ( WP_DEBUG && apply_filters( 'deprecated_hook_trigger_error', true ) ) {
			$message = empty( $message ) ? '' : ' ' . $message;

			if ( $replacement ) {
				$message = sprintf(
					/* translators: 1: WordPress hook name, 2: Version number, 3: Alternative hook name. */
					__( 'Hook %1$s is <strong>deprecated</strong> since version %2$s! Use %3$s instead.' ),
					$hook,
					$version,
					$replacement
				) . $message;
			} else {
				$message = sprintf(
					/* translators: 1: WordPress hook name, 2: Version number. */
					__( 'Hook %1$s is <strong>deprecated</strong> since version %2$s with no alternative available.' ),
					$hook,
					$version
				) . $message;
			}

			WP_Functions_Functions::wp_trigger_error( '', $message, E_USER_DEPRECATED );
		}
	}

	/** @see _doing_it_wrong() */
	public static function _doing_it_wrong( $function_name, $message, $version ) {

		/**
		 * Fires when the given function is being used incorrectly.
		 *
		 * @since 3.1.0
		 *
		 * @param string $function_name The function that was called.
		 * @param string $message       A message explaining what has been done incorrectly.
		 * @param string $version       The version of WordPress where the message was added.
		 */
		do_action( 'doing_it_wrong_run', $function_name, $message, $version );

		/**
		 * Filters whether to trigger an error for _doing_it_wrong() calls.
		 *
		 * @since 3.1.0
		 * @since 5.1.0 Added the `$function_name`, `$message`, and `$version` parameters.
		 *
		 * @param bool   $trigger       Whether to trigger the error for _doing_it_wrong() calls. Default true.
		 * @param string $function_name The function that was called.
		 * @param string $message       A message explaining what has been done incorrectly.
		 * @param string $version       The version of WordPress where the message was added.
		 */
		if ( WP_DEBUG && apply_filters( 'doing_it_wrong_trigger_error', true, $function_name, $message, $version ) ) {
			if ( function_exists( '__' ) ) {
				if ( $version ) {
					/* translators: %s: Version number. */
					$version = sprintf( __( '(This message was added in version %s.)' ), $version );
				}

				$message .= ' ' . sprintf(
					/* translators: %s: Documentation URL. */
					__( 'Please see <a href="%s">Debugging in WordPress</a> for more information.' ),
					__( 'https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/' )
				);

				$message = sprintf(
					/* translators: Developer debugging message. 1: PHP function name, 2: Explanatory message, 3: WordPress version number. */
					__( 'Function %1$s was called <strong>incorrectly</strong>. %2$s %3$s' ),
					$function_name,
					$message,
					$version
				);
			} else {
				if ( $version ) {
					$version = sprintf( '(This message was added in version %s.)', $version );
				}

				$message .= sprintf(
					' Please see <a href="%s">Debugging in WordPress</a> for more information.',
					'https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/'
				);

				$message = sprintf(
					'Function %1$s was called <strong>incorrectly</strong>. %2$s %3$s',
					$function_name,
					$message,
					$version
				);
			}

			WP_Functions_Functions::wp_trigger_error( '', $message );
		}
	}

	/** @see wp_trigger_error() */
	public static function wp_trigger_error( $function_name, $message, $error_level = E_USER_NOTICE, ?callable $create_exception = null ) {
		/**
		 * Always fires when the given function triggers a user-level error/warning/notice/deprecation message.
		 *
		 * Can be used to attach custom error handlers even if WP_DEBUG is not truthy.
		 *
		 * @since 7.0.0
		 *
		 * @param string $function_name The function that triggered the error.
		 * @param string $message       The message explaining the error.
		 * @param int    $error_level   The designated error type for this error.
		 */
		do_action( 'wp_trigger_error_always_run', $function_name, $message, $error_level );

		/**
		 * Filters whether to trigger an error.
		 *
		 * @since 7.0.0
		 *
		 * @param bool   $trigger       Whether to trigger the error. Default true.
		 * @param string $function_name The function that triggered the error.
		 * @param string $message       The message explaining the error.
		 * @param int    $error_level   The designated error type for this error.
		 */
		if ( ! apply_filters( 'wp_trigger_error_trigger_error', true, $function_name, $message, $error_level ) ) {
			return;
		}

		// Bail out if WP_DEBUG is not turned on.
		if ( ! WP_DEBUG ) {
			return;
		}

		/**
		 * Fires when the given function triggers a user-level error/warning/notice/deprecation message.
		 *
		 * Can be used for debug backtracking.
		 *
		 * @since 6.4.0
		 *
		 * @param string $function_name The function that triggered the error.
		 * @param string $message       The message explaining the error.
		 * @param int    $error_level   The designated error type for this error.
		 */
		do_action( 'wp_trigger_error_run', $function_name, $message, $error_level );

		if ( ! empty( $function_name ) ) {
			$message = sprintf( '%s(): %s', $function_name, $message );
		}

		$message = \wp_kses(
			$message,
			array(
				'a'      => array( 'href' => true ),
				'br'     => array(),
				'code'   => array(),
				'em'     => array(),
				'strong' => array(),
			),
			array( 'http', 'https' )
		);

		if ( E_USER_ERROR === $error_level ) {
			$create_exception ??= array( WP_Exception_Factory::class, 'create_wp_exception' );
			throw $create_exception( $message );
		}

		trigger_error( $message, $error_level );
	}

	/** @see is_lighttpd_before_150() */
	public static function is_lighttpd_before_150( &$request_server ) {
		$server_parts      = explode( '/', $request_server['SERVER_SOFTWARE'] ?? '' );
		$server_parts[1] ??= '';

		return ( 'lighttpd' === $server_parts[0] && -1 === version_compare( $server_parts[1], '1.5.0' ) );
	}

	/** @see apache_mod_loaded() */
	public static function apache_mod_loaded( &$is_apache, $mod, $default_value = false ) {
		if ( ! $is_apache ) {
			return false;
		}

		$loaded_mods = array();

		if ( function_exists( 'apache_get_modules' ) ) {
			$loaded_mods = apache_get_modules();

			if ( in_array( $mod, $loaded_mods, true ) ) {
				return true;
			}
		}

		if ( empty( $loaded_mods )
			&& function_exists( 'phpinfo' )
			&& ! str_contains( ini_get( 'disable_functions' ), 'phpinfo' )
		) {
			ob_start();
			phpinfo( INFO_MODULES );
			$phpinfo = ob_get_clean();

			if ( str_contains( $phpinfo, $mod ) ) {
				return true;
			}
		}

		return $default_value;
	}

	/** @see iis7_supports_permalinks() */
	public static function iis7_supports_permalinks( &$is_iis7, &$request_server ) {
		$supports_permalinks = false;
		if ( $is_iis7 ) {
			/* First we check if the DOMDocument class exists. If it does not exist, then we cannot
			 * easily update the xml configuration file, hence we just bail out and tell user that
			 * pretty permalinks cannot be used.
			 *
			 * Next we check if the URL Rewrite Module 1.1 is loaded and enabled for the website. When
			 * URL Rewrite 1.1 is loaded it always sets a server variable called 'IIS_UrlRewriteModule'.
			 * Lastly we make sure that PHP is running via FastCGI. This is important because if it runs
			 * via ISAPI then pretty permalinks will not work.
			 */
			$supports_permalinks = class_exists( 'DOMDocument', false ) && isset( $request_server['IIS_UrlRewriteModule'] ) && ( 'cgi-fcgi' === PHP_SAPI );
		}

		/**
		 * Filters whether IIS 7+ supports pretty permalinks.
		 *
		 * @since 2.8.0
		 *
		 * @param bool $supports_permalinks Whether IIS7 supports permalinks. Default false.
		 */
		return apply_filters( 'iis7_supports_permalinks', $supports_permalinks );
	}

	/** @see validate_file() */
	public static function validate_file( $file, $allowed_files = array() ) {
		if ( ! is_scalar( $file ) || '' === $file ) {
			return 0;
		}

		// Normalize path for Windows servers.
		$file = wp_normalize_path( $file );
		// Normalize path for $allowed_files as well so it's an apples to apples comparison.
		$allowed_files = array_map( 'wp_normalize_path', $allowed_files );

		// `../` on its own is not allowed:
		if ( '../' === $file ) {
			return 1;
		}

		// More than one occurrence of `../` is not allowed:
		if ( preg_match_all( '#\.\./#', $file, $matches, PREG_SET_ORDER ) && ( count( $matches ) > 1 ) ) {
			return 1;
		}

		// `../` which does not occur at the end of the path is not allowed:
		if ( str_contains( $file, '../' ) && '../' !== mb_substr( $file, -3, 3 ) ) {
			return 1;
		}

		// Files not in the allowed file list are not allowed:
		if ( ! empty( $allowed_files ) && ! in_array( $file, $allowed_files, true ) ) {
			return 3;
		}

		/*
		 * Absolute Windows paths are not allowed.
		 *
		 * The drive-letter test predates validate_file() itself, arriving from
		 * b2/cafelog by way of a long series of moves. It only ever matched the
		 * `X:` form, which left UNC and device paths accepted: wp_normalize_path()
		 * above has already folded backslashes to forward slashes, and it
		 * deliberately preserves a leading `//` for network shares, so those
		 * paths arrive with no colon in the second byte.
		 *
		 * Anchoring the second test to the start of the string is what keeps
		 * stream wrappers working. A registered wrapper keeps its `://` through
		 * wp_normalize_path(), placing those slashes past the second byte.
		 */
		if ( ':' === substr( $file, 1, 1 ) || str_starts_with( $file, '//' ) ) {
			return 2;
		}

		return 0;
	}

	/** @see force_ssl_admin() */
	public static function force_ssl_admin( $force = null ) {
		static $forced = false;

		if ( ! is_null( $force ) ) {
			$old_forced = $forced;
			$forced     = (bool) $force;
			return $old_forced;
		}

		return $forced;
	}

	/** @see wp_guess_url() */
	public static function wp_guess_url( &$request_server ) {
		if ( defined( 'WP_SITEURL' ) && '' !== WP_SITEURL ) {
			$url = WP_SITEURL;
		} else {
			$abspath_fix         = str_replace( '\\', '/', ABSPATH );
			$script_filename_dir = dirname( $request_server['SCRIPT_FILENAME'] );

			// The request is for the admin.
			if ( str_contains( $request_server['REQUEST_URI'], 'wp-admin' ) || str_contains( $request_server['REQUEST_URI'], 'wp-login.php' ) ) {
				$path = preg_replace( '#/(wp-admin/?.*|wp-login\.php.*)#i', '', $request_server['REQUEST_URI'] );

				// The request is for a file in ABSPATH.
			} elseif ( $script_filename_dir . '/' === $abspath_fix ) {
				// Strip off any file/query params in the path.
				$path = preg_replace( '#/[^/]*$#i', '', $request_server['PHP_SELF'] );

			} else {
				if ( str_contains( $request_server['SCRIPT_FILENAME'], $abspath_fix ) ) {
					// Request is hitting a file inside ABSPATH.
					$directory = str_replace( ABSPATH, '', $script_filename_dir );
					// Strip off the subdirectory, and any file/query params.
					$path = preg_replace( '#/' . preg_quote( $directory, '#' ) . '/[^/]*$#i', '', $request_server['REQUEST_URI'] );
				} elseif ( str_contains( $abspath_fix, $script_filename_dir ) ) {
					// Request is hitting a file above ABSPATH.
					$subdirectory = substr( $abspath_fix, strpos( $abspath_fix, $script_filename_dir ) + strlen( $script_filename_dir ) );
					// Strip off any file/query params from the path, appending the subdirectory to the installation.
					$path = preg_replace( '#/[^/]*$#i', '', $request_server['REQUEST_URI'] ) . $subdirectory;
				} else {
					$path = $request_server['REQUEST_URI'];
				}
			}

			$schema = \is_ssl() ? 'https://' : 'http://'; // set_url_scheme() is not defined yet.
			$url    = $schema . $request_server['HTTP_HOST'] . $path;
		}

		return rtrim( $url, '/' );
	}

	/** @see wp_suspend_cache_addition() */
	public static function wp_suspend_cache_addition( $suspend = null ) {
		static $_suspend = false;

		if ( is_bool( $suspend ) ) {
			$_suspend = $suspend;
		}

		return $_suspend;
	}

	/** @see wp_suspend_cache_invalidation() */
	public static function wp_suspend_cache_invalidation( &$_wp_suspend_cache_invalidation, $suspend = true ) {
		$current_suspend                = $_wp_suspend_cache_invalidation;
		$_wp_suspend_cache_invalidation = $suspend;
		return $current_suspend;
	}

	/** @see is_main_site() */
	public static function is_main_site( $site_id = null, $network_id = null ) {
		if ( ! WP_Load_Functions::is_multisite() ) {
			return true;
		}

		if ( ! $site_id ) {
			$site_id = \get_current_blog_id();
		}

		$site_id = (int) $site_id;

		return WP_Functions_Functions::get_main_site_id( $network_id ) === $site_id;
	}

	/** @see get_main_site_id() */
	public static function get_main_site_id( $network_id = null ) {
		if ( ! WP_Load_Functions::is_multisite() ) {
			return \get_current_blog_id();
		}

		$network = \get_network( $network_id );
		if ( ! $network ) {
			return 0;
		}

		return $network->site_id;
	}

	/** @see is_main_network() */
	public static function is_main_network( $network_id = null ) {
		if ( ! WP_Load_Functions::is_multisite() ) {
			return true;
		}

		if ( null === $network_id ) {
			$network_id = WP_Load_Functions::get_current_network_id();
		}

		$network_id = (int) $network_id;

		return ( WP_Functions_Functions::get_main_network_id() === $network_id );
	}

	/** @see get_main_network_id() */
	public static function get_main_network_id() {
		if ( ! WP_Load_Functions::is_multisite() ) {
			return 1;
		}

		$current_network = \get_network();

		if ( defined( 'PRIMARY_NETWORK_ID' ) ) {
			$main_network_id = PRIMARY_NETWORK_ID;
		} elseif ( isset( $current_network->id ) && 1 === (int) $current_network->id ) {
			// If the current network has an ID of 1, assume it is the main network.
			$main_network_id = 1;
		} else {
			$_networks       = WP_MS_Network_Functions::get_networks(
				array(
					'fields' => 'ids',
					'number' => 1,
				)
			);
			$main_network_id = array_shift( $_networks );
		}

		/**
		 * Filters the main network ID.
		 *
		 * @since 4.3.0
		 *
		 * @param int $main_network_id The ID of the main network.
		 */
		return (int) apply_filters( 'get_main_network_id', $main_network_id );
	}

	/** @see is_site_meta_supported() */
	public static function is_site_meta_supported( &$wpdb ) {
		if ( ! WP_Load_Functions::is_multisite() ) {
			return false;
		}

		$network_id = WP_Functions_Functions::get_main_network_id();

		$supported = \get_network_option( $network_id, 'site_meta_supported', false );
		if ( false === $supported ) {
			$supported = $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->blogmeta}'" ) ? 1 : 0;

			\update_network_option( $network_id, 'site_meta_supported', $supported );
		}

		return (bool) $supported;
	}

	/** @see wp_timezone_override_offset() */
	public static function wp_timezone_override_offset() {
		$timezone_string = \get_option( 'timezone_string' );
		if ( ! $timezone_string ) {
			return false;
		}

		$timezone_object = timezone_open( $timezone_string );
		$datetime_object = date_create();
		if ( false === $timezone_object || false === $datetime_object ) {
			return false;
		}

		return round( timezone_offset_get( $timezone_object, $datetime_object ) / HOUR_IN_SECONDS, 2 );
	}

	/** @see _wp_timezone_choice_usort_callback() */
	public static function _wp_timezone_choice_usort_callback( $a, $b ) {
		// Don't use translated versions of Etc.
		if ( 'Etc' === $a['continent'] && 'Etc' === $b['continent'] ) {
			// Make the order of these more like the old dropdown.
			if ( str_starts_with( $a['city'], 'GMT+' ) && str_starts_with( $b['city'], 'GMT+' ) ) {
				return -1 * ( strnatcasecmp( $a['city'], $b['city'] ) );
			}

			if ( 'UTC' === $a['city'] ) {
				if ( str_starts_with( $b['city'], 'GMT+' ) ) {
					return 1;
				}

				return -1;
			}

			if ( 'UTC' === $b['city'] ) {
				if ( str_starts_with( $a['city'], 'GMT+' ) ) {
					return -1;
				}

				return 1;
			}

			return strnatcasecmp( $a['city'], $b['city'] );
		}

		if ( $a['t_continent'] === $b['t_continent'] ) {
			if ( $a['t_city'] === $b['t_city'] ) {
				return strnatcasecmp( $a['t_subcity'], $b['t_subcity'] );
			}

			return strnatcasecmp( $a['t_city'], $b['t_city'] );
		} else {
			// Force Etc to the bottom of the list.
			if ( 'Etc' === $a['continent'] ) {
				return 1;
			}

			if ( 'Etc' === $b['continent'] ) {
				return -1;
			}

			return strnatcasecmp( $a['t_continent'], $b['t_continent'] );
		}
	}

	/** @see wp_timezone_choice() */
	public static function wp_timezone_choice( $selected_zone, $locale = null ) {
		static $mo_loaded = false, $locale_loaded = null;

		$continents = array( 'Africa', 'America', 'Antarctica', 'Arctic', 'Asia', 'Atlantic', 'Australia', 'Europe', 'Indian', 'Pacific' );

		// Load translations for continents and cities.
		if ( ! $mo_loaded || $locale !== $locale_loaded ) {
			$locale_loaded = $locale ? $locale : \get_locale();
			$mofile        = WP_LANG_DIR . '/continents-cities-' . $locale_loaded . '.mo';
			\unload_textdomain( 'continents-cities', true );
			\load_textdomain( 'continents-cities', $mofile, $locale_loaded );
			$mo_loaded = true;
		}

		$tz_identifiers = timezone_identifiers_list();
		$zonen          = array();

		foreach ( $tz_identifiers as $zone ) {
			$zone = explode( '/', $zone );
			if ( ! in_array( $zone[0], $continents, true ) ) {
				continue;
			}

			// This determines what gets set and translated - we don't translate Etc/* strings here, they are done later.
			$exists    = array(
				0 => ! empty( $zone[0] ),
				1 => ! empty( $zone[1] ),
				2 => ! empty( $zone[2] ),
			);
			$exists[3] = ( $exists[0] && 'Etc' !== $zone[0] );
			$exists[4] = ( $exists[1] && $exists[3] );
			$exists[5] = ( $exists[2] && $exists[3] );

			// phpcs:disable WordPress.WP.I18n.LowLevelTranslationFunction,WordPress.WP.I18n.NonSingularStringLiteralText
			$zonen[] = array(
				'continent'   => ( $exists[0] ? $zone[0] : '' ),
				'city'        => ( $exists[1] ? $zone[1] : '' ),
				'subcity'     => ( $exists[2] ? $zone[2] : '' ),
				't_continent' => ( $exists[3] ? WP_L10n_Functions::translate( str_replace( '_', ' ', $zone[0] ), 'continents-cities' ) : '' ),
				't_city'      => ( $exists[4] ? WP_L10n_Functions::translate( str_replace( '_', ' ', $zone[1] ), 'continents-cities' ) : '' ),
				't_subcity'   => ( $exists[5] ? WP_L10n_Functions::translate( str_replace( '_', ' ', $zone[2] ), 'continents-cities' ) : '' ),
			);
			// phpcs:enable
		}
		usort( $zonen, '_wp_timezone_choice_usort_callback' );

		$structure = array();

		if ( empty( $selected_zone ) ) {
			$structure[] = '<option selected="selected" value="">' . __( 'Select a city' ) . '</option>';
		}

		// If this is a deprecated, but valid, timezone string, display it at the top of the list as-is.
		if ( in_array( $selected_zone, $tz_identifiers, true ) === false
			&& in_array( $selected_zone, timezone_identifiers_list( DateTimeZone::ALL_WITH_BC ), true )
		) {
			$structure[] = '<option selected="selected" value="' . WP_Formatting_Functions::esc_attr( $selected_zone ) . '" dir="auto">' . WP_Formatting_Functions::esc_html( $selected_zone ) . '</option>';
		}

		foreach ( $zonen as $key => $zone ) {
			// Build value in an array to join later.
			$value = array( $zone['continent'] );

			if ( empty( $zone['city'] ) ) {
				// It's at the continent level (generally won't happen).
				$display = $zone['t_continent'];
			} else {
				// It's inside a continent group.

				// Continent optgroup.
				if ( ! isset( $zonen[ $key - 1 ] ) || $zonen[ $key - 1 ]['continent'] !== $zone['continent'] ) {
					$label       = $zone['t_continent'];
					$structure[] = '<optgroup label="' . WP_Formatting_Functions::esc_attr( $label ) . '" dir="auto">';
				}

				// Add the city to the value.
				$value[] = $zone['city'];

				$display = $zone['t_city'];
				if ( ! empty( $zone['subcity'] ) ) {
					// Add the subcity to the value.
					$value[]  = $zone['subcity'];
					$display .= ' - ' . $zone['t_subcity'];
				}
			}

			// Build the value.
			$value    = implode( '/', $value );
			$selected = '';
			if ( $value === $selected_zone ) {
				$selected = 'selected="selected" ';
			}
			$structure[] = '<option ' . $selected . 'value="' . WP_Formatting_Functions::esc_attr( $value ) . '" dir="auto">' . WP_Formatting_Functions::esc_html( $display ) . '</option>';

			// Close continent optgroup.
			if ( ! empty( $zone['city'] ) && ( ! isset( $zonen[ $key + 1 ] ) || $zonen[ $key + 1 ]['continent'] !== $zone['continent'] ) ) {
				$structure[] = '</optgroup>';
			}
		}

		// Do UTC.
		$structure[] = '<optgroup label="' . esc_attr__( 'UTC' ) . '" dir="auto">';
		$selected    = '';
		if ( 'UTC' === $selected_zone ) {
			$selected = 'selected="selected" ';
		}
		$structure[] = '<option ' . $selected . 'value="' . WP_Formatting_Functions::esc_attr( 'UTC' ) . '" dir="auto">' . __( 'UTC' ) . '</option>';
		$structure[] = '</optgroup>';

		// Do manual UTC offsets.
		$structure[]  = '<optgroup label="' . esc_attr__( 'Manual Offsets' ) . '" dir="auto">';
		$offset_range = array(
			-12,
			-11.5,
			-11,
			-10.5,
			-10,
			-9.5,
			-9,
			-8.5,
			-8,
			-7.5,
			-7,
			-6.5,
			-6,
			-5.5,
			-5,
			-4.5,
			-4,
			-3.5,
			-3,
			-2.5,
			-2,
			-1.5,
			-1,
			-0.5,
			0,
			0.5,
			1,
			1.5,
			2,
			2.5,
			3,
			3.5,
			4,
			4.5,
			5,
			5.5,
			5.75,
			6,
			6.5,
			7,
			7.5,
			8,
			8.5,
			8.75,
			9,
			9.5,
			10,
			10.5,
			11,
			11.5,
			12,
			12.75,
			13,
			13.75,
			14,
		);
		foreach ( $offset_range as $offset ) {
			if ( 0 <= $offset ) {
				$offset_name = '+' . $offset;
			} else {
				$offset_name = (string) $offset;
			}

			$offset_value = $offset_name;
			$offset_name  = str_replace( array( '.25', '.5', '.75' ), array( ':15', ':30', ':45' ), $offset_name );
			$offset_name  = 'UTC' . $offset_name;
			$offset_value = 'UTC' . $offset_value;
			$selected     = '';
			if ( $offset_value === $selected_zone ) {
				$selected = 'selected="selected" ';
			}
			$structure[] = '<option ' . $selected . 'value="' . WP_Formatting_Functions::esc_attr( $offset_value ) . '" dir="auto">' . WP_Formatting_Functions::esc_html( $offset_name ) . '</option>';
		}
		$structure[] = '</optgroup>';

		return implode( "\n", $structure );
	}

	/** @see _cleanup_header_comment() */
	public static function _cleanup_header_comment( $str ) {
		return trim( preg_replace( '/\s*(?:\*\/|\?>).*/', '', $str ) );
	}

	/** @see wp_scheduled_delete() */
	public static function wp_scheduled_delete( &$wpdb ) {
		$delete_timestamp = time() - ( DAY_IN_SECONDS * EMPTY_TRASH_DAYS );

		$posts_to_delete = $wpdb->get_results( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_wp_trash_meta_time' AND meta_value < %d", $delete_timestamp ), ARRAY_A );

		foreach ( (array) $posts_to_delete as $post ) {
			$post_id = (int) $post['post_id'];
			if ( ! $post_id ) {
				continue;
			}

			$del_post = \get_post( $post_id );

			if ( ! $del_post || 'trash' !== $del_post->post_status ) {
				WP_Post_Functions::delete_post_meta( $post_id, '_wp_trash_meta_status' );
				WP_Post_Functions::delete_post_meta( $post_id, '_wp_trash_meta_time' );
			} else {
				\wp_delete_post( $post_id );
			}
		}

		$comments_to_delete = $wpdb->get_results( $wpdb->prepare( "SELECT comment_id FROM $wpdb->commentmeta WHERE meta_key = '_wp_trash_meta_time' AND meta_value < %d", $delete_timestamp ), ARRAY_A );

		foreach ( (array) $comments_to_delete as $comment ) {
			$comment_id = (int) $comment['comment_id'];
			if ( ! $comment_id ) {
				continue;
			}

			$del_comment = \get_comment( $comment_id );

			if ( ! $del_comment || 'trash' !== $del_comment->comment_approved ) {
				WP_Comment_Functions::delete_comment_meta( $comment_id, '_wp_trash_meta_time' );
				WP_Comment_Functions::delete_comment_meta( $comment_id, '_wp_trash_meta_status' );
			} else {
				\wp_delete_comment( $del_comment );
			}
		}
	}

	/** @see get_file_data() */
	public static function get_file_data( $file, $default_headers, $context = '' ) {
		// Pull only the first 8 KB of the file in.
		$file_data = file_get_contents( $file, false, null, 0, 8 * KB_IN_BYTES );

		if ( false === $file_data ) {
			$file_data = '';
		}

		// Make sure we catch CR-only line endings.
		$file_data = str_replace( "\r", "\n", $file_data );

		/**
		 * Filters extra file headers by context.
		 *
		 * The dynamic portion of the hook name, `$context`, refers to
		 * the context where extra headers might be loaded.
		 *
		 * @since 2.9.0
		 *
		 * @param array $extra_context_headers Empty array by default.
		 */
		$extra_headers = $context ? apply_filters( "extra_{$context}_headers", array() ) : array();
		if ( $extra_headers ) {
			$extra_headers = array_combine( $extra_headers, $extra_headers ); // Keys equal values.
			$all_headers   = array_merge( $extra_headers, (array) $default_headers );
		} else {
			$all_headers = $default_headers;
		}

		foreach ( $all_headers as $field => $regex ) {
			if ( preg_match( '/^(?:[ \t]*<\?(?:php)?)?[ \t\/*#@]*' . preg_quote( $regex, '/' ) . ':(.*)$/mi', $file_data, $match ) && $match[1] ) {
				$all_headers[ $field ] = WP_Functions_Functions::_cleanup_header_comment( $match[1] );
			} else {
				$all_headers[ $field ] = '';
			}
		}

		return $all_headers;
	}

	/** @see __return_true() */
	public static function __return_true() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionDoubleUnderscore,PHPCompatibility.FunctionNameRestrictions.ReservedFunctionNames.FunctionDoubleUnderscore
		return true;
	}

	/** @see __return_false() */
	public static function __return_false() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionDoubleUnderscore,PHPCompatibility.FunctionNameRestrictions.ReservedFunctionNames.FunctionDoubleUnderscore
		return false;
	}

	/** @see __return_zero() */
	public static function __return_zero() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionDoubleUnderscore,PHPCompatibility.FunctionNameRestrictions.ReservedFunctionNames.FunctionDoubleUnderscore
		return 0;
	}

	/** @see __return_empty_array() */
	public static function __return_empty_array() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionDoubleUnderscore,PHPCompatibility.FunctionNameRestrictions.ReservedFunctionNames.FunctionDoubleUnderscore
		return array();
	}

	/** @see __return_null() */
	public static function __return_null() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionDoubleUnderscore,PHPCompatibility.FunctionNameRestrictions.ReservedFunctionNames.FunctionDoubleUnderscore
		return null;
	}

	/** @see __return_empty_string() */
	public static function __return_empty_string() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionDoubleUnderscore,PHPCompatibility.FunctionNameRestrictions.ReservedFunctionNames.FunctionDoubleUnderscore
		return '';
	}

	/** @see send_nosniff_header() */
	public static function send_nosniff_header() {
		header( 'X-Content-Type-Options: nosniff' );
	}

	/** @see _wp_mysql_week() */
	public static function _wp_mysql_week( $column ) {
		$start_of_week = (int) \get_option( 'start_of_week' );
		switch ( $start_of_week ) {
			case 1:
				return "WEEK( $column, 1 )";
			case 2:
			case 3:
			case 4:
			case 5:
			case 6:
				return "WEEK( DATE_SUB( $column, INTERVAL $start_of_week DAY ), 0 )";
			case 0:
			default:
				return "WEEK( $column, 0 )";
		}
	}

	/** @see wp_find_hierarchy_loop() */
	public static function wp_find_hierarchy_loop( $callback, $start, $start_parent, $callback_args = array() ) {
		$override = is_null( $start_parent ) ? array() : array( $start => $start_parent );

		$arbitrary_loop_member = WP_Functions_Functions::wp_find_hierarchy_loop_tortoise_hare( $callback, $start, $override, $callback_args );
		if ( ! $arbitrary_loop_member ) {
			return array();
		}

		return WP_Functions_Functions::wp_find_hierarchy_loop_tortoise_hare( $callback, $arbitrary_loop_member, $override, $callback_args, true );
	}

	/** @see wp_find_hierarchy_loop_tortoise_hare() */
	public static function wp_find_hierarchy_loop_tortoise_hare( $callback, $start, $override = array(), $callback_args = array(), $_return_loop = false ) {
		$tortoise        = $start;
		$hare            = $start;
		$evanescent_hare = $start;
		$return          = array();

		// Set evanescent_hare to one past hare. Increment hare two steps.
		while (
			$tortoise
		&&
			( $evanescent_hare = $override[ $hare ] ?? call_user_func_array( $callback, array_merge( array( $hare ), $callback_args ) ) )
		&&
			( $hare = $override[ $evanescent_hare ] ?? call_user_func_array( $callback, array_merge( array( $evanescent_hare ), $callback_args ) ) )
		) {
			if ( $_return_loop ) {
				$return[ $tortoise ]        = true;
				$return[ $evanescent_hare ] = true;
				$return[ $hare ]            = true;
			}

			// Tortoise got lapped - must be a loop.
			if ( $tortoise === $evanescent_hare || $tortoise === $hare ) {
				return $_return_loop ? $return : $tortoise;
			}

			// Increment tortoise by one step.
			$tortoise = $override[ $tortoise ] ?? call_user_func_array( $callback, array_merge( array( $tortoise ), $callback_args ) );
		}

		return false;
	}

	/** @see send_frame_options_header() */
	public static function send_frame_options_header() {
		if ( ! headers_sent() ) {
			header( 'X-Frame-Options: SAMEORIGIN' );
			header( "Content-Security-Policy: frame-ancestors 'self';" );
		}
	}

	/** @see wp_admin_headers() */
	public static function wp_admin_headers() {
		$policy = 'strict-origin-when-cross-origin';

		/**
		 * Filters the admin referrer policy header value.
		 *
		 * @since 4.9.0
		 * @since 4.9.5 The default value was changed to 'strict-origin-when-cross-origin'.
		 *
		 * @link https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Referrer-Policy
		 *
		 * @param string $policy The admin referrer policy header value. Default 'strict-origin-when-cross-origin'.
		 */
		$policy = apply_filters( 'admin_referrer_policy', $policy );

		header( sprintf( 'Referrer-Policy: %s', $policy ) );
	}

	/** @see wp_allowed_protocols() */
	public static function wp_allowed_protocols() {
		static $protocols = array();

		if ( empty( $protocols ) ) {
			$protocols = array( 'http', 'https', 'ftp', 'ftps', 'mailto', 'news', 'irc', 'irc6', 'ircs', 'gopher', 'nntp', 'feed', 'telnet', 'mms', 'rtsp', 'sms', 'svn', 'tel', 'fax', 'xmpp', 'webcal', 'urn' );
		}

		if ( ! \did_action( 'wp_loaded' ) ) {
			/**
			 * Filters the list of protocols allowed in HTML attributes.
			 *
			 * @since 3.0.0
			 *
			 * @param string[] $protocols Array of allowed protocols e.g. 'http', 'ftp', 'tel', and more.
			 */
			$protocols = array_unique( (array) apply_filters( 'kses_allowed_protocols', $protocols ) );
		}

		return $protocols;
	}

	/** @see _get_non_cached_ids() */
	public static function _get_non_cached_ids( $object_ids, $cache_group ) {
		$object_ids = array_filter( $object_ids, '_validate_cache_id' );
		$object_ids = array_unique( array_map( 'intval', $object_ids ), SORT_NUMERIC );

		if ( empty( $object_ids ) ) {
			return array();
		}

		$non_cached_ids = array();
		$cache_values   = wp_cache_get_multiple( $object_ids, $cache_group );

		foreach ( $cache_values as $id => $value ) {
			if ( false === $value ) {
				$non_cached_ids[] = (int) $id;
			}
		}

		return $non_cached_ids;
	}

	/** @see _validate_cache_id() */
	public static function _validate_cache_id( $object_id ) {
		/*
		 * filter_var() could be used here, but the `filter` PHP extension
		 * is considered optional and may not be available.
		 */
		if ( is_int( $object_id )
			|| ( is_string( $object_id ) && (string) (int) $object_id === $object_id ) ) {
			return true;
		}

		/* translators: %s: The type of the given object ID. */
		$message = sprintf( __( 'Object ID must be an integer, %s given.' ), gettype( $object_id ) );
		WP_Functions_Functions::_doing_it_wrong( '_get_non_cached_ids', $message, '6.3.0' );

		return false;
	}

	/** @see _device_can_upload() */
	public static function _device_can_upload( &$request_server ) {
		if ( ! \wp_is_mobile() ) {
			return true;
		}

		$ua = $request_server['HTTP_USER_AGENT'];

		if ( str_contains( $ua, 'iPhone' )
			|| str_contains( $ua, 'iPad' )
			|| str_contains( $ua, 'iPod' ) ) {
				return preg_match( '#OS ([\d_]+) like Mac OS X#', $ua, $version ) && version_compare( $version[1], '6', '>=' );
		}

		return true;
	}

	/** @see wp_is_stream() */
	public static function wp_is_stream( $path ) {
		$scheme_separator = strpos( $path, '://' );

		if ( false === $scheme_separator ) {
			// $path isn't a stream.
			return false;
		}

		$stream = substr( $path, 0, $scheme_separator );

		return in_array( $stream, stream_get_wrappers(), true );
	}

	/** @see wp_checkdate() */
	public static function wp_checkdate( $month, $day, $year, $source_date ) {
		$checkdate = false;
		if ( is_numeric( $month ) && is_numeric( $day ) && is_numeric( $year ) ) {
			$checkdate = checkdate( (int) $month, (int) $day, (int) $year );
		}

		/**
		 * Filters whether the given date is valid for the Gregorian calendar.
		 *
		 * @since 3.5.0
		 *
		 * @param bool   $checkdate   Whether the given date is valid.
		 * @param string $source_date Date to check.
		 */
		return apply_filters( 'wp_checkdate', $checkdate, $source_date );
	}

	/** @see wp_auth_check_load() */
	public static function wp_auth_check_load() {
		if ( ! \is_admin() && ! is_user_logged_in() ) {
			return;
		}

		if ( defined( 'IFRAME_REQUEST' ) ) {
			return;
		}

		$screen = \get_current_screen();
		$hidden = array( 'update', 'update-network', 'update-core', 'update-core-network', 'upgrade', 'upgrade-network', 'network' );
		$show   = ! in_array( $screen->id, $hidden, true );

		/**
		 * Filters whether to load the authentication check.
		 *
		 * Returning a falsey value from the filter will effectively short-circuit
		 * loading the authentication check.
		 *
		 * @since 3.6.0
		 *
		 * @param bool      $show   Whether to load the authentication check.
		 * @param WP_Screen $screen The current screen object.
		 */
		if ( apply_filters( 'wp_auth_check_load', $show, $screen ) ) {
			// Prefetched from the login screen by wp_prefetch_admin_assets(), which needs updating if this changes.
			WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'wp-auth-check' );
			WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'wp-auth-check' );

			WP_Plugin_Functions::add_action( 'admin_print_footer_scripts', 'wp_auth_check_html', 5 );
			WP_Plugin_Functions::add_action( 'wp_print_footer_scripts', 'wp_auth_check_html', 5 );
		}
	}

	/** @see wp_auth_check() */
	public static function wp_auth_check( &$wp_dependency_login_grace_period, $response ) {
		$response['wp-auth-check'] = is_user_logged_in() && empty( $wp_dependency_login_grace_period );
		return $response;
	}

	/** @see get_tag_regex() */
	public static function get_tag_regex( $tag ) {
		if ( empty( $tag ) ) {
			return '';
		}
		return sprintf( '<%1$s[^<]*?(?:>[\s\S]*?<\/%1$s>|\s*\/>)', WP_Formatting_Functions::tag_escape( $tag ) );
	}

	/** @see is_utf8_charset() */
	public static function is_utf8_charset( $blog_charset = null ) {
		return _is_utf8_charset( $blog_charset ?? \get_option( 'blog_charset' ) );
	}

	/** @see _canonical_charset() */
	public static function _canonical_charset( $charset ) {
		if ( WP_Functions_Functions::is_utf8_charset( $charset ) ) {
			return 'UTF-8';
		}

		/*
		 * Normalize the ISO-8859-1 family of languages.
		 *
		 * This is not required for htmlspecialchars(), as it properly recognizes all of
		 * the input character sets that here are transformed into "ISO-8859-1".
		 *
		 * @todo Should this entire check be removed since it's not required for the stated purpose?
		 * @todo Should WordPress transform other potential charset equivalents, such as "latin1"?
		 */
		if (
			( 0 === strcasecmp( 'iso-8859-1', $charset ) ) ||
			( 0 === strcasecmp( 'iso8859-1', $charset ) )
		) {
			return 'ISO-8859-1';
		}

		return $charset;
	}

	/** @see mbstring_binary_safe_encoding() */
	public static function mbstring_binary_safe_encoding( $reset = false ) {
		static $encodings  = array();
		static $overloaded = null;

		if ( is_null( $overloaded ) ) {
			if ( function_exists( 'mb_internal_encoding' )
				&& ( (int) ini_get( 'mbstring.func_overload' ) & 2 ) // phpcs:ignore PHPCompatibility.IniDirectives.RemovedIniDirectives.mbstring_func_overloadDeprecated
			) {
				$overloaded = true;
			} else {
				$overloaded = false;
			}
		}

		if ( false === $overloaded ) {
			return;
		}

		if ( ! $reset ) {
			$encoding = mb_internal_encoding();
			array_push( $encodings, $encoding );
			mb_internal_encoding( 'ISO-8859-1' );
		}

		if ( $reset && $encodings ) {
			$encoding = array_pop( $encodings );
			mb_internal_encoding( $encoding );
		}
	}

	/** @see reset_mbstring_encoding() */
	public static function reset_mbstring_encoding() {
		WP_Functions_Functions::mbstring_binary_safe_encoding( true );
	}

	/** @see wp_validate_boolean() */
	public static function wp_validate_boolean( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_string( $value ) && 'false' === strtolower( $value ) ) {
			return false;
		}

		return (bool) $value;
	}

	/** @see wp_delete_file() */
	public static function wp_delete_file( $file ) {
		/**
		 * Filters the path of the file to delete.
		 *
		 * @since 2.1.0
		 *
		 * @param string $file Path to the file to delete.
		 */
		$delete = apply_filters( 'wp_delete_file', $file );

		if ( ! empty( $delete ) ) {
			return @unlink( $delete );
		}

		return false;
	}

	/** @see wp_delete_file_from_directory() */
	public static function wp_delete_file_from_directory( $file, $directory ) {
		if ( WP_Functions_Functions::wp_is_stream( $file ) ) {
			$real_file      = $file;
			$real_directory = $directory;
		} else {
			$real_file      = realpath( wp_normalize_path( $file ) );
			$real_directory = realpath( wp_normalize_path( $directory ) );
		}

		if ( false !== $real_file ) {
			$real_file = wp_normalize_path( $real_file );
		}

		if ( false !== $real_directory ) {
			$real_directory = wp_normalize_path( $real_directory );
		}

		if ( false === $real_file || false === $real_directory || ! str_starts_with( $real_file, WP_Formatting_Functions::trailingslashit( $real_directory ) ) ) {
			return false;
		}

		return WP_Functions_Functions::wp_delete_file( $file );
	}

	/** @see mysql_to_rfc3339() */
	public static function mysql_to_rfc3339( $date_string ) {
		return WP_Functions_Functions::mysql2date( 'Y-m-d\TH:i:s', $date_string, false );
	}

	/** @see wp_raise_memory_limit() */
	public static function wp_raise_memory_limit( $context = 'admin' ) {
		// Exit early if the limit cannot be changed.
		if ( false === WP_Load_Functions::wp_is_ini_value_changeable( 'memory_limit' ) ) {
			return false;
		}

		$current_limit     = ini_get( 'memory_limit' );
		$current_limit_int = WP_Load_Functions::wp_convert_hr_to_bytes( $current_limit );

		if ( -1 === $current_limit_int ) {
			return false;
		}

		$wp_max_limit     = WP_MAX_MEMORY_LIMIT;
		$wp_max_limit_int = WP_Load_Functions::wp_convert_hr_to_bytes( $wp_max_limit );
		$filtered_limit   = $wp_max_limit;

		switch ( $context ) {
			case 'admin':
				/**
				 * Filters the maximum memory limit available for administration screens.
				 *
				 * This only applies to administrators, who may require more memory for tasks
				 * like updates. Memory limits when processing images (uploaded or edited by
				 * users of any role) are handled separately.
				 *
				 * The `WP_MAX_MEMORY_LIMIT` constant specifically defines the maximum memory
				 * limit available when in the administration back end. The default is 256M
				 * (256 megabytes of memory) or the original `memory_limit` php.ini value if
				 * this is higher.
				 *
				 * @since 3.0.0
				 * @since 4.6.0 The default now takes the original `memory_limit` into account.
				 *
				 * @param int|string $filtered_limit The maximum WordPress memory limit. Accepts an integer
				 *                                   (bytes), or a shorthand string notation, such as '256M'.
				 */
				$filtered_limit = apply_filters( 'admin_memory_limit', $filtered_limit );
				break;

			case 'image':
				/**
				 * Filters the memory limit allocated for image manipulation.
				 *
				 * @since 3.5.0
				 * @since 4.6.0 The default now takes the original `memory_limit` into account.
				 *
				 * @param int|string $filtered_limit Maximum memory limit to allocate for image processing.
				 *                                   Default `WP_MAX_MEMORY_LIMIT` or the original
				 *                                   php.ini `memory_limit`, whichever is higher.
				 *                                   Accepts an integer (bytes), or a shorthand string
				 *                                   notation, such as '256M'.
				 */
				$filtered_limit = apply_filters( 'image_memory_limit', $filtered_limit );
				break;

			case 'cron':
				/**
				 * Filters the memory limit allocated for WP-Cron event processing.
				 *
				 * @since 6.3.0
				 *
				 * @param int|string $filtered_limit Maximum memory limit to allocate for WP-Cron.
				 *                                   Default `WP_MAX_MEMORY_LIMIT` or the original
				 *                                   php.ini `memory_limit`, whichever is higher.
				 *                                   Accepts an integer (bytes), or a shorthand string
				 *                                   notation, such as '256M'.
				 */
				$filtered_limit = apply_filters( 'cron_memory_limit', $filtered_limit );
				break;

			default:
				/**
				 * Filters the memory limit allocated for an arbitrary context.
				 *
				 * The dynamic portion of the hook name, `$context`, refers to an arbitrary
				 * context passed on calling the function. This allows for plugins to define
				 * their own contexts for raising the memory limit.
				 *
				 * @since 4.6.0
				 *
				 * @param int|string $filtered_limit Maximum memory limit to allocate for this context.
				 *                                   Default WP_MAX_MEMORY_LIMIT` or the original php.ini `memory_limit`,
				 *                                   whichever is higher. Accepts an integer (bytes), or a
				 *                                   shorthand string notation, such as '256M'.
				 */
				$filtered_limit = apply_filters( "{$context}_memory_limit", $filtered_limit );
				break;
		}

		$filtered_limit_int = WP_Load_Functions::wp_convert_hr_to_bytes( $filtered_limit );

		if ( -1 === $filtered_limit_int || ( $filtered_limit_int > $wp_max_limit_int && $filtered_limit_int > $current_limit_int ) ) {
			if ( false !== ini_set( 'memory_limit', $filtered_limit ) ) {
				return $filtered_limit;
			} else {
				return false;
			}
		} elseif ( -1 === $wp_max_limit_int || $wp_max_limit_int > $current_limit_int ) {
			if ( false !== ini_set( 'memory_limit', $wp_max_limit ) ) {
				return $wp_max_limit;
			} else {
				return false;
			}
		}

		return false;
	}

	/** @see wp_generate_uuid4() */
	public static function wp_generate_uuid4() {
		static $backup_randomizer = false;
		$randomizer               = function_exists( 'wp_rand' ) ? 'wp_rand' : $backup_randomizer;

		if ( false === $randomizer ) {
			try {
				random_int( 0, 15705 );
				$backup_randomizer = 'random_int';
			} catch ( Exception $e ) {
				$backup_randomizer = 'mt_rand';
			}
			$randomizer = $backup_randomizer;
		}

		/** @var lowercase-string&non-falsy-string $uuid The %x conversion only produces lowercase hex digits. */
		$uuid = sprintf(
			'%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
			$randomizer( 0, 0xffff ),
			$randomizer( 0, 0xffff ),
			$randomizer( 0, 0xffff ),
			$randomizer( 0, 0x0fff ) | 0x4000,
			$randomizer( 0, 0x3fff ) | 0x8000,
			$randomizer( 0, 0xffff ),
			$randomizer( 0, 0xffff ),
			$randomizer( 0, 0xffff )
		);

		return $uuid;
	}

	/** @see wp_is_uuid() */
	public static function wp_is_uuid( $uuid, $version = null ) {

		if ( ! is_string( $uuid ) ) {
			return false;
		}

		if ( is_numeric( $version ) ) {
			if ( 4 !== (int) $version ) {
				WP_Functions_Functions::_doing_it_wrong( 'wp_is_uuid', __( 'Only UUID V4 is supported at this time.' ), '4.9.0' );
				return false;
			}
			$regex = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';
		} else {
			$regex = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';
		}

		return (bool) preg_match( $regex, $uuid );
	}

	/** @see wp_unique_id() */
	public static function wp_unique_id( $prefix = '' ) {
		static $id_counter = 0;
		return $prefix . (string) ++$id_counter;
	}

	/** @see wp_unique_prefixed_id() */
	public static function wp_unique_prefixed_id( $prefix = '' ) {
		static $id_counters = array();

		if ( ! is_string( $prefix ) ) {
			WP_Functions_Functions::wp_trigger_error(
				'wp_unique_prefixed_id',
				sprintf( 'The prefix must be a string. "%s" data type given.', gettype( $prefix ) )
			);
			$prefix = '';
		}

		if ( ! isset( $id_counters[ $prefix ] ) ) {
			$id_counters[ $prefix ] = 0;
		}

		$id = ++$id_counters[ $prefix ];

		return $prefix . (string) $id;
	}

	/** @see wp_unique_id_from_values() */
	public static function wp_unique_id_from_values( array $data, string $prefix = '' ): string {
		if ( empty( $data ) ) {
			WP_Functions_Functions::_doing_it_wrong(
				'wp_unique_id_from_values',
				sprintf(
					/* translators: %s: The parameter name. */
					__( 'The %s parameter must not be empty.' ),
					'$data'
				),
				'6.8.0'
			);
		}

		$serialized = WP_Functions_Functions::wp_json_encode( $data );
		$hash       = substr( md5( $serialized ), 0, 8 );

		return $prefix . $hash;
	}

	/** @see wp_cache_get_last_changed() */
	public static function wp_cache_get_last_changed( $group ) {
		$last_changed = wp_cache_get( 'last_changed', $group );

		if ( $last_changed ) {
			return $last_changed;
		}

		return WP_Functions_Functions::wp_cache_set_last_changed( $group );
	}

	/** @see wp_cache_set_last_changed() */
	public static function wp_cache_set_last_changed( $group ) {
		$previous_time = wp_cache_get( 'last_changed', $group );

		$time = microtime();

		wp_cache_set( 'last_changed', $time, $group );

		/**
		 * Fires after a cache group `last_changed` time is updated.
		 * This may occur multiple times per page load and registered
		 * actions must be performant.
		 *
		 * @since 6.3.0
		 *
		 * @param string       $group         The cache group name.
		 * @param string       $time          The new last changed time (msec sec).
		 * @param string|false $previous_time The previous last changed time. False if not previously set.
		 */
		do_action( 'wp_cache_set_last_changed', $group, $time, $previous_time );

		return $time;
	}

	/** @see wp_site_admin_email_change_notification() */
	public static function wp_site_admin_email_change_notification( $old_email, $new_email, $option_name ) {
		$send = true;

		// Don't send the notification for an empty email address or the default 'admin_email' value.
		if ( empty( $old_email ) || 'you@example.com' === $old_email ) {
			$send = false;
		}

		/**
		 * Filters whether to send the site admin email change notification email.
		 *
		 * @since 4.9.0
		 *
		 * @param bool   $send      Whether to send the email notification.
		 * @param string $old_email The old site admin email address.
		 * @param string $new_email The new site admin email address.
		 */
		$send = apply_filters( 'send_site_admin_email_change_email', $send, $old_email, $new_email );

		if ( ! $send ) {
			return;
		}

		/* translators: Do not translate OLD_EMAIL, NEW_EMAIL, SITENAME, SITEURL: those are placeholders. */
		$email_change_text = __(
			'Hi,

This notice confirms that the admin email address was changed on ###SITENAME###.

The new admin email address is ###NEW_EMAIL###.

This email has been sent to ###OLD_EMAIL###

Regards,
All at ###SITENAME###
###SITEURL###'
		);

		$email_change_email = array(
			'to'      => $old_email,
			/* translators: Site admin email change notification email subject. %s: Site title. */
			'subject' => __( '[%s] Admin Email Changed' ),
			'message' => $email_change_text,
			'headers' => '',
		);

		// Get site name.
		$site_name = WP_Formatting_Functions::wp_specialchars_decode( \get_option( 'blogname' ), ENT_QUOTES );

		/**
		 * Filters the contents of the email notification sent when the site admin email address is changed.
		 *
		 * @since 4.9.0
		 *
		 * @param array  $email_change_email {
		 *     Used to build wp_mail().
		 *
		 *     @type string $to      The intended recipient.
		 *     @type string $subject The subject of the email.
		 *     @type string $message The content of the email.
		 *         The following strings have a special meaning and will get replaced dynamically:
		 *          - `###OLD_EMAIL###` The old site admin email address.
		 *          - `###NEW_EMAIL###` The new site admin email address.
		 *          - `###SITENAME###`  The name of the site.
		 *          - `###SITEURL###`   The URL to the site.
		 *     @type string $headers Headers.
		 * }
		 * @param string $old_email          The old site admin email address.
		 * @param string $new_email          The new site admin email address.
		 */
		$email_change_email = apply_filters( 'site_admin_email_change_email', $email_change_email, $old_email, $new_email );

		$email_change_email['message'] = str_replace( '###OLD_EMAIL###', $old_email, $email_change_email['message'] );
		$email_change_email['message'] = str_replace( '###NEW_EMAIL###', $new_email, $email_change_email['message'] );
		$email_change_email['message'] = str_replace( '###SITENAME###', $site_name, $email_change_email['message'] );
		$email_change_email['message'] = str_replace( '###SITEURL###', WP_Link_Template_Functions::home_url(), $email_change_email['message'] );

		wp_mail(
			$email_change_email['to'],
			sprintf(
				$email_change_email['subject'],
				$site_name
			),
			$email_change_email['message'],
			$email_change_email['headers']
		);
	}

	/** @see wp_privacy_anonymize_ip() */
	public static function wp_privacy_anonymize_ip( $ip_addr, $ipv6_fallback = false ) {
		if ( empty( $ip_addr ) ) {
			return '0.0.0.0';
		}

		// Detect what kind of IP address this is.
		$ip_prefix = '';
		$is_ipv6   = substr_count( $ip_addr, ':' ) > 1;
		$is_ipv4   = ( 3 === substr_count( $ip_addr, '.' ) );

		if ( $is_ipv6 && $is_ipv4 ) {
			// IPv6 compatibility mode, temporarily strip the IPv6 part, and treat it like IPv4.
			$ip_prefix = '::ffff:';
			$ip_addr   = preg_replace( '/^\[?[0-9a-f:]*:/i', '', $ip_addr );
			$ip_addr   = str_replace( ']', '', $ip_addr );
			$is_ipv6   = false;
		}

		if ( $is_ipv6 ) {
			// IPv6 addresses will always be enclosed in [] if there's a port.
			$left_bracket  = strpos( $ip_addr, '[' );
			$right_bracket = strpos( $ip_addr, ']' );
			$percent       = strpos( $ip_addr, '%' );
			$netmask       = 'ffff:ffff:ffff:ffff:0000:0000:0000:0000';

			// Strip the port (and [] from IPv6 addresses), if they exist.
			if ( false !== $left_bracket && false !== $right_bracket ) {
				$ip_addr = substr( $ip_addr, $left_bracket + 1, $right_bracket - $left_bracket - 1 );
			} elseif ( false !== $left_bracket || false !== $right_bracket ) {
				// The IP has one bracket, but not both, so it's malformed.
				return '::';
			}

			// Strip the reachability scope.
			if ( false !== $percent ) {
				$ip_addr = substr( $ip_addr, 0, $percent );
			}

			// No invalid characters should be left.
			if ( preg_match( '/[^0-9a-f:]/i', $ip_addr ) ) {
				return '::';
			}

			// Partially anonymize the IP by reducing it to the corresponding network ID.
			if ( function_exists( 'inet_pton' ) && function_exists( 'inet_ntop' ) ) {
				$ip_addr = inet_ntop( inet_pton( $ip_addr ) & inet_pton( $netmask ) );
				if ( false === $ip_addr ) {
					return '::';
				}
			} elseif ( ! $ipv6_fallback ) {
				return '::';
			}
		} elseif ( $is_ipv4 ) {
			// Strip any port and partially anonymize the IP.
			$last_octet_position = strrpos( $ip_addr, '.' );
			$ip_addr             = substr( $ip_addr, 0, $last_octet_position ) . '.0';
		} else {
			return '0.0.0.0';
		}

		// Restore the IPv6 prefix to compatibility mode addresses.
		return $ip_prefix . $ip_addr;
	}

	/** @see wp_privacy_anonymize_data() */
	public static function wp_privacy_anonymize_data( $type, $data = '' ) {

		switch ( $type ) {
			case 'email':
				$anonymous = 'deleted@site.invalid';
				break;
			case 'url':
				$anonymous = 'https://site.invalid';
				break;
			case 'ip':
				$anonymous = WP_Functions_Functions::wp_privacy_anonymize_ip( $data );
				break;
			case 'date':
				$anonymous = '0000-00-00 00:00:00';
				break;
			case 'text':
				/* translators: Deleted text. */
				$anonymous = __( '[deleted]' );
				break;
			case 'longtext':
				/* translators: Deleted long text. */
				$anonymous = __( 'This content was deleted by the author.' );
				break;
			default:
				$anonymous = '';
				break;
		}

		/**
		 * Filters the anonymous data for each type.
		 *
		 * @since 4.9.6
		 *
		 * @param string $anonymous Anonymized data.
		 * @param string $type      Type of the data.
		 * @param string $data      Original data.
		 */
		return apply_filters( 'wp_privacy_anonymize_data', $anonymous, $type, $data );
	}

	/** @see wp_privacy_exports_dir() */
	public static function wp_privacy_exports_dir() {
		$upload_dir  = WP_Functions_Functions::wp_upload_dir();
		$exports_dir = WP_Formatting_Functions::trailingslashit( $upload_dir['basedir'] ) . 'wp-personal-data-exports/';

		/**
		 * Filters the directory used to store personal data export files.
		 *
		 * @since 4.9.6
		 * @since 5.5.0 Exports now use relative paths, so changes to the directory
		 *              via this filter should be reflected on the server.
		 *
		 * @param string $exports_dir Exports directory.
		 */
		return apply_filters( 'wp_privacy_exports_dir', $exports_dir );
	}

	/** @see wp_privacy_exports_url() */
	public static function wp_privacy_exports_url() {
		$upload_dir  = WP_Functions_Functions::wp_upload_dir();
		$exports_url = WP_Formatting_Functions::trailingslashit( $upload_dir['baseurl'] ) . 'wp-personal-data-exports/';

		/**
		 * Filters the URL of the directory used to store personal data export files.
		 *
		 * @since 4.9.6
		 * @since 5.5.0 Exports now use relative paths, so changes to the directory URL
		 *              via this filter should be reflected on the server.
		 *
		 * @param string $exports_url Exports directory URL.
		 */
		return apply_filters( 'wp_privacy_exports_url', $exports_url );
	}

	/** @see wp_schedule_delete_old_privacy_export_files() */
	public static function wp_schedule_delete_old_privacy_export_files() {
		if ( WP_Load_Functions::wp_installing() ) {
			return;
		}

		if ( ! WP_Cron_Functions::wp_next_scheduled( 'wp_privacy_delete_old_export_files' ) ) {
			WP_Cron_Functions::wp_schedule_event( time(), 'hourly', 'wp_privacy_delete_old_export_files' );
		}
	}

	/** @see wp_schedule_personal_data_cleanup_requests() */
	public static function wp_schedule_personal_data_cleanup_requests(): void {
		if ( WP_Load_Functions::wp_installing() ) {
			return;
		}

		if ( ! WP_Cron_Functions::wp_next_scheduled( 'wp_privacy_personal_data_cleanup_requests' ) ) {
			WP_Cron_Functions::wp_schedule_event( time(), 'daily', 'wp_privacy_personal_data_cleanup_requests' );
		}
	}

	/** @see wp_get_update_php_url() */
	public static function wp_get_update_php_url() {
		$default_url = WP_Functions_Functions::wp_get_default_update_php_url();

		$update_url = $default_url;
		if ( false !== getenv( 'WP_UPDATE_PHP_URL' ) ) {
			$update_url = getenv( 'WP_UPDATE_PHP_URL' );
		}

		/**
		 * Filters the URL to learn more about updating the PHP version the site is running on.
		 *
		 * Providing an empty string is not allowed and will result in the default URL being used. Furthermore
		 * the page the URL links to should preferably be localized in the site language.
		 *
		 * @since 5.1.0
		 *
		 * @param string $update_url URL to learn more about updating PHP.
		 */
		$update_url = apply_filters( 'wp_update_php_url', $update_url );

		if ( empty( $update_url ) ) {
			$update_url = $default_url;
		}

		return $update_url;
	}

	/** @see wp_get_default_update_php_url() */
	public static function wp_get_default_update_php_url() {
		return _x( 'https://wordpress.org/support/update-php/', 'localized PHP upgrade information page' );
	}

	/** @see wp_update_php_annotation() */
	public static function wp_update_php_annotation( $before = '<p class="description">', $after = '</p>', $display = true ) {
		$annotation = WP_Functions_Functions::wp_get_update_php_annotation();

		if ( ! $annotation ) {
			return null;
		}

		if ( ! $display ) {
			return $before . $annotation . $after;
		}

		echo $before . $annotation . $after;
	}

	/** @see wp_get_update_php_annotation() */
	public static function wp_get_update_php_annotation() {
		$update_url  = WP_Functions_Functions::wp_get_update_php_url();
		$default_url = WP_Functions_Functions::wp_get_default_update_php_url();

		if ( $update_url === $default_url ) {
			return '';
		}

		$annotation = sprintf(
			/* translators: %s: Default Update PHP page URL. */
			__( 'This resource is provided by your web host, and is specific to your site. For more information, <a href="%s" target="_blank">see the official WordPress documentation</a>.' ),
			WP_Formatting_Functions::esc_url( $default_url )
		);

		return $annotation;
	}

	/** @see wp_get_direct_php_update_url() */
	public static function wp_get_direct_php_update_url() {
		$direct_update_url = '';

		if ( false !== getenv( 'WP_DIRECT_UPDATE_PHP_URL' ) ) {
			$direct_update_url = getenv( 'WP_DIRECT_UPDATE_PHP_URL' );
		}

		/**
		 * Filters the URL for directly updating the PHP version the site is running on from the host.
		 *
		 * @since 5.1.1
		 *
		 * @param string $direct_update_url URL for directly updating PHP.
		 */
		$direct_update_url = apply_filters( 'wp_direct_php_update_url', $direct_update_url );

		return $direct_update_url;
	}

	/** @see wp_direct_php_update_button() */
	public static function wp_direct_php_update_button() {
		$direct_update_url = WP_Functions_Functions::wp_get_direct_php_update_url();

		if ( empty( $direct_update_url ) ) {
			return;
		}

		echo '<p class="button-container">';
		printf(
			'<a class="button button-primary" href="%1$s" target="_blank">%2$s<span class="screen-reader-text"> %3$s</span><span aria-hidden="true" class="dashicons dashicons-external"></span></a>',
			WP_Formatting_Functions::esc_url( $direct_update_url ),
			__( 'Update PHP' ),
			/* translators: Hidden accessibility text. */
			__( '(opens in a new tab)' )
		);
		echo '</p>';
	}

	/** @see wp_get_update_https_url() */
	public static function wp_get_update_https_url() {
		$default_url = WP_Functions_Functions::wp_get_default_update_https_url();

		$update_url = $default_url;
		if ( false !== getenv( 'WP_UPDATE_HTTPS_URL' ) ) {
			$update_url = getenv( 'WP_UPDATE_HTTPS_URL' );
		}

		/**
		 * Filters the URL to learn more about updating the HTTPS version the site is running on.
		 *
		 * Providing an empty string is not allowed and will result in the default URL being used. Furthermore
		 * the page the URL links to should preferably be localized in the site language.
		 *
		 * @since 5.7.0
		 *
		 * @param string $update_url URL to learn more about updating HTTPS.
		 */
		$update_url = apply_filters( 'wp_update_https_url', $update_url );
		if ( empty( $update_url ) ) {
			$update_url = $default_url;
		}

		return $update_url;
	}

	/** @see wp_get_default_update_https_url() */
	public static function wp_get_default_update_https_url() {
		/* translators: Documentation explaining HTTPS and why it should be used. */
		return __( 'https://developer.wordpress.org/advanced-administration/security/https/' );
	}

	/** @see wp_get_direct_update_https_url() */
	public static function wp_get_direct_update_https_url() {
		$direct_update_url = '';

		if ( false !== getenv( 'WP_DIRECT_UPDATE_HTTPS_URL' ) ) {
			$direct_update_url = getenv( 'WP_DIRECT_UPDATE_HTTPS_URL' );
		}

		/**
		 * Filters the URL for directly updating the PHP version the site is running on from the host.
		 *
		 * @since 5.7.0
		 *
		 * @param string $direct_update_url URL for directly updating PHP.
		 */
		$direct_update_url = apply_filters( 'wp_direct_update_https_url', $direct_update_url );

		return $direct_update_url;
	}

	/** @see get_dirsize() */
	public static function get_dirsize( $directory, $max_execution_time = null ) {

		/*
		 * Exclude individual site directories from the total when checking the main site of a network,
		 * as they are subdirectories and should not be counted.
		 */
		if ( WP_Load_Functions::is_multisite() && WP_Functions_Functions::is_main_site() ) {
			$size = WP_Functions_Functions::recurse_dirsize( $directory, $directory . '/sites', $max_execution_time );
		} else {
			$size = WP_Functions_Functions::recurse_dirsize( $directory, null, $max_execution_time );
		}

		return $size;
	}

	/** @see recurse_dirsize() */
	public static function recurse_dirsize( $directory, $exclude = null, $max_execution_time = null, &$directory_cache = null ) {
		$directory  = WP_Formatting_Functions::untrailingslashit( $directory );
		$save_cache = false;

		if ( ! isset( $directory_cache ) ) {
			$directory_cache = WP_Option_Functions::get_transient( 'dirsize_cache' );
			$save_cache      = true;
		}

		if ( isset( $directory_cache[ $directory ] ) && is_int( $directory_cache[ $directory ] ) ) {
			return $directory_cache[ $directory ];
		}

		if ( ! file_exists( $directory ) || ! is_dir( $directory ) || ! is_readable( $directory ) ) {
			return false;
		}

		if (
			( is_string( $exclude ) && $directory === $exclude ) ||
			( is_array( $exclude ) && in_array( $directory, $exclude, true ) )
		) {
			return false;
		}

		if ( null === $max_execution_time ) {
			// Keep the previous behavior but attempt to prevent fatal errors from timeout if possible.
			$max_execution_time = ini_get( 'max_execution_time' );

			// Leave 1 second "buffer" for other operations if $max_execution_time has reasonable value.
			if ( $max_execution_time > 10 ) {
				$max_execution_time -= 1;
			}
		}

		/**
		 * Filters the amount of storage space used by one directory and all its children, in megabytes.
		 *
		 * Return the actual used space to short-circuit the recursive PHP file size calculation
		 * and use something else, like a CDN API or native operating system tools for better performance.
		 *
		 * @since 5.6.0
		 *
		 * @param int|false            $space_used         The amount of used space, in bytes. Default false.
		 * @param string               $directory          Full path of a directory.
		 * @param string|string[]|null $exclude            Full path of a subdirectory to exclude from the total,
		 *                                                 or array of paths.
		 * @param int                  $max_execution_time Maximum time to run before giving up. In seconds.
		 * @param array                $directory_cache    Array of cached directory paths.
		 */
		$size = apply_filters( 'pre_recurse_dirsize', false, $directory, $exclude, $max_execution_time, $directory_cache );

		if ( false === $size ) {
			$size = 0;

			$handle = opendir( $directory );
			if ( $handle ) {
				while ( ( $file = readdir( $handle ) ) !== false ) {
					$path = $directory . '/' . $file;
					if ( '.' !== $file && '..' !== $file ) {
						if ( is_file( $path ) ) {
							$size += filesize( $path );
						} elseif ( is_dir( $path ) ) {
							$handlesize = WP_Functions_Functions::recurse_dirsize( $path, $exclude, $max_execution_time, $directory_cache );
							if ( $handlesize > 0 ) {
								$size += $handlesize;
							}
						}

						if ( $max_execution_time > 0 &&
							( microtime( true ) - WP_START_TIMESTAMP ) > $max_execution_time
						) {
							// Time exceeded. Give up instead of risking a fatal timeout.
							$size = null;
							break;
						}
					}
				}
				closedir( $handle );
			}
		}

		if ( ! is_array( $directory_cache ) ) {
			$directory_cache = array();
		}

		$directory_cache[ $directory ] = $size;

		// Only write the transient on the top level call and not on recursive calls.
		if ( $save_cache ) {
			$expiration = ( \wp_using_ext_object_cache() ) ? 0 : 10 * YEAR_IN_SECONDS;
			WP_Option_Functions::set_transient( 'dirsize_cache', $directory_cache, $expiration );
		}

		return $size;
	}

	/** @see clean_dirsize_cache() */
	public static function clean_dirsize_cache( $path ) {
		if ( ! is_string( $path ) || empty( $path ) ) {
			WP_Functions_Functions::wp_trigger_error(
				'',
				sprintf(
					/* translators: 1: Function name, 2: A variable type, like "boolean" or "integer". */
					__( '%1$s only accepts a non-empty path string, received %2$s.' ),
					'<code>clean_dirsize_cache()</code>',
					'<code>' . gettype( $path ) . '</code>'
				)
			);
			return;
		}

		$directory_cache = WP_Option_Functions::get_transient( 'dirsize_cache' );

		if ( empty( $directory_cache ) ) {
			return;
		}

		$expiration = ( \wp_using_ext_object_cache() ) ? 0 : 10 * YEAR_IN_SECONDS;
		if (
			! str_contains( $path, '/' ) &&
			! str_contains( $path, '\\' )
		) {
			unset( $directory_cache[ $path ] );
			WP_Option_Functions::set_transient( 'dirsize_cache', $directory_cache, $expiration );
			return;
		}

		$last_path = null;
		$path      = WP_Formatting_Functions::untrailingslashit( $path );
		unset( $directory_cache[ $path ] );

		while (
			$last_path !== $path &&
			DIRECTORY_SEPARATOR !== $path &&
			'.' !== $path &&
			'..' !== $path
		) {
			$last_path = $path;
			$path      = dirname( $path );
			unset( $directory_cache[ $path ] );
		}

		WP_Option_Functions::set_transient( 'dirsize_cache', $directory_cache, $expiration );
	}

	/** @see is_wp_version_compatible() */
	public static function is_wp_version_compatible( &$wp_dependency__wp_tests_wp_version, $required ) {
		if (
			defined( 'WP_RUN_CORE_TESTS' )
			&& WP_RUN_CORE_TESTS
			&& isset( $wp_dependency__wp_tests_wp_version )
		) {
			$wp_version = $wp_dependency__wp_tests_wp_version;
		} else {
			$wp_version = WP_Functions_Functions::wp_get_wp_version();
		}

		// Strip off any -alpha, -RC, -beta, -src suffixes.
		list( $version ) = explode( '-', $wp_version );

		if ( is_string( $required ) ) {
			$trimmed = trim( $required );

			if ( substr_count( $trimmed, '.' ) > 1 && str_ends_with( $trimmed, '.0' ) ) {
				$required = substr( $trimmed, 0, -2 );
			}
		}

		return empty( $required ) || version_compare( $version, $required, '>=' );
	}

	/** @see is_php_version_compatible() */
	public static function is_php_version_compatible( $required ) {
		return empty( $required ) || version_compare( PHP_VERSION, $required, '>=' );
	}

	/** @see wp_fuzzy_number_match() */
	public static function wp_fuzzy_number_match( $expected, $actual, $precision = 1 ) {
		return abs( (float) $expected - (float) $actual ) <= $precision;
	}

	/** @see wp_get_admin_notice() */
	public static function wp_get_admin_notice( $message, $args = array(), ?callable $create_processor = null ) {
		$create_processor ??= array( WP_HTML_Factory::class, 'create_tag_processor' );

		$defaults = array(
			'type'               => '',
			'dismissible'        => false,
			'id'                 => '',
			'additional_classes' => array(),
			'attributes'         => array(),
			'paragraph_wrap'     => true,
		);

		$args = WP_Functions_Functions::wp_parse_args( $args, $defaults );

		/**
		 * Filters the arguments for an admin notice.
		 *
		 * @since 6.4.0
		 *
		 * @param array  $args    The arguments for the admin notice.
		 * @param string $message The message for the admin notice.
		 */
		$args = apply_filters( 'wp_admin_notice_args', $args, $message );

		$wrap_with_p  = false !== $args['paragraph_wrap'];
		$wrap_opener  = $wrap_with_p ? '<p>' : '';
		$wrap_closer  = $wrap_with_p ? '</p>' : '';
		$html_builder = $create_processor( "<div class=\"notice\">{$wrap_opener}" );
		$html_builder->next_token();

		if ( is_string( $args['id'] ) ) {
			$trimmed_id = trim( $args['id'] );

			if ( '' !== $trimmed_id ) {
				$html_builder->set_attribute( 'id', $trimmed_id );
			}
		}

		if ( is_string( $args['type'] ) ) {
			$type = trim( $args['type'] );

			if ( strlen( $type ) !== strcspn( $type, " \f\t\r\n" ) ) {
				WP_Functions_Functions::_doing_it_wrong(
					'wp_get_admin_notice',
					sprintf(
						/* translators: %s: The "type" key. */
						__( 'The %s key must be a string without spaces.' ),
						'<code>type</code>'
					),
					'6.4.0'
				);
			}

			if ( '' !== $type ) {
				$html_builder->add_class( "notice-{$type}" );
			}
		}

		if ( true === $args['dismissible'] ) {
			$html_builder->add_class( 'is-dismissible' );
		}

		if ( is_array( $args['additional_classes'] ) && ! empty( $args['additional_classes'] ) ) {
			foreach ( $args['additional_classes'] as $class_name ) {
				$html_builder->add_class( $class_name );
			}
		}

		if ( is_array( $args['attributes'] ) && ! empty( $args['attributes'] ) ) {
			foreach ( $args['attributes'] as $name => $value ) {
				if ( is_int( $name ) ) {
					/*
					 * Boolean attributes may have been appended as numeric list items,
					 * for example, with `$args['attributes'][] = 'disabled'`. They should
					 * be recorded with the value serving as their name.
					 */
					$html_builder->set_attribute( $value, true );
				} elseif ( true === $value ) {
					$html_builder->set_attribute( $name, true );
				} elseif ( false !== $value ) {
					$html_builder->set_attribute( $name, trim( (string) $value ) );
				}
			}
		}

		$markup  = $html_builder->get_updated_html();
		$markup .= $message;
		$markup .= "{$wrap_closer}</div>";

		/**
		 * Filters the markup for an admin notice.
		 *
		 * @since 6.4.0
		 *
		 * @param string $markup  The HTML markup for the admin notice.
		 * @param string $message The message for the admin notice.
		 * @param array  $args    The arguments for the admin notice.
		 */
		return apply_filters( 'wp_admin_notice_markup', $markup, $message, $args );
	}

	/** @see wp_admin_notice() */
	public static function wp_admin_notice( $message, $args = array() ) {
		/**
		 * Fires before an admin notice is output.
		 *
		 * @since 6.4.0
		 *
		 * @param string $message The message for the admin notice.
		 * @param array  $args    The arguments for the admin notice.
		 */
		do_action( 'wp_admin_notice', $message, $args );

		echo WP_Kses_Functions::wp_kses_post( WP_Functions_Functions::wp_get_admin_notice( $message, $args ) );
	}

	/** @see wp_is_heic_image_mime_type() */
	public static function wp_is_heic_image_mime_type( $mime_type ) {
		$heic_mime_types = array(
			'image/heic',
			'image/heif',
			'image/heic-sequence',
			'image/heif-sequence',
		);

		return in_array( $mime_type, $heic_mime_types, true );
	}

	/** @see wp_fast_hash() */
	public static function wp_fast_hash(
		#[\SensitiveParameter]
		string $message
	): string {
		$hashed = sodium_crypto_generichash( $message, 'wp_fast_hash_6.8+', 30 );
		return '$generic$' . sodium_bin2base64( $hashed, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING );
	}

	/** @see wp_application_password_created_notification() */
	public static function wp_application_password_created_notification( $user_id, $new_item ) {
		$send = true;

		// Get current user data.
		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return;
		}

		if ( ! WP_Formatting_Functions::is_email( $user->user_email ) ) {
			return;
		}

		// Validate that the application password has a name.
		if ( empty( $new_item['name'] ) ) {
			return;
		}

		/**
		 * Filters whether to send the application password created notification email.
		 *
		 * @since 7.2.0
		 *
		 * @param bool    $send     Whether to send the email notification.
		 * @param WP_User $user     The user object.
		 * @param array   $new_item {
		 *     The details about the created password.
		 *
		 *     @type string $uuid      The unique identifier for the application password.
		 *     @type string $app_id    A UUID provided by the application to uniquely identify it.
		 *     @type string $name      The name of the application password.
		 *     @type string $password  A one-way hash of the password.
		 *     @type int    $created   Unix timestamp of when the password was created.
		 *     @type null   $last_used Null.
		 *     @type null   $last_ip   Null.
		 * }
		 */
		$send = apply_filters( 'wp_send_application_password_created_email', $send, $user, $new_item );

		if ( ! $send ) {
			return;
		}

		$switched_locale = \switch_to_user_locale( $user->ID );

		/* translators: Do not translate USERNAME, APPLICATION_PASSWORD_NAME, ADMIN_EMAIL, SITENAME, SITEURL, EMAIL: those are placeholders. */
		$application_password_create_text = __(
			'Hi ###USERNAME###,

A new application password was added to your account on ###SITENAME###. This password allows access to your account via the REST API.

If you did not expect this, please contact the Site Administrator at
###ADMIN_EMAIL###

Application password name: ###APPLICATION_PASSWORD_NAME###
Site: ###SITEURL###

You can manage your application passwords in your account settings.

This email has been sent to ###EMAIL###

Regards,
All at ###SITENAME###
###SITEURL###'
		);

		$email = array(
			'to'      => $user->user_email,
			/* translators: Application password creation email subject. %s: Site title. */
			'subject' => __( '[%s] Application Password Created' ),
			'message' => $application_password_create_text,
			'headers' => '',
		);

		// Get site name.
		$site_name = WP_Formatting_Functions::wp_specialchars_decode( \get_option( 'blogname' ), ENT_QUOTES );

		/**
		 * Filters the contents of the email notification sent to a user when a new application password is created.
		 *
		 * @since 7.2.0
		 *
		 * @param array   $email {
		 *     Used to build wp_mail().
		 *
		 *     @type string $to      The email address of the intended recipient.
		 *     @type string $subject The subject of the email.
		 *     @type string $message The content of the email.
		 *         The following strings have a special meaning and will get replaced dynamically:
		 *          - `###USERNAME###`                  The user's display name.
		 *          - `###APPLICATION_PASSWORD_NAME###` The name of the application password.
		 *          - `###ADMIN_EMAIL###`               The admin email in case this was unexpected.
		 *          - `###EMAIL###`                     The user's email address.
		 *          - `###SITENAME###`                  The name of the site.
		 *          - `###SITEURL###`                   The URL to the site.
		 *     @type string $headers Headers.
		 * }
		 * @param WP_User $user     The user object.
		 * @param array   $new_item {
		 *     The details about the created password.
		 *
		 *     @type string $uuid      The unique identifier for the application password.
		 *     @type string $app_id    A UUID provided by the application to uniquely identify it.
		 *     @type string $name      The name of the application password.
		 *     @type string $password  A one-way hash of the password.
		 *     @type int    $created   Unix timestamp of when the password was created.
		 *     @type null   $last_used Null.
		 *     @type null   $last_ip   Null.
		 * }
		 */
		$email = apply_filters( 'wp_application_password_created_email', $email, $user, $new_item );

		$email['message'] = str_replace( '###USERNAME###', $user->display_name, $email['message'] );
		$email['message'] = str_replace( '###APPLICATION_PASSWORD_NAME###', $new_item['name'], $email['message'] );
		$email['message'] = str_replace( '###ADMIN_EMAIL###', \get_option( 'admin_email' ), $email['message'] );
		$email['message'] = str_replace( '###EMAIL###', $user->user_email, $email['message'] );
		$email['message'] = str_replace( '###SITENAME###', $site_name, $email['message'] );
		$email['message'] = str_replace( '###SITEURL###', WP_Link_Template_Functions::home_url(), $email['message'] );

		wp_mail(
			$email['to'],
			sprintf(
				$email['subject'],
				$site_name
			),
			$email['message'],
			$email['headers']
		);

		if ( $switched_locale ) {
			\restore_previous_locale();
		}
	}


	/** @see _default_wp_die_handler() */
	public static function _default_wp_die_handler( $message, $title = '', $args = array() ) {
		list( $message, $title, $parsed_args ) = WP_Functions_Functions::_wp_die_process_input( $message, $title, $args );

		if ( is_string( $message ) ) {
			if ( ! empty( $parsed_args['additional_errors'] ) ) {
				$message = array_merge(
					array( $message ),
					WP_Functions_Functions::wp_list_pluck( $parsed_args['additional_errors'], 'message' )
				);
				$message = "<ul>\n\t\t<li>" . implode( "</li>\n\t\t<li>", $message ) . "</li>\n\t</ul>";
			}

			$message = sprintf(
				'<div class="wp-die-message">%s</div>',
				$message
			);
		}

		$have_gettext = function_exists( '__' );

		if ( ! empty( $parsed_args['link_url'] ) && ! empty( $parsed_args['link_text'] ) ) {
			$link_url = $parsed_args['link_url'];
			if ( function_exists( 'esc_url' ) ) {
				$link_url = WP_Formatting_Functions::esc_url( $link_url );
			}
			$link_text = $parsed_args['link_text'];
			$message  .= "\n<p><a href='{$link_url}'>{$link_text}</a></p>";
		}

		if ( isset( $parsed_args['back_link'] ) && $parsed_args['back_link'] ) {
			$back_text = $have_gettext ? __( '&laquo; Back' ) : '&laquo; Back';
			$message  .= "\n<p><a href='javascript:history.back()'>$back_text</a></p>";
		}

		if ( ! \did_action( 'admin_head' ) ) :
			if ( ! headers_sent() ) {
				header( "Content-Type: text/html; charset={$parsed_args['charset']}" );
				WP_Functions_Functions::status_header( $parsed_args['response'] );
				WP_Functions_Functions::nocache_headers();
			}

			$text_direction = $parsed_args['text_direction'];
			$dir_attr       = "dir='$text_direction'";

			/*
			 * If `text_direction` was not explicitly passed,
			 * use get_language_attributes() if available.
			 */
			if ( empty( $args['text_direction'] )
				&& function_exists( 'language_attributes' ) && function_exists( 'is_rtl' )
			) {
				$dir_attr = WP_General_Template_Functions::get_language_attributes();
			}
			?>
<!DOCTYPE html>
<html <?php echo $dir_attr; ?>>
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=<?php echo $parsed_args['charset']; ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<?php
			if ( function_exists( 'wp_robots' ) && function_exists( 'wp_robots_no_robots' ) && function_exists( 'add_filter' ) ) {
				\add_filter( 'wp_robots', 'wp_robots_no_robots' );
				// Prevent warnings because of $wp_query not existing.
				\remove_filter( 'wp_robots', 'wp_robots_noindex_embeds' );
				\remove_filter( 'wp_robots', 'wp_robots_noindex_search' );
				WP_Robots_Template_Functions::wp_robots();
			}
			?>
	<title><?php echo $title; ?></title>
	<style>
		html {
			background: #f1f1f1;
		}
		body {
			background: #fff;
			border: 1px solid #ccd0d4;
			color: #444;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
			margin: 2em auto;
			padding: 1em 2em;
			max-width: 700px;
			-webkit-box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
			box-shadow: 0 1px 1px rgba(0, 0, 0, .04);
		}
		h1 {
			border-bottom: 1px solid #dadada;
			clear: both;
			color: #666;
			font-size: 24px;
			margin: 30px 0 0 0;
			padding: 0;
			padding-bottom: 7px;
		}
		#error-page {
			margin-top: 50px;
		}
		#error-page p,
		#error-page .wp-die-message {
			font-size: 14px;
			line-height: 1.5;
			margin: 25px 0 20px;
		}
		#error-page code {
			font-family: Consolas, Monaco, monospace;
		}
		ul li {
			margin-bottom: 10px;
			font-size: 14px ;
		}
		a {
			color: #3858e9;
		}
		a:hover,
		a:active {
			color: #183ad6;
		}
		a:focus {
			color: #183ad6;
			box-shadow: 0 0 0 var(--wp-admin-border-width-focus, 1.5px) var(--wp-admin-theme-color, #3858e9);
			outline: 2px solid transparent;
		}
		.button {
			background: #f3f5f6;
			border: 1px solid #016087;
			color: #016087;
			display: inline-block;
			text-decoration: none;
			font-size: 13px;
			line-height: 2;
			height: 28px;
			margin: 0;
			padding: 0 10px 1px;
			cursor: pointer;
			-webkit-border-radius: 3px;
			-webkit-appearance: none;
			border-radius: 3px;
			white-space: nowrap;
			-webkit-box-sizing: border-box;
			-moz-box-sizing:    border-box;
			box-sizing:         border-box;

			vertical-align: top;
		}

		.button.button-large {
			line-height: 2.30769231;
			min-height: 32px;
			padding: 0 12px;
		}

		.button:hover,
		.button:focus {
			background: #f1f1f1;
		}

		.button:focus {
			background: #f3f5f6;
			border-color: #007cba;
			-webkit-box-shadow: 0 0 0 1px #007cba;
			box-shadow: 0 0 0 1px #007cba;
			color: #016087;
			outline: 2px solid transparent;
			outline-offset: 0;
		}

		.button:active {
			background: #f3f5f6;
			border-color: #7e8993;
			-webkit-box-shadow: none;
			box-shadow: none;
		}

		<?php
			if ( 'rtl' === $text_direction ) {
				echo 'body { font-family: Tahoma, Arial; }';
			}
			?>
	</style>
</head>
<body id="error-page">
<?php endif; // ! did_action( 'admin_head' ) ?>
	<?php echo $message; ?>
</body>
</html>
	<?php
		if ( $parsed_args['exit'] ) {
			die();
		}
	}

	/** @see wp_auth_check_html() */
	public static function wp_auth_check_html( &$request_server ) {
		$login_url      = WP_General_Template_Functions::wp_login_url();
		$current_domain = ( \is_ssl() ? 'https://' : 'http://' ) . $request_server['HTTP_HOST'];
		$same_domain    = str_starts_with( $login_url, $current_domain );

		/**
		 * Filters whether the authentication check originated at the same domain.
		 *
		 * @since 3.6.0
		 *
		 * @param bool $same_domain Whether the authentication check originated at the same domain.
		 */
		$same_domain = apply_filters( 'wp_auth_check_same_domain', $same_domain );
		$wrap_class  = $same_domain ? 'hidden' : 'hidden fallback';

		?>
	<div id="wp-auth-check-wrap" class="<?php echo $wrap_class; ?>">
	<div id="wp-auth-check-bg"></div>
	<div id="wp-auth-check">
	<button type="button" class="wp-auth-check-close button-link"><span class="screen-reader-text">
		<?php
			/* translators: Hidden accessibility text. */
			_e( 'Close dialog' );
			?>
	</span></button>
	<?php

		if ( $same_domain ) {
			$login_src = WP_Functions_Functions::add_query_arg(
				$request_server,
				array(
					'interim-login' => '1',
					'wp_lang'       => WP_L10n_Functions::get_user_locale(),
				),
				$login_url
			);
			?>
		<div id="wp-auth-check-form" class="loading" data-src="<?php echo WP_Formatting_Functions::esc_url( $login_src ); ?>"></div>
		<?php
		}

		?>
	<div class="wp-auth-fallback">
		<p><b class="wp-auth-fallback-expired" tabindex="0"><?php _e( 'Session expired' ); ?></b></p>
		<p><a href="<?php echo WP_Formatting_Functions::esc_url( $login_url ); ?>" target="_blank"><?php _e( 'Please log in again.' ); ?></a>
		<?php _e( 'The login page will open in a new tab. After logging in you can close it and return to this page.' ); ?></p>
	</div>
	</div>
	</div>
	<?php
	}

	/** @see wp_post_preview_js() */
	public static function wp_post_preview_js( &$post ) {
		if ( ! \is_preview() || empty( $post ) ) {
			return;
		}

		// Has to match the window name used in post_submit_meta_box().
		$name = 'wp-preview-' . (int) $post->ID;

		ob_start();
		?>
	<script>
	( function() {
		var query = document.location.search;

		if ( query && query.indexOf( 'preview=true' ) !== -1 ) {
			window.name = '<?php echo $name; ?>';
		}

		if ( window.addEventListener ) {
			window.addEventListener( 'pagehide', function() { window.name = ''; } );
		}
	}());
	//# sourceURL=<?php echo rawurlencode( 'wp_post_preview_js' ); ?>
	</script>
	<?php
		WP_Script_Loader_Functions::wp_print_inline_script_tag( WP_Script_Loader_Functions::wp_remove_surrounding_empty_script_tags( ob_get_clean() ) );
	}

	/** @see do_enclose() */
	public static function do_enclose( &$wpdb, $content, $post ) {
		// @todo Tidy this code and make the debug code optional.
		require_once ABSPATH . WPINC . '/class-IXR.php';

		$post = \get_post( $post );
		if ( ! $post ) {
			return false;
		}

		if ( null === $content ) {
			$content = $post->post_content;
		}

		$post_links = array();

		$pung = WP_Post_Functions::get_enclosed( $post->ID );

		$post_links_temp = WP_Functions_Functions::wp_extract_urls( $content );

		foreach ( $pung as $link_test ) {
			// Link is no longer in post.
			if ( ! in_array( $link_test, $post_links_temp, true ) ) {
				$mids = $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM $wpdb->postmeta WHERE post_id = %d AND meta_key = 'enclosure' AND meta_value LIKE %s", $post->ID, $wpdb->esc_like( $link_test ) . '%' ) );
				foreach ( $mids as $mid ) {
					\delete_metadata_by_mid( 'post', $mid );
				}
			}
		}

		foreach ( (array) $post_links_temp as $link_test ) {
			// If we haven't pung it already.
			if ( ! in_array( $link_test, $pung, true ) ) {
				$test = parse_url( $link_test );
				if ( false === $test ) {
					continue;
				}
				if ( isset( $test['query'] ) ) {
					$post_links[] = $link_test;
				} elseif ( isset( $test['path'] ) && ( '/' !== $test['path'] ) && ( '' !== $test['path'] ) ) {
					$post_links[] = $link_test;
				}
			}
		}

		/**
		 * Filters the list of enclosure links before querying the database.
		 *
		 * Allows for the addition and/or removal of potential enclosures to save
		 * to postmeta before checking the database for existing enclosures.
		 *
		 * @since 4.4.0
		 *
		 * @param string[] $post_links An array of enclosure links.
		 * @param int      $post_id    Post ID.
		 */
		$post_links = apply_filters( 'enclosure_links', $post_links, $post->ID );

		foreach ( (array) $post_links as $url ) {
			$url = WP_Canonical_Functions::strip_fragment_from_url( $url );

			if ( '' !== $url && ! $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE post_id = %d AND meta_key = 'enclosure' AND meta_value LIKE %s", $post->ID, $wpdb->esc_like( $url ) . '%' ) ) ) {

				$headers = WP_Functions_Functions::wp_get_http_headers( $url );
				if ( $headers ) {
					$len           = (int) ( $headers['Content-Length'] ?? 0 );
					$type          = $headers['Content-Type'] ?? '';
					$allowed_types = array( 'video', 'audio' );

					// Check to see if we can figure out the mime type from the extension.
					$url_parts = parse_url( $url );
					if ( false !== $url_parts && ! empty( $url_parts['path'] ) ) {
						$extension = pathinfo( $url_parts['path'], PATHINFO_EXTENSION );
						if ( ! empty( $extension ) ) {
							foreach ( WP_Functions_Functions::wp_get_mime_types() as $exts => $mime ) {
								if ( preg_match( '!^(' . $exts . ')$!i', $extension ) ) {
									$type = $mime;
									break;
								}
							}
						}
					}

					if ( in_array( substr( $type, 0, strpos( $type, '/' ) ), $allowed_types, true ) ) {
						WP_Post_Functions::add_post_meta( $post->ID, 'enclosure', "$url\n$len\n$mime\n" );
					}
				}
			}
		}
	}

	/** @see wp_maybe_load_widgets() */
	public static function wp_maybe_load_widgets() {
		/**
		 * Filters whether to load the Widgets library.
		 *
		 * Returning a falsey value from the filter will effectively short-circuit
		 * the Widgets library from loading.
		 *
		 * @since 2.8.0
		 *
		 * @param bool $wp_maybe_load_widgets Whether to load the Widgets library.
		 *                                    Default true.
		 */
		if ( ! apply_filters( 'load_default_widgets', true ) ) {
			return;
		}

		require_once ABSPATH . WPINC . '/default-widgets.php';

		WP_Plugin_Functions::add_action( '_admin_menu', 'wp_widgets_add_menu' );
	}

	/** @see dead_db() */
	public static function dead_db( &$wpdb, &$wp_query ) {
		\wp_load_translations_early();

		// Load custom DB error template, if present.
		if ( file_exists( WP_CONTENT_DIR . '/db-error.php' ) ) {
			WP_Functions_Functions::status_header( 500 );
			WP_Functions_Functions::nocache_headers();
			require_once WP_CONTENT_DIR . '/db-error.php';
			die();
		}

		// If installing or in the admin, provide the verbose message.
		if ( WP_Load_Functions::wp_installing() || defined( 'WP_ADMIN' ) ) {
			WP_Functions_Functions::wp_die( $wp_query, $wpdb->error );
		}

		// Otherwise, be terse.
		WP_Functions_Functions::wp_die( $wp_query, '<h1>' . __( 'Error establishing a database connection' ) . '</h1>', __( 'Database Error' ) );
	}

	/** @see wp_privacy_personal_data_cleanup_requests() */
	public static function wp_privacy_personal_data_cleanup_requests(): void {
		if ( ! function_exists( '_wp_personal_data_cleanup_requests' ) ) {
			WP_Admin_Privacy_Tools_Functions::register_legacy_functions();
		}
		WP_Admin_Privacy_Tools_Functions::_wp_personal_data_cleanup_requests();
	}

	/** @see wp_privacy_delete_old_export_files() */
	public static function wp_privacy_delete_old_export_files() {
		$exports_dir = WP_Functions_Functions::wp_privacy_exports_dir();
		if ( ! is_dir( $exports_dir ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		$export_files = WP_Admin_File_Functions::list_files( $exports_dir, 100, array( 'index.php' ) );

		/**
		 * Filters the lifetime, in seconds, of a personal data export file.
		 *
		 * By default, the lifetime is 3 days. Once the file reaches that age, it will automatically
		 * be deleted by a cron job.
		 *
		 * @since 4.9.6
		 *
		 * @param int $expiration The expiration age of the export, in seconds.
		 */
		$expiration = apply_filters( 'wp_privacy_export_expiration', 3 * DAY_IN_SECONDS );

		foreach ( (array) $export_files as $export_file ) {
			$file_age_in_seconds = time() - filemtime( $export_file );

			if ( $expiration < $file_age_in_seconds ) {
				unlink( $export_file );
			}
		}
	}

	/** @see wp_get_wp_version() */
	public static function wp_get_wp_version() {
		static $wp_version;

		if ( ! isset( $wp_version ) ) {
			require ABSPATH . WPINC . '/version.php';
		}

		/** @var non-falsy-string $wp_version */
		return $wp_version;
	}

	/** @see wp_verify_fast_hash() */
	public static function wp_verify_fast_hash(
		#[\SensitiveParameter]
		string $message,
		string $hash,
		?callable $create_hasher = null
	): bool {
		if ( ! str_starts_with( $hash, '$generic$' ) ) {
			// Back-compat for old phpass hashes.
			$create_hasher ??= array( WP_Password_Hash_Factory::class, 'create_portable_hasher' );
			return $create_hasher()->CheckPassword( $message, $hash );
		}

		return hash_equals( $hash, WP_Functions_Functions::wp_fast_hash( $message ) );
	}

	/** @see wp_debug_backtrace_summary() */
	public static function summarize_backtrace( array $trace, $ignore_class, $skip_frames, $pretty ) {
		static $truncate_paths;

		$caller      = array();
		$check_class = ! is_null( $ignore_class );
		++$skip_frames; // Skip this function.

		if ( ! isset( $truncate_paths ) ) {
			$truncate_paths = array(
				wp_normalize_path( WP_CONTENT_DIR ),
				wp_normalize_path( ABSPATH ),
			);
		}

		foreach ( $trace as $call ) {
			if ( $skip_frames > 0 ) {
				--$skip_frames;
			} elseif ( isset( $call['class'] ) ) {
				if ( $check_class && $ignore_class === $call['class'] ) {
					continue; // Filter out calls.
				}

				$caller[] = "{$call['class']}{$call['type']}{$call['function']}";
			} else {
				if ( in_array( $call['function'], array( 'do_action', 'apply_filters', 'do_action_ref_array', 'apply_filters_ref_array' ), true ) ) {
					$caller[] = "{$call['function']}('{$call['args'][0]}')";
				} elseif ( in_array( $call['function'], array( 'include', 'include_once', 'require', 'require_once' ), true ) ) {
					$filename = $call['args'][0] ?? '';
					$caller[] = $call['function'] . "('" . str_replace( $truncate_paths, '', wp_normalize_path( $filename ) ) . "')";
				} else {
					$caller[] = $call['function'];
				}
			}
		}
		if ( $pretty ) {
			return implode( ', ', array_reverse( $caller ) );
		} else {
			return $caller;
		}
	}
}
