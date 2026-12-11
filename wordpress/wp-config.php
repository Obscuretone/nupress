<?php

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'DISALLOW_FILE_MODS', true );
define( 'DISABLE_WP_CRON', true );

require '/usr/src/wordpress/wp-config-docker.php';
