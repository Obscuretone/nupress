<?php

declare(strict_types=1);

namespace NuPress\Lab\Http;

use Psr\Http\Message\ResponseInterface;

final class ResponseEmitter
{
    public static function emit(ResponseInterface $response): void
    {
        foreach ($response->getHeaders() as $name => $values) {
            foreach ($values as $index => $value) {
                header("$name: $value", $index === 0);
            }
        }

        http_response_code($response->getStatusCode());
        echo $response->getBody();
    }
}
