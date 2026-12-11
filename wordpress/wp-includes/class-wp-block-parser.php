<?php
/**
 * Block Serialization Parser
 *
 * @package WordPress
 */

require_once __DIR__ . '/autoload.php';

class_exists( 'WP_Block_Parser' );

/**
 * WP_Block_Parser_Block class.
 *
 * Required for backward compatibility in WordPress Core.
 */
class_exists( 'WP_Block_Parser_Block' );

/**
 * WP_Block_Parser_Frame class.
 *
 * Required for backward compatibility in WordPress Core.
 */
class_exists( 'WP_Block_Parser_Frame' );
