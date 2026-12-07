#!/usr/bin/env python3
"""Compare the pages two PhpGedView images serve for the same data.

Each image gets a fresh copy of the data folder in a Docker volume, so hit
counters and logs start equal. Every page is requested in the same order,
first anonymously, then logged in as a test administrator, and the HTML is
normalised (session ids, timings) and diffed.

The data never leaves the machine and is never written to this repo: pass a
tarball of the site's data folder (it must contain one top-level folder, as
made by `tar -czf index.tgz index`).

  python test/compare.py --data index.tgz --old IMAGE --new IMAGE --out DIR \
      [--new-port-in 8080] [--add-admin] [--limit N]

--add-admin adds a test administrator to the copies (needs a PHP image to make
the password hash) and keeps its password in DIR/admin-password.txt.
Exit code 0 when every page matches, 1 otherwise.
"""
import argparse
import difflib
import http.cookiejar
import json
import os
import re
import secrets
import shutil
import sqlite3
import subprocess
import sys
import tarfile
import tempfile
import time
import urllib.parse
import urllib.request

GED = "sw2.ged"


def sh(*args, check=True, capture=True, input=None):
    env = dict(os.environ, MSYS_NO_PATHCONV="1")
    r = subprocess.run(args, check=False, capture_output=capture, text=True, env=env, input=input)
    if check and r.returncode != 0:
        raise SystemExit(f"command failed: {' '.join(args)}\n{r.stdout}\n{r.stderr}")
    return r.stdout if capture else ""


def prepare_data(src_tgz, workdir, add_admin, php_image):
    """Unpack the data, optionally add a test admin, and pack it again."""
    base = os.path.join(workdir, "base")
    with tarfile.open(src_tgz) as t:
        t.extractall(base, filter="tar")
    (top,) = os.listdir(base)
    data = os.path.join(base, top)
    password = None
    db = sqlite3.connect(os.path.join(data, "phpgedview.db"))
    if add_admin:
        password = secrets.token_urlsafe(12)
        salt = secrets.token_hex(4)
        hashed = sh("docker", "run", "--rm", php_image, "php", "-r",
                    f"echo crypt('{password}', '$1${salt}$');").strip()
        cur = db.execute("INSERT INTO pgv_user (user_name, password) VALUES (?,?)", ("pgvtest", hashed))
        uid = cur.lastrowid
        for k, v in {"canadmin": "Y", "verified": "yes", "verified_by_admin": "yes", "language": "polish",
                     "contactmethod": "none", "visibleonline": "N", "editaccount": "Y", "defaulttab": "0",
                     "auto_accept": "N", "firstname": "Test", "lastname": "Admin",
                     "email": "pgvtest@example.invalid"}.items():
            db.execute("INSERT INTO pgv_user_setting (user_id, setting_name, setting_value) VALUES (?,?,?)",
                       (uid, k, v))
        db.commit()
    ids = {
        "indi": [r[0] for r in db.execute("SELECT i_id FROM pgv_individuals ORDER BY i_id")],
        "fam": [r[0] for r in db.execute("SELECT f_id FROM pgv_families ORDER BY f_id")],
        "sour": [r[0] for r in db.execute("SELECT s_id FROM pgv_sources ORDER BY s_id")],
        "obje": [r[0] for r in db.execute("SELECT m_media FROM pgv_media ORDER BY m_media")],
        "other": [(r[0], r[1]) for r in db.execute("SELECT o_id, o_type FROM pgv_other ORDER BY o_id")],
        "surn": [r[0] for r in db.execute(
            "SELECT n_surn FROM pgv_name WHERE n_surn<>'' GROUP BY n_surn ORDER BY count(*) DESC LIMIT 15")],
        "place": [r[0] for r in db.execute(
            "SELECT p_place FROM pgv_places WHERE p_parent_id=0 ORDER BY p_place LIMIT 10")],
    }
    db.close()
    packed = os.path.join(workdir, "data.tgz")
    with tarfile.open(packed, "w:gz") as t:
        t.add(data, arcname="index")
    return packed, ids, password


