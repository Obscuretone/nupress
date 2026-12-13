# NuPress

NuPress is an open-source CMS fork of [WordPress 7.2](https://github.com/WordPress/WordPress/tree/911ec97ba04253128a0d7c90a0dad65341a33ca4). It changes how WordPress loads code, handles requests and accesses data. The refactor aims to preserve the URLs, hooks and public PHP APIs that existing sites, plugins and themes rely on.

The refactor follows Paul M. Jones's [*Modernizing Legacy Applications in PHP*](https://leanpub.com/mlaphp). The [modernization procedure](docs/modernization.md) walks through how we applied the book to WordPress and how to reproduce the checks.

## Run NuPress locally

The development lab requires Docker Compose, OpenSSL and Python 3. NuPress requires PHP 8.4 or newer, and the lab supplies a pinned PHP 8.4 runtime.

```sh
git clone https://github.com/Obscuretone/nupress.git
cd nupress
./lab/bootstrap.sh
python3 lab/check.py
```

Visit [http://127.0.0.1:8789/](http://127.0.0.1:8789/). The demo admin username is `lab-admin`. The bootstrap script writes its generated password to `.lab-secrets/admin-password`. The lab stores its database and uploads in Docker volumes.

## The refactor by chapter

Each checkpoint links to the code or decision that completed the chapter.

| Chapter | What we did in NuPress | Checkpoint |
| --- | --- | --- |
| 1. Inventory the legacy application | Traced the front end, login and admin entry points through bootstrap. The sitemap subsystem was the first place we tested a change to class loading. | [`99da0378`](https://github.com/Obscuretone/nupress/commit/99da0378a9fb671e51caa23d7804fb4c231ec7ea) |
| 2. Set up a repeatable baseline | Pinned WordPress 7.2 and the Docker runtime. Recorded HTTP and sitemap behavior and ran the upstream single-site and multisite suites. | [`14498e85`](https://github.com/Obscuretone/nupress/commit/14498e85fd6193230a54ae323f08d09691e5a2bb) |
| 3. Autoload core classes | Generated a class map for eligible WordPress core symbols. The map pointed at their existing files, and bootstrap still handled files that executed code on load. | [`bbe4657b`](https://github.com/Obscuretone/nupress/commit/bbe4657be50c53c752da57a26d51d67ab2ca22ad) |
| 4. Consolidate class and function definitions | Moved function bodies into implementation classes. The original WordPress functions became compatibility wrappers, and existing include paths continued to register them. | [`11197a1b`](https://github.com/Obscuretone/nupress/commit/11197a1b8c0a1441476f24ff9994f77a65d8102f) |
| 5. Pass dependencies explicitly | Replaced direct reads of globals and request state inside core classes with explicit dependencies. For example, query classes received database and state providers. | [`016830b7`](https://github.com/Obscuretone/nupress/commit/016830b7ee652ea9c55a49eb9d20b49e21f93d86) |
| 6. Move object creation into factories | Pulled object construction out of the code that used those objects. Factories supplied dependencies for areas such as REST, media and the block editor. | [`718eceb3`](https://github.com/Obscuretone/nupress/commit/718eceb359676eaab56a7262448b38ed1500ffc3) |
| 7. Add regression tests | Added tests for injected dependencies and independent shortcode registries alongside the upstream WordPress suites. | [`2b973f6f`](https://github.com/Obscuretone/nupress/commit/2b973f6f70ec6bb541ed24c78b8be65ec8a09fcb) |
| 8. Move SQL into gateways | Gave gateways responsibility for SQL construction and execution for posts, comments, options, metadata, users, taxonomy and multisite data. | [`b39ff0c9`](https://github.com/Obscuretone/nupress/commit/b39ff0c9cb1a64304ef0d2d741bda465bca04bd1) |
| 9. Extract application workflows | Moved multi-step operations such as bulk post changes, comment moderation and plugin activation into transaction classes. | [`70584e72`](https://github.com/Obscuretone/nupress/commit/70584e7249f9d547e55c77069f483fd1d705c6ab) |
| 10. Extract presentation into views | Moved markup for admin pages, installer screens and other responses into scoped PHP templates under `wordpress/views/`. | [`81b81ac6`](https://github.com/Obscuretone/nupress/commit/81b81ac6fd7d04c24244f1534cf553f2d5c5ac44) |
| 11. Move page actions into controllers | Extracted request handling from page scripts into controllers for screens such as the Customizer and Widgets. The original URLs and entry scripts still worked. | [`6c4bef44`](https://github.com/Obscuretone/nupress/commit/6c4bef44f8126f810647f5999f5ed5792d28b466) |
| 12. Replace includes inside classes | Used explicit loaders and renderers for templates, generated manifests and initialization. Kept the load order for bootstrap code and drop-ins. | [`1d967549`](https://github.com/Obscuretone/nupress/commit/1d967549a03286c58497da5d903376c308539e85) |
| 13. Separate the public document root | Staged an explicit list of PHP routes and approved static assets for Apache. Configuration and core implementation stayed outside the web root. | [`6ea6e502`](https://github.com/Obscuretone/nupress/commit/6ea6e50212ba045742284b4297498c2bd7d9cd72) |
| 14. Route URLs through a front controller | Dispatched public paths through a single entry point while preserving existing URLs and redirects such as `/wp-admin` to `/wp-admin/`. | [`57346ab5`](https://github.com/Obscuretone/nupress/commit/57346ab59b805c392e37622d217f705e679e470e) |
| 15. Share common page dispatch | Centralized repeated admin setup and terminal responses while preserving the order in which page handlers sent headers and output. | [`6dc0246f`](https://github.com/Obscuretone/nupress/commit/6dc0246f6601a29a1ef9dc9b350856c29e162b52) |
| 16. Compose dependencies in a container | Moved router and controller construction into named services. Controllers are resolved after the WordPress bootstrap they need. | [`4b085856`](https://github.com/Obscuretone/nupress/commit/4b0858566ee12ef3d21e9b72b83f16e18768bf49) |
| 17. Decide what to do next | We kept WordPress as the foundation so existing sites could keep their plugins, themes and data. We cleaned up the source layout, adopted PHP-FIG standards in the lab runtime and tested compatibility before publishing. | [Chapter 17 decision](docs/modernization.md#chapter-17-outcome) |

## PHP-FIG standards

NuPress adopts PSR-1, PSR-4 and PSR-12 for its own lab classes, PSR-11 for the request container, and PSR-7, PSR-15 and PSR-17 for HTTP responses handled by the lab. The [standards and verification](docs/modernization.md#php-fig-standards) explain where each applies and how to check it.

## License

NuPress is based on WordPress and retains its [GPL-2.0-or-later license and upstream notices](wordpress/license.txt).
