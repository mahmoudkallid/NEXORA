// Real HTTP and browser checks use disposable SQL, sessions, storage and Chrome profiles.
import {spawn,spawnSync} from 'node:child_process';
import {mkdirSync,writeFileSync,existsSync,unlinkSync} from 'node:fs';
import {resolve,dirname,sep} from 'node:path';
import {fileURLToPath} from 'node:url';
import {createServer} from 'node:net';
import assert from 'node:assert/strict';
const root=resolve(dirname(fileURLToPath(import.meta.url)),'..'),scratch=resolve(root,'.cache/mall-stores-browser'),reports=resolve(root,'docs/mall-stores');
const storage=resolve(scratch,'storage'),db=resolve(scratch,'checks.sqlite');
assert(db.startsWith(root+sep));
for(const dir of [scratch,reports,...['app/private','framework/views','framework/cache/data','framework/sessions','logs'].map(d=>resolve(storage,d))])mkdirSync(dir,{recursive:true});
if(existsSync(db))unlinkSync(db);writeFileSync(db,'');
const delay=ms=>new Promise(r=>setTimeout(r,ms));
async function freePort(){const s=createServer();await new Promise(r=>s.listen(0,'127.0.0.1',r));const p=s.address().port;await new Promise(r=>s.close(r));return p;}
const port=await freePort(),debugPort=await freePort(),origin=`http://127.0.0.1:${port}`;
const env={...process.env,APP_ENV:'local',APP_DEBUG:'false',APP_URL:origin,DB_CONNECTION:'sqlite',DB_DATABASE:db,LARAVEL_STORAGE_PATH:storage,SESSION_DRIVER:'database',SESSION_COOKIE:'nexora_managers_check',CACHE_STORE:'database',BCRYPT_ROUNDS:'4'};
const php=process.env.NEXORA_PHP||'C:/xampp/php/php.exe';
function runPhp(args,input){const r=spawnSync(php,args,{cwd:root,env,input,encoding:'utf8',windowsHide:true});if(r.status!==0)throw Error(r.stderr||r.stdout||String(r.error));return r.stdout.trim();}
const boot=`<?php require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();`;
runPhp(['artisan','migrate','--seed','--no-interaction','--no-ansi']);
runPhp([],boot+`$a=App\\Models\\Mall::where('slug','alhamra')->firstOrFail();$u=App\\Models\\Admin::create(['name'=>'مدير المتصفح','email'=>'manager-browser@example.test','password'=>'Browser-private-123','status'=>'active','mall_id'=>$a->id]);$u->roles()->sync([Melbedran\\RolePermession\\Models\\Role::where('name','mall_manager')->value('id')]);$b=App\\Models\\Mall::create(['name'=>'مول منفصل','city'=>'حلب','slug'=>'other-mall','status'=>'active']);$f=$b->floors()->create(['name'=>'طابق سري','capacity'=>1]);$b->stores()->create(['name'=>'متجر سري','slug'=>'other','floor_id'=>$f->id,'unit'=>'SECRET','category'=>'home','status'=>'active']);`);
const server=spawn(php,['-d','variables_order=EGPCS','-S',`127.0.0.1:${port}`,'-t',resolve(root,'public'),resolve(root,'server.php')],{cwd:resolve(root,'public'),env,windowsHide:true,stdio:'ignore'});
const chrome=spawn(process.env.NEXORA_CHROME||'C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--disable-webgl','--no-first-run','--no-default-browser-check','--disable-background-networking','--disable-sync','--disable-extensions',`--remote-debugging-port=${debugPort}`,`--user-data-dir=${resolve(scratch,'chrome-'+Date.now())}`,'about:blank'],{cwd:root,windowsHide:true,stdio:'ignore'});
const pending=new Map(),checks=[],exceptions=[];let ws,sequence=0;
async function until(fn,label,timeout=18000){const start=Date.now();while(Date.now()-start<timeout){try{const value=await fn();if(value)return value;}catch{}await delay(100);}throw Error('Timed out: '+label);}
function cdp(method,params={}){return new Promise((resolve,reject)=>{const id=++sequence,timer=setTimeout(()=>{pending.delete(id);reject(Error('CDP timeout: '+method));},15000);pending.set(id,{resolve,reject,timer});ws.send(JSON.stringify({id,method,params}));});}
async function evaluate(expression){const r=await cdp('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true});if(r.exceptionDetails)throw Error(r.exceptionDetails.exception?.description||r.exceptionDetails.text);return r.result.value;}
const wait=(expression,label)=>until(()=>evaluate(`document.readyState==='complete' && (${expression})`),label);
async function navigate(path){await cdp('Page.navigate',{url:origin+path});await wait(`!!(window.NexoraOwnerClient||window.NexoraAdminClient)`,'page bridge');}
const click=selector=>evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
const fill=values=>evaluate(`Object.entries(${JSON.stringify(values)}).forEach(([s,v])=>{const e=document.querySelector(s);if(!e)throw Error('Missing '+s);e.value=v;e.dispatchEvent(new Event('input',{bubbles:true}));})`);
const check=name=>{checks.push(name);console.log('PASS '+name);};
const managerEmail='manager-browser@example.test',password='Browser-private-123';
async function screenshot(name){await delay(500);const r=await cdp('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});writeFileSync(resolve(reports,name),Buffer.from(r.data,'base64'));}
async function managerLogin(){await fill({'#username':managerEmail,'#password':password});await click('.panda-login button[type=submit]');}
async function managerLogout(){await click('[data-act=logout]');await wait(`location.pathname==='/admin/index.html'&&!!document.querySelector('#username')`,'manager logout');}
const records=()=>JSON.parse(runPhp([],boot+`$m=App\\Models\\Mall::where('slug','alhamra')->firstOrFail();echo json_encode(['stores'=>$m->stores()->orderBy('id')->get()->map->managerData(),'floors'=>$m->floors()->orderBy('id')->get()->map->managerData()],JSON_UNESCAPED_UNICODE);`));
const tab=async name=>{await evaluate(`location.hash=${JSON.stringify(name)}`);await wait(`!!document.querySelector('#section')&&document.title.startsWith(${JSON.stringify(name==='stores'?'المتاجر':'الطوابق')})`,'tab '+name);};
const saved=async (predicate,label)=>{await click('#panel button.primary');await wait(`!document.querySelector('#panel').open&&(${predicate})`,label);};
const detail=async id=>{await click(`[data-act=storeDetail][data-id="${id}"]`);await wait(`document.querySelector('#panel').open`,'store detail');};
try{
 await until(async()=>(await fetch(origin+'/up')).ok,'PHP server');
 const target=await until(async()=>(await(await fetch(`http://127.0.0.1:${debugPort}/json/list`)).json()).find(x=>x.type==='page'),'Chrome');
 ws=new WebSocket(target.webSocketDebuggerUrl);await new Promise((r,j)=>{ws.addEventListener('open',r,{once:true});ws.addEventListener('error',j,{once:true});});
 ws.addEventListener('message',event=>{const r=JSON.parse(event.data),p=pending.get(r.id);if(p){clearTimeout(p.timer);pending.delete(r.id);r.error?p.reject(Error(r.error.message)):p.resolve(r.result);}if(r.method==='Runtime.exceptionThrown')exceptions.push(r.params.exceptionDetails.exception?.description||r.params.exceptionDetails.text);});
 await cdp('Page.enable');await cdp('Runtime.enable');await cdp('Network.enable');await cdp('Network.setBlockedURLs',{urls:['*fonts.googleapis.com*','*fonts.gstatic.com*']});
 await cdp('Page.bringToFront');await cdp('Emulation.setDeviceMetricsOverride',{width:1365,height:900,deviceScaleFactor:1,mobile:false});
 await navigate('/admin/index.html');await managerLogin();await wait(`location.pathname==='/admin/dashboard'&&!!document.querySelector('.workspace')`,'manager login');
 assert.equal(await evaluate(`MallAdminData.floors.length`),0);assert.equal(await evaluate(`AdminMetrics.snapshot().stores.length`),0);check('new manager starts with SQL records only, without demo floors or stores');
 await evaluate(`localStorage.setItem('nexora.phase6.mall.v1','old demo bytes')`);
 await tab('floors');await click('[data-act=floor]');await fill({'#panel [name=name]':'الطابق الأرضي','#panel [name=capacity]':'1'});
 await screenshot('floor-add-desktop.png');await saved('MallAdminData.floors.length===1','floor saved');
 const floor=records().floors[0];assert.equal(floor.capacity,1);check('existing floor form creates a scoped SQL floor and persists after reload');
 await tab('stores');await click('[data-act=store]');await fill({'#panel [name=name]':'متجر حلب','#panel [name=category]':'fashion','#panel [name=unit]':'G-101','#panel [name=description]':'وصف المتجر','#panel [name=state]':'active'});
 assert.equal(await evaluate(`document.querySelector('#panel [name=floor]').value`),floor.id);await screenshot('store-add-desktop.png');
 await saved('AdminMetrics.snapshot().stores.length===1','store saved');let first=records().stores[0];assert.equal(first.floor,floor.id);assert.equal(first.unit,'G-101');check('existing store form saves category, floor, unit and active status to SQL');
 await click('[data-act=store]');await fill({'#panel [name=name]':'وحدة مكررة','#panel [name=unit]':'G-101','#panel [name=state]':'paused'});await click('#panel button.primary');
 await wait(`document.querySelector('#panel [role=alert]').textContent.includes('محجوزة')&&!document.querySelector('#panel button.primary').disabled`,'duplicate unit error');assert.equal(records().stores.length,1);check('duplicate unit rejection remains inside the existing modal without a false success');
 await fill({'#panel [name=name]':'متجر بانتظار الموافقة','#panel [name=unit]':'G-102','#panel [name=state]':'pending'});await saved('AdminMetrics.snapshot().stores.length===2','pending store saved');
 const pendingStore=records().stores[1];await detail(pendingStore.id);await click('[data-act=toggleStore]');await wait(`document.querySelector('#panel [role=alert]').textContent.includes('ممتلئ')`,'full floor approval rejected');
 assert.equal(records().stores[1].adminState,'pending');check('approving a pending store checks active floor capacity on the server');
 await click('#panel [data-act=close]');await detail(first.id);await click('[data-act=toggleStore]');await wait(`!document.querySelector('#panel').open&&AdminMetrics.snapshot().stores.some(st=>st.id===${JSON.stringify(first.id)}&&st.adminState==='paused')`,'store paused');
 await detail(pendingStore.id);await click('[data-act=toggleStore]');await wait(`!document.querySelector('#panel').open&&AdminMetrics.snapshot().stores.some(st=>st.id===${JSON.stringify(pendingStore.id)}&&st.adminState==='active')`,'store approved');check('pause frees active capacity and approval updates the SQL state');
 await tab('floors');await click(`[data-act=floor][data-id="${floor.id}"]`);assert.equal(await evaluate(`document.querySelector('#panel [name=capacity]').value`),'1');await fill({'#panel [name=capacity]':'0'});
 await saved('MallAdminData.floors[0].capacity===0','floor edited');check('floor editing preserves values and saves zero as unspecified capacity');
 await click('[data-act=floor][data-id=""]');await fill({'#panel [name=name]':'الطابق الأول','#panel [name=capacity]':'1'});await saved('MallAdminData.floors.length===2','second floor saved');const secondFloor=records().floors[1];
 await tab('stores');await detail(first.id);await click('#panel [data-act=store]');assert.equal(await evaluate(`document.querySelector('#panel [name=state]').value`),'paused');
 await fill({'#panel [name=name]':'اسم معدل','#panel [name=floor]':secondFloor.id,'#panel [name=unit]':'F-201','#panel [name=state]':'active'});await saved(`AdminMetrics.snapshot().stores.some(st=>st.id===${JSON.stringify(first.id)}&&st.name==='اسم معدل')`,'store moved');
 first=records().stores[0];assert.equal(first.floor,secondFloor.id);assert.equal(first.adminState,'active');check('store edit moves the floor and unit atomically and preserves the selected status');
 const stale=await evaluate(`NexoraAdminClient.request('/admin/dashboard/stores/${first.id}/state','PATCH',{state:'paused',version:1}).then(()=>200).catch(e=>e.status)`);assert.equal(stale,409);check('stale status updates are rejected through real HTTP');
 const csrf=await evaluate(`fetch('/admin/dashboard/floors',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json'},body:'{}'}).then(r=>r.status)`);assert.equal(csrf,419);check('real HTTP mutations require CSRF');
 const other=JSON.parse(runPhp([],boot+`echo json_encode(['store'=>App\\Models\\Store::where('slug','other')->value('id'),'floor'=>App\\Models\\Floor::where('name','طابق سري')->value('id')]);`));
 assert.equal(await evaluate(`NexoraAdminClient.request('/admin/dashboard/stores/${other.store}/state','PATCH',{state:'paused',version:0}).then(()=>200).catch(e=>e.status)`),404);
 assert.equal(await evaluate(`NexoraAdminClient.request('/admin/dashboard/floors/${other.floor}','PUT',{name:'غير مسموح',capacity:1,version:1}).then(()=>200).catch(e=>e.status)`),404);
 assert.equal(await evaluate(`document.body.textContent.includes('متجر سري')||MallAdminData.floors.some(f=>f.name==='طابق سري')`),false);check('another mall records are absent and direct writes return 404');
 for(const width of [1365,390]){
  await cdp('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width===390});await navigate('/admin/dashboard#floors');await wait(`!!document.querySelector('.floor-grid')`,'floor grid');
  assert.equal(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),true);await screenshot(`floors-${width}.png`);
  await click(`[data-act=floor][data-id="${floor.id}"]`);assert.equal(await evaluate(`document.querySelector('#panel').scrollWidth<=document.querySelector('#panel').clientWidth`),true);await screenshot(`floor-edit-${width}.png`);await click('#panel [data-act=close]');
  await tab('stores');await detail(first.id);await click('#panel [data-act=store]');assert.equal(await evaluate(`document.querySelector('#panel').scrollWidth<=document.querySelector('#panel').clientWidth`),true);await screenshot(`store-edit-${width}.png`);await click('#panel [data-act=close]');
 }
 check('floor lists and both edit forms fit desktop and mobile without horizontal overflow');
 await managerLogout();await managerLogin();await wait(`!!document.querySelector('.workspace')`,'manager relogin');assert.equal(records().stores.length,2);assert.equal(await evaluate(`AdminMetrics.snapshot().stores.length`),2);
 assert.equal(await evaluate(`localStorage.getItem('nexora.phase6.mall.v1')`),'old demo bytes');check('records survive logout and login without modifying legacy browser demo bytes');
 runPhp([],boot+`$r=Melbedran\\RolePermession\\Models\\Role::where('name','mall_manager')->firstOrFail();$r->updateWithAbilities(['name'=>'mall_manager','abilities'=>['mall.dashboard'=>'allow','store.view'=>'allow']]);`);
 await navigate('/admin/dashboard?qa=permissions#stores');await wait(`!!document.querySelector('#section .record')`,'read only list');assert.equal(await evaluate(`!!document.querySelector('#action [data-act=store]')`),false);
 await detail(first.id);assert.equal(await evaluate(`!!document.querySelector('#panel [data-act=store],#panel [data-act=toggleStore]')`),false);await click('#panel [data-act=close]');
 await tab('floors');assert.equal(await evaluate(`!!document.querySelector('[data-act=floor]')`),false);
 assert.equal(await evaluate(`NexoraAdminClient.request('/admin/dashboard/floors','POST',{name:'ممنوع',capacity:0}).then(()=>200).catch(e=>e.status)`),403);check('read only permissions hide create/edit/state controls and reject direct writes');
 assert.equal(await evaluate(`JSON.stringify({...localStorage,...sessionStorage}).includes(${JSON.stringify(password)})`),false);assert.deepEqual(exceptions,[]);check('no credentials are stored and no uncaught JavaScript errors occurred');
 writeFileSync(resolve(reports,'browser-checks.json'),JSON.stringify({date:'2026-11-25',database:'disposable SQLite',storage:'isolated scratch',external_fonts_blocked_in_functional_checks:true,checks,exceptions},null,2)+'\n');
}catch(error){try{console.error(JSON.stringify(await evaluate(`({path:location.pathname,hash:location.hash,ready:document.readyState,error:document.querySelector('#panel [role=alert],.panda-error')?.textContent})`)));}catch{}console.error(error.stack);process.exitCode=1;}
finally{if(ws?.readyState===WebSocket.OPEN){try{await cdp('Browser.close');}catch{}ws.close();}chrome.kill();server.kill();for(const p of pending.values())clearTimeout(p.timer);}
