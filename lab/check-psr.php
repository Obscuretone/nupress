<?php

declare(strict_types=1);

use NuPress\Lab\Container;
use NuPress\Lab\PageRouter;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

$services = require '/lab/services.php';

function verify(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

verify($services instanceof ContainerInterface, 'The request container does not implement PSR-11.');
verify($services->get('router') instanceof PageRouter, 'The router did not autoload.');
verify($services->get('router') === $services->get('router'), 'The request container did not share the router.');

$route = $services->get('router')->resolve('/child/wp-admin/export.php');
verify($route['service'] === 'factory:admin-export', 'The child-site route lost its named controller.');
verify($services->has($route['service']), 'The routed controller factory is missing.');
try {
    $services->get('absent');
    throw new LogicException('The container accepted an unknown service.');
} catch (NotFoundExceptionInterface) {
    verify(!$services->has('absent'), 'The container reports an unknown service as present.');
}

$failure = new DomainException('Fixture failure');
$fixture = new Container(['failing' => static fn () => throw $failure]);
try {
    $fixture->get('failing');
    throw new LogicException('The container suppressed a factory failure.');
} catch (ContainerExceptionInterface $error) {
    verify(!($error instanceof NotFoundExceptionInterface), 'A registered service was reported as missing.');
    verify($error->getPrevious() === $failure, 'The container lost the underlying factory failure.');
}

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/wp-admin/load-scripts.php?probe=1';
$_SERVER['HTTP_HOST'] = '127.0.0.1:8789';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
$_GET = ['probe' => '1'];
$request = $services->get('server-request');
verify($request instanceof ServerRequestInterface, 'The request service did not create a PSR-7 server request.');
verify($request->getQueryParams() === ['probe' => '1'], 'The request factory lost the query parameters.');

foreach ([
    'retired-scripts' => [410, 'text/plain; charset=UTF-8', 'Scripts are no longer concatenated.'],
    'retired-styles' => [410, 'text/plain; charset=UTF-8', 'Styles are no longer concatenated.'],
    'not-found' => [404, 'text/html; charset=UTF-8', '<h1>Page not found</h1>'],
] as $id => [$status, $contentType, $message]) {
    $handler = $services->get($id);
    verify($handler instanceof RequestHandlerInterface, "$id does not implement PSR-15.");
    $response = $handler->handle($request);
    verify($response->getStatusCode() === $status, "$id returned the wrong status.");
    verify($response->getHeaderLine('Content-Type') === $contentType, "$id returned the wrong content type.");
    verify(str_contains((string) $response->getBody(), $message), "$id returned the wrong body.");
}

echo "PASS PHP-FIG autoloading, container, request, and response contracts.\n";
