"""Run the official MCP SDK against an isolated full application database."""
import base64
import json
import os
from pathlib import Path
import secrets
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.request

root=Path(__file__).resolve().parents[2]
app=root/'application'
sdk=root/'tests'/'sdk'
php=os.environ.get('PHP_BIN','php')
with tempfile.TemporaryDirectory(prefix='jh-mcp-smoke-') as tmp:
    database=Path(tmp)/'test.sqlite'
    database.touch()
    with socket.socket() as sock:
        sock.bind(('127.0.0.1',0))
        port=sock.getsockname()[1]
    token=secrets.token_hex(32)
    base=f'http://127.0.0.1:{port}'
    env=dict(os.environ,APP_ENV='testing',APP_DEBUG='false',APP_KEY='base64:'+base64.b64encode(secrets.token_bytes(32)).decode(),APP_URL=base,DB_CONNECTION='sqlite',DB_DATABASE=str(database),DB_URL='',CACHE_STORE='array',SESSION_DRIVER='array',MAIL_MAILER='array',SITE_MANAGER_LOCAL_MCP='true',JH_TEST_TOKEN=token,JH_MCP_URL=base+'/mcp')
    subprocess.run([php,'artisan','migrate','--force','--no-interaction'],cwd=app,env=env,check=True,stdout=subprocess.DEVNULL)
    seed="""$u=\\App\\Models\\User::factory()->create(); $w=\\App\\Models\\Workspace::create(['name'=>'SDK test']); $w->members()->attach($u,['role'=>'owner']); $s=\\App\\Models\\Website::create(['workspace_id'=>$w->id,'name'=>'SDK fixture','url'=>'https://sdk.test','platform'=>'wordpress','status'=>'active','is_demo'=>true]); \\App\\Models\\Website::create(['workspace_id'=>$w->id,'name'=>'Second fixture','url'=>'https://second-sdk.test','platform'=>'wordpress','status'=>'active','is_demo'=>true]); \\App\\Models\\AiGrant::create(['workspace_id'=>$w->id,'site_scope'=>'all','user_id'=>$u->id,'name'=>'SDK smoke','token_hash'=>hash('sha256',getenv('JH_TEST_TOKEN')),'expires_at'=>now()->addHour()]);"""
    subprocess.run([php,'artisan','tinker','--execute='+seed],cwd=app,env=env,check=True,stdout=subprocess.DEVNULL)
    proc=subprocess.Popen([php,'artisan','serve','--host=127.0.0.1',f'--port={port}','--no-reload'],cwd=app,env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    try:
        for _ in range(80):
            try:
                with socket.create_connection(('127.0.0.1',port),.1):break
            except OSError:time.sleep(.1)
        request=urllib.request.Request(env['JH_MCP_URL'],data=json.dumps({'jsonrpc':'2.0','id':1,'method':'tools/list','params':{}}).encode(),headers={'Accept':'application/json, text/event-stream','Content-Type':'application/json'})
        try:
            urllib.request.urlopen(request,timeout=5)
            raise AssertionError('Anonymous request accepted')
        except urllib.error.HTTPError as e:
            assert e.code==401,e.code
        js="""
import assert from 'node:assert/strict';
import { Client } from '@modelcontextprotocol/sdk/client/index.js';
import { StreamableHTTPClientTransport } from '@modelcontextprotocol/sdk/client/streamableHttp.js';
const client = new Client({name:'full-app-sdk-smoke',version:'1.0.0'});
try {
 const transport=new StreamableHTTPClientTransport(new URL(process.env.JH_MCP_URL),{requestInit:{headers:{Authorization:'Bearer '+process.env.JH_TEST_TOKEN}}});
 await client.connect(transport);
 assert.equal(client.getServerVersion().name,'JH Site Manager');
 const list=await client.listTools();
 assert.deepEqual(list.tools.map(t=>t.name),['get_website_overview','list_open_tasks','complete_task','list_websites','list_clients','get_workspace_summary','list_maintenance_records']);
 const sites=await client.callTool({name:'list_websites',arguments:{}});
 const websites=JSON.parse(sites.content[0].text).websites;
 assert.equal(websites.length,2);
 const result=await client.callTool({name:'get_website_overview',arguments:{website_id:websites[0].id}});
 assert.equal(JSON.parse(result.content[0].text).website.name,'SDK fixture');
 const tasks=await client.callTool({name:'list_open_tasks',arguments:{}});
 assert.deepEqual(JSON.parse(tasks.content[0].text).tasks,[]);
 const summary=await client.callTool({name:'get_workspace_summary',arguments:{}});
 assert.equal(JSON.parse(summary.content[0].text).active_websites,2);
 console.log('PASS official MCP SDK: initialize, seven tools, two websites with one grant and aggregate summary');
} finally { await client.close(); }
"""
        subprocess.run(['node','--input-type=module'],input=js,text=True,cwd=sdk,env=env,check=True,timeout=30)
    finally:
        proc.terminate()
        proc.wait(timeout=10)
