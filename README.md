# phpGedView-container

[PhpGedView](https://wiki.phpgedview.net/) (PGV) is a web genealogy program: view and edit a family tree in the browser, with privacy settings, GEDCOM import and export, and photos. Its last release was 4.2.4 in 2011. Development stopped at version 4.3 in SVN trunk.

This repo keeps PhpGedView alive for a family site whose users know its screens well. The aim is to keep the look, the pages and the addresses exactly as they are, while bringing what is underneath up to date and making it secure.

## What's here

| Path | What |
|---|---|
| `src/` | The PhpGedView code that is served. It started as SVN trunk r7369 (`https://svn.code.sf.net/p/phpgedview/svn/trunk/phpGedView@7369`), unchanged in the first commit. Every change since is an ordinary commit. |
| `Dockerfile` | Builds the image from `src/`. |
| `.github/workflows/build.yml` | Checks the PHP syntax and builds the image. It runs a smoke test, then pushes to `ghcr.io/mswietlicki/phpgedview` on `main`. |
| `docker-compose.yml`, `config/`, `index/`, `media/` | A local test run. |

Before this repo held the code, the image downloaded a SourceForge snapshot at build time and patched it with `sed`. Those patches are now the second commit. The SourceForge snapshot link no longer works, but SVN still does.

## The data folder must not be served

PhpGedView keeps its data in `index/`, inside the web root: `config.php`, the SQLite database with users and password hashes, GEDCOM files, logs and backups. The code ships `index/.htaccess` (`deny from all`). But **mounting a host folder over `/var/www/html/index` hides that file**, and then anyone can download the database and the full family tree.

The host folder needs its own `.htaccess`:

```
Require all denied
```

Check from outside that `https://<site>/index/config.php` answers 403 or 404. Moving the data folder out of the web root is on the list below.

## Run locally

```sh
docker compose up --build
```

Then open http://localhost:8080 and follow the installation wizard. **Don't use the database user `root` with an empty password.** Because of how `session.php` is written, the site then shows "site_unavailable" after setup.

## Roadmap

1. **Code in the repo** (this step): the code that runs, built from this repo. The base is still the 2023 image (PHP 8.0.30 on Debian 11), pinned by digest. It can't be rebuilt, because PHP 8.0 only exists on Debian 11 and Debian 11's security mirror no longer serves packages.
2. **Current platform:** PHP 8.4 and current Debian. The container won't run as root, and the code will be read-only. The data folder moves out of the web root. Unused parts go: the SOAP web service, the SQL Server and ODBC drivers, and the setup wizard once installed. Cookies become HTTPS-only and can't be read by scripts.
3. **Code security:**
   - modern password hashing (`password_hash`), upgraded when each user logs in;
   - protection of edit and admin forms against forged requests from other sites (CSRF tokens);
   - a review of request handling for XSS and SQL injection;
   - a limit on login attempts;
   - fixes for PHP 8.4 errors.
4. **Switch over only after testing** on a copy of the real data, with the screens unchanged.

## License

PhpGedView is GPL-2.0: see `src/GPL.txt`. Changes in this repo are under the same license.