def urls_for(ids, limit, admin):
    q = urllib.parse.quote
    g = f"ged={GED}"
    indi = ids["indi"][:limit] if limit else ids["indi"]
    some = ids["indi"][:: max(1, len(ids["indi"]) // 25)][:25]
    u = ["index.php", f"index.php?ctype=gedcom&{g}", f"indilist.php?{g}", f"indilist.php?{g}&show_all=yes",
         f"famlist.php?{g}", f"sourcelist.php?{g}", f"repolist.php?{g}", f"notelist.php?{g}",
         f"medialist.php?{g}", f"medialist.php?{g}&action=filter&search=yes&max=20&filter=&sortby=title",
         f"placelist.php?{g}", f"placelist.php?{g}&display=list", f"statistics.php?{g}",
         f"calendar.php?{g}", f"calendar.php?{g}&action=calendar", f"calendar.php?{g}&action=year",
         f"search.php?{g}&action=general&query={q('Świetlic')}&srindi=yes&srfams=yes&srsour=yes",
         f"search.php?{g}&action=soundex&lastname=Kowalski", f"clippings.php?{g}", f"faq.php?{g}",
         f"reportengine.php?{g}", f"lifespan.php?{g}", f"timeline.php?{g}", f"treenav.php?{g}",
         f"compact.php?{g}", f"familybook.php?{g}", f"statisticsplot.php?{g}", f"help_text.php?help=help_index.php",
         f"rss.php?{g}", f"ancestry.php?{g}", f"pedigree.php?{g}", f"descendancy.php?{g}", f"hourglass.php?{g}",
         f"fanchart.php?{g}", f"relationship.php?{g}", f"login.php?{g}", f"autocomplete.php?field=INDI&q=Sw",
         ]
    for s in ids["surn"]:
        u += [f"indilist.php?{g}&surname={q(s)}", f"famlist.php?{g}&surname={q(s)}"]
    for p in ids["place"]:
        u.append(f"placelist.php?{g}&level=1&parent[0]={q(p)}")
    for i in indi:
        u.append(f"individual.php?pid={i}&{g}")
    for i in some:
        u += [f"pedigree.php?rootid={i}&{g}", f"descendancy.php?pid={i}&{g}", f"ancestry.php?rootid={i}&{g}",
              f"fanchart.php?rootid={i}&{g}", f"hourglass.php?pid={i}&{g}", f"familybook.php?pid={i}&{g}",
              f"compact.php?rootid={i}&{g}", f"timeline.php?pids[]={i}&{g}", f"lifespan.php?pids[]={i}&{g}",
              f"relationship.php?pid1={some[0]}&pid2={i}&{g}", f"individual.php?pid={i}&{g}&action=ajax&pgvaction=lightbox_tab"]
    for f in (ids["fam"][:limit] if limit else ids["fam"]):
        u.append(f"family.php?famid={f}&{g}")
    for s in ids["sour"]:
        u.append(f"source.php?sid={s}&{g}")
    for o, t in ids["other"]:
        page = {"REPO": f"repo.php?rid={o}", "NOTE": f"note.php?nid={o}"}.get(t)
        if page:
            u.append(f"{page}&{g}")
    for m in (ids["obje"][:limit] if limit else ids["obje"]):
        u.append(f"mediaviewer.php?mid={m}&{g}")
    if admin:
        u += ["admin.php", "useradmin.php", "useradmin.php?action=listusers", "editgedcoms.php",
              f"editconfig_gedcom.php?ged={GED}", f"edit_privacy.php?ged={GED}", "editconfig.php", "editlang.php",
              "manageservers.php", "dir_editor.php", "edit_changes.php", "uploadmedia.php", "edituser.php",
              "index.php?ctype=user", f"edit_interface.php?action=edit&pid={some[1]}&linenum=1&{g}",
              f"edit_interface.php?action=editraw&pid={some[1]}&{g}", f"edit_interface.php?action=addnewnote&pid=newnote&{g}",
              f"edit_quickupdate.php?pid={some[1]}&{g}", f"gedcheck.php?ged={GED}", "pgvinfo.php?action=confighelp",
              f"export_gedcom.php?export={GED}", f"downloadgedcom.php?ged={GED}", "message.php?to=pgvtest",
              f"find.php?type=indi&{g}", f"find.php?type=place&{g}", f"find.php?type=media&{g}",
              f"edit_merge.php?{g}", f"addmedia.php?action=showmediaform&linktoid=new&{g}", f"editnews.php?username=pgvtest",
              f"index_edit.php?name=pgvtest&ctype=user", "siteconfig.php", "readmefile.php", "logs.php" ]
    return u


NORMALISE = [
    (re.compile(r"PHPSESSID=[A-Za-z0-9,-]+"), "PHPSESSID=X"),
    (re.compile(r"(name=\"?PHPSESSID\"? value=\")[^\"]*"), r"\1X"),
    (re.compile(r"\d+\.\d+ (sec|s)\b"), "T sec"),
    (re.compile(r"(Execution time|Czas wykonania|Page generated|Wygenerowano)[^<]*"), r"\1 X"),
    (re.compile(r"(Total Queries|Zapytania)[^<]*"), r"\1 X"),
    (re.compile(r"Memory[^<]*MB"), "Memory X"),
    (re.compile(r"\b\d{2}:\d{2}:\d{2}\b"), "HH:MM:SS"),
    (re.compile(r"usertime[^\n]*"), "usertime X"),
    (re.compile(r"random=\d+|rand=\d+|\?\d{9,}"), "rand=X"),
    (re.compile(r"(var sessionid = \")[^\"]*"), r"\1X"),
    (re.compile(r"(accesstime = \")\d+"), r"\1X"),
    (re.compile(r"\bmenu\d+"), "menuX"),
    # Random box and element ids (rand(), microtime()). Real data (years, record
    # ids, counts) is shorter than six digits on this site.
    (re.compile(r"\d\.\d+E\+\d+"), "R"),
    # Feed timestamps, and media file names scrambled per session.
    (re.compile(r"\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d[+-]\d\d:\d\d"), "ISOTIME"),
    (re.compile(r"(filename=)\*[^\"&']+"), r"\1*X"),
    (re.compile(r"\d{6,}"), "R"),
]


def normalise(text):
    for rx, rep in NORMALISE:
        text = rx.sub(rep, text)
    return text


class Site:
    def __init__(self, image, port, port_in, workdir, name, data_tgz, extra_run=()):
        self.image, self.port, self.name = image, port, name
        self.vol = f"pgvcmp-{name}-{secrets.token_hex(3)}"
        self.ctr = self.vol
        sh("docker", "volume", "create", self.vol)
        d = os.path.dirname(os.path.abspath(data_tgz))
        sh("docker", "run", "--rm", "-v", f"{self.vol}:/d", "-v", f"{d}:/s:ro", "alpine:3.22", "sh", "-c",
           f"tar -xzf /s/{os.path.basename(data_tgz)} -C /d --strip-components=1 && chmod -R a+rwX /d")
        sh("docker", "run", "-d", "--name", self.ctr, "-p", f"127.0.0.1:{port}:{port_in}",
           "-e", "TZ=Europe/Warsaw",
           "--mount", f"type=volume,src={self.vol},dst=/var/www/html/index",
           "--mount", f"type=volume,src={self.vol},dst=/var/www/html/config.php,volume-subpath=config.php",
           *extra_run, image)
        self.base = f"http://127.0.0.1:{port}/"
        for _ in range(60):
            try:
                urllib.request.urlopen(self.base, timeout=3)
                break
            except Exception:
                time.sleep(1)
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar),
                                                  NoRedirect())
        self.opener.addheaders = [("User-Agent", "Mozilla/5.0 (pgv-compare)"),
                                  ("Accept-Language", "pl,en;q=0.5")]

    def get(self, path, data=None):
        try:
            r = self.opener.open(self.base + path, data=data, timeout=120)
            code, body, loc = r.status, r.read(), r.headers.get("Location", "")
        except urllib.error.HTTPError as e:
            code, body, loc = e.code, e.read(), e.headers.get("Location", "")
        except (urllib.error.URLError, TimeoutError, ConnectionError) as e:
            # Record it and go on: one hanging page must not stop the comparison.
            print(f"  {path}: {e}", flush=True)
            code, body, loc = 0, f"NO RESPONSE: {e}".encode(), ""
        return code, body.decode("utf-8", "replace"), loc

    def login(self, user, password):
        self.get("login.php")
        form = urllib.parse.urlencode({"action": "login", "username": user, "password": password,
                                       "url": "index.php", "ged": GED, "usertime": "2026-01-01 12:00:00"})
        code, body, loc = self.get("login.php", form.encode())
        code2, body2, _ = self.get("index.php?ctype=user")
        ok = "logout" in body2.lower()
        if not ok:
            print(f"  login failed: POST {code} -> {loc!r}, user page {code2}, cookies {[c.name for c in self.jar]}", flush=True)
        return ok

    def logs(self):
        out = sh("docker", "run", "--rm", "-v", f"{self.vol}:/d:ro", "alpine:3.22", "sh", "-c",
                 "cat /d/pgv-*.log 2>/dev/null | tail -c 2000000", check=False)
        return out, sh("docker", "logs", self.ctr, check=False) + sh("docker", "logs", self.ctr, check=False)

    def close(self):
        sh("docker", "rm", "-f", self.ctr, check=False)
        sh("docker", "volume", "rm", "-f", self.vol, check=False)


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


