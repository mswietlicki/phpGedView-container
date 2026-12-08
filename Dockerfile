# PhpGedView image: the code in src/ (PhpGedView SVN trunk r7369 plus this repo's
# changes) on PHP 8.4 with Apache, Debian 13.
#
# - Apache listens on 8080 and the container runs as www-data, not root.
# - The code belongs to root and can't be changed by the web server. Only the two
#   mounted folders are writable: index/ (config.php, database, GEDCOM files, logs)
#   and media/ (photos).
# - Apache itself refuses index/, PHP in media/, the code folders, the SOAP and
#   remote-link endpoints and the installer (docker/apache-phpgedview.conf), so
#   nothing depends on .htaccess files any more.

# Leaflet, for the maps on OpenStreetMap (src/modules/googlemap/gmaps-leaflet.js).
# npm checks the package against the registry's integrity hash.
FROM node:22-alpine@sha256:4e5e4d771c83a7427bf92fa7706b43a3bb0e0374ff2583319a4af2e46e05e694 AS leaflet
WORKDIR /tmp/leaflet
RUN set -eux; \
    npm pack --silent leaflet@1.9.4; \
    tar -xzf leaflet-1.9.4.tgz; \
    mkdir -p /out/images; \
    cp package/dist/leaflet.js package/dist/leaflet.css package/LICENSE /out/; \
    cp package/dist/images/*.png /out/images/

FROM php:8.4-apache-trixie@sha256:95c1a1dfaaffef4bcfee563838c50620457a3c00196c4bf5ddb66934d707fea2

RUN set -eux; \
    savedAptMark="$(apt-mark showmanual)"; \
    apt-get update; \
    apt-get install -y --no-install-recommends libfreetype-dev libjpeg62-turbo-dev libpng-dev libwebp-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp; \
    docker-php-ext-install -j"$(nproc)" gd; \
    apt-mark auto '.*' > /dev/null; \
    apt-mark manual $savedAptMark; \
    find /usr/local -type f -name '*.so*' -exec ldd '{}' ';' \
      | awk '/=>/ { so = $(NF-1); if (index(so, "/usr/local/") == 1) { next }; gsub("^/(usr/)?", "", so); printf "*%s\n", so }' \
      | sort -u | xargs -r dpkg-query --search | cut -d: -f1 | sort -u | xargs -r apt-mark manual; \
    apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false; \
    rm -rf /var/lib/apt/lists/*; \
    php -m | grep -qx gd

RUN set -eux; \
    mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"; \
    sed -ri 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf; \
    sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:8080>/' /etc/apache2/sites-available/000-default.conf; \
    sed -ri 's/^ServerTokens .*/ServerTokens Prod/; s/^ServerSignature .*/ServerSignature Off/' /etc/apache2/conf-available/security.conf; \
    a2enmod headers; \
    a2disconf docker-php

COPY docker/php-phpgedview.ini "$PHP_INI_DIR/conf.d/phpgedview.ini"
COPY docker/opcache-blacklist.txt /usr/local/etc/php/opcache-blacklist.txt
COPY docker/apache-phpgedview.conf /etc/apache2/conf-available/phpgedview.conf
RUN a2enconf phpgedview && apache2ctl -t

COPY --chown=root:root --chmod=755 src/ /var/www/html/
COPY --from=leaflet --chown=root:root /out/ /var/www/html/modules/googlemap/leaflet/
# Tokens for the MCP server (mcp.php): docker exec <container> pgv-mcp-token create <username>
COPY --chown=root:root --chmod=755 bin/pgv-mcp-token /usr/local/bin/pgv-mcp-token
RUN set -eux; \
    chown root:root /var/www/html; \
    chmod 755 /var/www/html; \
    find /var/www/html -type f -exec chmod 644 {} +

# Session cookies are HTTPS-only by default. Set PGV_COOKIE_SECURE=0 only for
# plain-HTTP tests, and PGV_ALLOW_INSTALL=1 only to run the installer.
# PGV_DEFAULT_LANGUAGE is the language for every visitor until they pick another one
# (empty: the browser's language, as upstream). TZ is also PHP's time zone.
ENV PGV_COOKIE_SECURE=1 \
    PGV_ALLOW_INSTALL=0 \
    PGV_DEFAULT_LANGUAGE=polish \
    TZ=Europe/Warsaw

USER www-data
EXPOSE 8080
