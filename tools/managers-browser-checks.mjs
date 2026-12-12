// Real HTTP and browser checks use disposable SQL, sessions, storage and Chrome profiles.
import {spawn,spawnSync} from 'node:child_process';
import {mkdirSync,writeFileSync,existsSync,unlinkSync} from 'node:fs';
import {resolve,dirname,sep} from 'node:path';
import {fileURLToPath} from 'node:url';
import {createServer} from 'node:net';
import assert from 'node:assert/strict';
const root=resolve(dirname(fileURLToPath(import.meta.url)),'..'),scratch=resolve(root,'.cache/managers-browser'),reports=resolve(root,'docs/managers');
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
runPhp([],boot+`$u=new App\\Models\\Admin;$u->fill(['name'=>'Browser Owner','email'=>'owner-manager-check@example.test','password'=>'Browser-private-123','status'=>'active']);$u->forceFill(['super_admin'=>true])->save();$u->roles()->sync([Melbedran\\RolePermession\\Models\\Role::where('name','owner')->value('id')]);app(Laravel\\Fortify\\Actions\\EnableTwoFactorAuthentication::class)($u);$u->forceFill(['two_factor_confirmed_at'=>now()])->save();$a=App\\Models\\Mall::where('slug','alhamra')->firstOrFail();$b=App\\Models\\Mall::create(['name'=>'مول منفصل','city'=>'حلب','slug'=>'other-mall','status'=>'active']);App\\Models\\Store::create(['name'=>'متجر مسموح','slug'=>'own-store','mall_id'=>$a->id,'status'=>'active']);App\\Models\\Store::create(['name'=>'متجر سري آخر','slug'=>'other-store','mall_id'=>$b->id,'status'=>'active']);`);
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
const manager=()=>JSON.parse(runPhp([],boot+`echo json_encode(App\\Models\\Admin::where('email','${managerEmail}')->firstOrFail()->managerData(),JSON_UNESCAPED_UNICODE);`));
const recovery=()=>JSON.parse(runPhp([],boot+`echo json_encode(App\\Models\\Admin::where('email','${managerEmail}')->firstOrFail()->recoveryCodes());`));
async function screenshot(name){const r=await cdp('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});writeFileSync(resolve(reports,name),Buffer.from(r.data,'base64'));}
async function managerLogin(){await fill({'#username':managerEmail,'#password':password});await click('.panda-login button[type=submit]');}
async function managerLogout(){await click('[data-act=logout]');await wait(`location.pathname==='/admin/index.html'&&!!document.querySelector('#username')`,'manager logout');}
async function openManagerEditor(){await click('#sheet [data-act=editManager]');await wait(`!!document.querySelector('#managerForm')`,'manager editor');}
try{
 await until(async()=>(await fetch(origin+'/up')).ok,'PHP server');
 const target=await until(async()=>(await(await fetch(`http://127.0.0.1:${debugPort}/json/list`)).json()).find(x=>x.type==='page'),'Chrome');
 ws=new WebSocket(target.webSocketDebuggerUrl);await new Promise((r,j)=>{ws.addEventListener('open',r,{once:true});ws.addEventListener('error',j,{once:true});});
 ws.addEventListener('message',event=>{const r=JSON.parse(event.data),p=pending.get(r.id);if(p){clearTimeout(p.timer);pending.delete(r.id);r.error?p.reject(Error(r.error.message)):p.resolve(r.result);}if(r.method==='Runtime.exceptionThrown')exceptions.push(r.params.exceptionDetails.exception?.description||r.params.exceptionDetails.text);});
 await cdp('Page.enable');await cdp('Runtime.enable');await cdp('Network.enable');await cdp('Network.setBlockedURLs',{urls:['*fonts.googleapis.com*','*fonts.gstatic.com*']});
 await cdp('Page.bringToFront');await cdp('Emulation.setDeviceMetricsOverride',{width:1365,height:900,deviceScaleFactor:1,mobile:false});
 await navigate('/owner/neon-login.html');
 await evaluate(`NexoraOwnerClient.request('/auth/owner/login','POST',{email:'owner-manager-check@example.test',password:${JSON.stringify(password)}})`);
 const ownerCode=runPhp([],boot+`echo App\\Models\\Admin::where('email','owner-manager-check@example.test')->firstOrFail()->recoveryCodes()[0];`);
 await evaluate(`NexoraOwnerClient.request('/auth/owner/two-factor-challenge','POST',${JSON.stringify({recovery_code:ownerCode})})`);
 await navigate('/owner/dashboard#malls');await click('[data-act=detailMall][data-id=alhamra]');await click('[data-act=mallManagers]');
 await wait(`!!document.querySelector('#sheet [data-act=addManager]')`,'manager list');await click('[data-act=addManager]');
 await fill({'#managerForm [name=name]':'مدير المتصفح','#managerForm [name=email]':managerEmail,'#managerForm [name=password]':password,'#managerForm [name=password_confirmation]':password});
 await screenshot('owner-create-manager-desktop.png');await click('#managerForm button.primary');
 await wait(`!!document.querySelector('#sheet [data-act=editManager]')`,'manager created');assert.equal(manager().name,'مدير المتصفح');assert.equal(manager().twoFactorEnabled,false);
 check('owner creates a real mall manager from the existing mall details modal');
 const csrf=await evaluate(`fetch('/owner/malls/1/managers',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json'},body:'{}'}).then(r=>r.status)`);assert.equal(csrf,419);check('real HTTP manager creation requires CSRF');
 await openManagerEditor();assert.equal(await evaluate(`getComputedStyle(document.querySelector('#managerNewPassword')).display`),'none');
 await fill({'#managerForm [name=status]':'inactive'});await click('#managerForm button.primary');await wait(`!!document.querySelector('#sheet [data-act=editManager]')`,'manager paused');assert.equal(manager().version,2);
 assert.equal(await evaluate(`NexoraOwnerClient.request('/auth/admin/login','POST',${JSON.stringify({email:managerEmail,password})}).then(()=>200).catch(e=>e.status)`),422);
 await openManagerEditor();await fill({'#managerForm [name=status]':'active'});await click('#managerForm button.primary');await wait(`!!document.querySelector('#sheet [data-act=editManager]')`,'manager reactivated');assert.equal(manager().version,3);
 check('owner edits manager status without exposing or changing the existing password');
 await evaluate(`NexoraOwnerClient.logout()`);await wait(`location.pathname==='/owner/index.html'`,'owner logout');await navigate('/admin/index.html');
 await evaluate(`sessionStorage.setItem('nexora.phase6.admin-session','demo')`);await navigate('/admin/index.html');assert.equal(await evaluate(`!!document.querySelector('.panda-login')`),true);
 assert.equal(await evaluate(`fetch('/admin/dashboard',{headers:{Accept:'application/json'}}).then(r=>r.status)`),401);check('an old demo session cannot open the real manager dashboard');
 await evaluate(`document.querySelector('#username').focus()`);assert.equal(await evaluate(`document.querySelector('.hand-l').style.transform`),'rotate(0deg)');
 await evaluate(`document.querySelector('#password').focus()`);assert.equal(await evaluate(`document.querySelector('.hand-l').style.transform`),'rotate(-155deg)');
 await screenshot('manager-panda-desktop.png');check('original Panda eye and hand focus motions still run');
 await fill({'#username':managerEmail,'#password':'wrong-password'});await click('.panda-login button[type=submit]');
 await wait(`!!document.querySelector('.panda-error').textContent&&!document.querySelector('.panda-login button').disabled`,'invalid manager password');assert.equal(await evaluate(`document.querySelector('#password').value`),'');
 check('manager credentials are verified by Laravel and invalid passwords are cleared');
 await fill({'#username':'owner-manager-check@example.test','#password':password});await click('.panda-login button[type=submit]');
 await wait(`document.querySelector('.panda-error').textContent.includes('حساب مالك')&&!document.querySelector('.panda-login button').disabled`,'owner wrong portal message');
 assert.equal(await evaluate(`location.pathname`),'/admin/index.html');check('owner credentials in the Panda portal show the correct portal guidance before a 2FA challenge');
 await managerLogin();await wait(`location.pathname==='/admin/dashboard'&&!!document.querySelector('.workspace')`,'optional manager login');
 assert.equal(manager().twoFactorEnabled,false);assert.equal(await evaluate(`NexoraAdminClient.request('/admin/dashboard/stores').then(()=>200).catch(e=>e.status)`),200);
 await evaluate(`location.hash='settings'`);await wait(`!!document.querySelector('a[href="/admin/security.html"]')`,'optional security link');await click('a[href="/admin/security.html"]');
 await wait(`!!document.querySelector('#adminSecurity')`,'optional manager enrollment');
 await fill({'#adminPassword':password});await click('#adminSubmit');await wait(`!!document.querySelector('#adminQr svg')`,'manager QR');
 assert.equal(await evaluate(`document.querySelector('#adminRecovery').hidden`),true);check('manager can enter with a password and later enable optional 2FA from settings with a QR code');
 const code=runPhp([],boot+`$u=App\\Models\\Admin::where('email','${managerEmail}')->firstOrFail();echo app(PragmaRX\\Google2FA\\Google2FA::class)->getCurrentOtp(Illuminate\\Support\\Facades\\Crypt::decrypt($u->two_factor_secret));`);
 await fill({'#adminCode':code});await click('#adminSubmit');await wait(`document.querySelectorAll('#adminRecoveryList code').length===8`,'manager recovery codes');
 const oldCodes=recovery();await click('#adminRecovery a');await wait(`location.pathname==='/admin/dashboard'&&!!document.querySelector('.workspace')`,'manager dashboard');
 assert.equal(await evaluate(`AdminMetrics.snapshot().stores.map(s=>s.name).join(',')`),'متجر مسموح');assert.equal(await evaluate(`document.body.textContent.includes('متجر سري آخر')`),false);
 assert.equal(await evaluate(`AdminMetrics.snapshot().goods.length`),0);assert.equal(await evaluate(`MallAdminData.floors.length`),0);
 check('confirmed manager sees only their SQL mall and stores without demo catalog or another mall data');
 assert.equal(await evaluate(`NexoraAdminClient.request('/admin/dashboard/stores/2').then(()=>200).catch(e=>e.status)`),404);
 assert.equal(await evaluate(`NexoraAdminClient.request('/owner/malls/1/managers').then(()=>200).catch(e=>e.status)`),403);
 check('direct HTTP rejects another mall store and owner manager-management routes');
 await evaluate(`localStorage.setItem('nexora.phase6.mall.v1','malformed old demo register')`);await navigate('/admin/dashboard');
 assert.equal(await evaluate(`AdminMetrics.snapshot().stores.length`),1);check('old browser demo records do not control the authenticated manager snapshot');
 await screenshot('manager-dashboard-desktop.png');await evaluate(`location.hash='settings'`);await wait(`!!document.querySelector('a[href="/admin/security.html"]')`,'manager security link');await click('a[href="/admin/security.html"]');
 await wait(`!!document.querySelector('#adminSecurity')`,'manager recovery management');await fill({'#adminPassword':password});await click('#adminSubmit');await wait(`document.querySelectorAll('#adminRecoveryList code').length===8`,'manager regeneration');
 const fresh=recovery();assert.equal(fresh.some(c=>oldCodes.includes(c)),false);await click('#adminRecovery a');await wait(`!!document.querySelector('.workspace')`,'return to manager');
 check('manager can regenerate recovery codes after voluntary enrollment');
 runPhp(['artisan','cache:clear','--no-ansi']);
 await managerLogout();await managerLogin();await wait(`location.pathname==='/admin/two-factor-challenge.html'`,'manager challenge');await click('#adminUseRecovery');
 await fill({'#adminRecoveryCode':oldCodes[0]});await click('#adminSubmit');await wait(`!!document.querySelector('#adminError').textContent&&!document.querySelector('#adminSubmit').disabled`,'old manager recovery rejected');
 await fill({'#adminRecoveryCode':fresh[0]});await click('#adminSubmit');await wait(`!!document.querySelector('.workspace')`,'manager recovery login');
 check('password alone cannot authenticate an enabled manager and regenerated old recovery codes are rejected');
 await managerLogout();await managerLogin();await wait(`location.pathname==='/admin/two-factor-challenge.html'`,'manager replay check');await click('#adminUseRecovery');
 await fill({'#adminRecoveryCode':fresh[0]});await click('#adminSubmit');await wait(`!!document.querySelector('#adminError').textContent&&!document.querySelector('#adminSubmit').disabled`,'manager recovery replay rejected');
 await fill({'#adminRecoveryCode':fresh[1]});await click('#adminSubmit');await wait(`!!document.querySelector('.workspace')`,'second manager recovery');check('a manager recovery code is consumed once');
 await cdp('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});await navigate('/admin/dashboard');assert.equal(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),true);
 await click('.mobile');assert.equal(await evaluate(`document.body.classList.contains('menu-open')`),true);await click('.shade');await screenshot('manager-dashboard-mobile.png');
 await evaluate(`location.hash='settings'`);await wait(`!!document.querySelector('a[href="/admin/security.html"]')`,'phone manager security');await click('a[href="/admin/security.html"]');await wait(`!!document.querySelector('#adminSecurity')`,'phone security page');
 assert.equal(await evaluate(`document.documentElement.scrollWidth<=innerWidth`),true);check('manager dashboard navigation and security page fit the phone viewport');
 await navigate('/admin/dashboard');runPhp([],boot+`$u=App\\Models\\Admin::where('email','${managerEmail}')->firstOrFail();$u->increment('version');`);
 await evaluate(`window.dispatchEvent(new Event('focus'))`);await wait(`location.pathname==='/admin/index.html'&&!!document.querySelector('#username')`,'manager session revoked');
 check('an owner account revision invalidates the previously verified manager session');
 runPhp(['artisan','cache:clear','--no-ansi']);await managerLogin();await wait(`location.pathname==='/admin/two-factor-challenge.html'`,'enabled manager still needs factor');await click('#adminUseRecovery');
 await fill({'#adminRecoveryCode':fresh[2]});await click('#adminSubmit');await wait(`!!document.querySelector('.workspace')`,'verified session before disable');
 await navigate('/admin/security.html');await fill({'#adminPassword':'wrong-password'});await click('#adminDisable');
 await wait(`!!document.querySelector('#adminError').textContent&&!document.querySelector('#adminDisable').disabled`,'disable password validation');assert.equal(manager().twoFactorEnabled,true);
 await fill({'#adminPassword':password});await click('#adminDisable');await wait(`location.pathname==='/admin/dashboard'&&!!document.querySelector('.workspace')`,'optional factor disabled');assert.equal(manager().twoFactorEnabled,false);
 await managerLogout();await managerLogin();await wait(`location.pathname==='/admin/dashboard'&&!!document.querySelector('.workspace')`,'password login after disable');check('voluntary 2FA can be disabled with the current password and later login needs only the password');
 runPhp(['artisan','cache:clear','--no-ansi']);await navigate('/owner/neon-login.html');
 await evaluate(`NexoraOwnerClient.request('/auth/owner/login','POST',{email:'owner-manager-check@example.test',password:${JSON.stringify(password)}})`);
 const nextOwnerCode=runPhp([],boot+`echo App\\Models\\Admin::where('email','owner-manager-check@example.test')->firstOrFail()->recoveryCodes()[0];`);
 await evaluate(`NexoraOwnerClient.request('/auth/owner/two-factor-challenge','POST',${JSON.stringify({recovery_code:nextOwnerCode})})`);
 await navigate('/owner/dashboard#malls');await click('[data-act=detailMall][data-id=alhamra]');await click('[data-act=mallManagers]');await wait(`!!document.querySelector('#sheet [data-act=addManager]')`,'phone manager list');
 assert.equal(await evaluate(`document.querySelector('#dialog').scrollWidth<=document.querySelector('#dialog').clientWidth`),true);
 await click('[data-act=addManager]');assert.equal(await evaluate(`document.querySelector('#dialog').scrollWidth<=document.querySelector('#dialog').clientWidth`),true);
 await screenshot('owner-create-manager-mobile.png');check('owner manager list and account form fit the phone viewport');
 const stored=await evaluate(`JSON.stringify({...localStorage,...sessionStorage})`);assert.equal(stored.includes(password),false);assert.equal([...oldCodes,...fresh].some(c=>stored.includes(c)),false);
 check('manager password and recovery codes are absent from browser storage');assert.deepEqual(exceptions,[]);check('manager and owner creation flow has no uncaught JavaScript exceptions');
 writeFileSync(resolve(reports,'browser-checks.json'),JSON.stringify({date:'2026-11-25',browser:'Chrome headless',database:'disposable SQLite',storage:'isolated scratch directory',external_fonts_blocked_in_functional_checks:true,checks,exceptions},null,2)+'\n');
}catch(error){try{console.error(JSON.stringify(await evaluate(`({path:location.pathname,ready:document.readyState,error:document.querySelector('#adminError, .panda-error, #sheet .error')?.textContent})`)));}catch{}console.error(error.stack);process.exitCode=1;}
finally{if(ws?.readyState===WebSocket.OPEN){try{await cdp('Browser.close');}catch{}ws.close();}chrome.kill();server.kill();for(const p of pending.values())clearTimeout(p.timer);}
