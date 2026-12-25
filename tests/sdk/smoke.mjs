import assert from 'node:assert/strict';
import { randomBytes } from 'node:crypto';
import { spawn } from 'node:child_process';
import { createServer } from 'node:net';
import { fileURLToPath } from 'node:url';
import { Client } from '@modelcontextprotocol/sdk/client/index.js';
import { StreamableHTTPClientTransport } from '@modelcontextprotocol/sdk/client/streamableHttp.js';
const portServer = createServer();
await new Promise(resolve => portServer.listen(0,'127.0.0.1',resolve));
const port = portServer.address().port;
await new Promise(resolve => portServer.close(resolve));
const token = randomBytes(32).toString('hex');
const root = fileURLToPath(new URL('../../poc/', import.meta.url));
const proc = spawn(process.env.PHP_BIN || 'php',['-S','127.0.0.1:'+port,'-t',root,root+'router.php'],{
  env:{...process.env,MCP_POC_TOKEN:token},stdio:['ignore','ignore','pipe']
});
const client = new Client({ name:'jh-site-manager-sdk-smoke',version:'1.0.0' });
try {
  await new Promise((resolve,reject) => {
    const timeout = setTimeout(()=>reject(new Error('PHP startup timeout')),5000);
    proc.once('error',err=>{clearTimeout(timeout);reject(err)});
    proc.once('exit',()=>{clearTimeout(timeout);reject(new Error('PHP exited'))});
    proc.stderr.on('data',data=>{if(data.toString().includes('started')){clearTimeout(timeout);resolve()}});
  });
  const transport = new StreamableHTTPClientTransport(new URL('http://127.0.0.1:'+port+'/mcp'), {
    requestInit:{headers:{Authorization:'Bearer '+token}}
  });
  await client.connect(transport);
  assert.equal(client.getServerVersion().name,'jh-site-manager-poc');
  const list = await client.listTools();
  assert.deepEqual(list.tools.map(t=>t.name),['get_server_info']);
  const result = await client.callTool({name:'get_server_info',arguments:{}});
  assert.equal(result.isError,false);
  assert.equal(JSON.parse(result.content[0].text).readOnly,true);
  console.log('PASS official TypeScript SDK: initialize, discover, execute');
} finally {
  try { await client.close() } finally {proc.kill()}
}
