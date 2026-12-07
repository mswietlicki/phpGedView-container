# phpGedView-container

[PhpGedView](https://wiki.phpgedview.net/) (PGV) is a web genealogy program: view and edit a family tree in the browser, with privacy settings, GEDCOM import and export, and photos. Its last release was 4.2.4 in 2011. Development stopped at version 4.3 in SVN trunk.

This repo keeps PhpGedView alive for a family site whose users know its screens well. The aim is to keep the look, the pages and the addresses exactly as they are, while bringing what is underneath up to date and making it secure.

## What's here

| Path | What |
|---|---|
| `src/` | The PhpGedView code that is served. It started as SVN trunk r7369 (`https://svn.code.sf.net/p/phpgedview/svn/trunk/phpGedView@7369`), unchanged in the first commit. Every change since is an ordinary commit. |
| `Dockerfile` | Builds the image from `src/`: PHP 8.4 with Apache on Debian 13. |
| `docker/` | The image's Apache and PHP settings. |
| `test/smoke.sh` | Starts an image on an empty site and checks what must and must not be served. |
| `test/compare.py` | Serves the same data from two images and diffs every page (see "Testing a change"). |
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

| Variable | Default | |
|---|---|---|
| `PGV_COOKIE_SECURE` | `1` | Set `0` only to log in over plain HTTP, such as a local test. |
| `PGV_ALLOW_INSTALL` | `0` | Set `1` to open `install.php` for a first setup. |
| `TZ` | | For example `Europe/Warsaw`. |

## Testing a change

`test/compare.py` gives each of two images its own fresh copy of a site's data. It requests the same pages from both, anonymously and as a test administrator added to the copies, and diffs the HTML after masking session ids, timings and random element ids. Run it on your own machine with a tarball of the data folder. The data never goes into this repo.

```sh
tar -czf index.tgz index            # on the server, from the folder that holds index/
python test/compare.py --data index.tgz --add-admin --out cmp \
    --old ghcr.io/mswietlicki/phpgedview:latest \
    --new phpgedview:test --new-port-in 8080 --new-env PGV_COOKIE_SECURE=0
```

`cmp/diff.txt` lists every page that differs and any page that shows a PHP error. `cmp/*-server.log` and `cmp/*-pgv.log` hold Apache's and PhpGedView's logs from both runs.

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
