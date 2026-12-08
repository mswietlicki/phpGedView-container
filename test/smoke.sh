#!/bin/sh
# Smoke test for a built image: the site starts, and Apache refuses what must
# never be served. No data needed: it runs on an empty, unconfigured site.
#
#   test/smoke.sh IMAGE [PORT]
set -eu
IMAGE=$1
PORT=${2:-28499}
# Under the repo, so Docker Desktop on Windows sees the same folder (pwd -W).
T="$(pwd -W 2>/dev/null || pwd)/.smoke-$$"
mkdir -p "$T"
NAME=pgv-smoke-$$
trap 'docker rm -f "$NAME" >/dev/null 2>&1 || true; rm -rf "$T"' EXIT

mkdir -p "$T/index" "$T/media"
cp src/config.dist "$T/index/config.php"
printf '<?php echo "ran";\n' > "$T/media/evil.php"
cp "$T/media/evil.php" "$T/media/upper.PHP"
mkdir -p "$T/media/thumbs" && cp "$T/media/evil.php" "$T/media/thumbs/evil.phtml"
chmod -R a+rwX "$T"

run() {
    docker rm -f "$NAME" >/dev/null 2>&1 || true
    docker run -d --name "$NAME" -p "127.0.0.1:$PORT:8080" -e PGV_COOKIE_SECURE=0 "$@" \
        -v "$T/index:/var/www/html/index" -v "$T/media:/var/www/html/media" \
        -v "$T/index/config.php:/var/www/html/config.php" "$IMAGE" >/dev/null
    for i in $(seq 1 30); do curl -s -o /dev/null "http://127.0.0.1:$PORT/" && return; sleep 1; done
    docker logs "$NAME"; exit 1
}
code() { curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:$PORT/$1"; }
fail=0
expect() { # path, allowed codes
    c=$(code "$1")
    case " $2 " in *" $c "*) echo "ok   /$1 -> $c";; *) echo "FAIL /$1 -> $c (want $2)"; fail=1;; esac
}

run
expect ''                         '200 302'
expect index.php                  '200 302'
# The mounted data folder has no .htaccess of its own: the image must refuse it.
expect index/config.php           '403'
expect index/                     '403'
expect includes/session.php       '403'
expect languages/lang.en.php      '403'
expect config.php                 '403'
expect media/evil.php             '403'
expect media/upper.PHP            '403'
expect media/thumbs/evil.phtml    '403'
expect install.php                '403'
expect genservice.php             '403'
expect client.php                 '403'
expect addremotelink.php          '403'
expect build.xml                  '403'
expect config.dist                '403'
# The maps: Leaflet (added at build time) and the adapter are served; the helper isn't.
expect modules/googlemap/leaflet/leaflet.js             '200'
expect modules/googlemap/leaflet/images/marker-icon.png '200'
expect modules/googlemap/gmaps-leaflet.js               '200'
expect modules/googlemap/map_scripts.php                '403'
# The MCP server: off while no token exists, its code never served, and never
# answering through a reverse proxy. (test/mcp_test.py tests the rest on real data.)
expect mcp.php                    '404'
expect includes/mcp/server.php    '403'
c=$(curl -s -o /dev/null -w '%{http_code}' -X POST -H 'X-Forwarded-For: 203.0.113.9' "http://127.0.0.1:$PORT/mcp.php")
[ "$c" = 403 ] && echo "ok   mcp.php through a proxy -> 403" || { echo "FAIL mcp.php through a proxy -> $c (want 403)"; fail=1; }
docker exec "$NAME" pgv-mcp-token list | grep -q 'no tokens' && echo "ok   pgv-mcp-token runs" || { echo "FAIL pgv-mcp-token list"; fail=1; }
hdr=$(curl -s -D - -o /dev/null "http://127.0.0.1:$PORT/index.php")
echo "$hdr" | grep -qi '^x-powered-by' && { echo "FAIL X-Powered-By is sent"; fail=1; } || echo "ok   no X-Powered-By"
echo "$hdr" | grep -qi '^x-content-type-options: nosniff' && echo "ok   nosniff" || { echo "FAIL no nosniff"; fail=1; }
echo "$hdr" | grep -qi '^server: apache/[0-9]' && { echo "FAIL Server shows the version"; fail=1; } || echo "ok   Server hides the version"

# Not root, and the code can't be changed by the web server.
[ "$(docker exec "$NAME" id -u)" != 0 ] && echo "ok   runs as $(docker exec "$NAME" id -un)" || { echo "FAIL runs as root"; fail=1; }
docker exec "$NAME" sh -c 'touch /var/www/html/x 2>/dev/null || touch /var/www/html/includes/x 2>/dev/null' \
    && { echo "FAIL code folder is writable"; fail=1; } || echo "ok   code is read-only"

# The installer opens only with PGV_ALLOW_INSTALL=1.
run -e PGV_ALLOW_INSTALL=1
expect install.php                '200'

exit $fail
