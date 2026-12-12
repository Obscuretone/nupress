<?php
/**
 * Response for retired script and style concatenation endpoints.
 *
 * @package WordPress
 * @subpackage Administration
 */

http_response_code( 410 );
header( 'Content-Type: text/plain; charset=UTF-8' );
echo $message;
