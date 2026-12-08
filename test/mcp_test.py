#!/usr/bin/env python3
"""Test the MCP server (mcp.php) of an image on a copy of a site's data.

The data never leaves the machine and is never written to this repo: pass a
tarball of the site's data folder, as for compare.py (one top-level folder, as
made by `tar -czf index.tgz index`). The report shows counts and record ids
only, never names.

  python test/mcp_test.py --data index.tgz --image IMAGE [--port 28510]

It adds three accounts to the copy, each with a token: an administrator, a
family member (may see the tree), and an account with no access to the tree
(sees what a visitor sees). Then it checks:
  - the transport: tokens, refused methods, proxied and browser requests, and
    JSON-RPC errors;
  - every tool on every record, for the administrator and the no-access
    account, with no tool errors;
  - privacy: the no-access account sees a person's details exactly when an
    anonymous visitor of the site does, and the administrator always does;
  - no PHP warnings or errors in the container's log.
Exit code 0 when everything passes, 1 otherwise.
"""
import argparse
import concurrent.futures
import http.client
import json
import os
import secrets
import sqlite3
import subprocess
import sys
import tarfile
import tempfile
import threading
import time
import urllib.error
import urllib.request

GED = "sw2.ged"
TOOLS = {"get_tree_info", "search_people", "get_person", "get_family", "get_ancestors", "get_descendants",
         "get_relationship", "get_anniversaries", "search_places", "get_record"}


def sh(*args, check=True):
    env = dict(os.environ, MSYS_NO_PATHCONV="1")
    r = subprocess.run(args, capture_output=True, text=True, env=env, encoding="utf-8", errors="replace")
    if check and r.returncode != 0:
        raise SystemExit(f"command failed: {' '.join(args)}\n{r.stdout}\n{r.stderr}")
    return r.stdout


def prepare(src, work):
    """Unpack the data, add the three test accounts, pack it again. Returns ids."""
    base = os.path.join(work, "base")
    with tarfile.open(src) as t:
        t.extractall(base, filter="tar")
    (top,) = os.listdir(base)
    data = os.path.join(base, top)
    db = sqlite3.connect(os.path.join(data, "phpgedview.db"))
    ged = db.execute("SELECT gedcom_id FROM pgv_gedcom LIMIT 1").fetchone()[0]
    for user, admin, access in (("pgvmcp-admin", "Y", "admin"), ("pgvmcp-member", "N", "access"), ("pgvmcp-none", "N", "none")):
        # No usable password: these accounts are only ever used through tokens.
        uid = db.execute("INSERT INTO pgv_user (user_name, password) VALUES (?, '!')", (user,)).lastrowid
        for k, v in {"canadmin": admin, "verified": "yes", "verified_by_admin": "yes", "language": "polish",
                     "contactmethod": "none", "visibleonline": "N"}.items():
            db.execute("INSERT INTO pgv_user_setting (user_id, setting_name, setting_value) VALUES (?,?,?)", (uid, k, v))
        db.execute("INSERT INTO pgv_user_gedcom_setting (user_id, gedcom_id, setting_name, setting_value) VALUES (?,?,?,?)",
                   (uid, ged, "canedit", access))
    db.commit()
    ids = {
        "indi": [r[0] for r in db.execute("SELECT i_id FROM pgv_individuals ORDER BY i_id")],
        "fam": [r[0] for r in db.execute("SELECT f_id FROM pgv_families ORDER BY f_id")],
        "other": [r[0] for r in db.execute("SELECT m_media FROM pgv_media UNION SELECT s_id FROM pgv_sources UNION SELECT o_id FROM pgv_other")],
        "place": [r[0] for r in db.execute("SELECT p_place FROM pgv_places WHERE p_parent_id=0 AND trim(p_place)<>'' ORDER BY p_place LIMIT 10")],
    }
    db.close()
    packed = os.path.join(work, "data.tgz")
    with tarfile.open(packed, "w:gz") as t:
        t.add(data, arcname="index")
    return packed, ids


