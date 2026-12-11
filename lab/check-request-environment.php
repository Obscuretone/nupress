<?php

require '/var/www/html/wp-load.php';

$form = array( 'action' => 'first-action' );
$request_environment = new WP_Request_Environment(
	array(
		'form' => static function & () use ( &$form ) {
			return $form;
		},
	)
);
$response = new WP_Ajax_Response( '', $request_environment );
if ( false === strpos( $response->add( array( 'id' => '7' ) ), "action='first-action_7'" ) ) {
	throw new RuntimeException( 'AJAX response did not use the injected form data.' );
}

$form = array( 'action' => 'updated-action' );
if ( false === strpos( $response->add( array( 'id' => '8' ) ), "action='updated-action_8'" ) ) {
	throw new RuntimeException( 'AJAX response did not read the current injected form data.' );
}

echo "PASS AJAX responses use the injected request environment.\n";
