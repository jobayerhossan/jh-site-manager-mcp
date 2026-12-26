import { createRequire } from 'node:module';
import fs from 'node:fs';
import assert from 'node:assert/strict';
const require=createRequire(import.meta.url);
const {chromium}=require(process.env.JH_PLAYWRIGHT_MODULE||'playwright');
const base=process.env.JH_UI_URL;
const output=process.env.JH_UI_SCREENSHOTS;
if(!base||!output||!process.env.JH_UI_PASSWORD)throw Error('isolated fixture variables required');
fs.mkdirSync(output,{recursive:true});
const browser=await chromium.launch({headless:true,...(process.env.JH_UI_CHROME_CHANNEL?{channel:process.env.JH_UI_CHROME_CHANNEL}:{})});
try{
 const page=await browser.newPage({viewport:{width:1440,height:900}});
 const errors=[];
 page.on('pageerror',e=>errors.push(String(e)));
 await page.goto(base+'/login');
 await page.locator('#email').fill('qa@example.test');
 await page.locator('#password').fill(process.env.JH_UI_PASSWORD);
 await page.getByRole('button',{name:'Log in',exact:true}).click();
 await page.waitForURL('**/dashboard');
 const paths=['/dashboard','/modules/websites','/modules/clients','/modules/uptime','/modules/wordpress','/modules/tasks','/modules/renewals','/modules/backups','/modules/updates','/modules/security','/modules/reports','/modules/mcp-connections','/modules/activity'];
 let count=0;
 for(const width of [1440,1280,768,390]){
  await page.setViewportSize({width,height:900});
  for(const path of paths){
   const started=Date.now();
   const response=await page.goto(base+path,{waitUntil:'domcontentloaded'});
   assert.equal(response.status(),200,path);
   await page.locator('h1').first().waitFor({state:'visible'});
   const data=await page.evaluate(()=>({width:document.documentElement.scrollWidth,client:document.documentElement.clientWidth,heading:document.querySelector('h1')?.textContent,buttons:[...document.querySelectorAll('button')].filter(b=>b.getBoundingClientRect().width>0&&!b.textContent?.trim()&&!b.getAttribute('aria-label')&&!b.getAttribute('title')&&!b.querySelector('svg')).length}));
   if(data.width>data.client+2)throw Error('Horizontal overflow '+path+' '+width+' '+data.width);
   assert.ok(data.heading?.trim(),path+' missing heading');
   if(width===1440&&process.env.JH_AXE_SCRIPT){
    await page.addScriptTag({path:process.env.JH_AXE_SCRIPT});
    const result=await page.evaluate(async()=>await window.axe.run({runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21aa']}}));
    console.log('AXE',path,JSON.stringify(result.violations.map(v=>({id:v.id,impact:v.impact,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary}))}))));
   }
   if(width===1440||width===390)await page.screenshot({path:output+'/'+path.replaceAll('/','_').slice(1)+'-'+width+'.png',fullPage:true});
   console.log('PASS',width,path,Date.now()-started+'ms',data.heading);
   count++;
  }
 }
 await page.setViewportSize({width:1280,height:900});
 await page.goto(base+'/modules/mcp-connections');
 const scope=page.getByRole('combobox',{name:'Website access',exact:true});
 assert.equal(await scope.inputValue(),'all');
 await scope.selectOption('selected');
 await page.getByRole('group',{name:'Choose authorized websites'}).locator('input[type=checkbox]').first().check();
 assert.equal(await page.getByRole('group',{name:'Choose authorized websites'}).locator('input:checked').count(),1);
 await scope.selectOption('single');
 assert.ok(await page.getByRole('combobox',{name:'Website',exact:true}).isVisible());
 await scope.selectOption('all');
 await page.getByLabel('Name',{exact:true}).fill('QA all websites');
 await page.getByLabel(/I authorize access/).check();
 await page.getByRole('button',{name:'Create connection',exact:true}).click();
 await page.getByRole('heading',{name:'QA all websites',exact:true}).waitFor();
 await page.getByRole('button',{name:'Workspace summary',exact:true}).click();
 await page.getByText(/"active_websites"/).waitFor();
 console.log('PASS grant scope picker, all-website grant creation and workspace summary playground');
 assert.deepEqual(errors,[]);
 console.log('PASS',count,'responsive page checks and no runtime exceptions');
}finally{await browser.close();}
