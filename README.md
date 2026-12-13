# nupress

nupress is a private CMS fork based on the upstream WordPress 7.2 release. Each `chapter/` branch builds on the previous chapter. Test observable behavior before and after each source change.

## Chapter 1 — Legacy applications

- `index.php` enters the front-end bootstrap through `wp-blog-header.php`. `wp-login.php` and the admin scripts have their own entry points. Include all three surfaces in the baseline.
- `wp-settings.php` loads core, plugins, and the active theme in a deliberate order. The sitemap subsystem is a small candidate for a class-loading pilot. Preserve class availability before plugin loading and keep class files at their existing paths.
- WordPress already has a front controller, a database abstraction, hooks, and subsystem autoloaders. Use the book’s sequence where it fits the code. Keep compatibility decisions explicit before changing plugin or theme contracts.

## Run the lab

NuPress requires PHP 8.4 or newer. The lab pins its supported PHP 8.4 image and disables automatic cron spawning and file modifications. Scheduled jobs and core, plugin and theme upgrades require verification in a deployment that enables them.

Run `./lab/bootstrap.sh` from the checkout, then `./lab/check.py`. On the Mac, the scripts use Docker Desktop and `docker compose`. On Defiant, they use the lab’s existing Docker sudo access. The lab also requires OpenSSL and Python 3.

Open `http://127.0.0.1:8789/` on the host running the lab. To use the Defiant lab remotely, forward that port over SSH. The synthetic admin username is `lab-admin`, with its password in `.lab-secrets/admin-password` in the lab checkout.

MySQL and uploaded files use named Docker volumes. The container reads core and the bundled themes and plugins from the Git checkout. Recreate the WordPress container when changing the staged document root, then run the checks.

The WordPress lab image installs the PHP-FIG runtime from `lab/composer.lock` on top of the pinned WordPress image. Run `docker compose up -d --build wordpress` to rebuild it after a dependency change.

## Chapter 2 — Prerequisites and test commands

Git records the upstream release, the tested baseline, and a separate branch for each chapter. The Compose image pins the PHP version used by both the site and the test runner. Follow [WordPress PHP Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/) for changed core code, and use Git search or an editor’s project search to check all callers.

Run these checks from the lab checkout at the baseline and after each chapter. On Defiant, use `sudo -n docker-compose` for the direct Compose command.

```sh
./lab/check.py
docker compose exec -T wordpress php /lab/check-sitemaps.php
./lab/test-core.sh --verbose
./lab/test-core.sh --verbose -c tests/phpunit/multisite.xml
./lab/test-fixtures.sh
docker compose exec -T wordpress php /lab/check-psr.php
```

The core runner stages the current checkout in a temporary container and uses the upstream WordPress 7.2.0 tests. It starts a fresh database on an internal Docker network for each run. First use fetches the pinned test source and PHPUnit into the Git-ignored `.lab-tests/` directory and builds the test image. That image has XSL for sitemap tests, Xdebug for header assertions, and `de_DE.UTF-8` for decimal-comma tests. Extra PHPUnit arguments, such as `--group sitemaps`, can narrow an iteration while working on a chapter.

`test-fixtures.sh` runs both AJAX suites and checks fixture-dependent cases with `--fail-on-skipped`. It runs focused checks against real Memcached, MariaDB, and MariaDB with `utf8mb3` post columns. It also covers subdomain routing, legacy multisite file rewriting, debug logging, and unlimited PHP memory. Each check starts its own temporary database. Use the same selection to rerun an individual fixture, for example:

```sh
WP_TEST_FIXTURE=legacy-charset ./lab/test-core.sh --fail-on-skipped \
    --filter test_saving_post_emoji_uses_the_storage_charset
```

The full core runs report the upstream skip reasons. The regular suite still includes cases gated on unsupported HTML parser behavior, specific PHP or ImageMagick versions, and historical database behavior. Run `./lab/test-core.sh --verbose --group html-api-web-platform-tests` to audit the upstream HTML parser fixtures separately. The live `external-http` group needs Internet access and is excluded by the upstream configuration used in this offline lab. Record the full results and the strict fixture results before advancing a chapter branch.

After the first core test run, `python3 -B lab/check-compatibility.py` checks old class signatures, cache drop-ins, serialized blocks and legacy entry points. With the lab already running, `bash lab/test-http-parity.sh` compares responses against stock WordPress and checks an upgraded multisite fixture through Apache. It uses its own temporary database and listeners. Staging includes ordinary CSS, JavaScript and other approved static files under `wp-content/mu-plugins`. Place assets inside the checkout for staging. Symlinked files, hidden files and PHP source are excluded from the public tree.

## Chapter 3 — Core autoloading

WordPress registers the class-map autoloader before its initialization class includes. The map holds 295 eligible WordPress-owned symbols at their existing paths. Executable or conditional files, duplicate declarations, bundled code, and classes whose parents require existing loaders retain their load paths. The report accounts for those definitions before the Chapter 4 consolidation.

After preparing the test dependencies in Chapter 2, regenerate or verify the map:

```sh
./lab/update-core-classmap.sh
./lab/update-core-classmap.sh --check
./lab/update-core-classmap.sh --report
docker compose exec -T wordpress php /lab/check-core-autoload.php
```

The isolated check loads each mapped symbol and verifies its class file. The HTTP and sitemap checks exercise the normal boot sequence.

## Chapter 13 — Public document root

Apache serves `/var/www/public`. At container startup the lab builds this directory from `lab/public-php-routes.txt` and recognized static assets. WordPress still loads its configuration and implementation from `/var/www/html`, outside the document root. The existing uploads volume is served at `/wp-content/uploads/` with PHP disabled.