class Site:
    def __init__(self, image, port, data_tgz):
        self.port = port
        self.vol = self.ctr = f"pgvmcp-{secrets.token_hex(3)}"
        sh("docker", "volume", "create", self.vol)
        d = os.path.dirname(os.path.abspath(data_tgz))
        sh("docker", "run", "--rm", "-v", f"{self.vol}:/d", "-v", f"{d}:/s:ro", "alpine:3.22", "sh", "-c",
           f"tar -xzf /s/{os.path.basename(data_tgz)} -C /d --strip-components=1 && chmod -R a+rwX /d")
        sh("docker", "run", "-d", "--name", self.ctr, "-p", f"127.0.0.1:{port}:8080", "-e", "TZ=Europe/Warsaw",
           "-e", "PGV_COOKIE_SECURE=0",
           "--mount", f"type=volume,src={self.vol},dst=/var/www/html/index",
           "--mount", f"type=volume,src={self.vol},dst=/var/www/html/config.php,volume-subpath=config.php", image)
        for _ in range(60):
            try:
                urllib.request.urlopen(f"http://127.0.0.1:{port}/", timeout=3)
                break
            except Exception:
                time.sleep(1)
        self.local = threading.local()

    def token(self, user, label):
        return sh("docker", "exec", self.ctr, "pgv-mcp-token", "create", user, label).strip()

    def raw(self, method="POST", body=None, headers=None):
        """One plain HTTP request to mcp.php: (status, body text)."""
        c = http.client.HTTPConnection("127.0.0.1", self.port, timeout=60)
        c.request(method, "/mcp.php", body, headers or {})
        r = c.getresponse()
        out = r.status, r.read().decode("utf-8", "replace"), dict(r.getheaders())
        c.close()
        return out

    def rpc(self, token, method, params=None, id=1):
        """A JSON-RPC call over a kept-alive connection: the decoded answer."""
        msg = {"jsonrpc": "2.0", "id": id, "method": method}
        if params is not None:
            msg["params"] = params
        for attempt in range(3):
            try:
                c = getattr(self.local, "c", None) or http.client.HTTPConnection("127.0.0.1", self.port, timeout=120)
                self.local.c = c
                c.request("POST", "/mcp.php", json.dumps(msg), {"Authorization": "Bearer " + token, "Content-Type": "application/json"})
                return json.loads(c.getresponse().read())
            except (OSError, http.client.HTTPException, json.JSONDecodeError):
                self.local.c = None
                time.sleep(1)
        raise RuntimeError(f"no answer for {method} {params}")

    def tool(self, token, name, args):
        r = self.rpc(token, "tools/call", {"name": name, "arguments": args})
        res = r["result"]
        data = json.loads(res["content"][0]["text"])
        if not res["isError"] and res.get("structuredContent") != data:
            raise AssertionError(f"{name}: structuredContent differs from the text content")
        return res["isError"], data

    def visitor_page(self, path):
        try:
            return urllib.request.urlopen(f"http://127.0.0.1:{self.port}/{path}", timeout=120).read().decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            return e.read().decode("utf-8", "replace")

    def log(self):
        r = subprocess.run(["docker", "logs", self.ctr], capture_output=True, text=True, encoding="utf-8", errors="replace")
        return r.stdout + r.stderr

    def close(self):
        sh("docker", "rm", "-f", self.ctr, check=False)
        sh("docker", "volume", "rm", "-f", self.vol, check=False)


