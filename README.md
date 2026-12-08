# phpGedView-container

PhpGedView (PGV) is a web genealogy program: view and edit a family tree in the browser, with privacy settings, GEDCOM import and export, and photos. Its last release was 4.2.4 in 2011. Development stopped at version 4.3 in SVN trunk.

This repo keeps PhpGedView alive for a family site whose users know its screens well. The aim is to keep the pages, the addresses and the way things work as they are, while bringing what is underneath up to date and making it secure. Small visual changes are fine: the family should still find everything where it was.

## What's here

| Path | What |
|---|---|
| `src/` | The PhpGedView code that is served. It started as SVN trunk r7369 (`https://svn.code.sf.net/p/phpgedview/svn/trunk/phpGedView@7369`), unchanged in the first commit. Every change since is an ordinary commit. |
| `Dockerfile` | Builds the image from `src/`: PHP 8.4 with Apache on Debian 13. |
| `docker/` | The image's Apache and PHP settings. |
| `test/smoke.sh` | Starts an image on an empty site and checks what must and must not be served. |
| `test/compare.py` | Serves the same data from two images and diffs every page (see "Testing a change"). |
| `test/mcp_test.py` | Tests the MCP server on a copy of a site's data (see "MCP server for AI agents"). |
| `src/mcp.php`, `src/includes/mcp/`, `bin/pgv-mcp-token` | The read-only MCP server for AI agents, and the command that hands out its tokens. |
| `.github/workflows/build.yml` | Checks the PHP syntax and builds the image. It runs `test/smoke.sh`, then pushes to `ghcr.io/mswietlicki/phpgedview` on `main`. |
| `docker-compose.yml`, `config/`, `index/`, `media/` | A local test run. |

Before this repo held the code, the image downloaded a SourceForge snapshot at build time and patched it with `sed`. Those patches are now the second commit. The SourceForge snapshot link no longer works, but SVN still does.

## The data folder must not be served

PhpGedView keeps its data in `index/`, inside the web root: `config.php`, the SQLite database with users and password hashes, GEDCOM files, logs and backups. The code ships `index/.htaccess` (`deny from all`). But **mounting a host folder over `/var/www/html/index` hides that file**, and then anyone can download the database and the full family tree.

Since the PHP 8.4 image, Apache itself refuses `index/` and the other code folders, and it ignores `.htaccess` files altogether. A host folder's own `.htaccess` (`Require all denied`) is still a good second layer for older images. Either way, check from outside that `https://<site>/index/config.php` answers 403 or 404.

## Running the image

- Apache listens on **8080**, and the container runs as `www-data` (uid 33), not root. The code belongs to root and is read-only.
- Mount the data folder at `/var/www/html/index`, its `config.php` also at `/var/www/html/config.php`, and photos at `/var/www/html/media`. uid 33 must be able to write to all three.
- Apache refuses:
  - `index/` and the folders that only hold code;
  - any PHP file in `media/`;
  - the SOAP web service and remote links (`genservice.php`, `client.php`, `addremotelink.php`);
  - command-line tools and build files.
- Session cookies are HTTPS-only, can't be read by scripts, and aren't sent with requests from other sites. `X-Powered-By` is gone and `Server` doesn't show a version.
- Behind a reverse proxy that ends HTTPS, links use the scheme from `X-Forwarded-Proto` and the host and port from the `Host` header, not Apache's own port 8080.
- Browsers may keep styles and scripts for a day, icons and photos for a week. Uploads up to 25 MB a file.

| Variable | Default | |
|---|---|---|
| `PGV_COOKIE_SECURE` | `1` | Set `0` only to log in over plain HTTP, such as a local test. |
| `PGV_ALLOW_INSTALL` | `0` | Set `1` to open `install.php` for a first setup. |
| `PGV_DEFAULT_LANGUAGE` | `polish` | The language every visitor sees until they pick another one. A user's own setting still wins. Empty: the browser's language, as upstream. |
| `TZ` | `Europe/Warsaw` | Also PHP's time zone, for "server time" and change dates. |
| `PGV_MCP_ALLOW_PROXIED` | `0` | Set `1` to let the MCP server answer requests that came through a reverse proxy. |

## Changes to what visitors see

