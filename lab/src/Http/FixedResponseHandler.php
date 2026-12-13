<?php

declare(strict_types=1);

namespace NuPress\Lab\Http;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class FixedResponseHandler implements RequestHandlerInterface
{
    public function __construct(
        private ResponseFactoryInterface $responses,
        private StreamFactoryInterface $streams,
        private int $status,
        private string $contentType,
        private string $body
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->responses->createResponse($this->status)
            ->withHeader('Content-Type', $this->contentType)
            ->withBody($this->streams->createStream($this->body));
    }
}
