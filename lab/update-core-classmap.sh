#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
. ./lab/docker.sh

draft=$(mktemp .lab-tests/classmap.XXXXXX)
trap 'rm -f "$draft"' EXIT
image=$(wp_lab_compose images -q wordpress)
test -n "$image"
wp_lab_docker run --rm --network none --entrypoint php \
    -v "$PWD/wordpress:/core:ro" -v "$PWD/lab:/lab:ro" \
    -v "$PWD/.lab-tests/vendor:/deps:ro" "$image" \
    /lab/build-core-classmap.php /core /deps/autoload.php "${1:-}" > "$draft"

map=wordpress/wp-includes/core-classmap.php
case ${1:-} in
    --check) cmp "$draft" "$map" ;;
    --report) cat "$draft" ;;
    '') chmod 644 "$draft"; mv "$draft" "$map" ;;
    *) printf 'Usage: %s [--check|--report]\n' "$0" >&2; exit 2 ;;
esac
