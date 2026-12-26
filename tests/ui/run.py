"""Use a disposable SQLite application and local browser to verify fictional data."""
import os,base64,secrets,socket,subprocess,tempfile,time
from pathlib import Path
root=Path(__file__).resolve().parents[2]
app=root/'application'
php=os.getenv('PHP_BIN','php')
with tempfile.TemporaryDirectory(prefix='jh-ui-') as t:
    db=Path(t)/'qa.sqlite'
    db.touch()
    with socket.socket() as s:
        s.bind(('127.0.0.1',0));port=s.getsockname()[1]
    url=f'http://127.0.0.1:{port}'
    env=dict(os.environ,APP_ENV='testing',APP_DEBUG='false',APP_KEY='base64:'+base64.b64encode(secrets.token_bytes(32)).decode(),APP_URL=url,DB_CONNECTION='sqlite',DB_DATABASE=str(db),DB_URL='',CACHE_STORE='database',SESSION_DRIVER='database',MAIL_MAILER='array',SITE_MANAGER_LOCAL_MCP='true',SITE_MANAGER_REMOTE_MCP='false',JH_UI_URL=url,JH_UI_PASSWORD=secrets.token_hex(16))
    subprocess.run([php,'artisan','migrate','--force','--no-interaction'],cwd=app,env=env,check=True,stdout=subprocess.DEVNULL)
    seed="""$u=\\App\\Models\\User::factory()->create(['name'=>'Demo Owner','email'=>'qa@example.test','password'=>getenv('JH_UI_PASSWORD')]); \\Illuminate\\Support\\Facades\\Artisan::call('site-manager:demo',['userId'=>$u->id]); $w=$u->workspaces()->first(); $s=\\App\\Models\\Website::where('workspace_id',$w->id)->first(); \\App\\Models\\MaintenanceRecord::create(['workspace_id'=>$w->id,'website_id'=>$s->id,'kind'=>'tasks','title'=>'Review plugin updates','status'=>'open']);"""
    subprocess.run([php,'artisan','tinker','--execute='+seed],cwd=app,env=env,check=True,stdout=subprocess.DEVNULL)
    proc=subprocess.Popen([php,'artisan','serve','--host=127.0.0.1',f'--port={port}','--no-reload'],cwd=app,env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    try:
        for _ in range(80):
            try:
                with socket.create_connection(('127.0.0.1',port),.1):break
            except OSError:time.sleep(.1)
        subprocess.run(['node',str(root/'tests/ui/smoke.mjs')],env=env,check=True,timeout=180)
    finally:
        proc.terminate();proc.wait(timeout=10)
