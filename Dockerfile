# PhpGedView image: the code in src/ (PhpGedView SVN trunk r7369 plus this repo's
# changes) on the environment that has run the site since 2023.
#
# The base is the image published in 2023 (mswietlicki/phpgedview:latest, built
# from phpGedView/Dockerfile in this repo's history): PHP 8.0.30 with Apache on
# Debian 11, plus gd, pdo_mysql, pdo_odbc, sqlsrv and pdo_sqlsrv. It can't be
# rebuilt any more: PHP 8.0 images only exist for Debian 11, whose security mirror
# no longer serves packages. So it is pinned here as-is, and only the code comes
# from this repo. The next step replaces it with a current PHP and Debian.
FROM mswietlicki/phpgedview@sha256:913eae57b796f4c9192b340887da7ba01f348f22570a989363ab71a17618ea0d

# Mount points: index/ holds config.php, the database, GEDCOM files and logs;
# media/ holds photos. Both come from the host. index/.htaccess in the image is
# hidden by the mount, so the host folder needs its own (see README).
COPY src/ /var/www/html/
