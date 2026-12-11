# WordPress modernization lab

This private fork starts at the upstream WordPress 7.2 release. Each `chapter/` branch builds on the previous chapter. Test observable behavior before and after each source change.

## Chapter 1 — Legacy applications

- `index.php` enters the front-end bootstrap through `wp-blog-header.php`. `wp-login.php` and the admin scripts have their own entry points. Include all three surfaces in the baseline.
- `wp-settings.php` loads core, plugins, and the active theme in a deliberate order. The sitemap subsystem is a small candidate for a class-loading pilot. Preserve class availability before plugin loading and keep class files at their existing paths.
- WordPress already has a front controller, a database abstraction, hooks, and subsystem autoloaders. Use the book’s sequence where it fits the code. Keep compatibility decisions explicit before changing plugin or theme contracts.

## Run the lab

On Defiant, run `./lab/bootstrap.sh` from the checkout, then `./lab/check.py`. The bootstrap requires Docker Compose, OpenSSL, and the host’s existing Docker sudo access. The checks use Python 3.

Open an SSH tunnel to Defiant with local port `8789` forwarded to `127.0.0.1:8789` on the server. The site is at `http://127.0.0.1:8789/`. The synthetic admin username is `lab-admin`. Its password is in `.lab-secrets/admin-password` on Defiant.

MySQL and uploaded files use named Docker volumes. The container reads core and the bundled themes and plugins from the Git checkout. Run the checks from Defiant after switching chapters.
