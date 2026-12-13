<?php

declare(strict_types=1);

namespace NuPress\Lab;

use Closure;
use WP_Links_Opml_Page_Controller;
use WP_Page_Response;

final class OpmlController
{
    public function __construct(private WP_Links_Opml_Page_Controller $opml, private Closure $createHeaders)
    {
    }

    public function __invoke(): WP_Page_Response
    {
        ($this->createHeaders)()->send();
        return ($this->opml)();
    }
}
