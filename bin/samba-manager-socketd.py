#!/usr/bin/env python3
import os, sys, io, json, pwd, grp, threading, contextlib, importlib.util, socketserver

SOCK_PATH = "/run/samba-manager.sock"
BIN_SCRIPT = "/opt/samba-manager/bin/samba-manager-db.py"

spec = importlib.util.spec_from_file_location("samba_manager_db", BIN_SCRIPT)
db_mod = importlib.util.module_from_spec(spec)
spec.loader.exec_module(db_mod)

EXEC_LOCK = threading.Lock()
DB_CONN = None

def get_shared_conn():
    global DB_CONN
    if DB_CONN is None:
        DB_CONN = db_mod.get_db()
    else:
        try:
            DB_CONN.ping(reconnect=True)
        except Exception:
            DB_CONN = db_mod.get_db()
    return DB_CONN

class ThreadedUnixServer(socketserver.ThreadingMixIn, socketserver.UnixStreamServer):
    daemon_threads = True

class APIHandler(socketserver.StreamRequestHandler):
    def handle(self):
        try:
            raw = self.rfile.readline(10 * 1024 * 1024)
            if not raw:
                return
            args = json.loads(raw.decode("utf-8").strip())
            if not isinstance(args, list) or not args or not str(args[0]).startswith("--api-"):
                resp = {"rc": 1, "out": "Command not allowed."}
            else:
                out_buf = io.StringIO()
                err_buf = io.StringIO()
                rc = 0
                with EXEC_LOCK:
                    conn = get_shared_conn()
                    with contextlib.redirect_stdout(out_buf), contextlib.redirect_stderr(err_buf):
                        try:
                            db_mod.main(custom_argv=[str(a) for a in args], shared_conn=conn)
                        except SystemExit as se:
                            if isinstance(se.code, int):
                                rc = se.code
                            elif se.code:
                                rc = 1
                                err_buf.write(str(se.code))
                        except Exception as e:
                            rc = 1
                            err_buf.write(str(e))
                stdout_s = out_buf.getvalue()
                stderr_s = err_buf.getvalue()
                out = (stdout_s + ("\n" + stderr_s if stderr_s else "")).strip()
                resp = {"rc": rc, "out": out}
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
