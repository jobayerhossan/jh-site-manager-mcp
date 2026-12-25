"""Run official SDK against the isolated Laravel fixture; never deploy fixture."""
import json
import os
from pathlib import Path
import secrets
import socket
import subprocess
import sys
import time
import urllib.error
import urllib.request

app = Path(sys.argv[1]).resolve()
sdk = Path(__file__).resolve().parents[1] / 'sdk'
with socket.socket() as sock:
    sock.bind(('127.0.0.1', 0))
    port = sock.getsockname()[1]
token = secrets.token_hex(32)
env = dict(os.environ, JH_LOCAL_PROBE_TOKEN=token,
           JH_LOCAL_PROBE_URL=f'http://127.0.0.1:{port}/mcp',
           APP_ENV='local', APP_DEBUG='false', CACHE_STORE='array', SESSION_DRIVER='array')
proc = subprocess.Popen([os.getenv('PHP_BIN', 'php'), 'artisan', 'serve', '--host=127.0.0.1',
                         f'--port={port}', '--no-reload'],
                        cwd=app, env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
try:
    for _ in range(50):
        try:
            with socket.create_connection(('127.0.0.1', port), .1):
                break
        except OSError:
            time.sleep(.1)
    init = {'jsonrpc': '2.0', 'id': 1, 'method': 'initialize', 'params': {
        'protocolVersion': '2025-11-25', 'capabilities': {},
        'clientInfo': {'name': 'probe', 'version': '1'}}}
    headers = {'Content-Type': 'application/json', 'Accept': 'application/json, text/event-stream'}
    try:
        urllib.request.urlopen(urllib.request.Request(env['JH_LOCAL_PROBE_URL'],
                              data=json.dumps(init).encode(), headers=headers), timeout=10)
        raise AssertionError('Unauthorized request accepted')
    except urllib.error.HTTPError as exc:
        assert exc.code == 401, exc.code
        print('PASS Laravel middleware rejects unauthorized HTTP requests', flush=True)
    script = """
import assert from 'node:assert/strict';
import { Client } from '@modelcontextprotocol/sdk/client/index.js';
import { StreamableHTTPClientTransport } from '@modelcontextprotocol/sdk/client/streamableHttp.js';
const client = new Client({name:'sdk-laravel-probe',version:'1.0.0'});
try {
  const transport = new StreamableHTTPClientTransport(new URL(process.env.JH_LOCAL_PROBE_URL),
    {requestInit:{headers:{Authorization:'Bearer '+process.env.JH_LOCAL_PROBE_TOKEN}}});
  await client.connect(transport);
  assert.equal(client.getServerVersion().name,'jh-laravel-sdk-probe');
  const list = await client.listTools();
  assert.equal(list.tools.length,1);
  assert.equal(list.tools[0].name,'get_server_info');
  const result = await client.callTool({name:'get_server_info',arguments:{}});
  assert.equal(JSON.parse(result.content[0].text).readOnly,true);
  console.log('PASS Laravel MCP package + official SDK client: initialize -> tools/list -> tools/call');
} finally { await client.close(); }
"""
    subprocess.run(['node', '--input-type=module'], input=script, text=True, cwd=sdk, env=env, check=True, timeout=30)
finally:
    proc.terminate()
    proc.wait(timeout=10)
