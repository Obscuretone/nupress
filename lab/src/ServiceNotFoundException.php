<?php

declare(strict_types=1);

namespace NuPress\Lab;

use Psr\Container\NotFoundExceptionInterface;

final class ServiceNotFoundException extends ContainerException implements NotFoundExceptionInterface
{
}
