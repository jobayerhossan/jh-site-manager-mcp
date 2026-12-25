"""Start PHP with a random loopback port and exercise the HTTP wire protocol."""
import json, os, secrets, socket, subprocess, time, urllib.request, urllib.error
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
with socket.socket() as sock:
    sock.bind(("127.0.0.1", 0))
    port = sock.getsockname()[1]
TOKEN = secrets.token_hex(32)
URL = f"http://127.0.0.1:{port}/mcp"
env = dict(os.environ, MCP_POC_TOKEN=TOKEN)
proc = subprocess.Popen([os.getenv("PHP_BIN", "php"), "-S", f"127.0.0.1:{port}", "-t", str(ROOT / "poc"), str(ROOT / "poc/router.php")], env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
count = 0

def req(method="POST", body=None, headers=None, raw=None):
    h = {"Authorization": "Bearer " + TOKEN, "Content-Type": "application/json", "Accept": "application/json, text/event-stream"}
    h.update(headers or {})
    data = raw if raw is not None else (json.dumps(body).encode() if body is not None else None)
    try:
        with urllib.request.urlopen(urllib.request.Request(URL, data=data, headers=h, method=method), timeout=3) as res:
            status, data = res.status, res.read()
    except urllib.error.HTTPError as res:
        status, data = res.code, res.read()
    return status, json.loads(data) if data else None

def rpc(method, params=None, id=1, **kwargs):
    return req(body={"jsonrpc": "2.0", "id": id, "method": method, "params": params or {}}, **kwargs)

def check(label, condition):
    global count
    if not condition:
        raise AssertionError(label)
    count += 1
    print("PASS", label, flush=True)

try:
    for _ in range(50):
        try:
            with socket.create_connection(("127.0.0.1", port), .1): break
        except OSError: time.sleep(.1)
    init = {"protocolVersion": "2025-11-25", "capabilities": {}, "clientInfo": {"name": "wire-test", "version": "1"}}
    status, response = rpc("initialize", init)
    check("initialize", status == 200 and response["result"]["protocolVersion"] == "2025-11-25")
    check("initialized notification", req(body={"jsonrpc": "2.0", "method": "notifications/initialized"}) == (202, None))
    status, response = rpc("tools/list")
    check("tool discovery", status == 200 and [t["name"] for t in response["result"]["tools"]] == ["get_server_info"])
    status, response = rpc("tools/call", {"name": "get_server_info", "arguments": {}})
    check("tool execution", status == 200 and json.loads(response["result"]["content"][0]["text"])["readOnly"] is True)
    check("ping", rpc("ping")[1]["result"] == {})
    check("unsupported version negotiation", rpc("initialize", dict(init, protocolVersion="unknown"))[1]["result"]["protocolVersion"] == "2025-11-25")
    check("missing bearer", rpc("tools/list", headers={"Authorization": ""})[0] == 401)
    check("wrong bearer", rpc("tools/list", headers={"Authorization": "Bearer wrong"})[0] == 401)
    check("foreign origin", rpc("tools/list", headers={"Origin": "https://example.org"})[0] == 403)
    check("invalid host", rpc("tools/list", headers={"Host": "example.org"})[0] == 403)
    check("unsupported explicit protocol", rpc("tools/list", headers={"MCP-Protocol-Version": "unknown"})[0] == 400)
    check("GET no SSE", req(method="GET")[0] == 405)
    check("invalid media", rpc("tools/list", headers={"Content-Type": "text/plain"})[0] == 415)
    check("invalid Accept", rpc("tools/list", headers={"Accept": "text/html"})[0] == 406)
    check("unknown tool", rpc("tools/call", {"name": "delete_website"})[1]["error"]["code"] == -32602)
    check("invalid tool arguments", rpc("tools/call", {"name": "get_server_info", "arguments": {"unexpected": 1}})[1]["error"]["code"] == -32602)
    check("unknown method", rpc("unknown")[1]["error"]["code"] == -32601)
    check("malformed JSON", req(raw=b"{")[1]["error"]["code"] == -32700)
    check("batch rejected", req(body=[])[1]["error"]["code"] == -32600)
    check("body limit", req(raw=b"x"*65537)[0] == 413)
    print(f"{count} checks passed")
finally:
    proc.terminate()
    proc.wait(timeout=5)