ERR = re.compile(r"(Fatal error|Parse error|Uncaught|<b>Warning</b>|<b>Deprecated</b>|<b>Notice</b>|ERROR \d+:)")


def crawl(site, urls, outdir):
    res = {}
    os.makedirs(outdir, exist_ok=True)
    for i, u in enumerate(urls):
        code, body, loc = site.get(u)
        body = normalise(body)
        res[u] = {"code": code, "loc": normalise(loc), "len": len(body), "errors": sorted(set(ERR.findall(body)))}
        with open(os.path.join(outdir, f"{i:05d}.html"), "w", encoding="utf-8") as f:
            f.write(f"<!-- {u} {code} {loc} -->\n{body}")
    return res


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--data", required=True)
    ap.add_argument("--old", required=True)
    ap.add_argument("--new", required=True)
    ap.add_argument("--out", required=True)
    ap.add_argument("--new-port-in", default="80")
    ap.add_argument("--old-port-in", default="80")
    ap.add_argument("--add-admin", action="store_true")
    ap.add_argument("--php-image", default="php:8.0.30-cli-bullseye")
    ap.add_argument("--limit", type=int, default=0)
    ap.add_argument("--port", type=int, default=28481)
    ap.add_argument("--new-env", action="append", default=[], metavar="NAME=VALUE",
                    help="environment variable for the new image, e.g. PGV_COOKIE_SECURE=0")
    a = ap.parse_args()
    os.makedirs(a.out, exist_ok=True)
    work = tempfile.mkdtemp(dir=a.out, prefix="work-")
    data_tgz, ids, password = prepare_data(a.data, work, a.add_admin, a.php_image)
    if password:
        with open(os.path.join(a.out, "admin-password.txt"), "w") as f:
            f.write(f"pgvtest\n{password}\n")
    anon = urls_for(ids, a.limit, False)
    adm = urls_for(ids, a.limit, True) if password else []
    report = {}
    # Both sites use the same port, one after the other, so absolute URLs match.
    for name, image, port, port_in in (("old", a.old, a.port, a.old_port_in), ("new", a.new, a.port, a.new_port_in)):
        print(f"[{name}] {image}: {len(anon)} anonymous pages, {len(adm)} admin pages", flush=True)
        extra = [x for e in a.new_env for x in ("-e", e)] if name == "new" else []
        s = Site(image, port, port_in, work, name, data_tgz, extra)
        try:
            r = {"anon": crawl(s, anon, os.path.join(a.out, name, "anon"))}
            if password:
                ok = s.login("pgvtest", password)
                r["login"] = ok
                r["admin"] = crawl(s, adm, os.path.join(a.out, name, "admin")) if ok else {}
            r["pgv_log"], r["server_log"] = s.logs()
        finally:
            s.close()
        report[name] = r
    shutil.rmtree(work, ignore_errors=True)
    # compare
    diffs, lines = 0, []
    for part in ("anon", "admin"):
        urls = anon if part == "anon" else adm
        for i, u in enumerate(urls):
            o, n = report["old"].get(part, {}).get(u), report["new"].get(part, {}).get(u)
            if not o or not n:
                continue
            fo = open(os.path.join(a.out, "old", part, f"{i:05d}.html"), encoding="utf-8").read().splitlines()
            fn = open(os.path.join(a.out, "new", part, f"{i:05d}.html"), encoding="utf-8").read().splitlines()
            if fo != fn:
                diffs += 1
                d = list(difflib.unified_diff(fo, fn, f"old/{part}/{i:05d}", f"new/{part}/{i:05d}", n=1, lineterm=""))
                lines.append(f"### [{part}] {u}  old={o['code']} new={n['code']}  ({len(d)} diff lines)")
                lines += d[:60]
            if n["errors"]:
                lines.append(f"!!! [{part}] {u} new page shows: {n['errors']}")
    with open(os.path.join(a.out, "diff.txt"), "w", encoding="utf-8") as f:
        f.write("\n".join(lines))
    for name in ("old", "new"):
        with open(os.path.join(a.out, f"{name}-pgv.log"), "w", encoding="utf-8") as f:
            f.write(report[name]["pgv_log"])
        with open(os.path.join(a.out, f"{name}-server.log"), "w", encoding="utf-8") as f:
            f.write(report[name]["server_log"])
    summary = {
        "pages": len(anon) + len(adm),
        "differing": diffs,
        "login_old": report["old"].get("login"), "login_new": report["new"].get("login"),
        "codes_new": {c: sum(1 for p in ("anon", "admin") for v in report["new"].get(p, {}).values() if v["code"] == c)
                      for c in sorted({v["code"] for p in ("anon", "admin") for v in report["new"].get(p, {}).values()})},
        "pages_with_errors_old": sum(1 for p in ("anon", "admin") for v in report["old"].get(p, {}).values() if v["errors"]),
        "pages_with_errors_new": sum(1 for p in ("anon", "admin") for v in report["new"].get(p, {}).values() if v["errors"]),
    }
    print(json.dumps(summary, indent=1))
    sys.exit(0 if diffs == 0 else 1)


if __name__ == "__main__":
    main()
