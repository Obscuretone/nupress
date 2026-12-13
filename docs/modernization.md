# How we modernized WordPress into NuPress

We used Paul M. Jones's [*Modernizing Legacy Applications in PHP*](https://leanpub.com/mlaphp) to order the work. The [chapter table](../README.md#the-refactor-by-chapter) links to the Git checkpoints. This procedure covers the source refactor and its test lab.

## 1. Establish a baseline

Start from the exact [WordPress 7.2 release commit](https://github.com/WordPress/WordPress/tree/911ec97ba04253128a0d7c90a0dad65341a33ca4). In Chapter 2 we put the upstream tree in `wordpress/` and pinned the application image, PHP version, database and PHPUnit dependencies. We created a synthetic site and recorded the normal front-end, login and admin responses, feeds, sitemaps and an authenticated export. Run the upstream tests in both single-site and multisite mode before changing internals. Record the warnings and skipped cases along with failures so later results have a baseline.

## 2. Refactor in chapter order

Start each chapter branch from the verified checkpoint for the previous one. Keep changes small enough to compare behavior before and after each step. The first class-loading change used sitemaps because the subsystem had a small set of classes and observable XML responses. Regenerate the [core class map](../wordpress/wp-includes/core-classmap.php) when class paths or eligible definitions change.

The main compatibility boundary was the code called by plugins and themes. We kept public function names and signatures, class names, hook names and include paths where integrations rely on them. Within that boundary, move functions into classes, replace implicit globals with explicit dependencies, and extract object creation into factories. Next, move database access to gateways, workflows to transaction classes and rendering to views. Page controllers can then delegate to those components when they handle a request.

Once the page flow is explicit, use the application loaders for class files, templates and generated data. Stage the public document root from [the route list](../lab/public-php-routes.txt) and the static assets. Route requests through the [front controller](../lab/front-controller.php), checking old URLs and redirects before sharing more dispatch code. The final chapter puts the construction of controllers behind [named services](../lab/services.php).

Use the checkpoint before and after any chapter to see its complete diff. For example, this shows the changes from the end of Chapter 7 to the end of Chapter 8.

```sh
git log --oneline 2b973f6f..b39ff0c9
git diff --stat 2b973f6f b39ff0c9
```

## 3. Verify before advancing

These are the commands on the current branch. When reproducing an older checkpoint, use the lab scripts available at that commit. Start the lab as described in the [README](../README.md#run-nupress-locally). On macOS, use Docker Desktop and `docker compose`. The Linux host used for the original lab runs these commands via `sudo -n docker-compose`. The lab disables automatic cron spawning and file modifications. Verify scheduled jobs and core, plugin and theme updates separately in a deployment that enables them.

```sh
python3 lab/check.py
docker compose exec -T wordpress php /lab/check-sitemaps.php
./lab/test-core.sh --verbose
./lab/test-core.sh --verbose -c tests/phpunit/multisite.xml
./lab/update-core-classmap.sh --check
docker compose exec -T wordpress php /lab/check-core-autoload.php
./lab/test-fixtures.sh
docker compose exec -T wordpress php /lab/check-psr.php
python3 -B lab/check-compatibility.py
bash lab/test-http-parity.sh
```

The core runner fetches pinned WordPress 7.2.0 test sources and PHPUnit into `.lab-tests/` on first use and creates a disposable database per run. Its image includes XSL, Xdebug and the `de_DE.UTF-8` locale. Pass `--group sitemaps` for a focused run. The class-map generator uses the dependencies installed by the runner. Use `./lab/update-core-classmap.sh --report` to inspect symbols excluded from the map.

The strict fixture matrix adds both AJAX suites and tests features that require particular environments. It runs against Memcached, MariaDB and legacy `utf8mb3` storage, and also exercises subdomain routing, old multisite upload URLs, debug logging and unlimited PHP memory. An individual case can be reproduced with its fixture.

```sh
WP_TEST_FIXTURE=legacy-charset ./lab/test-core.sh --fail-on-skipped \
    --filter test_saving_post_emoji_uses_the_storage_charset
```

The full upstream runs still report skips for cases that require particular parser behavior, runtimes or historical database behavior. Use `./lab/test-core.sh --verbose --group html-api-web-platform-tests` to inspect the HTML parser cases. The lab's upstream test configuration excludes the live `external-http` group.

The compatibility check uses your host's `php` executable (8.4 or newer) and the stock test source prepared by the core runner. It exercises legacy subclasses, object-cache drop-ins and serialized objects. The HTTP parity script uses temporary fixture data to compare URLs and redirects with stock WordPress under pretty and plain permalinks. It also runs an upgraded multisite fixture through Apache. The smoke check covers the installed lab, including login and authenticated admin actions.

## After Chapter 16

Development started in a Docker lab on a Linux server. During Chapter 16 we moved the checkout, database and uploads to a Mac. We verified Git refs and repository integrity, restored the database and uploads with fresh database credentials and salts, then reran the smoke checks and compared the site with stock WordPress.

## Chapter 17 outcome

We chose to keep WordPress as the foundation for NuPress. Existing sites depend on its plugin and theme APIs, database schema, stored objects and public URLs. Keeping those contracts lets us change internal components one at a time and compare behavior against stock WordPress.

We [moved application classes out of the WordPress root](https://github.com/Obscuretone/nupress/commit/9b539aa2ad), [adopted PHP-FIG interfaces in the lab runtime](https://github.com/Obscuretone/nupress/commit/38616996b8), and [fixed the compatibility problems found in review](https://github.com/Obscuretone/nupress/commit/1e1159aaab). The rebrand also kept historical WordPress attribution and identifiers that integrations rely on.

The [published revision](https://github.com/Obscuretone/nupress/commit/c37ba83249f6d1e12a5a4953e1f8368c21b592dc) passed 32,933 single-site tests and 33,818 multisite tests with zero failures. Both suites reported 86 warnings, with 78 skips in single-site and 81 in multisite. The strict matrix ran 968 tests with zero skips or failures. The lab covers stock WordPress and the documented fixtures. Before migrating an existing site, rehearse the upgrade with a copy of its database, plugins, theme and uploads.

## PHP-FIG standards

The adopted [PHP-FIG standards](https://www.php-fig.org/psr/) are scoped to NuPress's lab runtime. WordPress compatibility code under `wordpress/` follows the [WordPress PHP Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/) and retains its native bootstrap, hooks, cache and HTTP APIs.

| Standard | Where NuPress uses it |
| --- | --- |
| PSR-1 and PSR-12 | Basic coding conventions and formatting for the classes in [`lab/src/`](../lab/src/) and the service definitions in [`lab/services.php`](../lab/services.php). |
| PSR-4 | Composer maps `NuPress\Lab\` to `lab/src/` in [`lab/composer.json`](../lab/composer.json). The WordPress core class map still loads WordPress classes. |
| PSR-11 | The [request container](../lab/src/Container.php) resolves named services and uses the standard exceptions for missing services and factory failures. |
| PSR-7, PSR-15 and PSR-17 | The lab represents requests and responses with PSR-7 messages. [PSR-15 handlers](../lab/src/Http/FixedResponseHandler.php) use PSR-17 factories to build the lab's 404 and retired asset responses. |

The [PHP-FIG contract check](../lab/check-psr.php) exercises autoloading, container lookup and exceptions, request creation, and handler output. Run it in the active lab with `docker compose exec -T wordpress php /lab/check-psr.php`. Run `phpcs --standard=PSR12 lab/src lab/services.php` with PHP_CodeSniffer to check the coding conventions. After changing the dependencies locked in [`lab/composer.lock`](../lab/composer.lock), rebuild the runtime with `docker compose up -d --build wordpress`.