def main():
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    ap.add_argument("--data", required=True)
    ap.add_argument("--image", required=True)
    ap.add_argument("--port", type=int, default=28510)
    a = ap.parse_args()
    fails = []

    def check(ok, what):
        print(("ok   " if ok else "FAIL ") + what, flush=True)
        if not ok:
            fails.append(what)

    with tempfile.TemporaryDirectory(prefix="pgvmcp-", dir=".") as work:
        data, ids = prepare(a.data, work)
        site = Site(a.image, a.port, data)
        try:
            init = {"protocolVersion": "2025-06-18", "capabilities": {}, "clientInfo": {"name": "mcp_test", "version": "1"}}
            body = json.dumps({"jsonrpc": "2.0", "id": 1, "method": "initialize", "params": init})
            st, _, _ = site.raw(body=body)
            check(st == 404, f"off while no token exists (got {st})")

            tok = {k: site.token(f"pgvmcp-{k}", f"test-{k}") for k in ("admin", "member", "none")}
            auth = {"Authorization": "Bearer " + tok["admin"]}
            check(site.raw(body=body)[0] == 401, "no token: 401")
            check(site.raw(body=body, headers={"Authorization": "Bearer pgvmcp_" + "x" * 40})[0] == 401, "unknown token: 401")
            check(site.raw("GET", headers=auth)[0] == 405, "GET: 405")
            for h in ("X-Forwarded-For", "X-Real-IP", "Forwarded"):
                st = site.raw(body=body, headers=dict(auth, **{h: "203.0.113.9"}))[0]
                check(st in (403, 404), f"request through a proxy ({h}): {st}")
            check(site.raw(body=body, headers=dict(auth, Origin="https://example.com"))[0] == 403, "request from a web page (Origin): 403")
            st, text, headers = site.raw(body=body, headers=auth)
            r = json.loads(text)
            check(st == 200 and r["result"]["protocolVersion"] == "2025-06-18", "initialize")
            check(not any(k.lower() == "set-cookie" for k in headers), "no cookies")
            check(site.raw(body=json.dumps({"jsonrpc": "2.0", "method": "notifications/initialized"}), headers=auth)[0] == 202, "notification: 202")
            check(site.raw(body="{nope", headers=auth)[0] == 400, "parse error: 400")
            check(site.rpc(tok["admin"], "nope/nope").get("error", {}).get("code") == -32601, "unknown method: -32601")
            check(site.rpc(tok["admin"], "tools/call", {"name": "nope"}).get("error", {}).get("code") == -32602, "unknown tool: -32602")
            tools = site.rpc(tok["admin"], "tools/list")["result"]["tools"]
            check({t["name"] for t in tools} == TOOLS and all(t["annotations"]["readOnlyHint"] for t in tools), f"tools/list: {len(tools)} read-only tools")

            temp = site.token("pgvmcp-member", "test-revoke")
            ok1 = "result" in site.rpc(temp, "ping")
            sh("docker", "exec", site.ctr, "pgv-mcp-token", "revoke", "test-revoke")
            st = site.raw(body=body, headers={"Authorization": "Bearer " + temp})[0]
            check(ok1 and st == 401, "a revoked token stops working")

            info = {k: site.tool(tok[k], "get_tree_info", {})[1] for k in tok}
            check(info["admin"]["acting_as"]["sees_living_people"] and not info["none"]["acting_as"]["sees_living_people"],
                  "accounts' access levels")

            # Every tool on every record, as the administrator and as the no-access account.
            calls = []
            for k in ("admin", "none"):
                for x in ids["indi"]:
                    calls += [(k, "get_person", {"id": x}), (k, "get_ancestors", {"id": x, "generations": 6}),
                              (k, "get_descendants", {"id": x, "generations": 4})]
                calls += [(k, "get_family", {"id": x}) for x in ids["fam"]]
                calls += [(k, "get_record", {"id": x}) for x in ids["other"]]
                calls += [(k, "search_people", {"query": q, "limit": 200}) for q in ("a", "jan", "świetlicki", "swietlicki", "maria", "zzzz")]
                calls += [(k, "search_places", {"query": q}) for q in ["a"] + ids["place"][:5]]
                calls += [(k, "get_anniversaries", {"start": "2026-01-01", "days": 366}),
                          (k, "get_anniversaries", {"days": 30, "living_only": True, "events": ["BIRT"]})]
                calls += [(k, "get_relationship", {"from": ids["indi"][0], "to": x}) for x in ids["indi"][::15]]
            results = {}

            def run(c):
                return c, site.tool(tok[c[0]], c[1], c[2])
            with concurrent.futures.ThreadPoolExecutor(3) as ex:
                for (k, name, args), (err, out) in ex.map(run, calls):
                    results[(k, name, json.dumps(args, sort_keys=True))] = (err, out)
            errors = [(k, n, a, o) for (k, n, a), (e, o) in results.items() if e]
            check(not errors, f"{len(calls)} tool calls, {len(errors)} errors {[(k, n, a) for k, n, a, o in errors[:5]]}")

            # Privacy: compare with what an anonymous visitor of the site sees.
            def state(p):
                return "private" if p.get("private") else "name" if p.get("details_private") else "details"
            mismatch, admin_hidden, shown = [], [], 0
            for x in ids["indi"]:
                none = state(results[("none", "get_person", json.dumps({"id": x}))][1])
                adm = state(results[("admin", "get_person", json.dumps({"id": x}))][1])
                page = site.visitor_page(f"individual.php?action=ajax&pid={x}&ged={GED}&tab=1")
                visitor_sees = "prywatne" not in page and "private" not in page.lower()
                shown += none == "details"
                if (none == "details") != visitor_sees:
                    mismatch.append(x)
                if adm != "details":
                    admin_hidden.append(x)
            check(not mismatch, f"no-access account sees details of {shown} of {len(ids['indi'])} people, as a visitor does; differences: {mismatch[:10]}")
            check(not admin_hidden, f"administrator sees every person's details; hidden: {admin_hidden[:10]}")
            member = [state(site.tool(tok["member"], "get_person", {"id": x})[1]) for x in ids["indi"][::7]]
            check(member.count("details") >= sum(state(results[("none", "get_person", json.dumps({"id": x}))][1]) == "details" for x in ids["indi"][::7]),
                  "family member sees at least what the no-access account sees")

            bad = [l for l in site.log().splitlines() if "PHP " in l and any(w in l for w in ("Fatal", "Warning", "Parse", "Deprecated", "Notice")) or "mcp.php (" in l]
            check(not bad, f"no PHP errors in the log ({len(bad)}){': ' + bad[0][:200] if bad else ''}")
        finally:
            site.close()
    print(f"\n{'PASS' if not fails else 'FAIL'}: {len(fails)} failed")
    sys.exit(1 if fails else 0)


if __name__ == "__main__":
    main()
