# nupress

nupress is a private CMS fork based on the upstream WordPress 7.2 release. Each `chapter/` branch builds on the previous chapter. Test observable behavior before and after each source change.

## Chapter 1 — Legacy applications

- `index.php` enters the front-end bootstrap through `wp-blog-header.php`. `wp-login.php` and the admin scripts have their own entry points. Include all three surfaces in the baseline.
- `wp-settings.php` loads core, plugins, and the active theme in a deliberate order. The sitemap subsystem is a small candidate for a class-loading pilot. Preserve class availability before plugin loading and keep class files at their existing paths.
- WordPress already has a front controller, a database abstraction, hooks, and subsystem autoloaders. Use the book’s sequence where it fits the code. Keep compatibility decisions explicit before changing plugin or theme contracts.

## Run the lab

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
./lab/test-core.sh
./lab/test-core.sh -c tests/phpunit/multisite.xml
docker compose exec -T wordpress php /lab/check-psr.php
```

The core runner stages the current checkout in a temporary container and uses the upstream WordPress 7.2.0 tests. It starts a fresh MySQL database on a temporary private Docker network for each run. First use fetches the pinned test source and PHPUnit into the Git-ignored `.lab-tests/` directory. Extra PHPUnit arguments, such as `--group sitemaps`, can narrow an iteration while working on a chapter. Record the complete configured suites and any upstream skips before advancing the chapter branch.

To include the sitemap renderer's XSL tests, build a test image from the installed Compose image:

```sh
sudo -n docker tag "$(sudo -n docker-compose images -q wordpress)" wpcms-core-test:base
sudo -n env DOCKER_BUILDKIT=0 docker build --build-arg WORDPRESS_IMAGE=wpcms-core-test:base \
    -t wpcms-core-test:xsl -f lab/core-tests/Dockerfile lab/core-tests
WP_TEST_IMAGE=wpcms-core-test:xsl ./lab/test-core.sh
WP_TEST_IMAGE=wpcms-core-test:xsl ./lab/test-core.sh -c tests/phpunit/multisite.xml
```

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
