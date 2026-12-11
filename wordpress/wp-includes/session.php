<?php
/**
 * Session API
 *
 * @since 4.0.0
 * @deprecated 4.7.0
 */

require_once __DIR__ . '/autoload.php';

WP_Functions_Functions::_deprecated_file( basename( __FILE__ ), '4.7.0' );

class_exists( 'WP_Session_Tokens' );
class_exists( 'WP_User_Meta_Session_Tokens' );
