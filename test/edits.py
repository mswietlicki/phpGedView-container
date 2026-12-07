#!/usr/bin/env python3
"""Check that an image can still change data: edit a record, accept the change,
upload a photo. Runs on a fresh copy of a site's data, as a test admin.

  python test/edits.py --data index.tgz --image IMAGE [--port-in 8080] [--env PGV_COOKIE_SECURE=0]

Exit code 0 when every step works.
"""
import argparse
import html
import os
import re
import secrets
import shutil
import sys
import tempfile
import urllib.parse

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from compare import GED, Site, prepare_data, sh  # noqa: E402

# A 1x1 PNG.
PNG = bytes.fromhex("89504e470d0a1a0a0000000d4948445200000001000000010806000000"
                    "1f15c4890000000d49444154789c6360000002000154a24f5d00000000"
                    "49454e44ae426082")


def multipart(fields, files):
    b = "----pgv" + secrets.token_hex(8)
    out = []
    for k, v in fields.items():
        out.append(f'--{b}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode())
    for k, (name, data, ctype) in files.items():
        out.append(f'--{b}\r\nContent-Disposition: form-data; name="{k}"; filename="{name}"\r\n'
                   f"Content-Type: {ctype}\r\n\r\n".encode() + data + b"\r\n")
    out.append(f"--{b}--\r\n".encode())
    return b"".join(out), f"multipart/form-data; boundary={b}"


def main():
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    ap = argparse.ArgumentParser()
    ap.add_argument("--data", required=True)
    ap.add_argument("--image", required=True)
    ap.add_argument("--port-in", default="80")
    ap.add_argument("--port", type=int, default=28485)
    ap.add_argument("--env", action="append", default=[])
    ap.add_argument("--php-image", default="php:8.0.30-cli-bullseye")
    a = ap.parse_args()
    work = tempfile.mkdtemp(prefix="pgv-edits-")
    data_tgz, ids, password = prepare_data(a.data, work, True, a.php_image)
    media = "pgvedit-media-" + secrets.token_hex(3)
    sh("docker", "volume", "create", media)
    # Not empty, so Docker doesn't copy the image's media/ (root-owned) into it:
    # on the server this is a host folder.
    sh("docker", "run", "--rm", "-v", f"{media}:/m", "alpine:3.22", "sh", "-c",
       "mkdir -p /m/thumbs && touch /m/.keep && chmod -R 777 /m")
    extra = [x for e in a.env for x in ("-e", e)] + ["--mount", f"type=volume,src={media},dst=/var/www/html/media"]
    s = Site(a.image, a.port, a.port_in, work, "edits", data_tgz, extra)
    results = []

    def check(name, ok, detail=""):
        results.append(ok)
        print(f"{'ok  ' if ok else 'FAIL'} {name}{': ' + detail if detail and not ok else ''}", flush=True)

    try:
        check("log in as test admin", s.login("pgvtest", password))
        pid = ids["indi"][len(ids["indi"]) // 2]
        token = "pgv-edit-test-" + secrets.token_hex(4)

        code, body, _ = s.get(f"edit_interface.php?action=editraw&pid={pid}&ged={GED}")
        m = re.search(r'<textarea name="newgedrec"[^>]*>(.*?)</textarea>', body, re.S)
        check("open the raw editor", code == 200 and bool(m), f"HTTP {code}")
        rec = html.unescape(m.group(1)).strip() if m else ""
        form = urllib.parse.urlencode({"action": "updateraw", "pid": pid, "ged": GED,
                                       "newgedrec": rec + f"\n1 NOTE {token}"}).encode()
        code, body, _ = s.get("edit_interface.php", form)
        saved = code == 200 and "Fatal" not in body
        check("save the edited record", saved, f"HTTP {code}")
        if os.environ.get("PGV_EDITS_DEBUG"):
            print(re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", body))[-800:])

        code, body, _ = s.get(f"edit_changes.php?ged={GED}")
        check("change waits for review", token in body or pid in body, f"HTTP {code}")
        code, body, _ = s.get(f"edit_changes.php?action=acceptall&ged={GED}")
        check("accept all changes", code == 200 and "Fatal" not in body, f"HTTP {code}")
        code, body, _ = s.get(f"gedrecord.php?pid={pid}&ged={GED}")
        check("accepted change is in the person's record", token in body, f"HTTP {code}")
        gedcom = sh("docker", "run", "--rm", "-v", f"{s.vol}:/d:ro", "alpine:3.22", "sh", "-c",
                    f"grep -c {token} /d/{GED} || true").strip()
        check("change written to the GEDCOM file", gedcom not in ("", "0"), f"count {gedcom!r}")

        name = f"{token}.png"
        body_, ctype = multipart({"action": "upload", "folder1": "", "filename1": ""},
                                 {"mediafile1": (name, PNG, "image/png")})
        req = urllib.request.Request(s.base + "uploadmedia.php", data=body_, headers={"Content-Type": ctype})
        r = s.opener.open(req, timeout=60)
        up = r.read().decode("utf-8", "replace")
        check("upload a photo", r.status == 200 and "Fatal" not in up, f"HTTP {r.status}")
        code, _, _ = s.get(f"media/{name}")
        check("uploaded photo is served", code == 200, f"HTTP {code}")

        body_, ctype = multipart({"action": "upload", "folder1": "", "filename1": ""},
                                 {"mediafile1": (f"{token}.php", b"<?php echo 'RAN-' . 'PHP';", "image/png")})
        req = urllib.request.Request(s.base + "uploadmedia.php", data=body_, headers={"Content-Type": ctype})
        s.opener.open(req, timeout=60).read()
        code, body, _ = s.get(f"media/{token}.php")
        check("an uploaded .php file never runs", "RAN-PHP" not in body, f"HTTP {code}")

        log = s.logs()[1]
        fatal = sorted({re.sub(r"^\[[^]]*\] \[[^]]*\] \[[^]]*\] \[[^]]*\] ", "", l)[:300]
                        for l in log.splitlines() if "PHP Fatal" in l or "PHP Warning" in l})
        check("no PHP errors in the server log", not fatal, "\n  " + "\n  ".join(fatal[:8]))
    finally:
        s.close()
        sh("docker", "volume", "rm", "-f", media, check=False)
        shutil.rmtree(work, ignore_errors=True)
    sys.exit(0 if all(results) else 1)


if __name__ == "__main__":
    import urllib.request  # noqa: F401
    main()
