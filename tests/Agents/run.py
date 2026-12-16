"""Launch an ephemeral FIT90 instance, never the user's local site."""
import base64
import json
import os
from pathlib import Path
import secrets
import socket
import subprocess
import sys
import tempfile
import time
from urllib.request import build_opener, ProxyHandler

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[1]
TOOLS = Path(sys.argv[1]).resolve()
os.chdir(ROOT)
if (ROOT / "public/hot").exists():
    sys.exit("Stop Vite dev and build assets before running isolated tests.")

with tempfile.TemporaryDirectory(prefix="fit90-", dir=TOOLS) as temp:
    work = Path(temp)
    for folder in ["app/private", "framework/cache/data", "framework/sessions", "framework/views", "logs"]:
        (work / folder).mkdir(parents=True)
    db = work / "qa.sqlite"
    db.touch()
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        address = "127.0.0.1:" + str(sock.getsockname()[1])
    url = "http://" + address
    out = Path(temp + "-results")
    out.mkdir()
    print("Report:", out, flush=True)
    common = dict(os.environ, FIT_URL=url, FIT_TOOLS=str(TOOLS), FIT_OUT=str(out),
                  FIT_PASS=secrets.token_hex(16), PYTHONUTF8="1")
    env = dict(common, APP_ENV="agentqa", APP_URL=url, APP_DEBUG="false",
               APP_KEY="base64:" + base64.b64encode(os.urandom(32)).decode(),
               DB_CONNECTION="sqlite", DB_DATABASE=str(db), DB_URL="", FIT_DB=str(db),
               LARAVEL_STORAGE_PATH=temp, VIEW_COMPILED_PATH=str(work / "framework/views"),
               SESSION_DRIVER="file", SESSION_COOKIE="fit_agent", SESSION_SECURE_COOKIE="false",
               CACHE_STORE="file", QUEUE_CONNECTION="sync", MAIL_MAILER="array",
               GEMINI_API_KEY="", OPENAI_API_KEY="", FILESYSTEM_DISK="local")
    live = sys.argv[2:] == ["gemini"]
    if live:
        # Only this explicit invocation allows PHP to load the Gemini key from .env.
        env.pop("GEMINI_API_KEY")
        env.update(AI_PROVIDER="gemini", QUEUE_CONNECTION="database", DB_QUEUE_CONNECTION="sqlite",
                   DB_QUEUE="agentqa", LOG_CHANNEL="single")
    for key in ("CONFIG", "EVENTS", "ROUTES", "SERVICES", "PACKAGES"):
        env["APP_" + key + "_CACHE"] = os.path.relpath(work / (key.lower() + ".php"), ROOT)
    subprocess.run(["php", str(HERE / "seed.php")], env=env, check=True)
    # PHP's built-in HTTP server may omit process variables from $_SERVER.
    # Laravel reads this path directly from the superglobals before Dotenv runs.
    router = work / "router.php"
    router.write_text("""<?php
$storage = getenv('LARAVEL_STORAGE_PATH');
if (!$storage || realpath($storage) !== __DIR__) {
    http_response_code(500);
    exit;
}
$_SERVER['LARAVEL_STORAGE_PATH'] = $_ENV['LARAVEL_STORAGE_PATH'] = $storage;
return require dirname(getcwd()).'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
""")
    results = {}
    with (out / "server.log").open("w") as log:
        server = subprocess.Popen(["php", "-S", address, str(router)], cwd=ROOT / "public",
                                  env=env, stdout=log, stderr=log)
        worker = None
        try:
            if live:
                worker = subprocess.Popen(["php", "artisan", "queue:work", "database", "--queue=agentqa",
                                           "--sleep=1", "--tries=3"], env=env, stdout=log, stderr=log)
            for attempt in range(40):
                if server.poll() is not None:
                    raise RuntimeError("QA server exited")
                try:
                    with build_opener(ProxyHandler({})).open(url + "/login", timeout=4) as res:
                        if res.status == 200:
                            break
                except OSError:
                    time.sleep(.15)
            else:
                raise RuntimeError("QA server unavailable, see server.log")
            commands = {"sizes": [sys.executable, str(HERE / "sizes.py")],
                        "desktop": ["node", "--experimental-strip-types", str(HERE / "desktop.mjs")],
                        "android": [sys.executable, str(HERE / "phone.py"), "android"],
                        "iphone": [sys.executable, str(HERE / "phone.py"), "iphone"],
                        "pwa": ["node", str(ROOT / "tests/Browser/pwa.cjs")]}
            if live:
                commands = {"gemini": [sys.executable, str(HERE / "gemini.py")]}
            for key in (sys.argv[2:] or list(commands)):
                command = commands[key]
                print("Running", key, flush=True)
                browser_env = common.copy()
                if key == "pwa":
                    browser_env.update(PWA_URL=url, PWA_EMAIL="desktop@example.test",
                                       PWA_PASSWORD=common["FIT_PASS"],
                                       NODE_PATH=str(TOOLS / "web-agent-testers/node_modules"))
                results[key] = subprocess.run(command, env=browser_env).returncode
                print(key, "FAIL" if results[key] else "PASS", flush=True)
                (out / "results.json").write_text(json.dumps(results, indent=2))
        finally:
            if worker:
                worker.terminate()
                worker.wait()
                for path in (work / "logs").glob("*.log"):
                    for line in path.read_text(errors="replace").splitlines():
                        if "FIT90 recognition" in line or "FIT90 coach" in line:
                            print(line[:180])
            server.terminate()
            server.wait()
    print(results)
    sys.exit(int(any(results.values())))
