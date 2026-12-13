<?php

declare(strict_types=1);

use NuPress\Lab\Container;
use NuPress\Lab\Http\FixedResponseHandler;
use NuPress\Lab\OpmlController;
use NuPress\Lab\PageRouter;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Http\Message\ServerRequestInterface;

require_once '/opt/nupress-runtime/vendor/autoload.php';
require_once '/var/www/html/wp-includes/class-wp-page-response.php';

return (static function (): Container {
    $router = new PageRouter(file('/lab/public-php-routes.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
    $httpFactories = static function (): Psr17Factory {
        static $factory = null;
        return $factory ??= new Psr17Factory();
    };
    $fixedResponse = static function (int $status, string $contentType, string $body) use ($httpFactories): Closure {
        return static function () use ($status, $contentType, $body, $httpFactories): FixedResponseHandler {
            $http = $httpFactories();
            return new FixedResponseHandler($http, $http, $status, $contentType, $body);
        };
    };

    $services = [
        'router' => static fn (): PageRouter => $router,
        'server-request' => static function () use ($httpFactories): ServerRequestInterface {
            $factory = $httpFactories();
            return (new ServerRequestCreator($factory, $factory, $factory, $factory))->fromGlobals();
        },
        'not-found' => $fixedResponse(
            404,
            'text/html; charset=UTF-8',
            '<!doctype html><html lang="en"><title>Page not found</title><h1>Page not found</h1></html>'
        ),
        'retired-scripts' => $fixedResponse(410, 'text/plain; charset=UTF-8', 'Scripts are no longer concatenated.'),
        'retired-styles' => $fixedResponse(410, 'text/plain; charset=UTF-8', 'Styles are no longer concatenated.'),
        'post-by-email' => static fn (): Closure => static function (): void {
            global $mailserver_url, $controller;

            WP_Mail_Page_Controller::dispatch(
                WP_Page_Controller_Factories::get('post-by-email'),
                $mailserver_url,
                $controller
            );
        },
        'links-opml' => static fn (): OpmlController => new OpmlController(
            WP_Page_Controller_Factories::get('links-opml')($_GET),
            static fn (): WP_Page_Response => WP_Page_Response::for_headers(
                ['Content-Type: text/xml; charset=' . get_option('blog_charset')]
            )
        ),
    ];

    foreach ($router->controllerServiceIds() as $id) {
        $controller = substr($id, strlen('factory:'));
        $services[$id] = static fn (): Closure => WP_Page_Controller_Factories::get($controller);
    }

    return new Container($services);
})();
