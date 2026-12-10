#!/usr/bin/env python3
import os, socketserver, subprocess, json, pwd, grp

SOCK_PATH = "/run/samba-manager.sock"
BIN_SCRIPT = "/opt/samba-manager/bin/samba-manager-db.py"

class ThreadedUnixServer(socketserver.ThreadingMixIn, socketserver.UnixStreamServer):
    daemon_threads = True

class APIHandler(socketserver.StreamRequestHandler):
    def handle(self):
        try:
            raw = self.rfile.readline(1024 * 1024)
            if not raw:
                return
            args = json.loads(raw.decode("utf-8").strip())
            if not isinstance(args, list) or not args or not str(args[0]).startswith("--api-"):
                resp = {"rc": 1, "out": "Command not allowed."}
            else:
                res = subprocess.run(
                    ["/usr/bin/python3", BIN_SCRIPT, "--stdin-json"],
                    input=json.dumps([str(a) for a in args]),
                    capture_output=True,
                    text=True
                )
                out = (res.stdout + ("\n" + res.stderr if res.stderr else "")).strip()
                resp = {"rc": res.returncode, "out": out}
            self.wfile.write((json.dumps(resp) + "\n").encode("utf-8"))
        except Exception as e:
            try:
                self.wfile.write((json.dumps({"rc": 1, "out": str(e)}) + "\n").encode("utf-8"))
            except Exception:
                pass

if os.path.exists(SOCK_PATH):
    os.unlink(SOCK_PATH)

srv = ThreadedUnixServer(SOCK_PATH, APIHandler)
os.chown(SOCK_PATH, pwd.getpwnam("root").pw_uid, grp.getgrnam("www-data").gr_gid)
os.chmod(SOCK_PATH, 0o660)
srv.serve_forever()