- The header is one row: the site's name (`HOME_SITE_TEXT` in the tree's settings, displayed as a tree wordmark for "Świetliccy") instead of the PhpGedView logo and the tree's title, then search, language and a large login button (logged in: the user's name, Administration and Log out). The login page has larger fields and button. The page title no longer ends in "- PhpGedView".
- The PhpGedView project's site and wiki are gone, so their links are too: the "Powered by" badge in the footer, the wiki entries in the Help menu, and the links in RSS, reports and the sample news text. Help texts still mention them.
- The welcome page, unless an administrator has set up its blocks, shows changes waiting for review (editors only), today's and coming anniversaries, the tree's statistics and a random photo. Upstream also showed a cookie notice, a sample news item, empty favourites, the server time and who is logged in.
- Photos without a title show their name ("Fredek") instead of their file path (`F:\Zdjecia\Rodzina\Fredek.jpg`).
- A photo whose recorded file name differs from the file on disk only in case (`Adam.JPG` for `Adam.jpg`), or that sits in a subfolder of `media/`, is still found. Its thumbnail is made in the same subfolder of `media/thumbs/`.
- `themes/standard/modern.css`: a current system font, 13px text in boxes and lists, rounded boxes and buttons. Menus and welcome-page sections use indigo and gold icons. Its link carries the file's time (`?v=`), so a new version loads at once despite browser caching.
- The maps (the place list, a person's Map tab, the pedigree map and the administrator's place editor) use OpenStreetMap instead of Google Maps, which no longer loads for this site. [Leaflet](https://leafletjs.com) 1.9.4 is added at build time, and `modules/googlemap/gmaps-leaflet.js` provides the part of Google's Maps API that the pages' own scripts use, so those scripts are nearly unchanged. Visitors' browsers load the map tiles from `tile.openstreetmap.org`. The place editor's search uses Nominatim, OpenStreetMap's place search. The Google API key in the map settings is no longer used. The mouse wheel zooms a map only after you click it, so scrolling the page doesn't zoom by accident. A place appears on the maps only once it has coordinates in `pgv_placelocation`, set in the place editor or loaded in bulk. They're part of a site's data, not of this repo.

## Testing a change

`test/compare.py` gives each of two images its own fresh copy of a site's data. It requests the same pages from both, anonymously and as a test administrator added to the copies, and diffs the HTML after masking session ids, timings and random element ids. Run it on your own machine with a tarball of the data folder. The data never goes into this repo.

```sh
tar -czf index.tgz index            # on the server, from the folder that holds index/
python test/compare.py --data index.tgz --add-admin --out cmp \
    --old ghcr.io/mswietlicki/phpgedview:latest --old-port-in 8080 --old-env PGV_COOKIE_SECURE=0 \
    --new phpgedview:test --new-port-in 8080 --new-env PGV_COOKIE_SECURE=0
python test/edits.py --data index.tgz --image phpgedview:test --port-in 8080 --env PGV_COOKIE_SECURE=0
```

`test/edits.py` logs in as the test administrator, edits and accepts a record, uploads a photo, and checks that an uploaded `.php` file never runs.

`cmp/diff.txt` lists every page that differs and any page that shows a PHP error. `cmp/*-server.log` and `cmp/*-pgv.log` hold Apache's and PhpGedView's logs from both runs.

## MCP server for AI agents

`mcp.php` is a read-only [MCP](https://modelcontextprotocol.io) server. AI agents (Claude, an assistant on another machine, any MCP client) can search the tree and read it, and never change it.

- **Who sees what:** every token belongs to a site account, and an agent using it sees exactly what that person sees when logged in, through PhpGedView's own privacy rules. With an account that has no access to the tree, the agent sees what a visitor sees.
- **Where it answers:** the local network only. Apache and `mcp.php` refuse every request that came through a reverse proxy (it carries `X-Forwarded-For`, `X-Real-IP` or `Forwarded`), so the public site never serves it. Set `PGV_MCP_ALLOW_PROXIED=1` to change that. Requests from web pages (with an `Origin` header) are refused too.
- **Off until a token exists.** Without one, `mcp.php` answers 404.

Hand out and revoke tokens in the container. A token is printed once; only its SHA-256 is kept, in `index/mcp_tokens.php`.

```sh
docker exec <container> pgv-mcp-token create <username> [label]
docker exec <container> pgv-mcp-token list
docker exec <container> pgv-mcp-token revoke <id|label>
```

Connect a client to `http://<server>:<port>/mcp.php` (Streamable HTTP) with the header `Authorization: Bearer <token>`. For Claude Code:

```sh
claude mcp add --transport http family-tree http://<server>:<port>/mcp.php --header "Authorization: Bearer <token>"
```

| Tool | What it gives |
|---|---|
| `get_tree_info` | The tree's title, counts, common surnames, and the account the agent acts as |
| `search_people` | People by name (Polish letters optional), optionally by birth years |
| `get_person` | A person's names, events and facts, parents and siblings, spouses and children, notes, sources and photos (with URLs) |
| `get_family` | A family's husband, wife, events and children |
| `get_ancestors` | Ancestors by generation, numbered as an ahnentafel, with "father's mother"-style relations |
| `get_descendants` | Descendants as a tree, through each marriage |
| `get_relationship` | The shortest chain between two people, e.g. "mother's sister" |
| `get_anniversaries` | Birthdays and wedding and death anniversaries in a range of days |
| `search_places` | Places by name, and who had events there |
| `get_record` | A source, note, repository or photo, with the people linked to it |

The transport is MCP's Streamable HTTP, answered with plain JSON: one JSON-RPC message per POST, no event streams, no MCP sessions. The server keeps no PHP session and sends no cookie. `mcp.php` starts PhpGedView as the token's account for that one request, as a login would.

`test/mcp_test.py` checks the server on a copy of a site's data:
- the tokens and the refused requests;
- every tool on every record;
- that an account without access sees a person's details exactly when an anonymous visitor of the site does;
- that no PHP warnings appear.

```sh
python test/mcp_test.py --data index.tgz --image phpgedview:test
```

## Run locally

```sh
docker compose up --build
```

Then open http://localhost:8080 and follow the installation wizard. **Don't use the database user `root` with an empty password.** Because of how `session.php` is written, the site then shows "site_unavailable" after setup.

## Roadmap

1. **Code in the repo:** done. The code that runs is built from this repo.
2. **Current platform:** done. PHP 8.4 on Debian 13, not root, read-only code, Apache refusing the data and code folders, the SOAP and remote-link endpoints and the installer, no SQL Server or ODBC drivers, and safer cookies and headers. The data folder stays at `index/`, because its path is written in `config.php` and in the database; Apache refusing it does the same job.
3. **Code security:**
   - modern password hashing (`password_hash`), upgraded when each user logs in;
   - protection of edit and admin forms against forged requests from other sites (CSRF tokens);
   - a review of request handling for XSS and SQL injection;
   - a limit on login attempts;
   - fixes for PHP 8.4 errors.
4. **Switch over only after testing** on a copy of the real data, with the screens unchanged.

## License

PhpGedView is GPL-2.0: see `src/GPL.txt`. Changes in this repo are under the same license.
