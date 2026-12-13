<?php

declare(strict_types=1);

namespace NuPress\Lab;

/**
 * Resolves public URLs to the WordPress handlers exposed by the lab.
 */
final class PageRouter
{
    private array $pages = [];

    /** @param list<string> $publicPages */
    public function __construct(array $publicPages)
    {
        foreach ($publicPages as $route) {
            [$url, $page, $setup, $service] = array_pad(explode(' ', $route, 4), 4, '');
            $this->pages[$url] = [
                'page' => $page,
                'setup' => $setup === '-' ? '' : $setup,
                'service' => $service,
                'path_info' => '',
            ];
        }
    }

    /** @return list<string> */
    public function controllerServiceIds(): array
    {
        $ids = array_filter(
            array_column($this->pages, 'service'),
            static fn (string $id): bool => str_starts_with($id, 'factory:')
        );

        return array_values(array_unique($ids));
    }

    /** @return array{page: string, setup: string, service: string, path_info: string}|null */
    public function resolve(string $requestUri): ?array
    {
        $path = explode('?', $requestUri, 2)[0];
        if (preg_match('~^/[_0-9A-Za-z-]+(/wp-(?:admin|includes|content)/.*|/wp-[a-z-]+\.php)$~D', $path, $child)) {
            $path = $child[1];
        } elseif (preg_match('~^/[_0-9A-Za-z-]+(/(?:index|xmlrpc)\.php)$~D', $path, $child)) {
            $path = $child[1];
        }

        if (str_ends_with($path, '/') && isset($this->pages[$path . 'index.php'])) {
            $path .= 'index.php';
        }

        if (isset($this->pages[$path])) {
            return $this->pages[$path];
        }

        // Let WordPress rewrite virtual legacy endpoints.
        if (
            preg_match(
                '~/(?:wp-(?:atom|rdf|rss|rss2|feed|commentsrss2|register)\.php\z|wp-app\.php(?:/.*)?\z)~D',
                $path
            )
        ) {
            return $this->pages['/index.php'];
        }

        if (preg_match('~^(/[^?]+?\.php)(/.*)?$~Di', $path, $parts)) {
            if (!isset($this->pages[$parts[1]])) {
                return null;
            }

            $page = $this->pages[$parts[1]];
            $page['path_info'] = $parts[2] ?? '';
            return $page;
        }

        return $this->pages['/index.php'];
    }
}
